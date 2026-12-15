<?php

namespace App\Services;

use App\Models\Ticket;
use App\Support\PhoneNumber;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;
use setasign\Fpdi\Fpdi;

class PdfTicketService
{
    public function generate(Ticket $ticket): string
    {
        $ticket->loadMissing([
            'event:id,title,start_date,end_date,venue_name,venue_address,event_type,banner_image,ticket_template_path,qr_x,qr_y,qr_size',
            'customer:id,first_name,last_name,email,phone,nationality,tshirt_size',
            'session:id,title,start_time,end_time,location',
        ]);

        if ($ticket->event->ticket_template_path) {
            try {
                return $this->generateFromTemplate($ticket);
            } catch (\Throwable $e) {
                report($e);
            }
        }

        $artwork = config('event.ticket_artwork');

        if ($artwork && is_file(public_path($artwork))) {
            try {
                return $this->generateFromArtwork($ticket);
            } catch (\Throwable $e) {
                report($e);
            }
        }

        return $this->generateDefault($ticket);
    }

    /**
     * Stamp the customer details and QR onto the designed JPG artwork.
     *
     * The 900x1600 design maps to a 76.2 x 135.47 mm page. Positions below are
     * measured from the artwork: label centres, the gold pass box, the includes
     * box and the QR frame. Dynamic text is centred on those anchors.
     */
    public function generateFromArtwork(Ticket $ticket): string
    {
        $ticket->loadMissing([
            'event:id,title,start_date,end_date',
            'customer:id,first_name,last_name,email,phone,nationality,tshirt_size',
            'guestCategory:id,name,slug',
        ]);

        $artwork = public_path(config('event.ticket_artwork', 'ticket-new.jpeg'));

        if (! is_file($artwork)) {
            throw new \RuntimeException('Ticket artwork not found.');
        }

        $categoryRow = $ticket->guest_category_id
            ? \App\Models\EventGuestCategory::where('event_id', $ticket->event_id)
                ->where('guest_category_id', $ticket->guest_category_id)
                ->first()
            : null;

        $benefits = $categoryRow?->benefits ?? [];

        $passTitle = strtoupper(trim((string) ($ticket->guestCategory?->name ?? $ticket->ticket_type))).' PASS';
        $titleSize = $this->fitFontSize($passTitle, 39.5, 0.72, 9.0, 15.0);

        $name = trim(($ticket->customer?->first_name ?? '').' '.($ticket->customer?->last_name ?? '')) ?: 'Guest';

        $nationality = $ticket->customer?->nationality;
        if ($nationality) {
            $nationality = \App\Models\Nationality::where('code', $nationality)->value('name') ?? $nationality;
        }

        $phone = $ticket->customer?->phone ?: '—';
        $normalizedPhone = PhoneNumber::normalize($phone);
        if ($normalizedPhone && strlen($normalizedPhone) === 11) {
            $phone = '+880 '.substr($normalizedPhone, 1, 4).'-'.substr($normalizedPhone, 5);
        }

        $line1 = [];
        if (! empty($benefits['gift_pack'])) {
            $line1[] = 'Gift pack';
        }
        if (! empty($benefits['tshirt'])) {
            $line1[] = 'T-shirt';
        }
        if (! empty($benefits['vip_dinner'])) {
            $line1[] = 'VIP dinner';
        }

        $line2 = [];
        if (! empty($benefits['meals'])) {
            $line2[] = 'Snacks & lunch';
        }
        $access = $benefits['program_access'] ?? null;
        if ($access === 'all') {
            $line2[] = 'All programs';
        } elseif ($access === 'selected') {
            $line2[] = 'Selected programs';
        }

        $includesLines = array_values(array_filter([
            implode(' • ', $line1),
            implode(' • ', $line2),
        ], fn (string $line) => $line !== ''));

        $registered = $ticket->registered_at
            ?? $ticket->approved_at
            ?? $ticket->created_at;

        $pdf = Pdf::loadView('pdf.ticket-artwork', [
            'background' => 'data:image/jpeg;base64,'.base64_encode(file_get_contents($artwork)),
            'qr' => 'data:image/png;base64,'.base64_encode(app(QrCodeService::class)->generatePngBinary($ticket)),
            'passTitle' => $passTitle,
            'titleSize' => $titleSize,
            'topTitle' => $this->topForCenter(356, $titleSize),
            'ticketNo' => 'BCS2026-'.str_pad((string) $ticket->id, 6, '0', STR_PAD_LEFT),
            'name' => $name,
            'nameSize' => $nameSize = $this->fitFontSize($name, 36.0, 0.72, 5.4, 9.0),
            'phone' => $phone,
            'nationality' => $nationality ?: '—',
            'tshirt' => $ticket->customer?->tshirt_size ?: '—',
            'category' => $ticket->guestCategory?->name ?? 'Pass',
            'includesLines' => $includesLines,
            'includesLineHeight' => 1.15,
            'includesTop' => count($includesLines) > 1 ? 67.62 : 68.88,
            'includesSize' => $this->fitFontSize(
                str_repeat('M', max(1, max(array_map('mb_strlen', $includesLines ?: [''])))),
                39.0,
                0.55,
                4.2,
                4.8
            ),
            'topTicketNo' => $this->topForCenter(449, 7.0),
            'topName' => $this->topForCenter(508.5, $nameSize),
            'topMobile' => $this->topForCenter(567, 7.0),
            'topNationality' => $this->topForCenter(625.5, 7.0),
            'topTshirt' => $this->topForCenter(683, 7.0),
            'topCategory' => $this->topForCenter(742.5, 7.0),
            'topRegistered' => $this->topForCenter(916, 6.2),
            'registered' => $registered
                ? $registered->timezone(config('app.timezone'))->format('d M Y, g:i A')
                : '—',
        ]);

        // 76.2mm x 135.47mm in points (1mm = 2.83465pt).
        $pdf->setPaper([0, 0, 216, 384]);

        $pdf->setOptions([
            'defaultFont' => 'DejaVu Sans',
            'isRemoteEnabled' => true,
            'isHtml5ParserEnabled' => true,
        ]);

        return $pdf->output();
    }

    /**
     * Pick a font size (pt) that keeps $text within $maxWidthMm, using an
     * approximate average glyph width for DejaVu Sans.
     */
    private function fitFontSize(string $text, float $maxWidthMm, float $charWidthEm, float $minPt, float $maxPt): float
    {
        $chars = max(1, mb_strlen($text));
        $mmPerPt = $chars * $charWidthEm * 0.3528;

        return round(max($minPt, min($maxPt, $maxWidthMm / $mmPerPt)), 1);
    }

    /**
     * CSS top (mm) that puts a text span's ink centre on an artwork anchor.
     *
     * The 900x1600 artwork maps to 216x384pt. DomPDF places the ink centre
     * about 0.677 x font-size below the element's top edge.
     */
    private function topForCenter(float $labelCenterPx, float $fontSizePt): float
    {
        $centerPt = $labelCenterPx * (384 / 1600);

        return round(($centerPt - 0.677 * $fontSizePt) / 2.83465, 2);
    }

    public function generateDefault(Ticket $ticket): string
    {
        $ticket->loadMissing([
            'event:id,title,start_date,end_date,venue_name,venue_address,event_type,banner_image',
            'customer:id,first_name,last_name,email,phone,nationality,tshirt_size',
            'guestCategory:id,name,slug',
            'session:id,title,start_time,end_time,location',
            'modules:id,code,name',
        ]);

        $qrTable = app(QrCodeService::class)->generateHtmlTable($ticket, 5);

        // A ticket covering every module of its event reads as full access
        // instead of a long list of all 15 doors.
        $eventModuleIds = $ticket->event
            ? $ticket->event->modules()->pluck('event_modules.id')->map(fn ($id) => (int) $id)->sort()->values()->all()
            : [];
        $coveredIds = $ticket->modules->pluck('id')->map(fn ($id) => (int) $id)->sort()->values()->all();
        $isFullAccess = $coveredIds !== [] && $coveredIds === $eventModuleIds;

        $categoryRow = $ticket->guest_category_id
            ? \App\Models\EventGuestCategory::where('event_id', $ticket->event_id)
                ->where('guest_category_id', $ticket->guest_category_id)
                ->first()
            : null;

        $pdf = Pdf::loadView('pdf.ticket', [
            'ticket' => $ticket,
            'qrTable' => $qrTable,
            'is_full_access' => $isFullAccess,
            'benefits' => $categoryRow?->benefits,
        ]);

        // Receipt slip: 100mm wide bill paper, single page.
        $pdf->setPaper([0, 0, 283.46, 453.54]);
        $pdf->setOptions([
            'defaultFont' => 'DejaVu Sans',
            'isRemoteEnabled' => true,
            'isHtml5ParserEnabled' => true,
        ]);

        return $pdf->output();
    }

    public function generateFromTemplate(Ticket $ticket): string
    {
        $event = $ticket->event;
        $templatePath = storage_path('app/public/' . $event->ticket_template_path);

        if (!is_file($templatePath)) {
            throw new \RuntimeException('Ticket template file not found.');
        }

        $pdf = new Fpdi('P', 'mm', 'A4');
        $pageCount = $pdf->setSourceFile($templatePath);
        $templateId = $pdf->importPage(1);
        $size = $pdf->getTemplateSize($templateId);

        $pdf->AddPage($size['orientation'], [$size['width'], $size['height']]);
        $pdf->useTemplate($templateId, 0, 0, $size['width'], $size['height']);

        // Stamp QR code into the reserved area
        $sizeMm = (float) ($event->qr_size ?: 40);

        $pageWidthMm = $size['orientation'] === 'P' ? $size['width'] : $size['height'];
        $pageHeightMm = $size['orientation'] === 'P' ? $size['height'] : $size['width'];

        // Default placement: top-right if coordinates not provided
        $x = $event->qr_x !== null ? (float) $event->qr_x : max(5, min($pageWidthMm - $sizeMm - 5, 25));
        $y = $event->qr_y !== null ? (float) $event->qr_y : max(5, min($pageHeightMm - $sizeMm - 5, 25));

        $pngBinary = app(QrCodeService::class)->generatePngBinary($ticket);
        $tmpFile = tempnam(sys_get_temp_dir(), 'qr') . '.png';
        file_put_contents($tmpFile, $pngBinary);

        $pdf->Image($tmpFile, $x, $y, $sizeMm, $sizeMm, 'PNG');

        @unlink($tmpFile);

        return $pdf->Output('S');
    }

    public function saveToFile(Ticket $ticket): string
    {
        $pdfContent = $this->generate($ticket);
        $filename = 'tickets/' . $ticket->uuid . '.pdf';
        $path = storage_path('app/public/' . $filename);

        $dir = dirname($path);
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        file_put_contents($path, $pdfContent);

        app(QrCodeService::class)->saveToFile($ticket);

        return $filename;
    }

    /**
     * Merge several tickets (each possibly template- or default-styled, with
     * different page sizes) into a single PDF.
     *
     * @param \Illuminate\Support\Collection<int, Ticket> $tickets
     */
    public function generateCombined($tickets): string
    {
        $pdf = new Fpdi();

        foreach ($tickets as $ticket) {
            $content = $this->generate($ticket);
            $tmpFile = tempnam(sys_get_temp_dir(), 'tix') . '.pdf';
            file_put_contents($tmpFile, $content);

            $pageCount = $pdf->setSourceFile($tmpFile);
            for ($page = 1; $page <= $pageCount; $page++) {
                $templateId = $pdf->importPage($page);
                $size = $pdf->getTemplateSize($templateId);
                $orientation = ($size['width'] > $size['height']) ? 'L' : 'P';
                $pdf->AddPage($orientation, [$size['width'], $size['height']]);
                $pdf->useTemplate($templateId);
            }

            @unlink($tmpFile);
        }

        if ($tickets->isEmpty()) {
            $pdf->AddPage();
        }

        return $pdf->Output('S');
    }

    public function getFilename(Ticket $ticket): string
    {
        $eventName = str_replace(' ', '-', $ticket->event->title ?? 'Event');
        $customerName = str_replace(' ', '-', ($ticket->customer->first_name ?? '') . '-' . ($ticket->customer->last_name ?? ''));
        return "Ticket-{$eventName}-{$customerName}.pdf";
    }
}
