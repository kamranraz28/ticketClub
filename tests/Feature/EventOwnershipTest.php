<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\GuestCategory;
use App\Models\Role;
use App\Models\Ticket;
use App\Models\User;
use App\Models\Voucher;
use Database\Seeders\NationalitySeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class EventOwnershipTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
        $this->seed(NationalitySeeder::class);
    }

    private function userWithRole(string $role): User
    {
        return User::factory()->create([
            'role_id' => Role::where('name', $role)->value('id'),
            'email_verified_at' => now(),
            'is_active' => true,
        ]);
    }

    private function event(string $title, ?User $owner = null): Event
    {
        return Event::factory()->create([
            'title' => $title,
            'status' => 'published',
            'start_date' => now()->addDays(10),
            'end_date' => now()->addDays(11),
            'registration_deadline' => now()->addDays(5),
            'max_capacity' => 500,
            'created_by' => $owner?->id,
        ]);
    }

    private function category(Event $event): GuestCategory
    {
        $cat = GuestCategory::create([
            'name' => 'Pass '.Str::random(5),
            'slug' => 'pass-'.Str::lower(Str::random(6)),
            'is_active' => true,
        ]);
        $event->categoryPrices()->create([
            'guest_category_id' => $cat->id,
            'price' => 500,
            'capacity' => 100,
        ]);

        return $cat;
    }

    private function eventPayload(string $title): array
    {
        return [
            'title' => $title,
            'description' => 'Test event',
            'event_type' => 'live',
            'venue_name' => 'Test Venue',
            'venue_address' => 'Test Address',
            'max_capacity' => 100,
            'start_date' => now()->addDays(10)->format('Y-m-d\TH:i'),
            'end_date' => now()->addDays(11)->format('Y-m-d\TH:i'),
            'registration_deadline' => now()->addDays(5)->format('Y-m-d\TH:i'),
            'status' => 'draft',
        ];
    }

    public function test_only_event_owner_and_super_admin_can_create_events(): void
    {
        $organizer = $this->userWithRole('admin');
        $assignedManager = $this->userWithRole('admin');
        $scanner = $this->userWithRole('checkin-staff');
        $superAdmin = $this->userWithRole('super-admin');

        $otherEvent = $this->event('Existing Event', $superAdmin);
        $assignedManager->assignedEvents()->sync([$otherEvent->id]);

        $this->actingAs($organizer)
            ->post('/events', $this->eventPayload('Organizer Event'))
            ->assertRedirect();
        $this->assertDatabaseHas('events', [
            'title' => 'Organizer Event',
            'created_by' => $organizer->id,
        ]);

        $this->actingAs($assignedManager)
            ->post('/events', $this->eventPayload('Assigned Manager Event'))
            ->assertForbidden();
        $this->assertDatabaseMissing('events', ['title' => 'Assigned Manager Event']);

        $this->actingAs($scanner)
            ->post('/events', $this->eventPayload('Scanner Event'))
            ->assertForbidden();

        $this->actingAs($superAdmin)
            ->post('/events', $this->eventPayload('Super Admin Event'))
            ->assertRedirect();
        $this->assertDatabaseHas('events', ['title' => 'Super Admin Event']);
    }

    public function test_event_owner_sees_only_owned_and_assigned_events(): void
    {
        $owner = $this->userWithRole('admin');
        $otherOwner = $this->userWithRole('admin');

        $owned = $this->event('Owned Event', $owner);
        $assigned = $this->event('Assigned Event', $otherOwner);
        $unrelated = $this->event('Unrelated Event', $otherOwner);
        $owner->assignedEvents()->sync([$assigned->id]);

        $this->actingAs($owner)
            ->get('/events')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Events/Index')
                ->where('stats.total', 2)
                ->has('events.data', 2)
            );

        $this->actingAs($owner)->get("/events/{$owned->uuid}")->assertOk();
        $this->actingAs($owner)->get("/events/{$assigned->uuid}")->assertOk();
        $this->actingAs($owner)->get("/events/{$unrelated->uuid}")->assertForbidden();
        $this->actingAs($owner)->get("/events/{$unrelated->uuid}/edit")->assertForbidden();
        $this->actingAs($owner)->patch("/events/{$unrelated->uuid}", ['title' => 'Hacked'])->assertForbidden();
    }

    public function test_event_owner_only_sees_tickets_registrations_vouchers_customers_and_reports_for_his_events(): void
    {
        $owner = $this->userWithRole('admin');
        $otherOwner = $this->userWithRole('admin');

        $eventA = $this->event('Event A', $owner);
        $eventB = $this->event('Event B', $otherOwner);
        $owner->assignedEvents()->sync([$eventB->id]);
        $eventC = $this->event('Event C', $otherOwner);

        $catA = $this->category($eventA);
        $catC = $this->category($eventC);

        $ticketA = Ticket::factory()->confirmed()->create(['event_id' => $eventA->id, 'price' => 500]);
        $ticketB = Ticket::factory()->confirmed()->create(['event_id' => $eventB->id, 'price' => 700]);
        $ticketC = Ticket::factory()->confirmed()->create(['event_id' => $eventC->id, 'price' => 900]);

        $voucherA = Voucher::create(['event_id' => $eventA->id, 'code' => 'VA', 'discount_percent' => 10, 'max_uses' => 5, 'is_active' => true]);
        $voucherC = Voucher::create(['event_id' => $eventC->id, 'code' => 'VC', 'discount_percent' => 10, 'max_uses' => 5, 'is_active' => true]);

        $this->actingAs($owner)
            ->get('/tickets')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('tickets.data', 2)
                ->where('stats.total', 2)
            );

        $this->actingAs($owner)->get("/tickets/{$ticketC->uuid}")->assertForbidden();
        $this->actingAs($owner)->get("/tickets/{$ticketA->uuid}")->assertOk();

        $this->actingAs($owner)
            ->get('/registrations')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->has('registrations.data', 2));

        $this->actingAs($owner)->get("/registrations/{$ticketC->uuid}")->assertForbidden();
        $this->actingAs($owner)->get("/registrations/{$ticketA->uuid}")->assertOk();

        $this->actingAs($owner)
            ->get('/vouchers')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->has('vouchers.data', 1));
        $this->actingAs($owner)->get("/vouchers/{$voucherC->uuid}/edit")->assertForbidden();
        $this->actingAs($owner)->get("/vouchers/{$voucherA->uuid}/edit")->assertOk();
        $this->actingAs($owner)->post('/vouchers', [
            'event_id' => $eventC->id,
            'code' => 'HACK',
            'discount_percent' => 10,
            'max_uses' => 1,
            'is_active' => true,
        ])->assertForbidden();

        $this->actingAs($owner)
            ->get('/customers')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('customers.data', 2)
                ->where('stats.total', 2)
            );
        $this->actingAs($owner)->get("/customers/{$ticketC->customer->uuid}")->assertForbidden();

        $this->actingAs($owner)
            ->get('/reports/registration')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('report.summary.total_tickets', 2)
                ->where('report.summary.total_revenue', 1200)
            );

        $this->actingAs($owner)
            ->get('/dashboard')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('stats.totalPaid.count', 2)
                ->where('stats.totalPaid.value', 1200)
            );
    }

    public function test_super_admin_creates_user_with_or_without_event_assignment(): void
    {
        $superAdmin = $this->userWithRole('super-admin');
        $existingEvent = $this->event('Existing Event', $superAdmin);
        $anotherEvent = $this->event('Another Event', $superAdmin);
        $adminRole = Role::where('name', 'admin')->firstOrFail();

        // Assigned manager: can manage the assigned event, cannot create events.
        $this->actingAs($superAdmin)->post('/admin/users', [
            'name' => 'Assigned Manager',
            'email' => 'manager@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role_id' => $adminRole->id,
            'is_active' => true,
            'event_ids' => [$existingEvent->id],
        ])->assertRedirect(route('admin.users.index'));

        $manager = User::where('email', 'manager@example.com')->firstOrFail();
        $this->assertSame([$existingEvent->id], $manager->assignedEvents()->pluck('events.id')->map(fn ($id) => (int) $id)->all());

        $this->actingAs($manager)->get("/events/{$existingEvent->uuid}")->assertOk();
        $this->actingAs($manager)->get("/events/{$anotherEvent->uuid}")->assertForbidden();
        $this->actingAs($manager)
            ->post('/events', $this->eventPayload('Manager Created Event'))
            ->assertForbidden();

        // Unassigned organizer: starts with no events, creates and owns their own event.
        $this->actingAs($superAdmin)->post('/admin/users', [
            'name' => 'New Organizer',
            'email' => 'organizer@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role_id' => $adminRole->id,
            'is_active' => true,
            'event_ids' => [],
        ])->assertRedirect(route('admin.users.index'));

        $organizer = User::where('email', 'organizer@example.com')->firstOrFail();
        $this->assertTrue($organizer->assignedEvents()->doesntExist());

        $this->actingAs($organizer)
            ->get('/events')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('events.data', [])
                ->where('canCreate', true)
            );

        $this->actingAs($organizer)
            ->post('/events', $this->eventPayload('Own Event'))
            ->assertRedirect();

        $created = Event::where('title', 'Own Event')->firstOrFail();
        $this->assertSame($organizer->id, (int) $created->created_by);

        $this->actingAs($organizer)
            ->get('/events')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('events.data', 1)
                ->where('events.data.0.uuid', $created->uuid)
            );

        // Editing a user without a new password must keep the existing hash.
        $originalHash = $manager->password;
        $this->actingAs($superAdmin)
            ->get(route('admin.users.edit', $manager->uuid))
            ->assertOk();
        $this->actingAs($superAdmin)
            ->put(route('admin.users.update', $manager->uuid), [
                'name' => $manager->name,
                'email' => $manager->email,
                'phone' => $manager->phone,
                'password' => '',
                'password_confirmation' => '',
                'role_id' => $adminRole->id,
                'is_active' => true,
                'event_ids' => [$anotherEvent->id],
            ])
            ->assertRedirect(route('admin.users.index'));

        $manager->refresh();
        $this->assertSame($originalHash, $manager->password);
        $this->assertSame([$anotherEvent->id], $manager->assignedEvents()->pluck('events.id')->map(fn ($id) => (int) $id)->all());
    }

    public function test_scanner_cannot_access_management_pages(): void
    {
        $scanner = $this->userWithRole('checkin-staff');
        $event = $this->event('Event', $this->userWithRole('super-admin'));
        $scanner->assignedEvents()->sync([$event->id]);

        $this->actingAs($scanner)->get('/events')->assertForbidden();
        $this->actingAs($scanner)->get("/events/{$event->uuid}")->assertForbidden();
        $this->actingAs($scanner)->get('/admin/users')->assertForbidden();
    }
}
