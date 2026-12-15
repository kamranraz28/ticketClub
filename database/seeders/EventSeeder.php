<?php

namespace Database\Seeders;

use App\Models\Event;
use App\Models\EventGuestCategory;
use App\Models\GuestCategory;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Seed a couple of generic multi-event examples so a fresh install has
 * something to browse, register for and scan.
 */
class EventSeeder extends Seeder
{
    public function run(): void
    {
        $owner = User::query()->orderBy('id')->first();

        $events = [
            [
                'title' => 'TicketClub Tech Summit 2027',
                'slug' => 'ticketclub-tech-summit-2027',
                'description' => 'A two-day conference bringing together product builders, engineers and designers for talks, workshops and networking.',
                'event_type' => 'live',
                'venue_name' => 'Dhaka Convention Centre',
                'venue_address' => 'Agargaon, Dhaka, Bangladesh',
                'max_capacity' => 1200,
                'start_date' => '2027-02-19 09:00:00',
                'end_date' => '2027-02-20 18:00:00',
                'registration_deadline' => '2027-02-18 23:59:00',
                'status' => 'published',
                'prices' => [
                    'student' => [1200, 400, ['gift_pack' => true, 'tshirt' => false, 'meals' => true, 'vip_dinner' => false]],
                    'professional' => [3000, 600, ['gift_pack' => true, 'tshirt' => true, 'meals' => true, 'vip_dinner' => false]],
                    'vip' => [7500, 100, ['gift_pack' => true, 'tshirt' => true, 'meals' => true, 'vip_dinner' => true]],
                ],
            ],
            [
                'title' => 'Startup Showcase Night 2027',
                'slug' => 'startup-showcase-night-2027',
                'description' => 'An evening exhibition and pitch night for early-stage startups, investors and the local tech community.',
                'event_type' => 'live',
                'venue_name' => 'Radisson Blu Water Garden',
                'venue_address' => 'Gulshan 2, Dhaka, Bangladesh',
                'max_capacity' => 500,
                'start_date' => '2027-03-12 17:00:00',
                'end_date' => '2027-03-12 22:00:00',
                'registration_deadline' => '2027-03-11 23:59:00',
                'status' => 'published',
                'prices' => [
                    'student' => [500, 150, ['gift_pack' => false, 'tshirt' => false, 'meals' => true, 'vip_dinner' => false]],
                    'professional' => [1500, 250, ['gift_pack' => true, 'tshirt' => false, 'meals' => true, 'vip_dinner' => false]],
                    'vip' => [4000, 60, ['gift_pack' => true, 'tshirt' => true, 'meals' => true, 'vip_dinner' => true]],
                ],
            ],
        ];

        foreach ($events as $data) {
            $prices = $data['prices'];
            unset($data['prices']);

            $event = Event::firstOrCreate(
                ['slug' => $data['slug']],
                [...$data, 'created_by' => $owner?->id]
            );

            foreach ($prices as $slug => [$price, $capacity, $benefits]) {
                $category = GuestCategory::where('slug', $slug)->first();

                if (! $category) {
                    continue;
                }

                EventGuestCategory::updateOrCreate(
                    ['event_id' => $event->id, 'guest_category_id' => $category->id],
                    ['price' => $price, 'capacity' => $capacity, 'benefits' => $benefits]
                );
            }
        }
    }
}
