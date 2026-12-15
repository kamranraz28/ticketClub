<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('voucher_emails', function (Blueprint $table) {
            $table->id();
            $table->foreignId('voucher_id')->constrained('vouchers')->cascadeOnDelete();
            // Stored lowercase — comparison is always case-insensitive.
            $table->string('email', 190);
            $table->timestamps();
            $table->unique(['voucher_id', 'email']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('voucher_emails');
    }
};
