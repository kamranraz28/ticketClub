<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\EventModule;
use App\Models\EventSession;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RunningSessionsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
        $this->admin = User::factory()->create([
            'role_id' => \App\Models\Role::where('name', 'super-admin')->value('id'),
            'email_verified_at' => now(),
            'is_active' => true,
        ]);
    }

    private function makeSession(): EventSession
    {
        $event = Event::factory()->create(['status' => 'published']);
        $module = EventModule::factory()->create(['event_id' => $event->id]);

        return EventSession::factory()->create([
            'event_id' => $event->id,
            'module_id' => $module->id,
            'title' => 'Keynote',
            'start_time' => now()->addHour(),
            'end_time' => now()->addHours(3),
        ]);
    }

    public function test_admin_can_put_a_session_live_and_end_it(): void
    {
        $session = $this->makeSession();

        $this->actingAs($this->admin)
            ->post(route('running.start', $session->id))
            ->assertRedirect();

        $session->refresh();
        $this->assertTrue((bool) $session->is_live);
        $this->assertNotNull($session->live_started_at);

        $this->actingAs($this->admin)->get(route('running.index'))->assertOk();

        $this->actingAs($this->admin)
            ->post(route('running.end', $session->id))
            ->assertRedirect();

        $session->refresh();
        $this->assertFalse((bool) $session->is_live);
        $this->assertNull($session->live_started_at);
    }

    public function test_homepage_lists_live_sessions_with_details(): void
    {
        $session = $this->makeSession();
        $session->update(['is_live' => true, 'live_started_at' => now()->subMinutes(10)]);

        $this->get(route('home'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Welcome')
                ->where('liveSessions', fn ($list) => collect($list)->pluck('id')->all() === [$session->id]
                    && collect($list)->first()['hall'] === $session->roomLabel()
                    && (bool) (collect($list)->first()['module']['name'] ?? false))
            );
    }

    public function test_admin_can_start_several_sessions_live_at_once(): void
    {
        $event = Event::factory()->create(['status' => 'published']);
        $module = EventModule::factory()->create(['event_id' => $event->id]);
        $a = EventSession::factory()->create([
            'event_id' => $event->id, 'module_id' => $module->id, 'title' => 'Room A',
            'start_time' => now()->addHour(), 'end_time' => now()->addHours(2),
        ]);
        $b = EventSession::factory()->create([
            'event_id' => $event->id, 'module_id' => $module->id, 'title' => 'Room B',
            'start_time' => now()->addHour(), 'end_time' => now()->addHours(2),
        ]);

        $this->actingAs($this->admin)
            ->post(route('running.start-many'), [
                'event_uuid' => $event->uuid,
                'session_ids' => [$a->id, $b->id],
            ])
            ->assertRedirect();

        $this->assertTrue((bool) $a->fresh()->is_live);
        $this->assertTrue((bool) $b->fresh()->is_live);
    }

    public function test_bulk_start_rejects_sessions_of_another_event(): void
    {
        $event = Event::factory()->create(['status' => 'published']);
        $other = Event::factory()->create(['status' => 'published']);
        $foreign = EventSession::factory()->create([
            'event_id' => $other->id, 'title' => 'Foreign',
            'start_time' => now()->addHour(), 'end_time' => now()->addHours(2),
        ]);

        $this->actingAs($this->admin)
            ->post(route('running.start-many'), [
                'event_uuid' => $event->uuid,
                'session_ids' => [$foreign->id],
            ])
            ->assertRedirect();

        $this->assertFalse((bool) $foreign->fresh()->is_live);
    }

    public function test_homepage_shows_no_live_section_without_flags(): void
    {
        $this->makeSession();

        $this->get(route('home'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('liveSessions', fn ($list) => collect($list)->isEmpty())
            );
    }
}
