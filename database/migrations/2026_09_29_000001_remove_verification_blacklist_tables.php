<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Cleans up the removed Customer Verification (KYC) and Blacklist features.
 *
 * The original create-table migrations for these features have been deleted,
 * so fresh installs never create them. This guarded migration only runs for
 * databases that were migrated before the removal, dropping the obsolete
 * tables and columns in place.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Children first: verification_logs holds a foreign key to
        // customer_verifications, so the parent cannot be dropped before it.
        $tables = ['verification_logs', 'blacklisted_customers', 'customer_verifications'];

        $present = array_values(array_filter($tables, fn ($t) => Schema::hasTable($t)));

        if ($present !== []) {
            Schema::disableForeignKeyConstraints();

            foreach ($present as $table) {
                Schema::drop($table);
            }

            Schema::enableForeignKeyConstraints();
        }

        if (Schema::hasTable('customers')) {
            Schema::table('customers', function (Blueprint $table) {
                if (Schema::hasColumn('customers', 'is_verified')) {
                    $table->dropColumn('is_verified');
                }
                if (Schema::hasColumn('customers', 'verified_at')) {
                    $table->dropColumn('verified_at');
                }
            });
        }

        if (Schema::hasTable('events')) {
            Schema::table('events', function (Blueprint $table) {
                if (Schema::hasColumn('events', 'requires_verification')) {
                    $table->dropColumn('requires_verification');
                }
            });
        }
    }

    public function down(): void
    {
        // The feature is being removed permanently; no restore path is provided.
    }
};