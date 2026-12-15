<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\EventGuestCategory;
use App\Models\EventModule;
use App\Models\EventSession;
use App\Models\GuestCategory;
use App\Models\Ticket;
use App\Models\User;
use App\Services\GuestRegistrationService;
use Database\Seeders\NationalitySeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/**
 * The published three-pass plan: per-category seat caps, the benefits matrix
 * and the VIP dinner entitlement.
 */
class TicketPlanTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
        $this->seed(NationalitySeeder::class);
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

    private function category(Event $event, array $overrides = []): GuestCategory
    {
        $name = $overrides['name'] ?? 'Student '.Str::random(5);

        $cat = GuestCategory::create([
            'name' => $name,
            'slug' => Str::slug($name),
            'is_active' => true,
        ]);

        $event->categoryPrices()->create(array_merge([
            'guest_category_id' => $cat->id,
            'price' => 500,
            'capacity' => 10,
            'benefits' => [
                'gift_pack' => true,
                'tshirt' => true,
                'meals' => true,
                'program_access' => 'selected',
                'vip_dinner' => false,
                'note' => null,
            ],
        ], $overrides));

        return $cat;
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

    public function test_a_category_cap_holds_reserved_seats_and_frees_them_when_discarded(): void
    {
        $event = $this->event();
        $cat = $this->category($event, ['capacity' => 1]);

        $first = $this->book($event, $cat, [
            'email' => 'first@example.com',
            'phone' => '01711111111',
        ]);

        $this->assertSame('reserved', $first->status);

        try {
            $this->book($event, $cat, [
                'email' => 'second@example.com',
                'phone' => '01722222222',
            ]);
            $this->fail('The second registration should have been rejected.');
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString('sold out', $e->getMessage());
        }

        app(GuestRegistrationService::class)->discardPendingPayment($first);

        $second = $this->book($event, $cat, [
            'email' => 'second@example.com',
            'phone' => '01722222222',
        ]);

        $this->assertSame('reserved', $second->status);
        $this->assertSame(1, Ticket::where('event_id', $event->id)->count());
    }

    public function test_a_sold_out_category_is_refused_by_the_public_store_endpoint(): void
    {
        $event = $this->event();
        $cat = $this->category($event, ['capacity' => 1]);

        $this->book($event, $cat, [
            'email' => 'first@example.com',
            'phone' => '01711111111',
        ]);

        $this->post(route('events.public.register.store', $event->uuid), [
            'name' => 'Second Guest',
            'email' => 'second@example.com',
            'phone' => '01722222222',
            'nationality' => 'BGD',
            'guest_category_id' => $cat->id,
        ])->assertRedirect()
            ->assertSessionHas('flash.error', fn ($message) => str_contains($message, 'sold out'));

        $this->assertSame(1, Ticket::where('event_id', $event->id)->count());
    }

    public function test_the_registration_page_exposes_capacity_and_benefits(): void
    {
        $event = $this->event();
        $cat = $this->category($event, [
            'capacity' => 3,
            'benefits' => [
                'gift_pack' => true,
                'tshirt' => true,
                'meals' => true,
                'program_access' => 'selected',
                'vip_dinner' => false,
                'note' => 'Some programs are reserved.',
            ],
        ]);

        $this->get(route('events.public.register', $event->uuid))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Public/Register')
                ->where('event.guestCategories.0.id', $cat->id)
                ->where('event.guestCategories.0.capacity', 3)
                ->where('event.guestCategories.0.remaining', 3)
                ->where('event.guestCategories.0.is_full', false)
                ->where('event.guestCategories.0.benefits.program_access', 'selected')
                ->where('event.guestCategories.0.benefits.vip_dinner', false)
                ->where('event.guestCategories.0.benefits.note', 'Some programs are reserved.')
            );
    }

    public function test_the_event_page_serializes_category_capacity_and_benefits(): void
    {
        $event = $this->event();
        $cat = $this->category($event, [
            'capacity' => 3,
            'benefits' => [
                'gift_pack' => true,
                'tshirt' => true,
                'meals' => true,
                'program_access' => 'selected',
                'vip_dinner' => false,
                'note' => 'Some programs are reserved.',
            ],
        ]);

        $this->get(route('events.public.show', $event->uuid))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Public/EventDetail')
                ->where('event.category_prices.0.guest_category_id', $cat->id)
                ->where('event.category_prices.0.capacity', 3)
                ->where('event.category_prices.0.remaining_seats', 3)
                ->where('event.category_prices.0.is_full', false)
                ->where('event.category_prices.0.benefits.program_access', 'selected')
            );
    }

    public function test_vip_dinner_is_only_included_in_the_vip_benefits(): void
    {
        $event = $this->event();

        $student = $this->category($event, ['name' => 'Student '.Str::random(4)]);
        $professional = $this->category($event, ['name' => 'Professional '.Str::random(4)]);
        $vip = $this->category($event, [
            'name' => 'VIP '.Str::random(4),
            'benefits' => [
                'gift_pack' => true,
                'tshirt' => true,
                'meals' => true,
                'program_access' => 'all',
                'vip_dinner' => true,
                'note' => null,
            ],
        ]);

        $this->assertFalse($event->priceForCategory($student->id)->includesVipDinner());
        $this->assertFalse($event->priceForCategory($professional->id)->includesVipDinner());
        $this->assertTrue($event->priceForCategory($vip->id)->includesVipDinner());
    }

    public function test_admin_can_save_category_capacity_and_benefits(): void
    {
        $this->seed();
        $admin = User::where('email', 'superadmin@synergyinterface.com')->firstOrFail();
        $event = Event::where('slug', 'bcs-ict-fest-2026')->firstOrFail();
        $rows = $event->categoryPrices()->with('category')->get();

        $payload = $rows->map(fn (EventGuestCategory $row, int $index) => [
            'guest_category_id' => $row->guest_category_id,
            'price' => 1000 + $index,
            'capacity' => 111 + $index,
            'benefits' => [
                'gift_pack' => true,
                'tshirt' => true,
                'meals' => true,
                'program_access' => 'all',
                'vip_dinner' => true,
                'note' => 'Admin note '.$index,
            ],
        ])->values()->all();

        $this->actingAs($admin)
            ->patch("/events/{$event->uuid}", ['category_prices' => $payload])
            ->assertSessionHasNoErrors();

        foreach ($payload as $index => $row) {
            $saved = EventGuestCategory::where('event_id', $event->id)
                ->where('guest_category_id', $row['guest_category_id'])
                ->firstOrFail();

            $this->assertSame($row['capacity'], $saved->capacity);
            $this->assertSame($row['benefits']['program_access'], $saved->benefits['program_access']);
            $this->assertSame($row['benefits']['note'], $saved->benefits['note']);

            // Dinner is a VIP-only entitlement; the service drops the flag
            // from Student and Professional even when the form sends it.
            $isVip = $saved->category->slug === 'vip';
            $this->assertSame($isVip, $saved->benefits['vip_dinner']);
        }
    }

    public function test_an_expired_unpaid_reservation_is_released_and_replaced(): void
    {
        $event = $this->event();
        $cat = $this->category($event, ['capacity' => 10]);

        $first = $this->book($event, $cat, [
            'email' => 'same@example.com',
            'phone' => '01711111111',
        ]);
        $first->forceFill(['reserved_until' => now()->subMinute()])->save();

        $second = $this->book($event, $cat, [
            'email' => 'same@example.com',
            'phone' => '01711111111',
        ]);

        $this->assertNotSame($first->uuid, $second->uuid);
        $this->assertSame(1, Ticket::where('event_id', $event->id)->count());
        $this->assertSame('reserved', $second->status);
    }

    public function test_a_session_before_the_event_dates_cannot_be_booked(): void
    {
        $event = $this->event();
        $cat = $this->category($event);
        $module = EventModule::factory()->create([
            'event_id' => $event->id,
            'name' => 'Old Setup Day',
            'slug' => 'old-setup-day-'.Str::lower(Str::random(4)),
            'access' => 'open',
        ]);
        $session = EventSession::factory()->create([
            'event_id' => $event->id,
            'module_id' => $module->id,
            'title' => 'Old Setup Session',
            'start_time' => now()->addDays(5),
            'session_date' => now()->addDays(5)->toDateString(),
        ]);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('outside this event');

        $this->book($event, $cat, ['event_session_id' => $session->id]);
    }

    public function test_the_seeded_event_has_the_three_published_passes(): void
    {
        $this->seed();

        $event = Event::where('slug', 'bcs-ict-fest-2026')->firstOrFail();

        $this->assertSame(3000, $event->max_capacity);
        $this->assertSame('2026-11-06', $event->start_date->toDateString());
        $this->assertSame('2026-11-07', $event->end_date->toDateString());

        $passes = $event->categoryPrices()->with('category')->get()->keyBy(fn ($row) => $row->category->name);

        $this->assertSame(500.0, (float) $passes['Student']->price);
        $this->assertSame(2000, $passes['Student']->capacity);
        $this->assertSame('selected', $passes['Student']->benefits['program_access']);

        $this->assertSame(2500.0, (float) $passes['Professional']->price);
        $this->assertSame(800, $passes['Professional']->capacity);
        $this->assertSame('all', $passes['Professional']->benefits['program_access']);
        $this->assertFalse($passes['Professional']->includesVipDinner());

        $this->assertSame(10000.0, (float) $passes['VIP']->price);
        $this->assertSame(200, $passes['VIP']->capacity);
        $this->assertTrue($passes['VIP']->includesVipDinner());

        $this->assertSame(3, GuestCategory::where('is_active', true)->count());
    }
}
