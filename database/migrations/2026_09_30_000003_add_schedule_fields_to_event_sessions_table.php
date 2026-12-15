<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Turn a session into a scheduled, seat-limited programme slot.
 *
 * Previously a session was a loose "title + time + location + capacity" row. A
 * multi-hall conference needs the room, the room's real seating limit, which
 * day/slot it occupies, which module it belongs to, its own price and whether
 * it is open, seat-limited or invite-only. 'venue_id' links the published hall
 * capacity; 'capacity' stays as a manual override for smaller split rooms.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('event_sessions', function (Blueprint $table) {
            $table->foreignId('module_id')->nullable()->after('event_id')
                ->constrained('event_modules')->cascadeOnDelete();
            $table->foreignId('venue_id')->nullable()->after('location')
                ->constrained()->nullOnDelete();
            $table->string('hall', 80)->nullable()->after('venue_id');
            $table->unsignedInteger('hall_capacity')->nullable()->after('hall');
            $table->date('session_date')->nullable()->after('end_time');
            $table->string('slot', 20)->nullable()->after('session_date');
            $table->decimal('price', 10, 2)->default(0)->after('slot');
            $table->string('access', 20)->default('open')->after('price');
            $table->text('description')->nullable()->after('access');
            $table->unsignedSmallInteger('sort_order')->default(0)->after('description');

            $table->index(['event_id', 'session_date']);
            $table->index(['event_id', 'slot']);
            $table->index('access');
        });
    }

    public function down(): void
    {
        Schema::table('event_sessions', function (Blueprint $table) {
            $table->dropForeign(['module_id']);
            $table->dropForeign(['venue_id']);

            $table->dropColumn([
                'module_id', 'venue_id', 'hall', 'hall_capacity',
                'session_date', 'slot', 'price', 'access', 'description', 'sort_order',
            ]);
        });
    }
};
