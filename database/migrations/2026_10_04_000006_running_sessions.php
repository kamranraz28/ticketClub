<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('event_sessions', function (Blueprint $table) {
            $table->boolean('is_live')->default(false)->after('access');
            $table->dateTime('live_started_at')->nullable()->after('is_live');
            $table->index(['is_live'], 'event_sessions_is_live_idx');
        });
    }

    public function down(): void
    {
        Schema::table('event_sessions', function (Blueprint $table) {
            $table->dropIndex('event_sessions_is_live_idx');
            $table->dropColumn(['is_live', 'live_started_at']);
        });
    }
};
