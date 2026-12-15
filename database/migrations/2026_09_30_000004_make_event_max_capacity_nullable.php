<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * `max_capacity` is optional everywhere else.
 *
 * The column shipped as `unsignedInteger` NOT NULL with no default, but the
 * admin form labels it "Leave empty for unlimited", StoreEventRequest validates
 * it as `nullable`, and every public card renders it as "∞" when absent. Posting
 * a virtual event without a capacity therefore blew up with
 * "NOT NULL constraint failed: events.max_capacity" and returned a 500.
 *
 * NULL now means "no cap", which is what the rest of the code already assumed.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('events', function (Blueprint $table) {
            $table->unsignedInteger('max_capacity')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('events', function (Blueprint $table) {
            $table->unsignedInteger('max_capacity')->nullable(false)->change();
        });
    }
};
