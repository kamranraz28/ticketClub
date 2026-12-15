<?php

use App\Models\Event;
use App\Models\GuestCategory;
use Carbon\Carbon;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Align the live BCS ICT Fest 2026 data with the published ticket plan.
     *
     * Fresh installs get the same shape from GuestCategorySeeder and
     * BcsIctFest2026Seeder; this migration is for databases that already have
     * the old eight-category setup.
     */
    public function up(): void
    {
        // 1. Rename the three selling categories.
        $student = GuestCategory::query()
            ->where('slug', 'student')
            ->orWhere('name', 'Student')
            ->first();

        $professional = GuestCategory::query()
            ->where('slug', 'professionals')
            ->orWhere('name', 'Professionals')
            ->orWhere('name', 'Professional')
            ->first();

        $vip = GuestCategory::query()
            ->where('slug', 'vipguest')
            ->orWhere('name', 'VIP/Guest')
            ->orWhere('name', 'VIP')
            ->first();

        $student?->update(['name' => 'Student', 'slug' => 'student', 'is_active' => true, 'sort_order' => 0]);
        $professional?->update(['name' => 'Professional', 'slug' => 'professional', 'is_active' => true, 'sort_order' => 1]);
        $vip?->update(['name' => 'VIP', 'slug' => 'vip', 'is_active' => true, 'sort_order' => 2]);

        // 2. Remove the categories that are not part of this event. They are
        // deactivated rather than deleted so historical tickets keep their FK.
        $removed = GuestCategory::query()
            ->whereIn('slug', ['general-visitor', 'workshop-pass', 'corporate', 'speaker', 'exhibitor'])
            ->orWhereIn('name', ['General visitor', 'Workshop Pass', 'Corporate', 'Speaker', 'Exhibitor'])
            ->get();

        foreach ($removed as $category) {
            $category->update(['is_active' => false]);
            DB::table('event_guest_category')->where('guest_category_id', $category->id)->delete();
        }

        // 3. Align the single live event.
        $event = Event::where('slug', 'bcs-ict-fest-2026')->first();

        if (! $event) {
            return;
        }

        $event->update([
            'start_date' => Carbon::parse('2026-11-06 09:00:00', 'Asia/Dhaka'),
            'end_date' => Carbon::parse('2026-11-07 22:00:00', 'Asia/Dhaka'),
            'registration_deadline' => Carbon::parse('2026-11-05 23:59:59', 'Asia/Dhaka'),
            'max_capacity' => 3000,
        ]);

        $benefits = [
            'student' => [
                'gift_pack' => true,
                'tshirt' => true,
                'meals' => true,
                'program_access' => 'selected',
                'vip_dinner' => false,
                'note' => 'Some programs are reserved for professionals and are not included in student access.',
            ],
            'professional' => [
                'gift_pack' => true,
                'tshirt' => true,
                'meals' => true,
                'program_access' => 'all',
                'vip_dinner' => false,
                'note' => null,
            ],
            'vip' => [
                'gift_pack' => true,
                'tshirt' => true,
                'meals' => true,
                'program_access' => 'all',
                'vip_dinner' => true,
                'note' => null,
            ],
        ];

        $rows = [
            [$student, 500, 2000, 'student'],
            [$professional, 2500, 800, 'professional'],
            [$vip, 10000, 200, 'vip'],
        ];

        foreach ($rows as [$category, $price, $capacity, $key]) {
            if (! $category) {
                continue;
            }

            $event->categoryPrices()->updateOrCreate(
                ['guest_category_id' => $category->id],
                [
                    'price' => $price,
                    'capacity' => $capacity,
                    'benefits' => $benefits[$key],
                ]
            );
        }

        // 4. Keep reserved checkouts on the corrected price. Confirmed tickets
        // keep the price they actually paid.
        foreach ($event->tickets()->where('status', 'reserved')->get() as $ticket) {
            $row = $event->priceForCategory($ticket->guest_category_id);

            if (! $row) {
                continue;
            }

            $discount = (float) ($ticket->discount_amount ?? 0);
            $price = max(0, round($row->currentPrice() - $discount, 2));
            $metadata = $ticket->metadata ?? [];

            if (isset($metadata['guest_category'])) {
                $metadata['guest_category']['price'] = (float) $row->currentPrice();
            }

            $ticket->update([
                'price' => $price,
                'metadata' => $metadata ?: null,
            ]);
        }

        // 5. Add-ons are no longer sold. Historical ticket rows stay readable.
        DB::table('add_ons')->update(['is_active' => false]);
    }

    public function down(): void
    {
        // Data migration — category renames and deactivations are not reversed.
    }
};
