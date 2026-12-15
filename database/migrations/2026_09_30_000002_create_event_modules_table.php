<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Event modules — the programme strands an event is built from.
 *
 * An event such as BCS ICT Fest is a single bookable thing split into named
 * modules (Presentations, Workshops, Expo Stalls, Contests, Awards…). Each
 * module then resolves to one or more scheduled sessions in a specific hall.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('event_modules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained()->cascadeOnDelete();
            $table->string('code', 10)->nullable();
            $table->string('name');
            $table->string('slug');
            $table->string('category', 30)->default('session');
            $table->string('access', 20)->default('open');
            $table->text('summary')->nullable();
            $table->text('description')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->unique(['event_id', 'slug']);
            $table->index(['event_id', 'category']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('event_modules');
    }
};
