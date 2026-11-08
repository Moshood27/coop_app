<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contributions Report</title>
    <style>
        @page {
            margin: 0.5cm;
        }
        body {
            font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif;
            font-size: 10px;
            color: #333;
            line-height: 1.4;
        }
        .header {
            border-bottom: 2px solid #000;
            padding-bottom: 10px;
            margin-bottom: 20px;
        }
        .header table {
            width: 100%;
        }
        .header .logo-text {
            font-size: 24px;
            font-weight: bold;
            color: #1a56db;
        }
        .header .report-title {
            font-size: 18px;
            text-align: right;
            text-transform: uppercase;
            color: #111827;
        }
        .summary-box {
            background-color: #f9fafb;
            border: 1px solid #e5e7eb;
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 8px;
        }
        .summary-box table {
            width: 100%;
        }
        .summary-box td {
            width: 50%;
        }
        .summary-label {
            font-size: 8px;
            color: #6b7280;
            text-transform: uppercase;
            margin-bottom: 4px;
        }
        .summary-value {
            font-size: 14px;
            font-weight: bold;
            color: #111827;
        }
        .filters-info {
            font-size: 9px;
            color: #4b5563;
            margin-bottom: 10px;
        }
        table.transactions {
            width: 100%;
            border-collapse: collapse;
        }
        table.transactions th {
            background-color: #111827;
            color: #ffffff;
            text-align: left;
            padding: 8px;
            text-transform: uppercase;
            font-size: 8px;
        }
        table.transactions td {
            padding: 8px;
            border-bottom: 1px solid #e5e7eb;
            vertical-align: top;
        }
        table.transactions tr:nth-child(even) {
            background-color: #f3f4f6;
        }
        .text-right {
            text-align: right;
        }
        .footer {
            margin-top: 30px;
            font-size: 8px;
            color: #9ca3af;
            text-align: center;
            border-top: 1px solid #e5e7eb;
            padding-top: 10px;
        }
        .currency {
            font-family: DejaVu Sans, sans-serif;
        }
    </style>
</head>
<body>
    <div class="header">
        <table>
            <tr>
                <td>
                    <div class="logo-text">AT-TAQWA</div>
                    <div style="font-size: 10px; color: #6b7280;">Cooperative Management System</div>
                </td>
                <td>
                    <div class="report-title">Contributions Report</div>
                    <div style="text-align: right; font-size: 9px; color: #6b7280;">
                        Generated on {{ now()->format('F d, Y H:i:s') }}
                    </div>
                </td>
            </tr>
        </table>
    </div>

    <div class="filters-info">
        <strong>Report Parameters:</strong>
        Branch: {{ $branch }} |
        Period: {{ $filters['from_date'] ?? 'Start' }} to {{ $filters['to_date'] ?? 'End' }} |
        Scheme: {{ $schemeName }} |
        Status: {{ ucfirst($filters['status'] ?? 'All') }}
    </div>

    <div class="summary-box">
        <table>
            <tr>
                <td>
                    <div class="summary-label">Total Records</div>
                    <div class="summary-value">{{ count($reportData) }}</div>
                </td>
                <td>
                    <div class="summary-label">Total Amount</div>
                    <div class="summary-value"><span class="currency">₦</span>{{ number_format($totalAmount, 2) }}</div>
                </td>
            </tr>
        </table>
    </div>

    <table class="transactions">
        <thead>
            <tr>
                <th>Date</th>
                <th>Member / Branch</th>
                <th>Scheme</th>
                <th>Reference</th>
                <th>Status</th>
                <th class="text-right">Amount</th>
            </tr>
        </thead>
        <tbody>
            @foreach($reportData as $c)
                <tr>
                    <td>{{ $c->paid_at ? $c->paid_at->format('Y-m-d H:i') : $c->created_at->format('Y-m-d H:i') }}</td>
                    <td>
                        <strong>{{ $c->user?->full_name }}</strong><br>
                        <span style="color: #6b7280; font-size: 8px;">{{ $c->user?->membership_number }} | {{ $c->user?->branch?->name }}</span>
                    </td>
                    <td>{{ $c->scheme?->name }}</td>
                    <td style="font-family: monospace;">{{ $c->reference }}</td>
                    <td>
                        <span style="color: {{ $c->status === 'success' ? '#059669' : '#dc2626' }}; font-weight: bold;">
                            {{ ucfirst($c->status) }}
                        </span>
                    </td>
                    <td class="text-right">
                        <strong><span class="currency">₦</span>{{ number_format($c->amount, 2) }}</strong>
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="footer">
        This report was generated by {{ $generatedBy }} for official use. &copy; {{ date('Y') }} Cooperative Management System.
    </div>
</body>
</html>
