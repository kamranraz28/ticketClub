<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Let an event point at the hall it is held in.
 *
 * `venue_name` / `venue_address` are free text and stay authoritative for the
 * public header, but an event that runs its programme across several rooms
 * needs to name the *main* one as a real record so the two can never drift
 * apart in reporting. Backfilled from the exact name match, which is how the
 * seed data already spells it.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('events', function (Blueprint $table) {
            $table->foreignId('venue_id')->nullable()->after('event_type')
                ->constrained()->nullOnDelete();
        });

        if (Schema::hasTable('venues')) {
            DB::table('events')->update([
                'venue_id' => DB::raw(
                    '(select venues.id from venues where lower(venues.name) = lower(events.venue_name) limit 1)'
                ),
            ]);
        }
    }

    public function down(): void
    {
        Schema::table('events', function (Blueprint $table) {
            $table->dropForeign(['venue_id']);
            $table->dropColumn('venue_id');
        });
    }
};
