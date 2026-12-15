<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Which modules a ticket actually admits the holder to.
 *
 * A registration buys one or more modules and yields a single ticket, so the
 * coverage lives here rather than on the ticket row: no rows means the ticket
 * predates this table and is treated as covering the whole event.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ticket_module', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ticket_id')->constrained()->cascadeOnDelete();
            $table->foreignId('module_id')->constrained('event_modules')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['ticket_id', 'module_id']);
            $table->index('module_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ticket_module');
    }
};
