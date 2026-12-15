<?php

namespace Tests\Feature;

use App\Models\CheckIn;
use App\Models\Event;
use App\Models\EventModule;
use App\Models\Role;
use App\Models\Ticket;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/**
 * Scanners are event-level: one ticket is admitted once, with no module
 * selection at the door and no per-module repeat entry.
 */
class EventLevelCheckInTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    private function event(string $title = 'ICT Fest'): Event
    {
        return Event::factory()->create([
            'title' => $title,
            'status' => 'published',
            'start_date' => now()->addDay(),
            'end_date' => now()->addDays(3),
        ]);
    }

    private function scanner(array $eventIds = []): User
    {
        $scanner = User::factory()->create([
            'role_id' => Role::where('name', 'checkin-staff')->value('id'),
            'email_verified_at' => now(),
            'is_active' => true,
        ]);

        if ($eventIds) {
            $scanner->assignedEvents()->sync($eventIds);
        }

        return $scanner;
    }

    private function admin(): User
    {
        return User::factory()->create([
            'role_id' => Role::where('name', 'super-admin')->value('id'),
            'email_verified_at' => now(),
            'is_active' => true,
        ]);
    }

    private function ticket(Event $event): Ticket
    {
        return Ticket::factory()->confirmed()->create([
            'event_id' => $event->id,
            'price' => 500,
        ])->fresh();
    }

    public function test_a_scanner_is_auto_assigned_when_only_one_event_exists(): void
    {
        $event = $this->event();

        $this->actingAs($this->admin())->post(route('scanners.store'), [
            'name' => 'Gate Scanner',
            'email' => 'gate@example.com',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
            'is_active' => true,
        ])->assertRedirect(route('scanners.index'));

        $scanner = User::where('email', 'gate@example.com')->firstOrFail();
        $this->assertEquals([$event->id], $scanner->assignedEvents()->pluck('events.id')->all());
    }

    public function test_scanner_forms_no_longer_expose_module_selection(): void
    {
        $this->event();
        $admin = $this->admin();

        $this->actingAs($admin)
            ->get(route('scanners.create'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Scanners/Create')
                ->missing('modules')
                ->has('events', 1)
            );
    }

    public function test_the_scanner_page_has_no_module_or_event_selection(): void
    {
        $event = $this->event();
        $scanner = $this->scanner([$event->id]);

        $this->actingAs($scanner)
            ->get(route('checkin.scanner'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('CheckIn/Scanner')
                ->missing('modules')
                ->missing('moduleScoped')
                ->where('activeEvent', $event->id)
            );
    }

    public function test_first_scan_admits_the_ticket_and_marks_it_redeemed(): void
    {
        $event = $this->event();
        $scanner = $this->scanner([$event->id]);
        $ticket = $this->ticket($event);

        $this->actingAs($scanner)
            ->postJson(route('checkin.scan'), [
                'qr_code' => $ticket->qr_code,
                'event_id' => $event->id,
            ])
            ->assertOk()
            ->assertJsonPath('success', true);

        $ticket->refresh();
        $this->assertSame('redeemed', $ticket->status);
        $this->assertNotNull($ticket->checked_in_at);
        $this->assertDatabaseCount('check_ins', 1);
        $this->assertDatabaseHas('check_ins', [
            'ticket_id' => $ticket->id,
            'module_id' => null,
        ]);
    }

    public function test_a_second_scan_of_the_same_ticket_is_rejected(): void
    {
        $event = $this->event();
        $scanner = $this->scanner([$event->id]);
        $ticket = $this->ticket($event);

        $this->actingAs($scanner)->postJson(route('checkin.scan'), [
            'qr_code' => $ticket->qr_code,
            'event_id' => $event->id,
        ])->assertOk();

        $response = $this->actingAs($scanner)->postJson(route('checkin.scan'), [
            'qr_code' => $ticket->qr_code,
            'event_id' => $event->id,
        ])->assertStatus(422);

        $response->assertJsonPath('code', 'ALREADY_REDEEMED');
        $response->assertJsonPath('message', 'This ticket has already been used.');
        $this->assertDatabaseCount('check_ins', 1);
    }

    public function test_a_legacy_module_check_in_still_burns_the_ticket_for_the_event(): void
    {
        $event = $this->event();
        $module = EventModule::factory()->create(['event_id' => $event->id]);
        $scanner = $this->scanner([$event->id]);
        $ticket = $this->ticket($event);

        CheckIn::create([
            'ticket_id' => $ticket->id,
            'event_id' => $event->id,
            'module_id' => $module->id,
            'customer_id' => $ticket->customer_id,
            'scanned_by' => $scanner->id,
            'scan_method' => 'qr',
            'is_valid' => true,
            'scanned_at' => now(),
        ]);

        $this->actingAs($scanner)->postJson(route('checkin.scan'), [
            'qr_code' => $ticket->qr_code,
            'event_id' => $event->id,
        ])->assertStatus(422)
            ->assertJsonPath('code', 'ALREADY_REDEEMED');
    }

    public function test_a_legacy_module_id_is_ignored_on_scan(): void
    {
        $event = $this->event();
        $module = EventModule::factory()->create(['event_id' => $event->id]);
        $scanner = $this->scanner([$event->id]);
        $ticket = $this->ticket($event);

        $this->actingAs($scanner)->postJson(route('checkin.scan'), [
            'qr_code' => $ticket->qr_code,
            'event_id' => $event->id,
            'module_id' => $module->id,
        ])->assertOk();

        $this->assertDatabaseHas('check_ins', [
            'ticket_id' => $ticket->id,
            'module_id' => null,
        ]);
    }

    public function test_admin_can_scan_the_event(): void
    {
        $event = $this->event();
        $ticket = $this->ticket($event);

        $this->actingAs($this->admin())->postJson(route('checkin.scan'), [
            'qr_code' => $ticket->qr_code,
            'event_id' => $event->id,
        ])->assertOk()
            ->assertJsonPath('success', true);
    }
}
