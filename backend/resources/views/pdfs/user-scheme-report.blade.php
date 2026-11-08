<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Personal Scheme Report</title>
    <style>
        body { font-family: DejaVu Sans, Arial, Helvetica, sans-serif; color: #111827; font-size: 11px; }
        .header { display:block; margin-bottom: 20px; border-bottom: 2px solid #111827; padding-bottom: 10px; }
        .title { font-size: 18px; font-weight: 800; text-transform: uppercase; }
        .muted { color: #6b7280; font-size: 10px; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { border: 1px solid #e5e7eb; padding: 8px; text-align: left; }
        th { background: #111827; color: #fff; font-size: 10px; text-transform: uppercase; }
        tfoot td { font-weight: bold; background: #f3f4f6; }
        .right { text-align: right; }
        .section-title { font-size: 14px; font-weight: 800; margin: 20px 0 10px; border-bottom: 1px solid #e5e7eb; padding-bottom: 4px; }
    </style>
</head>
<body>
    <div class="header">
        <table style="border:none; width: 100%;">
            <tr style="border:none;">
                <td style="border:none; width: 50%; vertical-align: top;">
                    <div class="title">Personal Scheme Report</div>
                    <div class="muted">Period: {{ $from ?? 'Start' }} to {{ $to ?? 'Now' }}</div>
                </td>
                <td style="border:none; width: 50%; text-align: right; vertical-align: top;">
                    <div><strong>{{ $user['name'] }}</strong></div>
                    <div class="muted">Membership ID: {{ $user['membership_number'] }}</div>
                    <div class="muted">Branch: {{ $user['branch'] }}</div>
                </td>
            </tr>
        </table>
    </div>

    <div class="section-title">Summary by Scheme</div>
    <table>
        <thead>
            <tr>
                <th>Scheme Name</th>
                <th class="right">Total Amount (₦)</th>
            </tr>
        </thead>
        <tbody>
            @foreach($schemes as $s)
                <tr>
                    <td>{{ $s['scheme_name'] }}</td>
                    <td class="right">{{ number_format($s['amount'], 2) }}</td>
                </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr>
                <td><strong>GRAND TOTAL</strong></td>
                <td class="right"><strong>₦{{ number_format($total_all, 2) }}</strong></td>
            </tr>
        </tfoot>
    </table>

    <div class="section-title">Transaction Details</div>
    <table>
        <thead>
            <tr>
                <th>Date</th>
                <th>Scheme</th>
                <th>Reference</th>
                <th class="right">Amount (₦)</th>
            </tr>
        </thead>
        <tbody>
            @foreach($contributions as $c)
                <tr>
                    <td>{{ $c->paid_at ? $c->paid_at->format('Y-m-d H:i') : $c->created_at->format('Y-m-d H:i') }}</td>
                    <td>{{ optional($c->scheme)->name }}</td>
                    <td>{{ $c->reference }}</td>
                    <td class="right">{{ number_format($c->amount, 2) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <p class="muted" style="margin-top:20px">Generated on {{ now()->format('Y-m-d H:i') }}</p>
</body>
</html>
