<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Scheme Branch Report</title>
    <style>
        body { font-family: DejaVu Sans, Arial, Helvetica, sans-serif; color: #111827; font-size: 8px; }
        .header { display:block; margin-bottom: 20px; border-bottom: 2px solid #111827; padding-bottom: 10px; }
        .title { font-size: 14px; font-weight: 800; text-transform: uppercase; }
        .muted { color: #6b7280; font-size: 8px; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { border: 1px solid #e5e7eb; padding: 4px; text-align: left; }
        th { background: #f3f4f6; color: #111827; font-weight: bold; text-transform: uppercase; }
        tfoot td { font-weight: bold; background: #f9fafb; }
        .right { text-align: right; }
        .center { text-align: center; }
        .branch-header { background: #e5e7eb; font-weight: bold; font-size: 10px; padding: 6px; }
        .grand-total { border-top: 2px solid #111827; font-weight: bold; background: #f3f4f6; font-size: 10px; }
    </style>
</head>
<body>
    <div class="header">
        <table style="border:none; width: 100%;">
            <tr style="border:none;">
                <td style="border:none; width: 50%; vertical-align: top;">
                    <div class="title">Scheme Branch Report</div>
                    <div class="muted">Period: {{ $from ?? 'Start' }} to {{ $to ?? 'Now' }}</div>
                </td>
                <td style="border:none; width: 50%; text-align: right; vertical-align: top;">
                    <div><strong>Organization Summary</strong></div>
                    <div class="muted">Generated: {{ now()->format('Y-m-d H:i') }}</div>
                </td>
            </tr>
        </table>
    </div>

    @foreach($branches as $branch)
        <div class="branch-header">{{ $branch['branch_name'] }}</div>
        <table>
            <thead>
                <tr>
                    <th>Member</th>
                    <th>Membership #</th>
                    @foreach($schemes as $scheme)
                        <th class="right">{{ $scheme['name'] }}</th>
                    @endforeach
                    <th class="right">Total</th>
                </tr>
            </thead>
            <tbody>
                @foreach($branch['members'] as $member)
                    <tr>
                        <td>{{ $member['member_name'] }}</td>
                        <td>{{ $member['membership_number'] }}</td>
                        @foreach($schemes as $scheme)
                            <td class="right">{{ $member['schemes'][$scheme['id']] > 0 ? number_format($member['schemes'][$scheme['id']], 0) : '-' }}</td>
                        @endforeach
                        <td class="right"><strong>{{ number_format($member['total'], 2) }}</strong></td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="2">Branch Totals</td>
                    @foreach($schemes as $scheme)
                        <td class="right">{{ number_format($branch['totals'][$scheme['id']], 0) }}</td>
                    @endforeach
                    <td class="right">{{ number_format($branch['branch_total'], 2) }}</td>
                </tr>
            </tfoot>
        </table>
        <div style="page-break-after: auto; margin-bottom: 20px;"></div>
    @endforeach

    @if(count($branches) > 1)
        <div class="grand-total" style="margin-top: 30px; padding: 10px;">
            <div style="margin-bottom: 10px;">ORGANIZATION GRAND TOTALS</div>
            <table>
                <thead>
                    <tr>
                        <th>Schemes</th>
                        @foreach($schemes as $scheme)
                            <th class="right">{{ $scheme['name'] }}</th>
                        @endforeach
                        <th class="right">Total</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>All Branches</td>
                        @foreach($schemes as $scheme)
                            <td class="right">{{ number_format($grand_totals[$scheme['id']], 0) }}</td>
                        @endforeach
                        <td class="right"><strong>{{ number_format($grand_total_all, 2) }}</strong></td>
                    </tr>
                </tbody>
            </table>
            <div style="margin-top: 10px;">
                Total Contributing Members: {{ $grand_total_members_count }}
            </div>
        </div>
    @endif
</body>
</html>
