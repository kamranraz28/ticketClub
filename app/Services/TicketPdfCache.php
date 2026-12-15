<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\Event;
use App\Models\Ticket;
use Illuminate\Support\Facades\Storage;

/**
 * Tracks the PDF rendered for each ticket and decides when the saved copy has
 * gone stale because the ticket, customer or event data it prints has changed.
 */
class TicketPdfCache
{
    public function path(Ticket $ticket): string
    {
        return 'tickets/'.$ticket->uuid.'.pdf';
    }

    public function forget(Ticket $ticket): void
    {
        $disk = Storage::disk('public');
        $path = $this->path($ticket);

        if ($disk->exists($path)) {
            $disk->delete($path);
        }
    }

    public function forgetForCustomer(Customer $customer): void
    {
        $customer->tickets()
            ->select('id', 'uuid')
            ->chunkById(500, function ($tickets) {
                $tickets->each(fn (Ticket $ticket) => $this->forget($ticket));
            });
    }

    public function forgetForEvent(Event $event): void
    {
        $event->tickets()
            ->select('id', 'uuid')
            ->chunkById(500, function ($tickets) {
                $tickets->each(fn (Ticket $ticket) => $this->forget($ticket));
            });
    }

    /**
     * A saved PDF is stale when any source newer than the file could have
     * changed what it prints: the ticket design or the underlying data.
     */
    public function isStale(Ticket $ticket, int $fileModified): bool
    {
        return $fileModified < $this->latestSourceTimestamp($ticket);
    }

    private function latestSourceTimestamp(Ticket $ticket): int
    {
        $ticket->loadMissing(['customer', 'event']);

        $sources = [
            public_path(config('event.ticket_artwork', 'ticket-new.jpeg')),
            resource_path('views/pdf/ticket-artwork.blade.php'),
            resource_path('views/pdf/ticket.blade.php'),
            app_path('Services/PdfTicketService.php'),
        ];

        $timestamps = [];

        foreach ($sources as $file) {
            if (is_file($file)) {
                $timestamps[] = (int) filemtime($file);
            }
        }

        foreach ([
            $ticket->updated_at,
            $ticket->customer?->updated_at,
            $ticket->event?->updated_at,
        ] as $moment) {
            if ($moment) {
                $timestamps[] = (int) $moment->getTimestamp();
            }
        }

        return $timestamps === [] ? 0 : max($timestamps);
    }
}
