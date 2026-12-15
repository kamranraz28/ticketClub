<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Give a module its own money and seat limit.
 *
 * A module is the unit an attendee actually books against — "Technical Sessions",
 * "Expo Stalls" — so the price and the seat count belong there as the default.
 * Individual sessions inside the module may still override both; see
 * 2026_09_30_000006 which makes the session columns nullable so "no override"
 * is expressible.
 *
 * `capacity` NULL means the module is not seat-limited (an expo floor has no
 * published seat number), matching events.max_capacity and venues.capacity.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('event_modules', function (Blueprint $table) {
            $table->decimal('price', 10, 2)->default(0)->after('access');
            $table->unsignedInteger('capacity')->nullable()->after('price');
        });
    }

    public function down(): void
    {
        Schema::table('event_modules', function (Blueprint $table) {
            $table->dropColumn(['price', 'capacity']);
        });
    }
};
