<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Ledger — {{ $selectedUser->name }}</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; padding: 20px; color: #24231f; font-family: Arial, Helvetica, sans-serif; }
        .sheet { max-width: 1000px; margin: 0 auto; }
        .toolbar { margin-bottom: 18px; text-align: center; }
        .toolbar button { padding: 10px 18px; border: 0; border-radius: 6px; color: #fff; background: #2c2a26; font-weight: 700; cursor: pointer; }
        h1 { margin: 0 0 5px; font-size: 24px; }
        .subtitle { margin-bottom: 20px; color: #68645c; font-size: 13px; }
        .summary { display: flex; justify-content: space-between; gap: 20px; margin-bottom: 18px; padding: 14px 16px; border: 1px solid #dcd7cb; border-radius: 8px; background: #f8f6f1; }
        .summary span { display: block; margin-bottom: 4px; color: #716b60; font-size: 10px; font-weight: 700; text-transform: uppercase; }
        .summary strong { font-size: 16px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 9px 10px; border: 1px solid #d5d2ca; text-align: left; font-size: 12px; }
        th { background: #f1efe9; }
        .right { text-align: right; }
        tfoot th { background: #e9e6de; }
        .empty { padding: 18px; text-align: center; color: #777; }
        @media print {
            body { padding: 0; }
            .toolbar { display: none; }
            .summary, th, tfoot th { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        }
        @media screen {
            body { background: #e7e5df; }
            .sheet { padding: 28px; border-radius: 8px; background: #fff; }
        }
    </style>
</head>
<body>
    <div class="toolbar"><button type="button" onclick="window.print()">Print / Save PDF</button></div>
    <main class="sheet">
        <h1>Darzi Shop — User Ledger</h1>
        <div class="subtitle">Generated {{ now()->format('d M Y, h:i A') }}</div>
        <div class="summary">
            <div>
                <span>Worker</span>
                <strong>{{ $selectedUser->name }} — {{ $selectedUser->roleLabel() }}</strong>
            </div>
            <div>
                <span>Period</span>
                <strong>{{ $rangeLabel }}</strong>
            </div>
            <div>
                <span>Paid / Due</span>
                <strong>{{ number_format($totalPaid, 2) }} / {{ number_format($totalDue, 2) }}</strong>
            </div>
        </div>
        <table>
            <thead>
                <tr>
                    <th style="width:6%;">Sr#</th>
                    <th style="width:16%;">DC No.</th>
                    <th style="width:12%;">Job</th>
                    <th style="width:14%;">Sale Date</th>
                    <th style="width:14%;">Work Date</th>
                    <th class="right" style="width:12%;">Price</th>
                    <th style="width:12%;">Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($entries as $key => $entry)
                    <tr>
                        <td>{{ $key + 1 }}</td>
                        <td>{{ $entry->sale?->bill_no ?? '-' }}</td>
                        <td>{{ ucfirst($entry->stage) }}</td>
                        <td>{{ $entry->sale?->date ? \Carbon\Carbon::parse($entry->sale->date)->format('d M Y') : '-' }}</td>
                        <td>{{ $entry->completed_at?->format('d M Y') ?? '-' }}</td>
                        <td class="right">{{ number_format((float) $entry->price, 2) }}</td>
                        <td>{{ $entry->isPaid() ? ('Paid '.$entry->paid_at?->format('d M Y')) : 'Unpaid' }}</td>
                    </tr>
                    @if (!empty($entry->imageGroups))
                        <tr>
                            <td colspan="7">
                                @foreach ($entry->imageGroups as $group)
                                    <div style="margin-bottom:8px;">
                                        <strong>{{ $group['label'] }}:</strong>
                                        @if (count($group['items']))
                                            @foreach ($group['items'] as $image)
                                                <img src="{{ $image['src'] }}" alt="" style="width:56px;height:56px;object-fit:cover;border:1px solid #ccc;margin:4px 4px 0 0;">
                                            @endforeach
                                        @else
                                            <span>No photos</span>
                                        @endif
                                    </div>
                                @endforeach
                            </td>
                        </tr>
                    @endif
                @empty
                    <tr><td colspan="7" class="empty">No completed work found for this user in the selected date range.</td></tr>
                @endforelse
            </tbody>
            <tfoot>
                <tr>
                    <th colspan="5" class="right">Total</th>
                    <th class="right">{{ number_format($totalPrice, 2) }}</th>
                    <th></th>
                </tr>
                <tr>
                    <th colspan="5" class="right">Paid</th>
                    <th class="right">{{ number_format($totalPaid, 2) }}</th>
                    <th></th>
                </tr>
                <tr>
                    <th colspan="5" class="right">Due</th>
                    <th class="right">{{ number_format($totalDue, 2) }}</th>
                    <th></th>
                </tr>
            </tfoot>
        </table>
    </main>
    <script>window.onload = () => window.print();</script>
</body>
</html>
