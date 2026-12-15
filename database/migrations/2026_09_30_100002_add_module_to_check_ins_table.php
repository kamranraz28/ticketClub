<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Check-ins become per module.
 *
 * A ticket can now cover several modules, so the holder scans once per module
 * and the old one-shot unique(ticket_id) has to go. It is replaced by a
 * (ticket, module) pair, which is what "already scanned" means now.
 *
 * module_id is nullable and a NULL row is *not* protected by the unique index
 * (SQL treats NULLs as distinct), so a module-less scan is de-duplicated in
 * CheckInService rather than by the database.
 */
return new class extends Migration
{
    public function up(): void
    {
        // The old unique index is also the one MySQL is using to back the
        // ticket_id foreign key, so the constraint has to go before the index
        // can be dropped. Re-adding it creates a plain index of its own.
        Schema::table('check_ins', function (Blueprint $table) {
            $table->dropForeign(['ticket_id']);
        });

        Schema::table('check_ins', function (Blueprint $table) {
            $table->dropUnique('check_ins_ticket_id_unique');
        });

        Schema::table('check_ins', function (Blueprint $table) {
            $table->foreign('ticket_id')->references('id')->on('tickets')->cascadeOnDelete();

            $table->foreignId('module_id')->nullable()->after('event_id')
                ->constrained('event_modules')->nullOnDelete();

            $table->unique(['ticket_id', 'module_id'], 'check_ins_ticket_module_unique');
        });
    }

    public function down(): void
    {
        Schema::table('check_ins', function (Blueprint $table) {
            $table->dropUnique('check_ins_ticket_module_unique');
            $table->dropForeign(['module_id']);
            $table->dropColumn('module_id');
        });

        // Only safe while no ticket holds more than one check-in row.
        Schema::table('check_ins', function (Blueprint $table) {
            $table->dropForeign(['ticket_id']);
        });

        Schema::table('check_ins', function (Blueprint $table) {
            $table->unique('ticket_id');
            $table->foreign('ticket_id')->references('id')->on('tickets')->cascadeOnDelete();
        });
    }
};
