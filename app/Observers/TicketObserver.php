<?php

namespace App\Observers;

use App\Models\Ticket;
use App\Services\SettingsService;
use App\Services\TicketPdfCache;

/**
 * Invalidates cached settings after a ticket changes.
 *
 * This deliberately forgets a single key instead of calling Cache::flush().
 * A full flush also wipes the rate limiter's counters, so any request that
 * writes a ticket and is throttled (e.g. re-sending a ticket from the public
 * tracking page) would have its own throttle counter deleted mid-request and
 * the limit would never be reached.
 */
class TicketObserver
{
    public function __construct(
        private SettingsService $settings,
        private TicketPdfCache $pdfCache
    ) {}

    public function created(Ticket $ticket): void
    {
        $this->settings->clearCache();
    }

    public function updated(Ticket $ticket): void
    {
        $this->settings->clearCache();
        $this->pdfCache->forget($ticket);
    }

    public function deleted(Ticket $ticket): void
    {
        $this->settings->clearCache();
        $this->pdfCache->forget($ticket);
    }

    public function forceDeleted(Ticket $ticket): void
    {
        $this->settings->clearCache();
        $this->pdfCache->forget($ticket);
    }
}
