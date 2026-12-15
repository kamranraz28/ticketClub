<?php

namespace Tests\Feature;

use App\Jobs\SendTicketEmail;
use App\Models\Event;
use App\Models\GuestCategory;
use App\Models\Ticket;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Tests\TestCase;

class AdminRegistrationTest extends TestCase
{
    use RefreshDatabase;

    private User $staff;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
        $this->seed(\Database\Seeders\NationalitySeeder::class);
        $this->staff = User::factory()->create([
            'role_id' => \App\Models\Role::where('name', 'admin')->value('id'),
            'email_verified_at' => now(),
            'is_active' => true,
        ]);
    }

    private function event(): Event
    {
        return Event::factory()->create([
            'title' => 'Tech Summit',
            'status' => 'published',
            'registration_deadline' => now()->addDays(5),
            'start_date' => now()->addDays(10),
            'end_date' => now()->addDays(12),
            'max_capacity' => null,
            'created_by' => $this->staff->id,
        ]);
    }

    private function category(Event $event): GuestCategory
    {
        $category = GuestCategory::create([
            'name' => 'General '.Str::random(5),
            'slug' => 'general-'.Str::lower(Str::random(6)),
            'is_active' => true,
        ]);

        $event->categoryPrices()->create([
            'guest_category_id' => $category->id,
            'price' => 1000,
        ]);

        return $category;
    }

    private function payload(Event $event, array $overrides = []): array
    {
        return array_merge([
            'event_id' => $event->id,
            'name' => 'Guest User',
            'email' => 'guest@example.com',
            'phone' => '+8801712345678',
            'nationality' => 'BGD',
        ], $overrides);
    }

    public function test_guests_cannot_reach_the_admin_form(): void
    {
        $this->get(route('registrations.create'))->assertRedirect(route('login'));
        $this->post(route('registrations.store'), [])->assertRedirect(route('login'));
    }

    public function test_admin_registers_with_category_for_free(): void
    {
        Queue::fake();
        $event = $this->event();
        $category = $this->category($event);

        $response = $this->actingAs($this->staff)->post(
            route('registrations.store'),
            $this->payload($event, ['guest_category_id' => $category->id])
        );

        $ticket = Ticket::where('event_id', $event->id)->firstOrFail();
        $response->assertRedirect(route('tickets.show', $ticket->uuid));

        $this->assertSame('confirmed', $ticket->status);
        $this->assertSame('0.00', $ticket->price);
        $this->assertNull($ticket->voucher_id);
        $this->assertSame('BGD', $ticket->customer->nationality);
        $this->assertSame($category->id, (int) $ticket->guest_category_id);
        $this->assertNotNull($ticket->approved_at);
        Queue::assertPushed(SendTicketEmail::class, fn ($job) => $job->ticketUuid === $ticket->uuid);
    }

    public function test_admin_registration_needs_a_valid_nationality(): void
    {
        $event = $this->event();

        $this->actingAs($this->staff)
            ->from(route('registrations.create'))
            ->post(route('registrations.store'), $this->payload($event, ['nationality' => 'XXX']))
            ->assertSessionHasErrors('nationality');

        $this->assertSame(0, Ticket::where('event_id', $event->id)->count());
    }

    public function test_admin_form_offers_events_with_categories_and_nationalities(): void
    {
        $event = $this->event();
        $this->category($event);

        $this->actingAs($this->staff)
            ->get(route('registrations.create'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Registrations/Create')
                ->where('events', fn ($list) => collect($list)->pluck('id')->all() === [$event->id]
                    && collect($list)->first()['categories'] !== [])
                ->has('nationalities')
            );
    }
}
