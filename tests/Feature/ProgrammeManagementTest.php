<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\EventModule;
use App\Models\EventSession;
use App\Models\User;
use App\Models\Venue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The event programme: modules, the rooms scheduled into them, and the shared
 * hall list they run in.
 *
 * The behaviour worth pinning down here is the inheritance chain, because it is
 * resolved at read time rather than stored: a session with no price of its own
 * must follow its module, and a module price change must reach every such
 * session with no backfill step. The guards matter for the same reason — a
 * destructive edit that silently orphans live registrations is the failure that
 * cannot be undone from the admin panel.
 */
class ProgrammeManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Event $event;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();

        $this->admin = User::where('email', 'superadmin@synergyinterface.com')->firstOrFail();
        $this->event = Event::where('status', 'published')->firstOrFail();
    }

    public function test_the_admin_can_add_a_module(): void
    {
        $this->actingAs($this->admin)
            ->post("/events/{$this->event->uuid}/modules", [
                'name' => 'Robotics Workshop',
                'code' => 'R',
                'category' => 'workshop',
                'access' => 'open',
                'capacity' => '40',
                'summary' => 'Build and race a line-follower.',
            ])
            ->assertSessionHasNoErrors();

        $module = EventModule::where('name', 'Robotics Workshop')->firstOrFail();

        $this->assertSame(40, $module->capacity);
        $this->assertSame('robotics-workshop', $module->slug);
    }

    public function test_the_admin_can_restrict_a_module_to_guest_categories(): void
    {
        $student = \App\Models\GuestCategory::create(['name' => 'Student X', 'slug' => 'student-x', 'is_active' => true]);
        $pro = \App\Models\GuestCategory::create(['name' => 'Pro X', 'slug' => 'pro-x', 'is_active' => true]);

        $this->actingAs($this->admin)
            ->post("/events/{$this->event->uuid}/modules", [
                'name' => 'Student Lab',
                'category' => 'workshop',
                'access' => 'open',
                'guest_category_ids' => [$student->id],
            ])
            ->assertSessionHasNoErrors();

        $module = EventModule::where('name', 'Student Lab')->firstOrFail();

        $this->assertEqualsCanonicalizing([$student->id], $module->guestCategories()->pluck('guest_categories.id')->all());
        $this->assertTrue($module->allowsCategory($student->id));
        $this->assertFalse($module->allowsCategory($pro->id));

        // Clearing the list reopens the module to everyone.
        $this->actingAs($this->admin)
            ->put("/events/{$this->event->uuid}/modules/{$module->id}", [
                'name' => 'Student Lab',
                'category' => 'workshop',
                'access' => 'open',
                'guest_category_ids' => [],
            ])
            ->assertSessionHasNoErrors();

        $this->assertTrue($module->fresh()->allowsCategory($pro->id));
    }

    public function test_module_slugs_are_unique_across_events(): void
    {        $other = Event::create([
            'uuid' => 'prog-test-other',
            'title' => 'Second Fest',
            'slug' => 'second-fest',
            'event_type' => 'live',
            'status' => 'draft',
            'created_by' => $this->admin->id,
            'start_date' => '2026-11-01 09:00',
            'end_date' => '2026-11-01 18:00',
        ]);

        $this->actingAs($this->admin)
            ->post("/events/{$this->event->uuid}/modules", [
                'name' => 'Panel Talks',
                'category' => 'presentation',
                'access' => 'open',
            ])
            ->assertSessionHasNoErrors();

        // /modules/{slug} resolves the slug on its own, so a second event
        // cannot claim one that is already published.
        $this->actingAs($this->admin)
            ->post("/events/{$other->uuid}/modules", [
                'name' => 'Panel Talks',
                'slug' => 'panel-talks',
                'category' => 'presentation',
                'access' => 'open',
            ])
            ->assertSessionHasErrors('slug');

        $this->assertSame(1, EventModule::where('slug', 'panel-talks')->count());
    }

    public function test_renaming_a_module_without_a_slug_keeps_its_public_url(): void
    {
        $module = $this->event->modules()->firstOrFail();
        $original = $module->slug;

        $this->actingAs($this->admin)
            ->put("/events/{$this->event->uuid}/modules/{$module->id}", [
                'name' => 'Renamed Strand',
                'category' => $module->category,
                'access' => $module->access,
                'slug' => '',
            ])
            ->assertSessionHasNoErrors();

        $module->refresh();

        $this->assertSame('Renamed Strand', $module->name);
        $this->assertSame($original, $module->slug, 'a blank slug field must leave the published URL alone');
    }

    public function test_a_session_inherits_its_module_access_and_seat_limit(): void
    {
        $module = $this->module('Inherited Strand', 'inherited-strand', [
            'access' => 'open',
            'capacity' => 120,
        ]);

        $venue = Venue::firstOrFail();

        $session = $this->makeSession($module, 'Session A', [
            'venue_id' => $venue->id,
            // Deliberately null: "whatever the module says".
            'access' => null,
            'capacity' => null,
        ]);

        $this->assertNull($session->effectivePrice(), 'Schedules carry no price — it comes from the guest category.');
        $this->assertSame('open', $session->effectiveAccess());
        $this->assertSame(120, $session->effectiveCapacity());
        $this->assertTrue($session->isBookable());
    }

    public function test_a_session_override_beats_its_module_default(): void
    {
        $module = $this->module('Overridden Strand', 'overridden-strand', [
            'access' => 'open',
            'capacity' => 100,
        ]);

        $session = $this->makeSession($module, 'Early-bird stall', [
            'access' => 'limited',
            'capacity' => 20,
        ]);

        $this->assertNull($session->effectivePrice());
        $this->assertSame('limited', $session->effectiveAccess());
        $this->assertSame(20, $session->effectiveCapacity());
    }

    public function test_a_closed_module_makes_its_rooms_unbookable(): void
    {
        $module = $this->module('Closed Strand', 'closed-strand', ['access' => 'closed']);

        $inheriting = $this->makeSession($module, 'Behind closed doors');

        $this->assertSame('closed', $inheriting->effectiveAccess());
        $this->assertFalse($inheriting->isBookable());
        $this->assertSame(0, EventSession::query()->bookable()->whereKey($inheriting->id)->count());
    }

    public function test_a_room_can_reopen_itself_out_of_a_closed_module(): void
    {
        $module = $this->module('Closed Strand', 'closed-strand-reopen', ['access' => 'closed']);

        $overridden = $this->makeSession($module, 'One room worth selling', ['access' => 'open']);

        // The override is the admin's explicit choice for that one room, so it
        // wins over the module default in both directions.
        $this->assertTrue($overridden->isBookable());
        $this->assertSame(1, EventSession::query()->bookable()->whereKey($overridden->id)->count());
    }

    public function test_the_admin_can_schedule_a_room_into_a_hall(): void
    {
        $module = $this->module('Workshop Strand', 'workshop-strand', [
            'access' => 'open',
            'capacity' => 50,
        ]);

        $venue = Venue::orderBy('sort_order')->firstOrFail();

        $this->actingAs($this->admin)
            ->post("/events/{$this->event->uuid}/schedule", [
                'title' => 'Cloud native bootcamp',
                'module_id' => $module->id,
                'venue_id' => $venue->id,
                'session_date' => '2026-10-16',
                'start_time' => '14:00',
                'end_time' => '16:00',
                // Access and capacity left blank: inherit from the module.
            ])
            ->assertSessionHasNoErrors();

        $session = EventSession::where('title', 'Cloud native bootcamp')->firstOrFail();

        $this->assertSame($venue->id, $session->venue_id);
        $this->assertSame('2026-10-16 14:00:00', $session->start_time->toDateTimeString());
        $this->assertSame('afternoon', $session->slot, 'the slot is inferred from the start time');
        $this->assertNull($session->effectivePrice(), 'Schedules carry no price.');
        $this->assertSame(50, $session->effectiveCapacity());
    }

    public function test_a_room_without_times_is_rejected_rather_than_crashing(): void
    {
        $response = $this->actingAs($this->admin)
            ->post("/events/{$this->event->uuid}/schedule", [
                'title' => 'Timeless room',
                'session_date' => '2026-10-16',
            ]);

        $response->assertSessionHasErrors(['start_time', 'end_time']);

        $this->assertSame(0, EventSession::where('title', 'Timeless room')->count());
    }

    public function test_a_hall_cannot_be_double_booked_at_overlapping_times(): void
    {
        $module = $this->module('Overlap Strand', 'overlap-strand', ['access' => 'open']);
        $venue = Venue::orderBy('sort_order')->firstOrFail();

        $this->actingAs($this->admin)
            ->post("/events/{$this->event->uuid}/schedule", [
                'title' => 'Morning keynote',
                'module_id' => $module->id,
                'venue_id' => $venue->id,
                'session_date' => '2026-10-17',
                'start_time' => '10:00',
                'end_time' => '11:30',
            ])
            ->assertSessionHasNoErrors();

        $this->actingAs($this->admin)
            ->post("/events/{$this->event->uuid}/schedule", [
                'title' => 'Clashing workshop',
                'module_id' => $module->id,
                'venue_id' => $venue->id,
                'session_date' => '2026-10-17',
                'start_time' => '11:00',
                'end_time' => '12:00',
            ])
            ->assertSessionHas('flash');

        $this->assertSame(0, EventSession::where('title', 'Clashing workshop')->count());
    }

    public function test_capacity_cannot_be_lowered_below_seats_already_sold(): void
    {
        $module = $this->module('Sold Out Strand', 'sold-out-strand', ['access' => 'open']);

        $session = $this->makeSession($module, 'Popular talk', ['capacity' => 100]);

        $this->attachConfirmedTickets($session, 3);

        $this->actingAs($this->admin)
            ->put("/events/{$this->event->uuid}/schedule/{$session->id}", [
                'title' => 'Popular talk',
                'module_id' => $module->id,
                'session_date' => $session->session_date->toDateString(),
                'start_time' => '10:00',
                'end_time' => '11:00',
                'capacity' => 2,
            ])
            ->assertSessionHas('flash');

        $this->assertSame(100, $session->fresh()->capacity);

        // A cut that still clears the seats already sold is fine.
        $this->actingAs($this->admin)
            ->put("/events/{$this->event->uuid}/schedule/{$session->id}", [
                'title' => 'Popular talk',
                'module_id' => $module->id,
                'session_date' => $session->session_date->toDateString(),
                'start_time' => '10:00',
                'end_time' => '11:00',
                'capacity' => 20,
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame(20, $session->fresh()->capacity);
    }

    public function test_the_show_page_lists_rooms_in_venue_sort_order(): void
    {
        // Event::venues() pairs distinct() with orderBy('venues.sort_order'), and
        // MySQL 8 refuses any ORDER BY column missing from a DISTINCT select list
        // (error 3065). This page trims that select down to the fields it renders,
        // so dropping sort_order from it 500s the page in production while dev —
        // on MariaDB, which does not enforce the rule — stays green. Asserting the
        // column is present is what catches it, since the bad query runs happily
        // on the database the suite uses.
        $response = $this->actingAs($this->admin)
            ->get('/events/' . $this->event->uuid)
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Events/Show')
                ->has('programme.rooms')
            );

        $rooms = $response->viewData('page')['props']['programme']['rooms'];

        $this->assertNotEmpty($rooms, 'The seeded event should have rooms scheduled.');

        foreach ($rooms as $room) {
            $this->assertArrayHasKey('sort_order', $room, 'A room lost the column the venue query orders by.');
        }

        // One row per hall. distinct() is what collapses the per-session rows,
        // and it is the same clause that forces sort_order into the select, so
        // check the busiest hall is still listed exactly once.
        $busiest = EventSession::where('event_id', $this->event->id)
            ->selectRaw('venue_id, count(*) as n')
            ->groupBy('venue_id')
            ->orderByDesc('n')
            ->first();

        // Guard the premise: without a hall running more than one session the
        // assertion below would pass for the wrong reason.
        $this->assertGreaterThan(
            1,
            $busiest->n,
            'This test needs a hall running two or more sessions to be meaningful.'
        );

        $this->assertSame(
            1,
            count(array_filter($rooms, fn ($r) => $r['id'] === $busiest->venue_id)),
            'A hall used by more than one session should be listed once.'
        );

        $orders = array_column($rooms, 'sort_order');
        $ascending = $orders;
        sort($ascending);
        $this->assertSame($ascending, $orders, 'Rooms should arrive in venue sort order.');
    }

    public function test_the_room_list_shows_usage_and_survives_a_search(): void
    {
        $this->actingAs($this->admin)
            ->get('/rooms')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Rooms/Index')
                ->has('venues')
                ->has('canEdit')
            );

        $venue = Venue::orderBy('sort_order')->firstOrFail();

        $this->actingAs($this->admin)
            ->get('/rooms?search=' . $venue->name)
            ->assertOk()
            ->assertInertia(fn ($page) => $page->has('venues', 1));
    }

    public function test_the_room_list_reports_which_events_use_each_hall(): void
    {
        $venue = Venue::orderBy('sort_order')->firstOrFail();

        $this->assertGreaterThan(0, $venue->sessions()->count());

        $rows = collect(
            $this->actingAs($this->admin)
                ->get('/rooms')
                ->assertOk()
                ->viewData('page')['props']['venues']
        );

        $row = $rows->firstWhere('id', $venue->id);

        $this->assertNotNull($row);
        $this->assertNotEmpty($row['events']);
        $this->assertArrayHasKey('uuid', $row['events'][0]);
    }

    public function test_the_room_list_counts_bookable_rooms_apart_from_the_total(): void
    {
        $venue = Venue::orderBy('sort_order')->firstOrFail();

        // One strand with a closed door and two rooms in it: one inherits that
        // door, the other overrides it back open. Both event_sessions.access and
        // event_modules.access are in scope for the count, so it has to read the
        // right one on each side of the EXISTS.
        $module = $this->module('Closed Strand', 'closed-strand', ['access' => 'closed']);
        $inheriting = $this->makeSession($module, 'Inherits the door', ['venue_id' => $venue->id]);
        $reopened = $this->makeSession($module, 'Reopens itself', [
            'venue_id' => $venue->id,
            'access' => 'open',
        ]);

        $row = collect(
            $this->actingAs($this->admin)
                ->get('/rooms')
                ->assertOk()
                ->viewData('page')['props']['venues']
        )->firstWhere('id', $venue->id);

        // withCount() takes an "as" alias verbatim, so these only line up
        // because the alias carries the _count suffix the page reads.
        $this->assertSame($venue->sessions()->count(), $row['sessions_count']);
        $this->assertSame($venue->sessions()->bookable()->count(), $row['bookable_sessions_count']);
        $this->assertLessThan($row['sessions_count'], $row['bookable_sessions_count']);

        $this->assertSame(0, EventSession::whereKey($inheriting->id)->bookable()->count());
        $this->assertSame(1, EventSession::whereKey($reopened->id)->bookable()->count());
    }

    public function test_the_halls_an_event_runs_come_back_in_room_order(): void
    {
        // event_sessions carries a sort_order of its own, so the ordering column
        // has to be qualified or the query is ambiguous the moment the pivot
        // joins in. MySQL says so loudly; sqlite lets it slide.
        $used = $this->event->venues()->pluck('venues.name');

        $this->assertNotEmpty($used);
        $this->assertSame(
            Venue::orderBy('sort_order')->orderBy('name')->pluck('name')->intersect($used)->values()->all(),
            $used->values()->all()
        );
    }

    public function test_an_event_records_the_hall_picked_on_its_form(): void
    {
        $venue = Venue::orderBy('sort_order')->firstOrFail();

        $this->actingAs($this->admin)
            ->get('/events/' . $this->event->uuid . '/edit')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Events/Edit')
                ->has('venues')
            );

        $this->actingAs($this->admin)
            ->put('/events/' . $this->event->uuid, [
                'title' => $this->event->title,
                'event_type' => $this->event->event_type,
                'venue_id' => $venue->id,
                'venue_name' => $venue->name,
                'start_date' => $this->event->start_date->toDateString(),
                'end_date' => $this->event->end_date->toDateString(),
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertSame($venue->id, $this->event->fresh()->venue_id);
        $this->assertTrue($venue->is($this->event->fresh()->primaryVenue));
    }

    public function test_a_room_is_created_with_zones_parsed_from_lines(): void
    {
        $this->actingAs($this->admin)
            ->post('/rooms', [
                'name' => 'Test Annex Hall',
                'short_name' => 'TAH',
                'capacity' => '250',
                'seating_style' => 'Theatre',
                'zone_lines' => "A — Stage side\nB — Back of house\nOverflow seating",
            ])
            ->assertSessionHasNoErrors();

        $venue = Venue::where('name', 'Test Annex Hall')->firstOrFail();

        $this->assertSame(250, $venue->capacity);
        $this->assertSame('test-annex-hall', $venue->slug);
        $this->assertSame([
            ['code' => 'A', 'use' => 'Stage side'],
            ['code' => 'B', 'use' => 'Back of house'],
            ['code' => 'C', 'use' => 'Overflow seating'],
        ], $venue->zones);
    }

    public function test_clearing_the_zone_box_removes_the_zones(): void
    {
        $venue = Venue::create([
            'name' => 'Zoned Hall',
            'slug' => 'zoned-hall',
            'zones' => [['code' => 'A', 'use' => 'Stage side']],
        ]);

        $this->actingAs($this->admin)
            ->put("/rooms/{$venue->slug}", [
                'name' => 'Zoned Hall',
                'zone_lines' => '',
            ])
            ->assertSessionHasNoErrors();

        $this->assertNull($venue->fresh()->zones);
    }

    public function test_a_hall_cannot_have_its_capacity_cut_below_its_bookings(): void
    {
        $venue = Venue::orderBy('sort_order')->whereNotNull('capacity')->firstOrFail();
        $session = $venue->sessions()->bookable()->firstOrFail();

        $session->update(['capacity' => 10, 'access' => 'open']);
        $this->attachConfirmedTickets($session, 3);

        $this->actingAs($this->admin)
            ->put("/rooms/{$venue->slug}", [
                'name' => $venue->name,
                'capacity' => 2,
            ])
            ->assertSessionHas('flash');

        $this->assertGreaterThan(2, $venue->fresh()->capacity);
    }

    public function test_a_hall_running_rooms_cannot_be_deleted(): void
    {
        $venue = Venue::orderBy('sort_order')->firstOrFail();

        $this->assertGreaterThan(0, $venue->sessions()->count(), 'the seeder should have scheduled rooms in this hall');

        $this->actingAs($this->admin)
            ->delete("/rooms/{$venue->slug}")
            ->assertSessionHas('flash');

        $this->assertDatabaseHas('venues', ['slug' => $venue->slug]);
    }

    public function test_an_unused_hall_can_be_deleted(): void
    {
        $venue = Venue::create(['name' => 'Spare Hall', 'slug' => 'spare-hall']);

        $this->actingAs($this->admin)
            ->delete("/rooms/{$venue->slug}")
            ->assertRedirect();

        $this->assertDatabaseMissing('venues', ['slug' => 'spare-hall']);
    }

    public function test_rooms_can_be_reordered(): void
    {
        $venues = Venue::orderBy('sort_order')->get();
        $reversed = $venues->pluck('slug')->reverse()->values()->all();

        $this->actingAs($this->admin)
            ->put('/rooms/reorder', ['order' => $reversed])
            ->assertSessionHasNoErrors();

        $this->assertSame($reversed, Venue::orderBy('sort_order')->pluck('slug')->all());
    }

    public function test_a_user_without_event_permissions_cannot_reach_the_rooms(): void
    {
        $user = User::factory()->create();
        $user->forceFill(['role_id' => null])->save();

        $this->actingAs($user)->get('/rooms')->assertForbidden();
        $this->actingAs($user)->post('/rooms', ['name' => 'Sneaky Hall'])->assertForbidden();
    }

    private function module(string $name, string $slug, array $attributes = []): EventModule
    {
        return EventModule::create([
            'event_id' => $this->event->id,
            'name' => $name,
            'slug' => $slug,
            'category' => 'presentation',
            'access' => 'open',
            ...$attributes,
        ]);
    }

    private function makeSession(EventModule $module, string $title, array $attributes = []): EventSession
    {
        return EventSession::create([
            'event_id' => $this->event->id,
            'module_id' => $module->id,
            'title' => $title,
            'session_date' => '2026-10-16',
            'start_time' => '2026-10-16 10:00:00',
            'end_time' => '2026-10-16 11:00:00',
            'slot' => 'morning',
            ...$attributes,
        ]);
    }

    /**
     * Confirmed tickets against a session, so the capacity guard has something
     * real to refuse. The shape is deliberately minimal — the guard counts rows
     * by status, it does not read the rest of the row.
     */
    private function attachConfirmedTickets(EventSession $session, int $seats): void
    {
        for ($i = 1; $i <= $seats; $i++) {
            $session->tickets()->create([
                'event_id' => $session->event_id,
                'event_session_id' => $session->id,
                'customer_id' => null,
                'ticket_type' => 'general',
                'qr_code' => "PROG-{$session->id}-{$i}",
                'status' => 'confirmed',
                'price' => 0,
            ]);
        }
    }
}
