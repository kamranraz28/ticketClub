<?php

namespace App\Observers;

use App\Models\Customer;
use App\Services\SettingsService;
use App\Services\TicketPdfCache;

/**
 * Invalidates cached settings after a customer changes.
 *
 * Forgets one key rather than calling Cache::flush() — see TicketObserver for
 * why a full flush is not safe.
 */
class CustomerObserver
{
    public function __construct(
        private SettingsService $settings,
        private TicketPdfCache $pdfCache
    ) {}

    public function created(Customer $customer): void
    {
        $this->settings->clearCache();
    }

    public function updated(Customer $customer): void
    {
        $this->settings->clearCache();
        $this->pdfCache->forgetForCustomer($customer);
    }

    public function deleted(Customer $customer): void
    {
        $this->settings->clearCache();
    }

    public function restored(Customer $customer): void
    {
        $this->settings->clearCache();
    }

    public function forceDeleted(Customer $customer): void
    {
        $this->settings->clearCache();
    }
}
