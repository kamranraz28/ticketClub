<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Event;
use App\Support\TshirtSize;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * T-shirt size capture at registration: sizes are always available and a
 * valid posted size is saved on the customer.
 */
class TshirtSizeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
        $this->seed(\Database\Seeders\NationalitySeeder::class);
    }

    private function makeEvent(array $overrides = []): Event
    {
        $event = Event::factory()->create(array_merge([
            'status' => 'published',
            'registration_deadline' => now()->addDays(5),
            'start_date' => now()->addDays(10),
            'end_date' => now()->addDays(11),
        ], $overrides));

        $cat = \App\Models\GuestCategory::create([
            'name' => 'General '.Str::random(6),
            'slug' => 'general-'.Str::lower(Str::random(6)),
            'is_active' => true,
        ]);
        $event->categoryPrices()->create(['guest_category_id' => $cat->id, 'price' => 100]);
        $event->default_category_id = $cat->id;

        return $event;
    }

    private function payload(Event $event, array $overrides = []): array
    {
        return array_merge([
            'name' => 'Mashrafe Rahman',
            'email' => 'guest@example.com',
            'phone' => '01712345678',
            'nationality' => 'BGD',
            'guest_category_id' => $event->default_category_id,
        ], $overrides);
    }

    public function test_registration_form_exposes_the_size_options(): void
    {
        $event = $this->makeEvent();

        $this->get(route('events.public.register', $event->uuid))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Public/Register')
                ->has('tshirtSizes', count(TshirtSize::options())));
    }

    public function test_a_chosen_size_is_saved_on_the_customer(): void
    {
        $event = $this->makeEvent();

        $this->post(route('events.public.register.store', $event->uuid), $this->payload($event, ['tshirt_size' => 'L']))
            ->assertRedirect();

        $this->assertSame('L', Customer::where('email', 'guest@example.com')->value('tshirt_size'));
    }

    public function test_an_unknown_size_is_rejected(): void
    {
        $event = $this->makeEvent();

        $this->post(route('events.public.register.store', $event->uuid), $this->payload($event, ['tshirt_size' => 'HUGE']))
            ->assertSessionHasErrors('tshirt_size');
    }

    public function test_size_is_optional(): void
    {
        $event = $this->makeEvent();

        $this->post(route('events.public.register.store', $event->uuid), $this->payload($event))
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertNull(Customer::where('email', 'guest@example.com')->value('tshirt_size'));
    }

    public function test_size_can_still_be_selected_after_the_old_deadline(): void
    {
        $event = $this->makeEvent([
            'registration_deadline' => '2027-06-01 23:59:59',
            'start_date' => '2027-07-01',
            'end_date' => '2027-07-02',
        ]);

        $this->post(route('events.public.register.store', $event->uuid), $this->payload($event, ['tshirt_size' => 'L']))
            ->assertRedirect();

        $this->assertSame('L', Customer::where('email', 'guest@example.com')->value('tshirt_size'));
    }

    public function test_a_previously_saved_size_is_preserved_when_left_blank(): void
    {
        $event = $this->makeEvent([
            'registration_deadline' => '2027-06-01 23:59:59',
            'start_date' => '2027-07-01',
            'end_date' => '2027-07-02',
        ]);

        Customer::create([
            'uuid' => (string) Str::uuid(),
            'first_name' => 'Return',
            'last_name' => 'Guest',
            'email' => 'guest@example.com',
            'phone' => '01712345678',
            'nationality' => 'BGD',
            'tshirt_size' => 'M',
        ]);

        $this->post(route('events.public.register.store', $event->uuid), $this->payload($event))
            ->assertRedirect();

        // Re-registering without a size must not wipe the old selection.
        $this->assertSame('M', Customer::where('email', 'guest@example.com')->value('tshirt_size'));
    }
}
