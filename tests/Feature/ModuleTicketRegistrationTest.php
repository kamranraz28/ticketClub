<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\EventModule;
use App\Models\GuestCategory;
use App\Models\Ticket;
use App\Services\GuestRegistrationService;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * One registration, one ticket, as many modules as were picked.
 * Price comes ONLY from the guest category — modules and schedules
 * are coverage and never add to the charge.
 */
class ModuleTicketRegistrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
        $this->seed(\Database\Seeders\NationalitySeeder::class);
    }

    private function event(array $overrides = []): Event
    {
        return Event::factory()->create(array_merge([
            'title' => 'ICT Fest',
            'status' => 'published',
            'registration_deadline' => now()->addDays(5),
            'start_date' => now()->addDays(10),
            'end_date' => now()->addDays(12),
            'max_capacity' => null,
        ], $overrides));
    }

    private function category(Event $event, float $price = 800, string $name = 'General'): GuestCategory
    {
        $cat = GuestCategory::create([
            'name' => $name.' '.Str::random(6),
            'slug' => Str::slug($name).'-'.Str::lower(Str::random(6)),
            'is_active' => true,
        ]);
        $event->categoryPrices()->create([
            'guest_category_id' => $cat->id,
            'price' => $price,
        ]);

        return $cat;
    }

    private function module(Event $event, string $name): EventModule
    {
        return EventModule::factory()->create([
            'event_id' => $event->id,
            'name' => $name,
            'slug' => Str::slug($name).'-'.Str::lower(Str::random(4)),
            'access' => 'open',
        ]);
    }

    private function book(Event $event, GuestCategory $cat, array $overrides = []): Ticket
    {
        return app(GuestRegistrationService::class)->register($event, array_merge([
            'name' => 'Guest User',
            'email' => 'guest@example.com',
            'phone' => '01712345678',
            'nationality' => 'BGD',
            'guest_category_id' => $cat->id,
        ], $overrides));
    }

    public function test_buying_two_modules_yields_one_ticket_covering_those_two(): void
    {
        $event = $this->event();
        $cat = $this->category($event, 800);
        $a = $this->module($event, 'Presentations');
        $b = $this->module($event, 'Workshops');
        $c = $this->module($event, 'Expo');

        $ticket = $this->book($event, $cat, ['module_ids' => [$a->id, $b->id]]);

        $this->assertSame(1, Ticket::where('event_id', $event->id)->count(), 'One purchase is one ticket.');
        $this->assertEqualsCanonicalizing([$a->id, $b->id], $ticket->fresh()->coveredModuleIds());
        $this->assertFalse($ticket->fresh()->coversModule($c->id));
        $this->assertSame('800.00', $ticket->price, 'The ticket costs the category price, not the module sum.');
    }

    public function test_buying_every_module_gives_a_pass_everywhere(): void
    {
        $event = $this->event();
        $cat = $this->category($event, 1000);
        $modules = collect([
            $this->module($event, 'A'),
            $this->module($event, 'B'),
            $this->module($event, 'C'),
        ]);

        $ticket = $this->book($event, $cat, ['module_ids' => $modules->pluck('id')->all()]);

        $this->assertSame(1, Ticket::where('event_id', $event->id)->count());
        $this->assertEqualsCanonicalizing($modules->pluck('id')->all(), $ticket->fresh()->coveredModuleIds());
        $this->assertSame('1000.00', $ticket->price);

        foreach ($modules as $m) {
            $this->assertTrue($ticket->fresh()->coversModule($m->id));
        }
    }

    public function test_no_explicit_picks_covers_every_module_the_category_is_admitted_to(): void
    {
        $event = $this->event();
        $cat = $this->category($event, 250);
        $a = $this->module($event, 'A');

        $ticket = $this->book($event, $cat);

        // The form no longer picks modules: coverage follows the guest
        // category. With no restriction rows anywhere, that is every bookable
        // module and the scanner treats it as everywhere.
        $this->assertEqualsCanonicalizing([$a->id], $ticket->fresh()->coveredModuleIds());
        $this->assertTrue($ticket->fresh()->coversModule($a->id), 'The category was admitted to this module.');
        $this->assertSame('250.00', $ticket->price, 'Falls back to the category price.');
    }

    public function test_free_category_produces_a_confirmed_ticket_with_no_payment(): void
    {
        $event = $this->event();
        $cat = $this->category($event, 0, 'Free');
        $free = $this->module($event, 'Opening Ceremony');

        $ticket = $this->book($event, $cat, ['module_ids' => [$free->id]]);

        $this->assertSame('0.00', $ticket->price);
        $this->assertSame('confirmed', $ticket->status);
        $this->assertEqualsCanonicalizing([$free->id], $ticket->fresh()->coveredModuleIds());
    }

    public function test_a_closed_module_cannot_be_bought(): void
    {
        $event = $this->event();
        $cat = $this->category($event, 100);
        $closed = $this->module($event, 'Ops Only');
        $closed->update(['access' => 'closed']);

        $this->expectException(\RuntimeException::class);

        $this->book($event, $cat, ['module_ids' => [$closed->id]]);
    }

    public function test_a_module_from_another_event_is_rejected(): void
    {
        $event = $this->event();
        $cat = $this->category($event, 100);
        $other = $this->event(['title' => 'Other Fest']);
        $mine = $this->module($event, 'Mine');
        $foreign = $this->module($other, 'Theirs');

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('does not belong to this event');

        $this->book($event, $cat, ['module_ids' => [$mine->id, $foreign->id]]);
    }

    public function test_a_chosen_room_implies_its_own_module(): void
    {
        $event = $this->event();
        $cat = $this->category($event, 400);
        $module = $this->module($event, 'Workshops');
        $other = $this->module($event, 'Expo');

        $session = \App\Models\EventSession::factory()->create([
            'event_id' => $event->id,
            'module_id' => $module->id,
            'title' => 'Deep Linked Room',
            'start_time' => now()->addDays(11),
            'end_time' => now()->addDays(11)->addHours(2),
        ]);

        $ticket = $this->book($event, $cat, ['event_session_id' => $session->id]);

        $this->assertContains($module->id, $ticket->fresh()->coveredModuleIds());
        $this->assertNotContains($other->id, $ticket->fresh()->coveredModuleIds());
    }

    public function test_schedules_do_not_change_the_category_price(): void
    {
        $event = $this->event();
        $cat = $this->category($event, 400);
        $module = $this->module($event, 'Workshops');

        $session = \App\Models\EventSession::factory()->create([
            'event_id' => $event->id,
            'module_id' => $module->id,
            'title' => 'Room',
            'start_time' => now()->addDays(11),
            'end_time' => now()->addDays(11)->addHours(2),
        ]);

        $ticket = $this->book($event, $cat, ['event_session_id' => $session->id]);

        $this->assertSame('400.00', $ticket->price, 'Schedules are seat choices, not charges.');
    }

    public function test_two_modules_each_with_a_schedule_yield_one_ticket(): void
    {
        $event = $this->event();
        $cat = $this->category($event, 700);
        $a = $this->module($event, 'Presentations');
        $b = $this->module($event, 'Workshops');

        $roomA = \App\Models\EventSession::factory()->create([
            'event_id' => $event->id,
            'module_id' => $a->id,
            'title' => 'Hall A',
            'capacity' => 1,
            'start_time' => now()->addDays(11),
            'end_time' => now()->addDays(11)->addHours(2),
        ]);
        $roomB = \App\Models\EventSession::factory()->create([
            'event_id' => $event->id,
            'module_id' => $b->id,
            'title' => 'Hall B',
            'capacity' => 5,
            'start_time' => now()->addDays(12),
            'end_time' => now()->addDays(12)->addHours(2),
        ]);

        $ticket = $this->book($event, $cat, ['session_ids' => [$roomA->id, $roomB->id]]);

        $this->assertSame(1, Ticket::where('event_id', $event->id)->count(), 'One purchase is one ticket.');
        $this->assertEqualsCanonicalizing([$a->id, $b->id], $ticket->fresh()->coveredModuleIds());
        $this->assertSame('700.00', $ticket->price, 'One category price for the whole ticket.');
        $this->assertSame($roomA->id, $ticket->event_session_id);

        // Hall A holds one seat, so a second booking there is refused.
        $this->expectException(\RuntimeException::class);
        $this->book($event, $cat, array_merge(
            ['name' => 'Second Guest', 'email' => 'second@example.com'],
            ['session_ids' => [$roomA->id]]
        ));
    }

    public function test_modules_are_recorded_on_the_ticket_metadata(): void
    {
        $event = $this->event();
        $cat = $this->category($event, 800);
        $a = $this->module($event, 'A');
        $b = $this->module($event, 'B');

        $ticket = $this->book($event, $cat, ['module_ids' => [$a->id, $b->id]]);

        $this->assertCount(2, $ticket->metadata['modules']);
        $this->assertEqualsCanonicalizing(
            [$a->id, $b->id],
            collect($ticket->metadata['modules'])->pluck('id')->all()
        );
    }

    public function test_a_voucher_discounts_the_category_price(): void
    {
        $event = $this->event();
        $cat = $this->category($event, 800);
        $a = $this->module($event, 'A');
        $b = $this->module($event, 'B');

        \App\Models\Voucher::create([
            'code' => 'HALF',
            'discount_percent' => 50,
            'max_uses' => 10,
            'used_count' => 0,
            'is_active' => true,
        ]);

        $ticket = $this->book($event, $cat, ['module_ids' => [$a->id, $b->id], 'voucher_code' => 'HALF']);

        $this->assertSame(800.0, (float) $ticket->metadata['voucher']['original_price']);
        $this->assertSame('400.00', $ticket->price);
    }

    public function test_the_registration_page_offers_the_modules_and_categories(): void
    {
        $event = $this->event();
        $cat = $this->category($event, 500, 'Student');
        $a = $this->module($event, 'Presentations');
        $b = $this->module($event, 'Workshops');

        \App\Models\EventModule::factory()->create([
            'event_id' => $event->id,
            'name' => 'Closed Thing',
            'slug' => 'closed-thing-x1',
            'access' => 'closed',
        ]);

        $this->get(route('events.public.register', $event->uuid))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Public/Register')
                ->missing('event.modules')
                ->missing('event.sessions')
                ->where('event.guestCategories', fn ($cats) => collect($cats)->pluck('id')->all() === [$cat->id])
            );
    }

    public function test_the_store_endpoint_accepts_module_ids_with_category(): void
    {
        $event = $this->event();
        $cat = $this->category($event, 800);
        $a = $this->module($event, 'A');
        $b = $this->module($event, 'B');

        $this->post(route('events.public.register.store', $event->uuid), [
            'name' => 'Guest User',
            'email' => 'guest@example.com',
            'phone' => '01712345678',
            'nationality' => 'BGD',
            'guest_category_id' => $cat->id,
            'module_ids' => [$a->id, $b->id],
        ])->assertRedirect(route('payment.initiate', ['uuid' => Ticket::where('event_id', $event->id)->firstOrFail()->uuid]));

        $ticket = Ticket::where('event_id', $event->id)->firstOrFail();

        $this->assertEqualsCanonicalizing([$a->id, $b->id], $ticket->coveredModuleIds());
        $this->assertSame('800.00', $ticket->price);
    }

    public function test_several_schedules_of_one_module_can_be_booked_together(): void
    {
        $event = $this->event();
        $cat = $this->category($event, 500);
        $a = $this->module($event, 'Workshops');

        $morning = \App\Models\EventSession::factory()->create([
            'event_id' => $event->id,
            'module_id' => $a->id,
            'title' => 'Morning Room',
            'start_time' => now()->addDays(11)->setTime(9, 0),
            'end_time' => now()->addDays(11)->setTime(11, 0),
        ]);
        $evening = \App\Models\EventSession::factory()->create([
            'event_id' => $event->id,
            'module_id' => $a->id,
            'title' => 'Evening Room',
            'start_time' => now()->addDays(11)->setTime(16, 0),
            'end_time' => now()->addDays(11)->setTime(18, 0),
        ]);

        $ticket = $this->book($event, $cat, ['session_ids' => [$morning->id, $evening->id]]);

        $this->assertSame('500.00', $ticket->price, 'One category price no matter how many rooms.');
        $this->assertCount(2, $ticket->metadata['sessions']);
    }

    public function test_overlapping_schedules_cannot_be_booked_together(): void
    {
        $event = $this->event();
        $cat = $this->category($event, 500);
        $a = $this->module($event, 'Presentations');
        $b = $this->module($event, 'Workshops');

        $first = \App\Models\EventSession::factory()->create([
            'event_id' => $event->id,
            'module_id' => $a->id,
            'title' => 'Morning A',
            'start_time' => now()->addDays(11)->setTime(9, 0),
            'end_time' => now()->addDays(11)->setTime(11, 0),
        ]);
        $clash = \App\Models\EventSession::factory()->create([
            'event_id' => $event->id,
            'module_id' => $b->id,
            'title' => 'Morning B',
            'start_time' => now()->addDays(11)->setTime(10, 0),
            'end_time' => now()->addDays(11)->setTime(12, 0),
        ]);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('overlaps');

        $this->book($event, $cat, ['session_ids' => [$first->id, $clash->id]]);
    }

    public function test_a_module_restricted_to_a_category_admits_only_it(): void
    {
        $event = $this->event();
        $student = $this->category($event, 100, 'Student');
        $pro = $this->category($event, 300, 'Professional');
        $module = $this->module($event, 'Student Lab');
        $module->guestCategories()->sync([$student->id]);

        $ticket = $this->book($event, $student, ['module_ids' => [$module->id]]);

        $this->assertSame('100.00', $ticket->price);
        $this->assertEqualsCanonicalizing([$module->id], $ticket->fresh()->coveredModuleIds());

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('not available for your guest category');

        $this->book($event, $pro, [
            'name' => 'Pro User',
            'email' => 'pro@example.com',
            'module_ids' => [$module->id],
        ]);
    }

    public function test_a_restricted_schedule_is_rejected_for_other_categories(): void
    {
        $event = $this->event();
        $student = $this->category($event, 100, 'Student');
        $pro = $this->category($event, 300, 'Professional');
        $module = $this->module($event, 'Student Lab');
        $module->guestCategories()->sync([$student->id]);

        $session = \App\Models\EventSession::factory()->create([
            'event_id' => $event->id,
            'module_id' => $module->id,
            'title' => 'Lab Session',
            'start_time' => now()->addDays(11)->setTime(9, 0),
            'end_time' => now()->addDays(11)->setTime(11, 0),
        ]);

        $this->expectException(\RuntimeException::class);

        $this->book($event, $pro, [
            'name' => 'Pro User',
            'email' => 'pro@example.com',
            'session_ids' => [$session->id],
        ]);
    }

    public function test_the_store_endpoint_rejects_a_module_outside_the_category(): void
    {
        $event = $this->event();
        $student = $this->category($event, 100, 'Student');
        $pro = $this->category($event, 300, 'Professional');
        $module = $this->module($event, 'Student Lab');
        $module->guestCategories()->sync([$student->id]);

        $this->from(route('events.public.show', $event->uuid))
            ->post(route('events.public.register.store', $event->uuid), [
                'name' => 'Pro User',
                'email' => 'pro@example.com',
                'phone' => '01712345678',
                'nationality' => 'BGD',
                'guest_category_id' => $pro->id,
                'module_ids' => [$module->id],
            ])
            ->assertRedirect(route('events.public.show', $event->uuid));

        $this->assertSame(0, Ticket::where('event_id', $event->id)->count());
    }

    public function test_registration_coverage_follows_the_admin_configured_category_access(): void
    {
        $event = $this->event();
        $student = $this->category($event, 100, 'Student');
        $pro = $this->category($event, 300, 'Professional');

        $open = $this->module($event, 'Expo');
        $studentOnly = $this->module($event, 'Student Lab');
        $studentOnly->guestCategories()->sync([$student->id]);
        $proOnly = $this->module($event, 'Technical Track');
        $proOnly->guestCategories()->sync([$pro->id]);

        // No form picks: each pass simply gets every bookable module its
        // category was granted in the admin panel.
        $studentTicket = $this->book($event, $student, [
            'email' => 'student1@example.com',
            'phone' => '01711111111',
            'name' => 'Student One',
        ]);
        $proTicket = $this->book($event, $pro, [
            'email' => 'pro1@example.com',
            'phone' => '01722222222',
            'name' => 'Pro One',
        ]);

        $this->assertEqualsCanonicalizing(
            [$open->id, $studentOnly->id],
            $studentTicket->fresh()->coveredModuleIds()
        );
        $this->assertTrue($studentTicket->fresh()->coversModule($open->id));
        $this->assertFalse($studentTicket->fresh()->coversModule($proOnly->id), 'The pro track stays shut for Student.');

        $this->assertEqualsCanonicalizing(
            [$open->id, $proOnly->id],
            $proTicket->fresh()->coveredModuleIds()
        );
        $this->assertFalse($proTicket->fresh()->coversModule($studentOnly->id), 'The student lab stays shut for Professional.');
    }
}
