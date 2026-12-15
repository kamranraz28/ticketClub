<?php

namespace Tests\Feature;

use App\Jobs\SendTicketEmail;
use App\Models\Event;
use App\Models\EventModule;
use App\Models\EventSession;
use App\Models\Ticket;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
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
            'email_verified_at' => now(),
            'is_active' => true,
        ]);
    }

    private function event(): Event
    {
        return Event::factory()->create([
            'title' => 'ICT Fest',
            'status' => 'published',
            'registration_deadline' => now()->addDays(5),
            'start_date' => now()->addDays(10),
            'end_date' => now()->addDays(12),
            'max_capacity' => null,
        ]);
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

    public function test_admin_registers_with_modules_and_schedules_for_free(): void
    {
        Queue::fake();
        $event = $this->event();
        $module = EventModule::factory()->create(['event_id' => $event->id, 'access' => 'open']);
        $session = EventSession::factory()->create([
            'event_id' => $event->id,
            'module_id' => $module->id,
            'title' => 'Morning Hall',
            'start_time' => now()->addDays(11)->setTime(9, 0),
            'end_time' => now()->addDays(11)->setTime(11, 0),
        ]);

        $response = $this->actingAs($this->staff)->post(
            route('registrations.store'),
            $this->payload($event, ['module_ids' => [$module->id], 'session_ids' => [$session->id]])
        );

        $ticket = Ticket::where('event_id', $event->id)->firstOrFail();
        $response->assertRedirect(route('tickets.show', $ticket->uuid));

        $this->assertSame('confirmed', $ticket->status);
        $this->assertSame('0.00', $ticket->price);
        $this->assertNull($ticket->voucher_id);
        $this->assertSame('BGD', $ticket->customer->nationality);
        $this->assertEqualsCanonicalizing([$module->id], $ticket->fresh()->coveredModuleIds());
        $this->assertSame($session->id, (int) $ticket->event_session_id);
        $this->assertNotNull($ticket->approved_at);
        Queue::assertPushed(SendTicketEmail::class, fn ($job) => $job->ticketUuid === $ticket->uuid);
    }

    public function test_admin_registration_rejects_overlapping_schedules(): void
    {
        $event = $this->event();
        $a = EventModule::factory()->create(['event_id' => $event->id]);
        $b = EventModule::factory()->create(['event_id' => $event->id]);
        $first = EventSession::factory()->create([
            'event_id' => $event->id, 'module_id' => $a->id, 'title' => 'A',
            'start_time' => now()->addDays(11)->setTime(9, 0),
            'end_time' => now()->addDays(11)->setTime(11, 0),
        ]);
        $clash = EventSession::factory()->create([
            'event_id' => $event->id, 'module_id' => $b->id, 'title' => 'B',
            'start_time' => now()->addDays(11)->setTime(10, 0),
            'end_time' => now()->addDays(11)->setTime(12, 0),
        ]);

        $this->actingAs($this->staff)
            ->from(route('registrations.create'))
            ->post(route('registrations.store'), $this->payload($event, [
                'session_ids' => [$first->id, $clash->id],
            ]))
            ->assertRedirect(route('registrations.create'));

        $this->assertSame(0, Ticket::where('event_id', $event->id)->count());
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

    public function test_admin_form_offers_events_with_programme_and_nationalities(): void
    {
        $event = $this->event();
        EventModule::factory()->create(['event_id' => $event->id]);

        $this->actingAs($this->staff)
            ->get(route('registrations.create'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Registrations/Create')
                ->where('events', fn ($list) => collect($list)->pluck('id')->all() === [$event->id]
                    && collect($list)->first()['modules'] !== [])
                ->has('nationalities')
            );
    }
}
