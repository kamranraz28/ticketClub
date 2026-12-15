<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('add_ons', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->unique();
            $table->string('slug', 120)->unique();
            $table->string('description', 500)->nullable();
            $table->decimal('price', 10, 2)->default(0);
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('ticket_add_on', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ticket_id')->constrained('tickets')->cascadeOnDelete();
            $table->foreignId('add_on_id')->nullable()->constrained('add_ons')->nullOnDelete();
            // Snapshot at purchase time — later price/name edits must not
            // rewrite what the holder actually paid for.
            $table->string('name', 100);
            $table->decimal('price', 10, 2)->default(0);
            $table->timestamps();
            $table->unique(['ticket_id', 'add_on_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ticket_add_on');
        Schema::dropIfExists('add_ons');
    }
};
