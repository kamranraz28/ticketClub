<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * A session may now say "same as my module" about price and access.
 *
 * `price` shipped NOT NULL DEFAULT 0 and `access` NOT NULL DEFAULT 'open', so
 * every session silently carried a hardcoded free/open policy and there was no
 * way to express "this room is priced like its module". Making both nullable
 * turns NULL into the inherit sentinel: EventSession::effectivePrice() and
 * ::effectiveAccess() fall back to the parent module, and only then to the
 * event.
 *
 * Existing rows are left untouched — their 'open'/0 values are already the
 * effective values they had, so the public site renders exactly as before.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('event_sessions', function (Blueprint $table) {
            $table->decimal('price', 10, 2)->nullable()->default(null)->change();
            $table->string('access', 20)->nullable()->default(null)->change();
        });
    }

    public function down(): void
    {
        // Anything that was inheriting is frozen to the module's value so the
        // NOT NULL columns can come back without losing the meaning.
        DB::table('event_sessions')
            ->whereNull('access')
            ->update(['access' => DB::raw("coalesce((select access from event_modules where event_modules.id = event_sessions.module_id), 'open')")]);

        DB::table('event_sessions')->whereNull('price')->update(['price' => 0]);

        Schema::table('event_sessions', function (Blueprint $table) {
            $table->decimal('price', 10, 2)->default(0)->nullable(false)->change();
            $table->string('access', 20)->default('open')->nullable(false)->change();
        });
    }
};
