<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Convert the single-fest, module/session/room based schema into a
 * multi-event, ticket-category based schema.
 *
 * Modules, sessions/schedules and venues are removed entirely, while vouchers
 * and add-ons become scoped to an event.
 */
return new class extends Migration
{
    public function up(): void
    {
        $isMysql = in_array(DB::connection()->getDriverName(), ['mysql', 'mariadb'], true);

        $firstEventId = Schema::hasTable('events')
            ? DB::table('events')->orderBy('id')->value('id')
            : null;

        // Event-scoped vouchers.
        if (Schema::hasTable('vouchers') && ! Schema::hasColumn('vouchers', 'event_id')) {
            Schema::table('vouchers', function (Blueprint $table) {
                $table->foreignId('event_id')->nullable()->after('id')
                    ->constrained('events')->cascadeOnDelete();
            });
        }
        if ($firstEventId && Schema::hasColumn('vouchers', 'event_id')) {
            DB::table('vouchers')->whereNull('event_id')->update(['event_id' => $firstEventId]);
        }

        // Event-scoped add-ons.
        if (Schema::hasTable('add_ons') && ! Schema::hasColumn('add_ons', 'event_id')) {
            Schema::table('add_ons', function (Blueprint $table) {
                $table->foreignId('event_id')->nullable()->after('id')
                    ->constrained('events')->cascadeOnDelete();
            });
        }
        if ($firstEventId && Schema::hasColumn('add_ons', 'event_id')) {
            DB::table('add_ons')->whereNull('event_id')->update(['event_id' => $firstEventId]);
        }

        // Check-ins become one-per-ticket again; remove module scoping.
        if (Schema::hasTable('check_ins') && Schema::hasColumn('check_ins', 'module_id')) {
            if ($isMysql) {
                foreach ([
                    'ALTER TABLE `check_ins` DROP FOREIGN KEY `check_ins_ticket_id_foreign`',
                    'ALTER TABLE `check_ins` DROP FOREIGN KEY `check_ins_module_id_foreign`',
                    'ALTER TABLE `check_ins` DROP INDEX `check_ins_ticket_module_unique`',
                    'ALTER TABLE `check_ins` DROP INDEX `check_ins_module_id_foreign`',
                ] as $sql) {
                    try {
                        DB::statement($sql);
                    } catch (\Throwable $e) {
                        // Constraint/index was not present.
                    }
                }

                DB::statement('ALTER TABLE `check_ins` DROP COLUMN `module_id`');

                try {
                    DB::statement('ALTER TABLE `check_ins` ADD INDEX `check_ins_ticket_id_index` (`ticket_id`)');
                } catch (\Throwable $e) {
                    // Index already exists.
                }

                try {
                    DB::statement('ALTER TABLE `check_ins` ADD CONSTRAINT `check_ins_ticket_id_foreign` FOREIGN KEY (`ticket_id`) REFERENCES `tickets` (`id`) ON DELETE CASCADE');
                } catch (\Throwable $e) {
                    // Foreign key already exists.
                }
            } else {
                Schema::table('check_ins', function (Blueprint $table) {
                    $table->dropUnique('check_ins_ticket_module_unique');
                    $table->dropForeign(['module_id']);
                    $table->dropColumn('module_id');
                });
            }
        }

        // Tickets no longer reference a session.
        if (Schema::hasTable('tickets') && Schema::hasColumn('tickets', 'event_session_id')) {
            if ($isMysql) {
                foreach ([
                    'ALTER TABLE `tickets` DROP FOREIGN KEY `tickets_event_session_id_foreign`',
                    'ALTER TABLE `tickets` DROP INDEX `tickets_session_status_idx`',
                ] as $sql) {
                    try {
                        DB::statement($sql);
                    } catch (\Throwable $e) {
                    }
                }

                DB::statement('ALTER TABLE `tickets` DROP COLUMN `event_session_id`');
            } else {
                Schema::table('tickets', function (Blueprint $table) {
                    $table->dropIndex('tickets_session_status_idx');
                    $table->dropForeign(['event_session_id']);
                    $table->dropColumn('event_session_id');
                });
            }
        }

        // Events keep plain venue text fields only.
        if (Schema::hasTable('events') && Schema::hasColumn('events', 'venue_id')) {
            if ($isMysql) {
                try {
                    DB::statement('ALTER TABLE `events` DROP FOREIGN KEY `events_venue_id_foreign`');
                } catch (\Throwable $e) {
                }

                DB::statement('ALTER TABLE `events` DROP COLUMN `venue_id`');
            } else {
                Schema::table('events', function (Blueprint $table) {
                    $table->dropForeign(['venue_id']);
                    $table->dropColumn('venue_id');
                });
            }
        }

        Schema::disableForeignKeyConstraints();

        foreach ([
            'ticket_module',
            'scanner_module',
            'module_guest_category',
            'event_sessions',
            'event_modules',
            'venues',
        ] as $tableName) {
            Schema::dropIfExists($tableName);
        }

        Schema::enableForeignKeyConstraints();
    }

    public function down(): void
    {
        // Tables removed above are intentionally not recreated: this was a
        // one-way simplification away from the module/session model.
        if (Schema::hasColumn('vouchers', 'event_id')) {
            Schema::table('vouchers', function (Blueprint $table) {
                $table->dropForeign(['event_id']);
                $table->dropColumn('event_id');
            });
        }

        if (Schema::hasColumn('add_ons', 'event_id')) {
            Schema::table('add_ons', function (Blueprint $table) {
                $table->dropForeign(['event_id']);
                $table->dropColumn('event_id');
            });
        }
    }
};
