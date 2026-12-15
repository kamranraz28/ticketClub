<?php

namespace App\Jobs;

use App\Models\Ticket;
use App\Services\TicketService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

/**
 * Deliver the confirmed ticket over the active channel (email or SMS), off
 * the web request. The class name is historical: it now routes through
 * TicketService::deliver(), which reads the super-admin delivery setting.
 * Only confirmed tickets are delivered; anything else is dropped silently.
 */
class SendTicketEmail implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public array $backoff = [60, 300];

    public function __construct(public string $ticketUuid)
    {
    }

    public function handle(TicketService $tickets): void
    {
        $ticket = Ticket::where('uuid', $this->ticketUuid)->first();

        if (! $ticket || ! in_array($ticket->status, ['confirmed', 'redeemed'], true)) {
            return;
        }

        try {
            $tickets->deliver($ticket);
        } catch (\Throwable $e) {
            Log::error('Failed to deliver ticket', [
                'ticket_uuid' => $this->ticketUuid,
                'error' => $e->getMessage(),
            ]);

            $this->fail($e);
        }
    }

    public function failed(\Throwable $e): void
    {
        Log::error('Ticket delivery job exhausted retries', [
            'ticket_uuid' => $this->ticketUuid,
            'error' => $e->getMessage(),
        ]);
    }
}
