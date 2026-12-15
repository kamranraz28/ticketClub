<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <style>
        @page { margin: 0; size: 76.2mm 135.47mm; }
        html, body {
            margin: 0;
            padding: 0;
            width: 76.2mm;
            height: 135.47mm;
            font-family: 'DejaVu Sans', sans-serif;
        }
        .artwork {
            position: absolute;
            left: 0;
            top: 0;
            width: 76.2mm;
            height: 135.47mm;
        }
        .value {
            position: absolute;
            left: 27.51mm;
            color: #1B2338;
            font-size: 7pt;
            font-weight: bold;
            line-height: 1;
            white-space: nowrap;
        }
        /* Absolute positions keep every dynamic line's ink centred on its row. */
        .pass-title {
            position: absolute;
            left: 27.51mm;
            top: {{ $topTitle }}mm;
            width: 40mm;
            font-size: {{ $titleSize }}pt;
            font-weight: bold;
            line-height: 1;
            color: #B07A1E;
            white-space: nowrap;
        }
        .name {
            position: absolute;
            left: 27.51mm;
            font-size: {{ $nameSize }}pt;
            font-weight: bold;
            color: #B07A1E;
            line-height: 1;
            white-space: nowrap;
        }
        .includes {
            position: absolute;
            left: 27.51mm;
            top: {{ $includesTop }}mm;
            width: 39mm;
            font-size: {{ $includesSize }}pt;
            color: #1B2338;
            line-height: {{ $includesLineHeight }};
        }
        .registered {
            position: absolute;
            left: 27.51mm;
            font-size: 6.2pt;
            font-weight: bold;
            color: #1B2338;
            line-height: 1;
            white-space: nowrap;
        }
        .qr {
            position: absolute;
            left: 25.49mm;
            top: 84.75mm;
            width: 25.4mm;
            height: 25.4mm;
        }
    </style>
</head>
<body>
    <img class="artwork" src="{{ $background }}" alt="">

    <div class="pass-title">{{ $passTitle }}</div>

    <div class="value" style="top: {{ $topTicketNo }}mm;">{{ $ticketNo }}</div>
    <div class="name" style="top: {{ $topName }}mm;">{{ $name }}</div>
    <div class="value" style="top: {{ $topMobile }}mm;">{{ $phone }}</div>
    <div class="value" style="top: {{ $topNationality }}mm;">{{ $nationality }}</div>
    <div class="value" style="top: {{ $topTshirt }}mm;">{{ $tshirt }}</div>
    <div class="value" style="top: {{ $topCategory }}mm;">{{ $category }}</div>

    <div class="includes">
        @foreach($includesLines as $line)
            <div>{{ $line }}</div>
        @endforeach
    </div>

    <div class="registered" style="top: {{ $topRegistered }}mm;">{{ $registered }}</div>

    <img class="qr" src="{{ $qr }}" alt="QR">
</body>
</html>
