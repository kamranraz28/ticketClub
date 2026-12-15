<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class EventCreateTest extends TestCase
{
    use RefreshDatabase;

    public function test_creates_event_via_form_endpoint(): void
    {
        $this->seed();
        $user = User::where('email', 'superadmin@synergyinterface.com')->firstOrFail();

        $response = $this->actingAs($user)->post('/events', [
            'title' => 'Backend Test Event ' . Str::random(5),
            'description' => 'Test description',
            'event_type' => 'live',
            'venue_name' => 'Test Venue',
            'venue_address' => '123 Test St',
            'max_capacity' => '100',
            // Relative to now so the deadline cannot expire and break the test.
            'start_date' => now()->addWeek()->format('Y-m-d\TH:i'),
            'end_date' => now()->addWeek()->addHours(4)->format('Y-m-d\TH:i'),
            'registration_deadline' => now()->addDay()->format('Y-m-d\TH:i'),
            'status' => 'published',
        ]);

        $response->assertSessionHasNoErrors();
        $response->assertRedirect();

        $this->assertDatabaseHas('events', ['event_type' => 'live', 'max_capacity' => 100]);
    }

    public function test_updating_without_a_new_banner_keeps_the_existing_one(): void
    {
        $this->seed();
        $user = User::where('email', 'superadmin@synergyinterface.com')->firstOrFail();
        $event = \App\Models\Event::where('slug', 'ticketclub-tech-summit-2027')->firstOrFail();
        $event->update(['banner_image' => 'events/banners/kept.jpg']);

        // The edit form re-submits the stored path when the image is
        // untouched — that must neither fail validation nor wipe the column.
        $this->actingAs($user)->patch("/events/{$event->uuid}", [
            'title' => $event->title,
            'banner_image' => 'events/banners/kept.jpg',
        ])->assertSessionHasNoErrors();

        $this->assertSame('events/banners/kept.jpg', $event->fresh()->banner_image);

        // Same when the key is simply absent.
        $this->actingAs($user)->patch("/events/{$event->uuid}", [
            'title' => $event->title.' v2',
        ])->assertSessionHasNoErrors();

        $this->assertSame('events/banners/kept.jpg', $event->fresh()->banner_image);
    }
}
