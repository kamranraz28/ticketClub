<?php

namespace App\Services;

use App\Models\SystemConfig;
use App\Models\Ticket;
use App\Models\TicketAction;
use App\Notifications\TicketConfirmation;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class TicketService
{
    private $qrCodeService;

    private $pdfTicketService;

    private $pdfCache;

    public function __construct(
        QrCodeService $qrCodeService,
        PdfTicketService $pdfTicketService,
        TicketPdfCache $pdfCache
    ) {
        $this->qrCodeService = $qrCodeService;
        $this->pdfTicketService = $pdfTicketService;
        $this->pdfCache = $pdfCache;
    }

    public function find(string $uuid): ?Ticket
    {
        return Ticket::with([
            'event:id,title,start_date,end_date,venue_name,venue_address,event_type,banner_image',
            'customer',
            'session',
            'approver:id,name',
            'rejecter:id,name',
        ])->where('uuid', $uuid)->first();
    }

    public function getHistory(Ticket $ticket): Collection
    {
        return TicketAction::where('ticket_id', $ticket->id)
            ->with(['actor:id,name'])
            ->latest()
            ->get();
    }

    public function generateQrCode(Ticket $ticket): string
    {
        $path = $this->qrCodeService->saveToFile($ticket);

        $ticket->update(['qr_code_path' => $path]);

        return $path;
    }

    public function getQrCodeSvg(Ticket $ticket): string
    {
        return $this->qrCodeService->generate($ticket);
    }

    public function generatePdf(Ticket $ticket): string
    {
        return $this->pdfTicketService->generate($ticket);
    }

    public function generateAndSavePdf(Ticket $ticket): string
    {
        // Record the QR path first: the ticket observer forgets any cached PDF
        // on update, so the fresh file must be written afterwards to survive.
        $ticket->update(['qr_code_path' => $this->qrCodeService->saveToFile($ticket)]);

        return $this->pdfTicketService->saveToFile($ticket);
    }

    public function downloadPdf(Ticket $ticket)
    {
        $filename = $this->pdfTicketService->getFilename($ticket);
        $headers = [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ];

        // Thousands of re-downloads must not re-render DomPDF/FPDI each
        // time — the file saved at confirmation/email time is reused until
        // the ticket design itself changes.
        if ($path = $this->getTicketPdfPath($ticket)) {
            return Storage::disk('public')->download($path, $filename, $headers);
        }

        // Regenerate and cache the new design so the next download is cheap.
        $path = $this->generateAndSavePdf($ticket);

        return Storage::disk('public')->download($path, $filename, $headers);
    }

    public function sendEmail(Ticket $ticket): void
    {
        $customer = $ticket->customer;
        if (! $customer || ! $customer->email) {
            throw new \RuntimeException('Customer email not available.');
        }

        $pdfPath = $this->generateAndSavePdf($ticket);

        Notification::route('mail', $customer->email)
            ->notify(new TicketConfirmation($ticket, $pdfPath));
    }

    /**
     * Deliver the confirmed ticket over the channel chosen by the super admin
     * in Settings → General → Ticket Delivery Channel.
     */
    public function deliver(Ticket $ticket): void
    {
        $channel = SystemConfig::getValue(
            'general.ticket_delivery_channel',
            config('event.ticket_delivery_channel', 'email')
        );

        if ($channel === 'sms') {
            $this->sendSms($ticket);

            return;
        }

        if ($channel === 'both') {
            $this->deliverBoth($ticket);

            return;
        }

        $this->sendEmail($ticket);
    }

    /**
     * "Both" channel: SMS first, then email. An SMS failure must not stop the
     * email; a successful SMS is recorded so a job retry (after an email
     * failure) does not send it twice.
     */
    protected function deliverBoth(Ticket $ticket): void
    {
        if (! data_get($ticket->metadata, 'delivery.sms_sent_at')) {
            try {
                $this->sendSms($ticket);

                $metadata = $ticket->metadata ?? [];
                $metadata['delivery']['sms_sent_at'] = now()->toIso8601String();
                $ticket->metadata = $metadata;
                $ticket->saveQuietly();
            } catch (\Throwable $e) {
                report($e);
            }
        }

        $this->sendEmail($ticket);
    }

    public function sendSms(Ticket $ticket): void
    {
        $customer = $ticket->customer;
        if (! $customer || ! $customer->phone) {
            throw new \RuntimeException('Customer phone not available.');
        }

        $ticket->loadMissing(['event', 'guestCategory']);

        $message = sprintf(
            'TicketClub: %s confirmed. Pass: %s. View ticket: %s',
            Str::limit($ticket->event?->title ?? 'Your event', 45),
            $ticket->guestCategory?->name ?? ucfirst((string) $ticket->ticket_type),
            route('tickets.public.success', $ticket->uuid)
        );

        app(SmsService::class)->send($customer->phone, $message);
    }

    public function getTicketPdfPath(Ticket $ticket): ?string
    {
        $path = $this->pdfCache->path($ticket);
        $disk = Storage::disk('public');

        if (! $disk->exists($path)) {
            return null;
        }

        // A cached PDF is only valid while it is newer than the ticket design
        // and the ticket/customer/event data it prints. Anything newer forces
        // a re-render, so edits can never serve the previous ticket.
        if ($this->pdfCache->isStale($ticket, $disk->lastModified($path))) {
            return null;
        }

        return $path;
    }

    private function logAction(Ticket $ticket, string $action, $notes = null): void
    {
        TicketAction::create([
            'ticket_id' => $ticket->id,
            'event_id' => $ticket->event_id,
            'customer_id' => $ticket->customer_id,
            'action' => $action,
            'actor_id' => auth()->id(),
            'notes' => $notes,
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
        ]);
    }
}
