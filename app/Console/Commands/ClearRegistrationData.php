<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

class ClearRegistrationData extends Command
{
    protected $signature = 'data:clear-registrations {--force : Skip the confirmation prompt}';

    protected $description = 'Delete all customers, tickets and registration traces. Events, modules, rooms and schedules are kept.';

    public function handle(): int
    {
        $tables = [
            'check_ins',
            'ticket_actions',
            'ticket_add_on',
            'ticket_module',
            'tickets',
            'waiting_list',
            'customers',
        ];

        $existing = array_values(array_filter($tables, fn ($t) => Schema::hasTable($t)));

        $counts = [];
        foreach ($existing as $table) {
            $counts[$table] = DB::table($table)->count();
        }

        $total = array_sum($counts);

        if ($total === 0) {
            $this->info('Nothing to clear — no customers, tickets or registrations found.');

            return self::SUCCESS;
        }

        $this->table(['Table', 'Rows'], collect($counts)->map(fn ($c, $t) => [$t, $c])->values()->all());

        if (! $this->option('force') && ! $this->confirm("Delete {$total} registration rows? Events, modules, rooms and schedules stay.")) {
            $this->info('Aborted.');

            return self::SUCCESS;
        }

        Schema::disableForeignKeyConstraints();

        try {
            foreach ($existing as $table) {
                DB::table($table)->truncate();
            }
        } finally {
            Schema::enableForeignKeyConstraints();
        }

        // Orphaned ticket PDFs and QR files belong to deleted tickets.
        foreach (['tickets', 'qrcodes'] as $dir) {
            $files = collect(Storage::disk('public')->files($dir));
            foreach ($files as $file) {
                if (basename($file) !== '.gitignore') {
                    Storage::disk('public')->delete($file);
                }
            }
            $this->info("Cleaned storage/{$dir}: {$files->count()} file(s) removed.");
        }

        $this->info("Cleared {$total} registration row(s). Events, modules, rooms and schedules kept.");

        return self::SUCCESS;
    }
}
