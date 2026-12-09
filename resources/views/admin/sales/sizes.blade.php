@php
    $customer = $sale->customer;
    $show = function ($value) {
        $value = trim((string) $value);
        return $value !== '' ? $value : '';
    };
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Size Sheet - {{ $customer->name ?? $sale->bill_no }}</title>
</head>
<body>
    <div class="no-print">
        <button type="button" onclick="window.print()">Print Size Sheet</button>
        <a href="{{ route('sales.index') }}">Back to Sales</a>
    </div>

    <div class="page">
        <div class="who">
            <div>CUSTOMER NAME: <strong>{{ $customer->name ?? '' }}</strong></div>
            <div>CONTACT. NO: <strong>{{ $customer->phone ?? '' }}</strong></div>
        </div>

        <svg class="sheet" viewBox="0 0 760 1040" xmlns="http://www.w3.org/2000/svg">
            <defs>
                <marker id="arrow" viewBox="0 0 10 10" refX="8" refY="5" markerWidth="7" markerHeight="7" orient="auto-start-reverse">
                    <path d="M0 1.2 L8.5 5 L0 8.8" fill="none" stroke="#111" stroke-width="1.4"/>
                </marker>
            </defs>

            {{-- dress --}}
            <g fill="#fff" stroke="#111" stroke-width="2" stroke-linejoin="round" stroke-linecap="round">
                <path d="M300 168
                         C300 132 340 120 370 142
                         C400 120 440 132 440 168
                         L446 186
                         L442 500
                         C442 516 298 516 298 500
                         L294 186 Z"/>
                <path d="M440 176
                         C470 168 484 192 478 214
                         C462 224 440 206 440 188 Z"/>
                <path d="M304 162
                         L268 180
                         L274 428
                         L304 436 Z"/>
                <path d="M332 168 Q370 198 408 168" fill="none"/>
                <line x1="300" y1="236" x2="440" y2="236"/>
                <line x1="299" y1="320" x2="441" y2="320"/>
                <line x1="298" y1="404" x2="442" y2="404"/>
            </g>

            {{-- pants, wide at the hem --}}
            <g fill="#fff" stroke="#111" stroke-width="2" stroke-linejoin="round">
                <path d="M300 640 L420 640 L470 980 L250 980 Z"/>
                <line x1="360" y1="640" x2="360" y2="980"/>
                <line x1="318" y1="662" x2="402" y2="662"/>
            </g>

            <g fill="#111" stroke="none" font-family="Arial, Helvetica, sans-serif" font-weight="700">
                <text x="370" y="118" text-anchor="middle" font-size="13" letter-spacing="1">TEERA</text>
                <text x="370" y="230" text-anchor="middle" font-size="13">CHEST</text>
                <text x="370" y="314" text-anchor="middle" font-size="13">WAIST</text>
                <text x="370" y="398" text-anchor="middle" font-size="13">HIPS</text>
                <text x="508" y="184" font-size="13">NECK</text>
                <text x="516" y="230" font-size="13">SHOULDERS</text>
                <text x="516" y="360" font-size="13">SIDE STITCH</text>
                <text x="78" y="300" text-anchor="middle" font-size="13">LENGTH</text>
                <text x="168" y="300" text-anchor="middle" font-size="12" transform="rotate(-90 168 300)">SLEEVES LENGTH</text>
                <text x="150" y="430" text-anchor="middle" font-size="12">SLEEVES</text>
                <text x="150" y="446" text-anchor="middle" font-size="12">OPENING</text>
                <text x="360" y="612" text-anchor="middle" font-size="13">WAIST</text>
                <text x="278" y="730" font-size="12">AASAN</text>
                <text x="274" y="830" font-size="12">THIGHS</text>
                <text x="332" y="968" text-anchor="middle" font-size="12">MORI</text>
                <text x="560" y="800" text-anchor="middle" font-size="13">LENGTH</text>
                <text x="688" y="36" font-size="14">W</text>
                <text x="688" y="62" font-size="14">F</text>
                <text x="688" y="88" font-size="14">D</text>
            </g>

            <g fill="none" stroke="#111" stroke-width="1.5">
                <line x1="332" y1="112" x2="352" y2="112"/>
                <line x1="388" y1="112" x2="408" y2="112"/>
                <line x1="504" y1="178" x2="452" y2="178" marker-end="url(#arrow)"/>
                <line x1="512" y1="224" x2="478" y2="210" marker-end="url(#arrow)"/>
                <line x1="512" y1="354" x2="444" y2="354" stroke-dasharray="2 3" marker-end="url(#arrow)"/>
                <line x1="118" y1="160" x2="118" y2="470" stroke-dasharray="2 3"/>
                <line x1="322" y1="606" x2="340" y2="606"/>
                <line x1="380" y1="606" x2="398" y2="606"/>
                <line x1="500" y1="660" x2="500" y2="970" stroke-dasharray="2 3"/>
                <rect x="656" y="20" width="18" height="18"/>
                <rect x="656" y="46" width="18" height="18"/>
                <rect x="656" y="72" width="18" height="18"/>
            </g>

            <g fill="#fff" stroke="#111" stroke-width="1.8">
                <circle cx="370" cy="48" r="24"/>
                <circle cx="370" cy="270" r="22"/>
                <circle cx="370" cy="354" r="22"/>
                <circle cx="370" cy="446" r="22"/>
                <circle cx="640" cy="224" r="24"/>
                <circle cx="640" cy="354" r="24"/>
                <circle cx="78" cy="340" r="24"/>
                <circle cx="196" cy="340" r="24"/>
                <circle cx="150" cy="478" r="24"/>
                <circle cx="360" cy="560" r="24"/>
                <circle cx="330" cy="748" r="22"/>
                <circle cx="318" cy="858" r="22"/>
                <circle cx="308" cy="940" r="22"/>
                <circle cx="560" cy="840" r="24"/>
            </g>
            <g fill="#111" font-family="Arial, Helvetica, sans-serif" font-size="13" font-weight="700" text-anchor="middle">
                <text x="370" y="53">{{ $show($customer->neck ?? '') }}</text>
                <text x="370" y="275">{{ $show($customer->chest ?? '') }}</text>
                <text x="370" y="359">{{ $show($customer->waist ?? '') }}</text>
                <text x="370" y="451">{{ $show($customer->hips ?? '') }}</text>
                <text x="640" y="229">{{ $show($customer->shoulders ?? '') }}</text>
                <text x="78" y="345">{{ $show($customer->length ?? '') }}</text>
                <text x="196" y="345">{{ $show($customer->sleeve_length ?? '') }}</text>
                <text x="150" y="483">{{ $show($customer->sleeve_opening ?? '') }}</text>
                <text x="360" y="565">{{ $show($customer->waist ?? '') }}</text>
                <text x="330" y="753">{{ $show($customer->Asaan ?? '') }}</text>
                <text x="318" y="863">{{ $show($customer->Thighs ?? '') }}</text>
                <text x="308" y="945">{{ $show($customer->mori ?? '') }}</text>
                <text x="560" y="845">{{ $show($customer->bottom_length ?? '') }}</text>
            </g>
        </svg>
    </div>

    <style>
        * { box-sizing: border-box; }
        html, body { margin: 0; background: #fff; color: #111; font-family: Arial, Helvetica, sans-serif; }
        @page { size: A4 portrait; margin: 0; }
        .no-print { width: 210mm; margin: 12px auto; display: flex; gap: 10px; }
        .no-print button, .no-print a {
            border: 0; background: #111; color: #fff; text-decoration: none;
            padding: 10px 16px; border-radius: 8px; font-weight: 700; font-size: 13px; cursor: pointer;
        }
        .page { width: 210mm; min-height: 297mm; margin: 0 auto; background: #fff; padding: 14mm 12mm 8mm; }
        .who { font-size: 18px; font-weight: 800; line-height: 1.55; letter-spacing: .2px; }
        .who strong { font-weight: 700; }
        .sheet { display: block; width: 100%; height: 250mm; }
        @media screen {
            body { background: #ececec; }
            .page { box-shadow: 0 8px 24px rgba(0,0,0,.12); }
        }
        @media print {
            .no-print { display: none !important; }
            body { background: #fff; }
            .page { box-shadow: none; }
        }
    </style>
    <script>window.onload = function () { window.print(); };</script>
</body>
</html>
