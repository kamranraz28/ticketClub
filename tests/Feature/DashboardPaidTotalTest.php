<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\GuestCategory;
use App\Models\Role;
use App\Models\Ticket;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class DashboardPaidTotalTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_dashboard_totals_only_confirmed_and_redeemed_payments(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $admin = User::factory()->create([
            'role_id' => Role::where('name', 'super-admin')->value('id'),
            'email_verified_at' => now(),
            'is_active' => true,
        ]);

        $event = Event::factory()->published()->create(['created_by' => $admin->id]);

        Ticket::factory()->confirmed()->create(['event_id' => $event->id, 'price' => 500]);
        Ticket::factory()->redeemed()->create(['event_id' => $event->id, 'price' => 2500]);
        Ticket::factory()->create(['event_id' => $event->id, 'price' => 1000, 'status' => 'reserved']);
        Ticket::factory()->create(['event_id' => $event->id, 'price' => 10000, 'status' => 'cancelled']);

        $this->actingAs($admin)
            ->get('/dashboard')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Dashboard')
                ->where('stats.totalPaid.count', 2)
                ->where('stats.totalPaid.value', fn ($value) => (float) $value === 3000.0)
            );
    }

    public function test_the_dashboard_breaks_seats_down_by_category(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $admin = User::factory()->create([
            'role_id' => Role::where('name', 'super-admin')->value('id'),
            'email_verified_at' => now(),
            'is_active' => true,
        ]);

        $event = Event::factory()->published()->create(['created_by' => $admin->id]);

        $student = GuestCategory::create([
            'name' => 'Student',
            'slug' => 'student',
            'is_active' => true,
            'sort_order' => 0,
        ]);
        $professional = GuestCategory::create([
            'name' => 'Professional',
            'slug' => 'professional',
            'is_active' => true,
            'sort_order' => 1,
        ]);

        $event->categoryPrices()->create([
            'guest_category_id' => $student->id,
            'price' => 500,
            'capacity' => 10,
        ]);
        $event->categoryPrices()->create([
            'guest_category_id' => $professional->id,
            'price' => 2500,
            'capacity' => 5,
        ]);

        Ticket::factory()->confirmed()->create([
            'event_id' => $event->id,
            'guest_category_id' => $student->id,
            'price' => 500,
        ]);
        Ticket::factory()->create([
            'event_id' => $event->id,
            'guest_category_id' => $student->id,
            'price' => 500,
            'status' => 'reserved',
            'reserved_until' => now()->addHour(),
        ]);
        Ticket::factory()->confirmed()->create([
            'event_id' => $event->id,
            'guest_category_id' => $professional->id,
            'price' => 2500,
        ]);

        $this->actingAs($admin)
            ->get('/dashboard')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Dashboard')
                ->where('categorySeats.event.uuid', $event->uuid)
                ->where('categorySeats.rows.0.slug', 'student')
                ->where('categorySeats.rows.0.total', 10)
                ->where('categorySeats.rows.0.booked', 2)
                ->where('categorySeats.rows.0.available', 8)
                ->where('categorySeats.rows.0.is_full', false)
                ->where('categorySeats.rows.1.slug', 'professional')
                ->where('categorySeats.rows.1.total', 5)
                ->where('categorySeats.rows.1.booked', 1)
                ->where('categorySeats.rows.1.available', 4)
            );
    }
}
