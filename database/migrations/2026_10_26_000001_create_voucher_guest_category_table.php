<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('voucher_guest_category')) {
            return;
        }

        Schema::create('voucher_guest_category', function (Blueprint $table) {
            $table->id();
            $table->foreignId('voucher_id')->constrained('vouchers')->cascadeOnDelete();
            $table->foreignId('guest_category_id')->constrained('guest_categories')->cascadeOnDelete();
            $table->timestamps();

            // No rows for a voucher means it is open to every category.
            $table->unique(['voucher_id', 'guest_category_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('voucher_guest_category');
    }
};
