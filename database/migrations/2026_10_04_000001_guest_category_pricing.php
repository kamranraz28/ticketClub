<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('guest_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->unique();
            $table->string('slug', 120)->unique();
            $table->string('description', 500)->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('event_guest_category', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained('events')->cascadeOnDelete();
            $table->foreignId('guest_category_id')->constrained('guest_categories')->cascadeOnDelete();
            $table->decimal('price', 10, 2)->default(0);
            $table->decimal('early_bird_price', 10, 2)->nullable();
            $table->dateTime('early_bird_deadline')->nullable();
            $table->timestamps();
            $table->unique(['event_id', 'guest_category_id']);
        });

        Schema::table('tickets', function (Blueprint $table) {
            $table->foreignId('guest_category_id')->nullable()->after('event_session_id')
                ->constrained('guest_categories')->nullOnDelete();
        });

        // Remove old pricing columns. Wrapped in hasColumn so the migration
        // stays re-runnable on databases that already dropped them.
        Schema::table('event_sessions', function (Blueprint $table) {
            if (Schema::hasColumn('event_sessions', 'price')) {
                $table->dropColumn('price');
            }
        });
        Schema::table('event_modules', function (Blueprint $table) {
            if (Schema::hasColumn('event_modules', 'price')) {
                $table->dropColumn('price');
            }
        });
        Schema::table('events', function (Blueprint $table) {
            foreach (['ticket_price', 'early_booking_price', 'early_booking_deadline'] as $col) {
                if (Schema::hasColumn('events', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }

    public function down(): void
    {
        Schema::table('events', function (Blueprint $table) {
            if (! Schema::hasColumn('events', 'ticket_price')) {
                $table->decimal('ticket_price', 10, 2)->default(0);
            }
            if (! Schema::hasColumn('events', 'early_booking_price')) {
                $table->decimal('early_booking_price', 10, 2)->nullable();
            }
            if (! Schema::hasColumn('events', 'early_booking_deadline')) {
                $table->dateTime('early_booking_deadline')->nullable();
            }
        });
        Schema::table('event_modules', function (Blueprint $table) {
            if (! Schema::hasColumn('event_modules', 'price')) {
                $table->decimal('price', 10, 2)->default(0);
            }
        });
        Schema::table('event_sessions', function (Blueprint $table) {
            if (! Schema::hasColumn('event_sessions', 'price')) {
                $table->decimal('price', 10, 2)->nullable()->default(null);
            }
        });
        Schema::table('tickets', function (Blueprint $table) {
            if (Schema::hasColumn('tickets', 'guest_category_id')) {
                $table->dropConstrainedForeignId('guest_category_id');
            }
        });
        Schema::dropIfExists('event_guest_category');
        Schema::dropIfExists('guest_categories');
    }
};
