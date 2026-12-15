<?php

/**
 * BCS ICT Fest 2026 — BCFCC, Dhaka.
 *
 * Source data:
 *  - Hall capacities: BCFCC venue guide (bcfccbd.com).
 *  - Programme: the fest's published venue & module allocation.
 *
 * Capacities are the published seated figures. Rooms listed as operational
 * rather than programme (dining, control, VIP holding) carry access = 'closed'
 * so they appear on the venue and schedule maps but are never sold.
 *
 * Each session is a bookable slot with its own price and seat limit, which is
 * how parallel rooms work: an attendee registers for the room they want and
 * the room's own capacity gates admission.
 */

return [

    /* ------------------------------------------------------------------ *
     | Event                                                                *
     * ------------------------------------------------------------------ */
    'event' => [
        'title' => 'BCS ICT Fest 2026',
        'slug' => 'bcs-ict-fest-2026',
        'event_type' => 'live',
        'venue_name' => 'Bangladesh-China Friendship Conference Center (BCFCC)',
        'venue_address' => 'Agargaon, Sher-e-Bangla Nagar, Dhaka-1207, Bangladesh',
        'venue_lat' => 23.7937000,
        'venue_lng' => 90.4066000,
        'max_capacity' => 3000,
        'start_date' => '2026-11-06 09:00:00',
        'end_date' => '2026-11-07 22:00:00',
        // Online registration closes the night before the doors open.
        'registration_deadline' => '2026-11-05 23:59:00',
        'status' => 'published',
        // Source artwork in public/. The seeder re-encodes it onto the public
        // disk and sets banner_image; this key is not a mass-assignable column.
        'banner_source' => 'fest.png',
        'description' => 'Bangladesh Computer Society\'s national ICT showcase returns to BCFCC, Dhaka for two packed days of ceremonies, plenaries, technical tracks, presentations, panels, workshops, exhibitions, contests and the BCS ICT Excellence Awards 2026.',
        'metadata' => [
            'organiser' => 'Bangladesh Computer Society',
            'days' => ['2026-11-06', '2026-11-07'],
            'slots' => ['morning', 'afternoon', 'evening'],
        ],
    ],

    /* ------------------------------------------------------------------ *
     | Pre-event online activity (not held at BCFCC)                       *
     * ------------------------------------------------------------------ */
    'pre_event' => [
        [
            'module' => '10',
            'title' => 'BCS CTF Contest — Online 48-Hour Cyber Competition',
            'start_time' => '2026-10-22 00:00:00',
            'end_time' => '2026-10-24 00:00:00',
            'hall' => 'Online',
            'slot' => 'allday',
            'price' => 0,
            'access' => 'open',
            'description' => 'Professional and student teams compete online for 48 continuous hours. Registration opens after 15 October 2026; verification required.',
        ],
        [
            'module' => '11',
            'title' => 'National ICT Olympiad — Divisional Rounds',
            'start_time' => '2026-10-26 09:00:00',
            'end_time' => '2026-10-27 17:00:00',
            'hall' => 'Academic Partner Universities',
            'slot' => 'allday',
            'price' => 0,
            'access' => 'limited',
            'description' => 'School and college categories, written/OMR MCQ after preliminary screening. Up to 100 selected participants per division; national Top 50 advance to the BCFCC final on 7 November 2026.',
        ],
    ],

    /* ------------------------------------------------------------------ *
     | Venues — BCFCC halls, published seating capacity                     *
     * ------------------------------------------------------------------ */
    'venues' => [
        [
            'name' => 'Hall of Fame',
            'slug' => 'hall-of-fame',
            'short_name' => 'Hall of Fame',
            'capacity' => 2100,
            'seating_style' => 'Theatre / conference',
            'primary_allocation' => 'Main Ceremony and National Conference Hall',
            'operational_use' => 'Opening ceremony, government and industry plenaries, panel discussion, presentation, excellence awards, culture performance and closing ceremony.',
            'sort_order' => 1,
        ],
        [
            'name' => 'Milky Way',
            'slug' => 'milky-way',
            'short_name' => 'Milky Way',
            'capacity' => null,
            'seating_style' => 'Large exhibition floor',
            'primary_allocation' => 'Pavilions',
            'operational_use' => 'High visitor interaction, brand recall, enterprise meetings, market feedback and commercial lead generation.',
            'zones' => [
                ['code' => 'A', 'use' => 'Main Entrance — sponsor welcome, information and visitor orientation'],
                ['code' => 'B', 'use' => 'Premium Pavilion Row — Title, Powered By and Platinum sponsor pavilions'],
                ['code' => 'C', 'use' => 'Pavilion Row — standard and mini pavilions'],
                ['code' => 'D', 'use' => 'Expo Zone — 50+ technology stalls'],
                ['code' => 'E', 'use' => 'Startup Zone — selected 50 Startup Stalls'],
                ['code' => 'F', 'use' => 'Innovation Zone — project showcasing and live demonstrations'],
                ['code' => 'G', 'use' => 'Creative Zone — Poster Design Competition exhibition'],
                ['code' => 'H', 'use' => 'Career Zone — CV collection, internship, recruitment, fellowship and BCS membership'],
                ['code' => 'I', 'use' => 'Competition and Recognition Zone — BCS CTF display, Olympiad information, winners'],
                ['code' => 'J', 'use' => 'Networking Area — managed seating, sponsor meetings and visitor rest'],
            ],
            'sort_order' => 2,
        ],
        [
            'name' => 'Celebrity Hall',
            'slug' => 'celebrity-hall',
            'short_name' => 'Celebrity Hall',
            'capacity' => 1200,
            'seating_style' => 'Banquet / dining',
            'primary_allocation' => 'Official Food and Dining Hall',
            'operational_use' => 'Rotational lunch service, refreshments, sponsor dining and a partitioned VIP dining section for all three days. No general meal distribution inside Hall of Fame, session rooms or Milky Way.',
            'sort_order' => 3,
        ],
        [
            'name' => 'Carnival Hall',
            'slug' => 'carnival-hall',
            'short_name' => 'Carnival Hall',
            'capacity' => 550,
            'seating_style' => 'Theatre',
            'primary_allocation' => 'Startup Stall, Project Showcasing',
            'operational_use' => 'Product validation, customer discovery, media visibility, corporate connections and potential partnership. Improved ICT literacy, talent identification.',
            'sort_order' => 4,
        ],
        [
            'name' => 'Harmony Hall',
            'slug' => 'harmony-hall',
            'short_name' => 'Harmony Hall',
            'capacity' => 550,
            'seating_style' => 'Theatre',
            'primary_allocation' => 'Expo Stalls',
            'operational_use' => 'Qualified enquiries, market testing, partner engagement and stronger visibility among event visitors.',
            'sort_order' => 5,
        ],
        [
            'name' => 'Media Bazaar',
            'slug' => 'media-bazaar',
            'short_name' => 'Media Bazaar',
            'capacity' => 250,
            'seating_style' => 'Theatre / classroom',
            'primary_allocation' => 'Technical Conference Hall',
            'operational_use' => 'Technical sessions on cybersecurity, cloud, software, data, infrastructure, governance and related specialist topics.',
            'sort_order' => 6,
        ],
        [
            'name' => 'Windy Town',
            'slug' => 'windy-town',
            'short_name' => 'Windy Town',
            'capacity' => 250,
            'seating_style' => 'Theatre',
            'primary_allocation' => 'Presentation and Panel Hall',
            'operational_use' => 'Reviewed presentations, policy and business sessions, youth sessions and public panel discussions.',
            'sort_order' => 7,
        ],
        [
            'name' => 'Green View',
            'slug' => 'green-view',
            'short_name' => 'Green View',
            'capacity' => 100,
            'seating_style' => 'Boardroom / roundtable',
            'primary_allocation' => 'Industry Insight and Workshop Hall A',
            'operational_use' => 'Company-led workshops, invited Industry Insight Hours and approved closed sessions.',
            'sort_order' => 8,
        ],
        [
            'name' => 'Executive Lounge',
            'slug' => 'executive-lounge',
            'short_name' => 'Executive Lounge',
            'capacity' => 120,
            'seating_style' => 'Lounge / protocol',
            'primary_allocation' => 'VIP, Speaker and Sponsor Lounge',
            'operational_use' => 'Distinguished guests, speakers, senior sponsors, bilateral meetings and protocol holding.',
            'sort_order' => 9,
        ],
        [
            'name' => 'Legendary Hall',
            'slug' => 'legendary-hall',
            'short_name' => 'Legendary Hall',
            'capacity' => 50,
            'seating_style' => 'Boardroom',
            'primary_allocation' => 'Event Control and Secretariat',
            'operational_use' => 'Event Director\'s office, Command Centre, documentation, emergency coordination and confidential meetings.',
            'sort_order' => 10,
        ],
        [
            'name' => 'Foyers / Pre-function Areas',
            'slug' => 'foyers-pre-function',
            'short_name' => 'Foyers',
            'capacity' => null,
            'seating_style' => 'Circulation / standing',
            'primary_allocation' => 'Registration and Information',
            'operational_use' => 'Accreditation, ticket verification, help desk, media check-in and directional information.',
            'sort_order' => 11,
        ],
    ],

    /* ------------------------------------------------------------------ *
     | The 15 modules                                                      *
     * ------------------------------------------------------------------ */
    'modules' => [
        [
            'code' => '01',
            'slug' => 'opening-ceremony-government-collaboration',
            'name' => 'Opening Ceremony & Government Collaboration',
            'category' => 'ceremony',
            'access' => 'open',
            'summary' => 'Inauguration, distinguished-guest addresses and sponsor recognition in Hall of Fame.',
            'sort_order' => 1,
        ],
        [
            'code' => '02',
            'slug' => 'presentations',
            'name' => 'Presentations',
            'category' => 'presentation',
            'access' => 'open',
            'summary' => 'Reviewed presentations on digital transformation, public service, ICT policy, FinTech and social impact.',
            'sort_order' => 2,
        ],
        [
            'code' => '03',
            'slug' => 'technical-sessions',
            'name' => 'Technical Sessions (Limited Seats)',
            'category' => 'technical',
            'access' => 'limited',
            'summary' => 'Specialist tracks on cybersecurity, cloud, software, data, infrastructure and governance.',
            'sort_order' => 3,
        ],
        [
            'code' => '04',
            'slug' => 'panel-discussions',
            'name' => 'Panel Discussions',
            'category' => 'panel',
            'access' => 'open',
            'summary' => 'National and industry panels on ICT export, employment, entrepreneurship and inclusive technology.',
            'sort_order' => 4,
        ],
        [
            'code' => '05',
            'slug' => 'industry-insight-hour',
            'name' => 'Industry Insight Hour (Sponsored Sessions)',
            'category' => 'panel',
            'access' => 'limited',
            'summary' => 'Invited Industry Insight Hours and selected closed-door sessions.',
            'sort_order' => 5,
        ],
        [
            'code' => '06',
            'slug' => 'workshops',
            'name' => 'Workshops (Limited Registration and Invited only)',
            'category' => 'workshop',
            'access' => 'limited',
            'summary' => 'Company-led workshops, practical training, demonstrations and approved closed sessions.',
            'sort_order' => 6,
        ],
        [
            'code' => '07',
            'slug' => 'pavilion-mini-pavilion',
            'name' => 'Pavilion & Mini Pavilion',
            'category' => 'expo',
            'access' => 'open',
            'summary' => 'Scaled pavilion spaces across the Milky Way expo floor for brand and product engagement.',
            'sort_order' => 7,
        ],
        [
            'code' => '08',
            'slug' => 'expo-stalls',
            'name' => 'Expo Stalls',
            'category' => 'expo',
            'access' => 'open',
            'summary' => 'Qualified enquiries, market testing, partner engagement and strong visibility among visitors.',
            'sort_order' => 8,
        ],
        [
            'code' => '09',
            'slug' => 'startup-stalls',
            'name' => '50 Startup Stalls',
            'category' => 'expo',
            'access' => 'open',
            'summary' => 'Selected startups showcase products for validation, customer discovery and partnership.',
            'sort_order' => 9,
        ],
        [
            'code' => '10',
            'slug' => 'bcs-ctf-contest',
            'name' => 'BCS CTF Contest',
            'category' => 'contest',
            'access' => 'open',
            'summary' => 'Professional and student teams in a 48-hour online cyber competition, 25–27 September 2026.',
            'sort_order' => 10,
        ],
        [
            'code' => '11',
            'slug' => 'ict-olympiad',
            'name' => 'National ICT Olympiad',
            'category' => 'contest',
            'access' => 'limited',
            'summary' => 'Divisional rounds at partner universities, then the national Top 50 final at BCFCC.',
            'sort_order' => 11,
        ],
        [
            'code' => '12',
            'slug' => 'project-showcasing',
            'name' => 'Project Showcasing',
            'category' => 'expo',
            'access' => 'open',
            'summary' => 'Student and professional projects on show with judging and industry feedback.',
            'sort_order' => 12,
        ],
        [
            'code' => '13',
            'slug' => 'poster-design-competition',
            'name' => 'Poster Design Competition',
            'category' => 'contest',
            'access' => 'open',
            'summary' => 'Creative Zone exhibition of the year\'s best ICT poster designs.',
            'sort_order' => 13,
        ],
        [
            'code' => '14',
            'slug' => 'bcs-ict-excellence-awards-2026',
            'name' => '75+ BCS ICT Excellence Awards 2026',
            'category' => 'award',
            'access' => 'open',
            'summary' => 'The fest\'s flagship recognition programme for excellence across Bangladeshi ICT.',
            'sort_order' => 14,
        ],
        [
            'code' => '15',
            'slug' => 'career-networking-fellowship',
            'name' => 'Career, Networking & Fellowship',
            'category' => 'networking',
            'access' => 'open',
            'summary' => 'CV collection, internship and recruitment desks, fellowships and BCS membership.',
            'sort_order' => 15,
        ],
    ],

    /* ------------------------------------------------------------------ *
     | Three-day hall-wise programme                                        *
     |                                                                     |
     | access: open      = general registration                            |
     |         limited   = seat-limited, register early                     |
     |         invite_only = invitation / accreditation only, not sold      |
     |         closed    = operational room, shown on map but not bookable   |
     * ------------------------------------------------------------------ */
    'sessions' => [

        /* ---------------------------- Day 1 - 05 November --------------- */
        ['day' => 1, 'date' => '2026-11-05', 'hall' => 'Hall of Fame', 'slot' => 'morning', 'module' => '01', 'title' => 'Opening Ceremony, Inauguration & Sponsor Recognition', 'start' => '09:00', 'end' => '11:00', 'price' => 0, 'access' => 'open'],
        ['day' => 1, 'date' => '2026-11-05', 'hall' => 'Hall of Fame', 'slot' => 'afternoon', 'module' => '01', 'title' => 'Government–Industry–Academia Plenary & National ICT Policy Panel', 'start' => '11:30', 'end' => '13:30', 'price' => 500, 'access' => 'open'],
        ['day' => 1, 'date' => '2026-11-05', 'hall' => 'Hall of Fame', 'slot' => 'evening', 'module' => '01', 'title' => 'Official Networking Session & Day-One Closing', 'start' => '16:00', 'end' => '18:00', 'price' => 500, 'access' => 'open'],

        ['day' => 1, 'date' => '2026-11-05', 'hall' => 'Milky Way', 'slot' => 'morning', 'module' => '07', 'title' => 'Expo Inauguration & Guided VIP Tour', 'start' => '09:00', 'end' => '12:00', 'price' => 0, 'access' => 'open'],
        ['day' => 1, 'date' => '2026-11-05', 'hall' => 'Milky Way', 'slot' => 'afternoon', 'module' => '08', 'title' => 'Pavilions, Stalls, Startup Showcases, Projects & Posters', 'start' => '12:00', 'end' => '17:00', 'price' => 0, 'access' => 'open'],
        ['day' => 1, 'date' => '2026-11-05', 'hall' => 'Milky Way', 'slot' => 'evening', 'module' => '15', 'title' => 'Expo Networking & Sponsor Activations', 'start' => '17:00', 'end' => '18:00', 'price' => 0, 'access' => 'open'],

        ['day' => 1, 'date' => '2026-11-05', 'hall' => 'Celebrity Hall', 'slot' => 'morning', 'module' => null, 'title' => 'VIP Refreshments after Inauguration', 'start' => '11:00', 'end' => '12:00', 'price' => 0, 'access' => 'closed'],
        ['day' => 1, 'date' => '2026-11-05', 'hall' => 'Celebrity Hall', 'slot' => 'afternoon', 'module' => null, 'title' => 'Rotational Lunch Service (Scheduled Batches)', 'start' => '12:00', 'end' => '14:00', 'price' => 0, 'access' => 'closed'],
        ['day' => 1, 'date' => '2026-11-05', 'hall' => 'Celebrity Hall', 'slot' => 'evening', 'module' => null, 'title' => 'Evening Refreshments / Official Dinner (Subject to Approval)', 'start' => '18:00', 'end' => '20:00', 'price' => 0, 'access' => 'closed'],

        ['day' => 1, 'date' => '2026-11-05', 'hall' => 'Carnival Hall', 'slot' => 'morning', 'module' => '12', 'title' => 'Startup Stall & Project Showcase — Session 1', 'start' => '09:30', 'end' => '12:00', 'price' => 0, 'access' => 'open'],
        ['day' => 1, 'date' => '2026-11-05', 'hall' => 'Carnival Hall', 'slot' => 'afternoon', 'module' => '12', 'title' => 'Startup Stall & Project Showcase — Session 2', 'start' => '12:30', 'end' => '15:00', 'price' => 0, 'access' => 'open'],
        ['day' => 1, 'date' => '2026-11-05', 'hall' => 'Carnival Hall', 'slot' => 'evening', 'module' => '15', 'title' => 'Talent Identification & BCS Membership Drive', 'start' => '15:30', 'end' => '18:00', 'price' => 0, 'access' => 'open'],

        ['day' => 1, 'date' => '2026-11-05', 'hall' => 'Harmony Hall', 'slot' => 'morning', 'module' => '08', 'title' => 'Expo Stalls — Visitor Hours 1', 'start' => '09:30', 'end' => '12:00', 'price' => 0, 'access' => 'open'],
        ['day' => 1, 'date' => '2026-11-05', 'hall' => 'Harmony Hall', 'slot' => 'afternoon', 'module' => '08', 'title' => 'Expo Stalls — Visitor Hours 2', 'start' => '12:30', 'end' => '15:00', 'price' => 0, 'access' => 'open'],
        ['day' => 1, 'date' => '2026-11-05', 'hall' => 'Harmony Hall', 'slot' => 'evening', 'module' => '08', 'title' => 'Expo Stalls — Visitor Hours 3', 'start' => '15:30', 'end' => '18:00', 'price' => 0, 'access' => 'open'],

        ['day' => 1, 'date' => '2026-11-05', 'hall' => 'Media Bazaar', 'slot' => 'morning', 'module' => '03', 'title' => 'Technical Session 1 & 2 — Cybersecurity and Cloud', 'start' => '09:30', 'end' => '12:00', 'price' => 800, 'access' => 'limited'],
        ['day' => 1, 'date' => '2026-11-05', 'hall' => 'Media Bazaar', 'slot' => 'afternoon', 'module' => '03', 'title' => 'Technical Session 3 & 4 — Software, Data and Infrastructure', 'start' => '12:30', 'end' => '15:00', 'price' => 800, 'access' => 'limited'],
        ['day' => 1, 'date' => '2026-11-05', 'hall' => 'Media Bazaar', 'slot' => 'evening', 'module' => '03', 'title' => 'Technical Session 5 & 6 — Governance and Emerging Tech', 'start' => '15:30', 'end' => '17:30', 'price' => 800, 'access' => 'limited'],

        ['day' => 1, 'date' => '2026-11-05', 'hall' => 'Windy Town', 'slot' => 'morning', 'module' => '02', 'title' => 'Presentations on Digital Transformation, Public Service & ICT Policy', 'start' => '09:30', 'end' => '12:00', 'price' => 500, 'access' => 'open'],
        ['day' => 1, 'date' => '2026-11-05', 'hall' => 'Windy Town', 'slot' => 'afternoon', 'module' => '04', 'title' => 'National & Industry Panel Discussions', 'start' => '12:30', 'end' => '15:00', 'price' => 500, 'access' => 'open'],
        ['day' => 1, 'date' => '2026-11-05', 'hall' => 'Windy Town', 'slot' => 'evening', 'module' => '02', 'title' => 'Youth Leadership & Career Presentation', 'start' => '15:30', 'end' => '17:30', 'price' => 500, 'access' => 'open'],

        ['day' => 1, 'date' => '2026-11-05', 'hall' => 'Green View', 'slot' => 'morning', 'module' => null, 'title' => 'Speaker Orientation & Technical Jury Briefing', 'start' => '08:30', 'end' => '10:00', 'price' => 0, 'access' => 'invite_only'],
        ['day' => 1, 'date' => '2026-11-05', 'hall' => 'Green View', 'slot' => 'afternoon', 'module' => '06', 'title' => 'Limited-Seat Specialist Roundtable', 'start' => '12:30', 'end' => '14:30', 'price' => 1200, 'access' => 'limited'],
        ['day' => 1, 'date' => '2026-11-05', 'hall' => 'Green View', 'slot' => 'evening', 'module' => null, 'title' => 'Programme Committee Review', 'start' => '16:00', 'end' => '18:00', 'price' => 0, 'access' => 'closed'],

        ['day' => 1, 'date' => '2026-11-05', 'hall' => 'Executive Lounge', 'slot' => 'morning', 'module' => null, 'title' => 'Distinguished-Guest Holding Room', 'start' => '08:00', 'end' => '18:00', 'price' => 0, 'access' => 'closed'],
        ['day' => 1, 'date' => '2026-11-05', 'hall' => 'Executive Lounge', 'slot' => 'afternoon', 'module' => null, 'title' => 'VIP & Sponsor Bilateral Meetings', 'start' => '12:00', 'end' => '16:00', 'price' => 0, 'access' => 'closed'],
        ['day' => 1, 'date' => '2026-11-05', 'hall' => 'Executive Lounge', 'slot' => 'evening', 'module' => null, 'title' => 'Speaker & Executive Networking', 'start' => '16:00', 'end' => '18:00', 'price' => 0, 'access' => 'closed'],

        ['day' => 1, 'date' => '2026-11-05', 'hall' => 'Legendary Hall', 'slot' => 'allday', 'module' => null, 'title' => 'Central Event Control & Command Centre', 'start' => '07:00', 'end' => '20:00', 'price' => 0, 'access' => 'closed'],
        ['day' => 1, 'date' => '2026-11-05', 'hall' => 'Foyers / Pre-function Areas', 'slot' => 'allday', 'module' => null, 'title' => 'Registration, Accreditation & Help Desk', 'start' => '07:30', 'end' => '18:00', 'price' => 0, 'access' => 'closed'],

        /* ---------------------------- Day 2 - 06 November --------------- */
        ['day' => 2, 'date' => '2026-11-06', 'hall' => 'Hall of Fame', 'slot' => 'morning', 'module' => '01', 'title' => 'Technology Keynote & Major Industry Plenary', 'start' => '09:00', 'end' => '11:00', 'price' => 500, 'access' => 'open'],
        ['day' => 2, 'date' => '2026-11-06', 'hall' => 'Hall of Fame', 'slot' => 'afternoon', 'module' => '04', 'title' => 'High-Level Panels: Investment, Cybersecurity, Innovation & Infrastructure', 'start' => '11:30', 'end' => '13:30', 'price' => 500, 'access' => 'open'],
        ['day' => 2, 'date' => '2026-11-06', 'hall' => 'Hall of Fame', 'slot' => 'evening', 'module' => '15', 'title' => 'International Collaboration & Featured Session', 'start' => '16:00', 'end' => '18:00', 'price' => 800, 'access' => 'limited'],

        ['day' => 2, 'date' => '2026-11-06', 'hall' => 'Milky Way', 'slot' => 'morning', 'module' => '09', 'title' => 'Expo, Startup & Project Activities', 'start' => '09:00', 'end' => '12:00', 'price' => 0, 'access' => 'open'],
        ['day' => 2, 'date' => '2026-11-06', 'hall' => 'Milky Way', 'slot' => 'afternoon', 'module' => '15', 'title' => 'Live Demonstrations, Career Networking & Recruitment', 'start' => '12:00', 'end' => '17:00', 'price' => 0, 'access' => 'open'],
        ['day' => 2, 'date' => '2026-11-06', 'hall' => 'Milky Way', 'slot' => 'evening', 'module' => '09', 'title' => 'Startup Networking & Project Recognition', 'start' => '17:00', 'end' => '18:00', 'price' => 0, 'access' => 'open'],

        ['day' => 2, 'date' => '2026-11-06', 'hall' => 'Celebrity Hall', 'slot' => 'morning', 'module' => null, 'title' => 'Morning Refreshments', 'start' => '08:30', 'end' => '09:30', 'price' => 0, 'access' => 'closed'],
        ['day' => 2, 'date' => '2026-11-06', 'hall' => 'Celebrity Hall', 'slot' => 'afternoon', 'module' => null, 'title' => 'Rotational Lunch Service (Scheduled Batches)', 'start' => '12:00', 'end' => '14:00', 'price' => 0, 'access' => 'closed'],
        ['day' => 2, 'date' => '2026-11-06', 'hall' => 'Celebrity Hall', 'slot' => 'evening', 'module' => null, 'title' => 'Sponsor Hospitality or Networking Dinner', 'start' => '18:30', 'end' => '21:00', 'price' => 0, 'access' => 'closed'],

        ['day' => 2, 'date' => '2026-11-06', 'hall' => 'Carnival Hall', 'slot' => 'morning', 'module' => '12', 'title' => 'Startup Showcase — FinTech, Startups & Digital Services', 'start' => '09:30', 'end' => '12:00', 'price' => 0, 'access' => 'open'],
        ['day' => 2, 'date' => '2026-11-06', 'hall' => 'Carnival Hall', 'slot' => 'afternoon', 'module' => '12', 'title' => 'Project Showcasing — Session 2', 'start' => '12:30', 'end' => '15:00', 'price' => 0, 'access' => 'open'],
        ['day' => 2, 'date' => '2026-11-06', 'hall' => 'Carnival Hall', 'slot' => 'evening', 'module' => '15', 'title' => 'Women in ICT & Inclusive-Technology Session', 'start' => '15:30', 'end' => '18:00', 'price' => 0, 'access' => 'open'],

        ['day' => 2, 'date' => '2026-11-06', 'hall' => 'Harmony Hall', 'slot' => 'morning', 'module' => '08', 'title' => 'Expo Stalls — Visitor Hours 1', 'start' => '09:30', 'end' => '12:00', 'price' => 0, 'access' => 'open'],
        ['day' => 2, 'date' => '2026-11-06', 'hall' => 'Harmony Hall', 'slot' => 'afternoon', 'module' => '08', 'title' => 'Expo Stalls — Visitor Hours 2', 'start' => '12:30', 'end' => '15:00', 'price' => 0, 'access' => 'open'],
        ['day' => 2, 'date' => '2026-11-06', 'hall' => 'Harmony Hall', 'slot' => 'evening', 'module' => '08', 'title' => 'Expo Stalls — Visitor Hours 3', 'start' => '15:30', 'end' => '18:00', 'price' => 0, 'access' => 'open'],

        ['day' => 2, 'date' => '2026-11-06', 'hall' => 'Media Bazaar', 'slot' => 'morning', 'module' => '03', 'title' => 'Technical Session 7 & 8 — Networks, AI and Security', 'start' => '09:30', 'end' => '12:00', 'price' => 800, 'access' => 'limited'],
        ['day' => 2, 'date' => '2026-11-06', 'hall' => 'Media Bazaar', 'slot' => 'afternoon', 'module' => '03', 'title' => 'Technical Session 9 & 10 — Cloud, DevOps and Data Engineering', 'start' => '12:30', 'end' => '15:00', 'price' => 800, 'access' => 'limited'],
        ['day' => 2, 'date' => '2026-11-06', 'hall' => 'Media Bazaar', 'slot' => 'evening', 'module' => '06', 'title' => 'Technical Session 11 & 12 — Hands-on Lab', 'start' => '15:30', 'end' => '17:30', 'price' => 1000, 'access' => 'limited'],

        ['day' => 2, 'date' => '2026-11-06', 'hall' => 'Windy Town', 'slot' => 'morning', 'module' => '02', 'title' => 'Presentations on Business, Startups & Digital Services', 'start' => '09:30', 'end' => '12:00', 'price' => 500, 'access' => 'open'],
        ['day' => 2, 'date' => '2026-11-06', 'hall' => 'Windy Town', 'slot' => 'afternoon', 'module' => '04', 'title' => 'Panels on ICT Export, Employment & Entrepreneurship', 'start' => '12:30', 'end' => '15:00', 'price' => 500, 'access' => 'open'],
        ['day' => 2, 'date' => '2026-11-06', 'hall' => 'Windy Town', 'slot' => 'evening', 'module' => '02', 'title' => 'Public Panel Discussion & Recommendations', 'start' => '15:30', 'end' => '17:30', 'price' => 500, 'access' => 'open'],

        ['day' => 2, 'date' => '2026-11-06', 'hall' => 'Green View', 'slot' => 'morning', 'module' => '05', 'title' => 'Research & Innovation Roundtable', 'start' => '09:30', 'end' => '11:30', 'price' => 1200, 'access' => 'limited'],
        ['day' => 2, 'date' => '2026-11-06', 'hall' => 'Green View', 'slot' => 'afternoon', 'module' => '13', 'title' => 'Project & Poster Jury Activities', 'start' => '12:30', 'end' => '15:00', 'price' => 0, 'access' => 'closed'],
        ['day' => 2, 'date' => '2026-11-06', 'hall' => 'Green View', 'slot' => 'evening', 'module' => null, 'title' => 'Fellowship & University Coordination Meeting', 'start' => '16:00', 'end' => '17:30', 'price' => 0, 'access' => 'closed'],

        ['day' => 2, 'date' => '2026-11-06', 'hall' => 'Executive Lounge', 'slot' => 'morning', 'module' => null, 'title' => 'VIP & Speaker Meetings', 'start' => '08:00', 'end' => '18:00', 'price' => 0, 'access' => 'closed'],
        ['day' => 2, 'date' => '2026-11-06', 'hall' => 'Executive Lounge', 'slot' => 'afternoon', 'module' => null, 'title' => 'Sponsor Matchmaking & Bilateral Meetings', 'start' => '12:00', 'end' => '16:00', 'price' => 0, 'access' => 'closed'],
        ['day' => 2, 'date' => '2026-11-06', 'hall' => 'Executive Lounge', 'slot' => 'evening', 'module' => null, 'title' => 'Speaker Reception', 'start' => '18:00', 'end' => '20:00', 'price' => 0, 'access' => 'closed'],

        ['day' => 2, 'date' => '2026-11-06', 'hall' => 'Legendary Hall', 'slot' => 'allday', 'module' => null, 'title' => 'Central Event Control & Command Centre', 'start' => '07:00', 'end' => '20:00', 'price' => 0, 'access' => 'closed'],
        ['day' => 2, 'date' => '2026-11-06', 'hall' => 'Foyers / Pre-function Areas', 'slot' => 'allday', 'module' => null, 'title' => 'Registration, Accreditation & Help Desk', 'start' => '07:30', 'end' => '18:00', 'price' => 0, 'access' => 'closed'],

        /* ---------------------------- Day 3 - 07 November --------------- */
        ['day' => 3, 'date' => '2026-11-07', 'hall' => 'Hall of Fame', 'slot' => 'morning', 'module' => '15', 'title' => 'Youth, Career & Future-Skills Plenary', 'start' => '09:00', 'end' => '11:00', 'price' => 500, 'access' => 'open'],
        ['day' => 3, 'date' => '2026-11-07', 'hall' => 'Hall of Fame', 'slot' => 'afternoon', 'module' => '14', 'title' => 'Competition, Fellowship Recognition & Final Keynote', 'start' => '11:30', 'end' => '13:30', 'price' => 500, 'access' => 'open'],
        ['day' => 3, 'date' => '2026-11-07', 'hall' => 'Hall of Fame', 'slot' => 'evening', 'module' => '14', 'title' => 'BCS ICT Excellence Awards 2026 & Closing Ceremony', 'start' => '16:00', 'end' => '19:00', 'price' => 1200, 'access' => 'open'],

        ['day' => 3, 'date' => '2026-11-07', 'hall' => 'Milky Way', 'slot' => 'morning', 'module' => '09', 'title' => 'Final Day — Startup Stalls & Project Showcasing', 'start' => '09:00', 'end' => '12:00', 'price' => 0, 'access' => 'open'],
        ['day' => 3, 'date' => '2026-11-07', 'hall' => 'Milky Way', 'slot' => 'afternoon', 'module' => '13', 'title' => 'Final Demonstrations, Judging Completion & Visitor Engagement', 'start' => '12:00', 'end' => '17:00', 'price' => 0, 'access' => 'open'],
        ['day' => 3, 'date' => '2026-11-07', 'hall' => 'Milky Way', 'slot' => 'evening', 'module' => '08', 'title' => 'Expo Closing & Controlled Exhibitor Departure', 'start' => '17:00', 'end' => '19:00', 'price' => 0, 'access' => 'closed'],

        ['day' => 3, 'date' => '2026-11-07', 'hall' => 'Celebrity Hall', 'slot' => 'morning', 'module' => null, 'title' => 'Morning Refreshments', 'start' => '08:30', 'end' => '09:30', 'price' => 0, 'access' => 'closed'],
        ['day' => 3, 'date' => '2026-11-07', 'hall' => 'Celebrity Hall', 'slot' => 'afternoon', 'module' => null, 'title' => 'Rotational Lunch Service (Scheduled Batches)', 'start' => '12:00', 'end' => '14:00', 'price' => 0, 'access' => 'closed'],
        ['day' => 3, 'date' => '2026-11-07', 'hall' => 'Celebrity Hall', 'slot' => 'evening', 'module' => null, 'title' => 'Closing Reception or Award Dinner', 'start' => '19:00', 'end' => '22:00', 'price' => 0, 'access' => 'closed'],

        ['day' => 3, 'date' => '2026-11-07', 'hall' => 'Carnival Hall', 'slot' => 'morning', 'module' => '12', 'title' => 'Presentations on Education, Careers & Social Impact', 'start' => '09:30', 'end' => '12:00', 'price' => 0, 'access' => 'open'],
        ['day' => 3, 'date' => '2026-11-07', 'hall' => 'Carnival Hall', 'slot' => 'afternoon', 'module' => '12', 'title' => 'Project Showcasing — Grand Finale', 'start' => '12:30', 'end' => '15:00', 'price' => 0, 'access' => 'open'],
        ['day' => 3, 'date' => '2026-11-07', 'hall' => 'Carnival Hall', 'slot' => 'evening', 'module' => '14', 'title' => 'Overflow / Live-Viewing Hall for Awards (If Required)', 'start' => '16:00', 'end' => '19:00', 'price' => 0, 'access' => 'open'],

        ['day' => 3, 'date' => '2026-11-07', 'hall' => 'Harmony Hall', 'slot' => 'morning', 'module' => '08', 'title' => 'Expo Stalls — Final Visitor Hours 1', 'start' => '09:30', 'end' => '12:00', 'price' => 0, 'access' => 'open'],
        ['day' => 3, 'date' => '2026-11-07', 'hall' => 'Harmony Hall', 'slot' => 'afternoon', 'module' => '08', 'title' => 'Expo Stalls — Final Visitor Hours 2', 'start' => '12:30', 'end' => '15:00', 'price' => 0, 'access' => 'open'],
        ['day' => 3, 'date' => '2026-11-07', 'hall' => 'Harmony Hall', 'slot' => 'evening', 'module' => null, 'title' => 'Expo Dismantling & Venue Handover', 'start' => '16:00', 'end' => '20:00', 'price' => 0, 'access' => 'closed'],

        ['day' => 3, 'date' => '2026-11-07', 'hall' => 'Media Bazaar', 'slot' => 'morning', 'module' => '03', 'title' => 'Technical Session 13 & 14 — Specialist Topics', 'start' => '09:30', 'end' => '12:00', 'price' => 800, 'access' => 'limited'],
        ['day' => 3, 'date' => '2026-11-07', 'hall' => 'Media Bazaar', 'slot' => 'afternoon', 'module' => '03', 'title' => 'Technical Session 15 & 16 — Open Track', 'start' => '12:30', 'end' => '15:00', 'price' => 800, 'access' => 'limited'],
        ['day' => 3, 'date' => '2026-11-07', 'hall' => 'Media Bazaar', 'slot' => 'evening', 'module' => '06', 'title' => 'Technical Session 17 & 18 — Closing Hands-on Lab', 'start' => '15:30', 'end' => '17:30', 'price' => 1000, 'access' => 'limited'],

        ['day' => 3, 'date' => '2026-11-07', 'hall' => 'Windy Town', 'slot' => 'morning', 'module' => '02', 'title' => 'Presentations on Education, Careers & Social Impact', 'start' => '09:30', 'end' => '12:00', 'price' => 500, 'access' => 'open'],
        ['day' => 3, 'date' => '2026-11-07', 'hall' => 'Windy Town', 'slot' => 'afternoon', 'module' => '04', 'title' => 'Final Public Panels & Recommendations', 'start' => '12:30', 'end' => '15:00', 'price' => 500, 'access' => 'open'],
        ['day' => 3, 'date' => '2026-11-07', 'hall' => 'Windy Town', 'slot' => 'evening', 'module' => '15', 'title' => 'Fellowship, Career & BCS Membership Closing Session', 'start' => '15:30', 'end' => '17:30', 'price' => 0, 'access' => 'open'],

        ['day' => 3, 'date' => '2026-11-07', 'hall' => 'Green View', 'slot' => 'morning', 'module' => '11', 'title' => 'National ICT Olympiad Final — Top 50 Participants', 'start' => '09:00', 'end' => '12:00', 'price' => 0, 'access' => 'invite_only'],
        ['day' => 3, 'date' => '2026-11-07', 'hall' => 'Green View', 'slot' => 'afternoon', 'module' => '11', 'title' => 'Olympiad Evaluation, Jury Verification & Result Preparation', 'start' => '12:30', 'end' => '15:30', 'price' => 0, 'access' => 'closed'],
        ['day' => 3, 'date' => '2026-11-07', 'hall' => 'Green View', 'slot' => 'evening', 'module' => '11', 'title' => 'Olympiad Results Released After Submission', 'start' => '19:30', 'end' => '20:30', 'price' => 0, 'access' => 'closed'],

        ['day' => 3, 'date' => '2026-11-07', 'hall' => 'Executive Lounge', 'slot' => 'morning', 'module' => null, 'title' => 'Award Recipients & VIP Holding', 'start' => '08:00', 'end' => '18:00', 'price' => 0, 'access' => 'closed'],
        ['day' => 3, 'date' => '2026-11-07', 'hall' => 'Executive Lounge', 'slot' => 'afternoon', 'module' => null, 'title' => 'Distinguished Guests & Award Presenters', 'start' => '12:00', 'end' => '16:00', 'price' => 0, 'access' => 'closed'],
        ['day' => 3, 'date' => '2026-11-07', 'hall' => 'Executive Lounge', 'slot' => 'evening', 'module' => null, 'title' => 'Award-Night VIP Reception', 'start' => '19:00', 'end' => '21:00', 'price' => 0, 'access' => 'closed'],

        ['day' => 3, 'date' => '2026-11-07', 'hall' => 'Legendary Hall', 'slot' => 'morning', 'module' => null, 'title' => 'Central Event Control & Command Centre', 'start' => '07:00', 'end' => '20:00', 'price' => 0, 'access' => 'closed'],
        ['day' => 3, 'date' => '2026-11-07', 'hall' => 'Legendary Hall', 'slot' => 'evening', 'module' => null, 'title' => 'Final Operational Closeout', 'start' => '19:00', 'end' => '22:00', 'price' => 0, 'access' => 'closed'],
        ['day' => 3, 'date' => '2026-11-07', 'hall' => 'Foyers / Pre-function Areas', 'slot' => 'allday', 'module' => null, 'title' => 'Registration, Accreditation & Media Check-in', 'start' => '07:30', 'end' => '18:00', 'price' => 0, 'access' => 'closed'],
    ],
];
