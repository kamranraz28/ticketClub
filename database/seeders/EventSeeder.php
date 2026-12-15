<?php

namespace Database\Seeders;

use App\Models\Event;
use App\Models\EventSession;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * A single realistic event so a fresh install has something to look at.
 *
 * The platform's live programme is BCS ICT Fest 2026, installed by
 * BcsIctFest2026Seeder. This seeder only provides one plain event; it is
 * skipped automatically when the fest is already present.
 */
class EventSeeder extends Seeder
{
    public function run(): void
    {
        if (Event::where('slug', 'bcs-ict-fest-2026')->exists()) {
            return;
        }

        $superAdmin = User::query()->orderBy('id')->first();

        $event = Event::factory()->create([
            'title' => 'BCS ICT Fest 2026 — Hall of Fame Opening Ceremony',
            'slug' => 'bcs-ict-fest-2026-hall-of-fame-opening',
            'event_type' => 'live',
            'venue_name' => 'Hall of Fame, Bangladesh-China Friendship Conference Center (BCFCC)',
            'venue_address' => 'Agargaon, Sher-e-Bangla Nagar, Dhaka-1207, Bangladesh',
            'max_capacity' => 2100,
            'start_date' => '2026-10-01 09:00:00',
            'end_date' => '2026-10-01 11:00:00',
            'registration_deadline' => '2026-09-24 23:59:00',
            'status' => 'published',
            'description' => 'Inauguration, distinguished-guest addresses and sponsor recognition to open BCS ICT Fest 2026.',
            'created_by' => $superAdmin?->id,
        ]);

        EventSession::factory()->create([
            'event_id' => $event->id,
            'title' => 'Opening Ceremony, Inauguration & Sponsor Recognition',
            'start_time' => '2026-10-01 09:00:00',
            'end_time' => '2026-10-01 11:00:00',
            'location' => 'Hall of Fame',
            'hall' => 'Hall of Fame',
            'hall_capacity' => 2100,
            'session_date' => '2026-10-01',
            'slot' => 'morning',
            'access' => 'open',
        ]);
    }
}
