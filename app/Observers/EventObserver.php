<?php

namespace App\Observers;

use App\Models\Event;
use App\Services\SettingsService;
use App\Services\TicketPdfCache;

/**
 * Invalidates cached settings after an event changes.
 *
 * Forgets one key rather than calling Cache::flush() — see TicketObserver for
 * why a full flush is not safe.
 */
class EventObserver
{
    public function __construct(
        private SettingsService $settings,
        private TicketPdfCache $pdfCache
    ) {}

    public function created(Event $event): void
    {
        $this->settings->clearCache();
    }

    public function updated(Event $event): void
    {
        $this->settings->clearCache();
        $this->pdfCache->forgetForEvent($event);
    }

    public function deleted(Event $event): void
    {
        $this->settings->clearCache();
    }

    public function restored(Event $event): void
    {
        $this->settings->clearCache();
    }

    public function forceDeleted(Event $event): void
    {
        $this->settings->clearCache();
    }
}
