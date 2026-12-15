<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\GuestCategory;
use App\Models\Ticket;
use App\Models\User;
use App\Models\Voucher;
use Database\Seeders\NationalitySeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class MultiEventTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
        $this->seed(NationalitySeeder::class);
    }

    private function event(string $title, array $overrides = []): Event
    {
        return Event::factory()->create(array_merge([
            'title' => $title,
            'status' => 'published',
            'start_date' => now()->addDays(10),
            'end_date' => now()->addDays(11),
            'registration_deadline' => now()->addDays(5),
            'max_capacity' => 500,
        ], $overrides));
    }

    private function category(Event $event, float $price = 500): GuestCategory
    {
        $cat = GuestCategory::create([
            'name' => 'Pass '.Str::random(5),
            'slug' => 'pass-'.Str::lower(Str::random(6)),
            'is_active' => true,
        ]);
        $event->categoryPrices()->create([
            'guest_category_id' => $cat->id,
            'price' => $price,
            'capacity' => 100,
        ]);

        return $cat;
    }

    private function admin(): User
    {
        return User::factory()->create([
            'role_id' => \App\Models\Role::where('name', 'super-admin')->value('id'),
            'email_verified_at' => now(),
            'is_active' => true,
        ]);
    }

    public function test_public_listing_and_detail_pages_work_for_multiple_events(): void
    {
        $a = $this->event('Event Alpha');
        $b = $this->event('Event Beta');
        $this->category($a, 400);
        $this->category($b, 900);

        $this->get(route('events.public'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Public/Events')
                ->has('events.data', 2)
            );

        $this->get(route('events.public.show', $a->uuid))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Public/EventDetail')
                ->where('event.title', 'Event Alpha')
            );

        $this->get(route('events.public.show', $b->uuid))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Public/EventDetail')
                ->where('event.title', 'Event Beta')
            );
    }

    public function test_voucher_is_scoped_to_its_event(): void
    {
        $a = $this->event('Event Alpha');
        $b = $this->event('Event Beta');
        $catA = $this->category($a, 1000);
        $catB = $this->category($b, 1000);

        Voucher::create([
            'event_id' => $a->id,
            'code' => 'ALPHA50',
            'discount_percent' => 50,
            'max_uses' => 5,
            'used_count' => 0,
            'is_active' => true,
        ]);

        $payload = fn (Event $event, GuestCategory $cat) => [
            'name' => 'Guest User',
            'email' => 'guest@example.com',
            'phone' => '01712345678',
            'nationality' => 'BGD',
            'guest_category_id' => $cat->id,
            'voucher_code' => 'ALPHA50',
        ];

        $this->post(route('events.public.register.store', $b->uuid), $payload($b, $catB))
            ->assertRedirect();
        $this->assertSame(0, Ticket::where('event_id', $b->id)->count());

        $this->post(route('events.public.register.store', $a->uuid), $payload($a, $catA))
            ->assertRedirect();
        $ticket = Ticket::where('event_id', $a->id)->firstOrFail();
        $this->assertSame('500.00', $ticket->price);
    }

    public function test_tickets_and_registrations_can_be_filtered_by_event(): void
    {
        $a = $this->event('Event Alpha');
        $b = $this->event('Event Beta');
        $admin = $this->admin();

        $ticketA = Ticket::factory()->confirmed()->create(['event_id' => $a->id]);
        Ticket::factory()->confirmed()->create(['event_id' => $b->id]);

        $this->actingAs($admin)
            ->get(route('tickets.index', ['event_id' => $a->id]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Tickets/Index')
                ->has('tickets.data', 1)
                ->where('tickets.data.0.uuid', $ticketA->uuid)
            );

        $this->actingAs($admin)
            ->get(route('registrations.index', ['event_id' => $b->id]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Registrations/Index')
                ->has('registrations.data', 1)
            );
    }

    public function test_admin_pages_render_for_multiple_events(): void
    {
        $admin = $this->admin();
        $event = $this->event('Event Alpha');
        $this->category($event, 400);

        foreach ([
            route('events.index'),
            route('events.create'),
            route('events.show', $event->uuid),
            route('events.edit', $event->uuid),
            route('registrations.index'),
            route('registrations.create'),
            route('tickets.index'),
            route('vouchers.index'),
            route('vouchers.create'),
            route('reports.registration'),
            route('checkin.scanner'),
            route('dashboard'),
        ] as $url) {
            $this->actingAs($admin)->get($url)->assertOk();
        }
    }

    public function test_voucher_requires_an_event_when_created_from_admin(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post('/vouchers', [
            'code' => 'NO-EVENT',
            'discount_percent' => 10,
            'max_uses' => 5,
            'is_active' => true,
        ])->assertSessionHasErrors('event_id');

        $event = $this->event('Event Alpha');

        $this->actingAs($admin)->post('/vouchers', [
            'event_id' => $event->id,
            'code' => 'HAS-EVENT',
            'discount_percent' => 10,
            'max_uses' => 5,
            'is_active' => true,
        ])->assertRedirect(route('vouchers.index'));

        $this->assertDatabaseHas('vouchers', ['code' => 'HAS-EVENT', 'event_id' => $event->id]);
    }
}
