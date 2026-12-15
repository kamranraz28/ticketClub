<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <style>
        @page { margin: 0; padding: 0; }
        body {
            font-family: 'DejaVu Sans', sans-serif;
            margin: 0;
            padding: 0;
            background: #ffffff;
            color: #111111;
            font-size: 10px;
        }
        .slip { width: 100%; padding: 12px 12px 14px 12px; }
        .center { text-align: center; }
        .brand {
            font-size: 9px;
            letter-spacing: 3px;
            text-transform: uppercase;
            color: #555555;
        }
        .event-title {
            font-size: 14px;
            font-weight: bold;
            margin: 4px 0 0 0;
            line-height: 1.25;
        }
        .sep {
            border-top: 1px dashed #111111;
            margin: 8px 0;
        }
        table.rows { width: 100%; border-collapse: collapse; }
        table.rows td {
            padding: 2.5px 0;
            vertical-align: top;
            font-size: 10px;
        }
        table.rows td.k {
            color: #555555;
            width: 32%;
            padding-right: 6px;
        }
        table.rows td.v { font-weight: bold; word-wrap: break-word; }
        .ticket-no { font-size: 8.5px; font-weight: normal; word-wrap: break-word; }
        .module-line { display: block; }
        .qr-wrap { background: #ffffff; padding: 8px; }
        .qr-caption {
            font-size: 9px;
            color: #333333;
            margin-top: 4px;
        }
        .foot {
            font-size: 8px;
            color: #555555;
            margin-top: 2px;
        }
    </style>
</head>
<body>
    <div class="slip">
        <div class="center">
            <div class="brand">TicketClub</div>
            <div class="event-title">{{ $ticket->event->title ?? 'Event Ticket' }}</div>
        </div>

        <div class="sep"></div>

        <table class="rows">
            <tr>
                <td class="k">Ticket No</td>
                <td class="v ticket-no">{{ $ticket->qr_code }}</td>
            </tr>
            <tr>
                <td class="k">Customer</td>
                <td class="v">{{ trim(($ticket->customer->first_name ?? '') . ' ' . ($ticket->customer->last_name ?? '')) ?: 'N/A' }}</td>
            </tr>
            <tr>
                <td class="k">Mobile</td>
                <td class="v">{{ $ticket->customer->phone ?? 'N/A' }}</td>
            </tr>
            @if(!empty($ticket->customer->nationality))
            <tr>
                <td class="k">Nationality</td>
                <td class="v">{{ $ticket->customer->nationality }}</td>
            </tr>
            @endif
            @if(!empty($ticket->customer->tshirt_size))
            <tr>
                <td class="k">T-Shirt</td>
                <td class="v">{{ $ticket->customer->tshirt_size }}</td>
            </tr>
            @endif
            @if($ticket->guestCategory)
            <tr>
                <td class="k">Category</td>
                <td class="v">{{ $ticket->guestCategory->name }}</td>
            </tr>
            @endif
            @php
                $benefitLines = [];
                if (!empty($benefits['gift_pack'])) $benefitLines[] = 'Gift pack';
                if (!empty($benefits['tshirt'])) $benefitLines[] = 'T-shirt';
                if (!empty($benefits['meals'])) $benefitLines[] = 'Snacks & lunch';
                if (($benefits['program_access'] ?? null) === 'all') $benefitLines[] = 'All programs';
                elseif (($benefits['program_access'] ?? null) === 'selected') $benefitLines[] = 'Selected programs';
                if (!empty($benefits['vip_dinner'])) $benefitLines[] = 'VIP dinner';
            @endphp
            @if($benefitLines)
            <tr>
                <td class="k">Includes</td>
                <td class="v">{{ implode(' · ', $benefitLines) }}</td>
            </tr>
            @endif
            @if($ticket->addOns->isNotEmpty())
            <tr>
                <td class="k">Add-Ons</td>
                <td class="v">
                    @foreach($ticket->addOns as $a)
                        <span class="module-line">{{ $a->pivot->name ?? $a->name }} — BDT {{ number_format((float) ($a->pivot->price ?? $a->price), 2) }}</span>
                    @endforeach
                </td>
            </tr>
            @endif
            <tr>
                <td class="k">Registered</td>
                <td class="v">{{ $ticket->registered_at ? $ticket->registered_at->format('d M Y, h:i A') : 'N/A' }}</td>
            </tr>
        </table>

        <div class="sep"></div>

        <div class="center">
            <div class="qr-wrap">{!! $qrTable !!}</div>
            <div class="qr-caption">Show this QR at entry</div>
        </div>

        <div class="sep"></div>

        <div class="center foot">
            <div>Powered by Synergy Interface Ltd.</div>
        </div>
    </div>
</body>
</html>
