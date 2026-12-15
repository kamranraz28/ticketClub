<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class ClearTicketPdfCache extends Command
{
    protected $signature = 'tickets:clear-pdf-cache';

    protected $description = 'Delete cached ticket PDFs so the next download is re-rendered from current data.';

    public function handle(): int
    {
        $disk = Storage::disk('public');

        $files = collect($disk->files('tickets'))
            ->reject(fn (string $file) => basename($file) === '.gitignore');

        if ($files->isEmpty()) {
            $this->info('No cached ticket PDFs found.');

            return self::SUCCESS;
        }

        $disk->delete($files->all());

        $this->info("Cleared {$files->count()} cached ticket PDF(s).");

        return self::SUCCESS;
    }
}
