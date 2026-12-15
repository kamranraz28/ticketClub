<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * BCFCC halls (and comparable venues) with their published seating capacity.
 *
 * A conference needs a venue reference table because a single event runs many
 * parallel rooms, and seat limits are a property of the room, not the event.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('venues', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('short_name', 30)->nullable();
            $table->unsignedInteger('capacity')->nullable();
            $table->string('seating_style', 40)->nullable();
            $table->string('primary_allocation')->nullable();
            $table->text('operational_use')->nullable();
            $table->json('zones')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index('sort_order');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('venues');
    }
};
