<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Seat counts + the FOR UPDATE seat guard run per chosen session on
        // every checkout: (event_session_id, status) keeps them off full scans.
        Schema::table('tickets', function (Blueprint $table) {
            $table->index(['event_session_id', 'status'], 'tickets_session_status_idx');
            // Abandoned-reservation prune window.
            $table->index('reserved_until', 'tickets_reserved_until_idx');
            // One-ticket-per-attendee duplicate guard.
            $table->index(['event_id', 'customer_id'], 'tickets_event_customer_idx');
        });

        // Failed queue jobs (ticket mail retries).
        Schema::create('failed_jobs', function (Blueprint $table) {
            $table->id();
            $table->string('uuid')->unique();
            $table->text('connection');
            $table->text('queue');
            $table->longText('payload');
            $table->longText('exception');
            $table->timestamp('failed_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::table('tickets', function (Blueprint $table) {
            $table->dropIndex('tickets_session_status_idx');
            $table->dropIndex('tickets_reserved_until_idx');
            $table->dropIndex('tickets_event_customer_idx');
        });

        Schema::dropIfExists('failed_jobs');
    }
};
