<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Scoping a scanner to modules.
 *
 * A scanner with no rows here keeps whole-event access, which is what every
 * existing scanner has, so assigning modules is strictly a narrowing.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('scanner_module', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('module_id')->constrained('event_modules')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['user_id', 'module_id']);
            $table->index('module_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('scanner_module');
    }
};
