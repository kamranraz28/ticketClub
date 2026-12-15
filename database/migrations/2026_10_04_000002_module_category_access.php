<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('module_guest_category', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_module_id')->constrained('event_modules')->cascadeOnDelete();
            $table->foreignId('guest_category_id')->constrained('guest_categories')->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['event_module_id', 'guest_category_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('module_guest_category');
    }
};
