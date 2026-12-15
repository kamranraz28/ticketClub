<?php

namespace App\Console\Commands;

use App\Models\Customer;
use App\Models\Event;
use App\Models\Ticket;
use Database\Seeders\BcsIctFest2026Seeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Reset the platform to a single, real event: BCS ICT Fest 2026.
 *
 * Demo events, their tickets, and the guest customers those tickets created are
 * removed first so the public site only ever advertises the live programme.
 * Re-running is safe — the seeder upserts by slug.
 */
class InstallFest extends Command
{
    protected $signature = 'fest:install
                            {--keep-data : Leave existing events, tickets and customers in place}
                            {--force : Skip the confirmation prompt}';

    protected $description = 'Purge demo events and install BCS ICT Fest 2026 with its halls, modules and three-day schedule.';

    public function handle(): int
    {
        $festSlug = 'bcs-ict-fest-2026';

        if (! $this->option('keep-data')) {
            $this->purgeDemoData($festSlug);
        }

        $this->newLine();
        $this->info('Installing BCS ICT Fest 2026…');
        $this->call('db:seed', ['--class' => BcsIctFest2026Seeder::class, '--force' => true]);

        return self::SUCCESS;
    }

    protected function purgeDemoData(string $keepSlug): void
    {
        $doomed = Event::withTrashed()->where('slug', '!=', $keepSlug)->pluck('id');

        if ($doomed->isEmpty()) {
            $this->components->info('No demo events to remove.');

            return;
        }

        $this->components->warn(sprintf(
            'About to delete %d event(s), their tickets, and any guest customers left without tickets.',
            $doomed->count()
        ));

        if (! $this->option('force') && ! $this->confirm('Continue?', true)) {
            $this->components->info('Nothing was deleted.');

            return;
        }

        $ticketCount = Ticket::whereIn('event_id', $doomed)->count();

        DB::transaction(function () use ($doomed) {
            // Ticket actions and check-ins cascade; delete explicitly for clarity.
            DB::table('ticket_actions')->whereIn('event_id', $doomed)->delete();
            DB::table('check_ins')->whereIn('event_id', $doomed)->delete();
            DB::table('waiting_list')->whereIn('event_id', $doomed)->delete();
            Ticket::whereIn('event_id', $doomed)->delete();

            Event::withTrashed()->whereIn('id', $doomed)->get()->each->forceDelete();

            // Account-free customers created purely by those registrations.
            Customer::withTrashed()
                ->whereNull('user_id')
                ->whereDoesntHave('tickets')
                ->get()
                ->each->forceDelete();
        });

        $this->components->info(sprintf(
            'Removed %d event(s) and %d ticket(s).',
            $doomed->count(),
            $ticketCount
        ));
    }
}
