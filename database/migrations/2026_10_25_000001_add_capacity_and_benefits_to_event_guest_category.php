<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('event_guest_category', function (Blueprint $table) {
            // Null/0 means the category is not capped. The cap is editable per
            // event from the admin panel.
            $table->unsignedInteger('capacity')->nullable()->after('early_bird_deadline');

            // Display/config matrix: gift pack, T-shirt, meals, program access
            // level, VIP dinner and an optional note.
            $table->json('benefits')->nullable()->after('capacity');
        });
    }

    public function down(): void
    {
        Schema::table('event_guest_category', function (Blueprint $table) {
            $table->dropColumn(['capacity', 'benefits']);
        });
    }
};
