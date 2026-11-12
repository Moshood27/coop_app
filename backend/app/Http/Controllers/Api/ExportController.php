<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\Contribution;
use App\Models\QardHasan;
use App\Models\QardHasanRepayment;
use App\Models\StoreOrder;
use App\Models\WalletTransaction;
use App\Services\AccountingReportService;
use App\Models\Scheme;
use App\Models\User;
use App\Services\PassbookService;
use App\Services\ZakatService;
use App\Exports\UserSchemeReportExport;
use App\Exports\ContributionReportExport;
use App\Exports\WalletTransactionReportExport;
use Maatwebsite\Excel\Facades\Excel;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class ExportController extends Controller
{
    protected $zakatService;
    protected $passbookService;

    public function __construct(ZakatService $zakatService, PassbookService $passbookService)
    {
        $this->zakatService = $zakatService;
        $this->passbookService = $passbookService;
    }

    public function downloadPassbook(Request $request)
    {
        // Ensure user is authenticated (Sanctum)
        $user = $request->user();
        if (! $user) {
            return response()->json(['message' => 'Unauthenticated. Please login again.'], 401);
        }

        try {
            // Allow optional year filter to reduce payload size (defaults to current year)
            $year = (int) $request->integer('year', now()->year);

            $passbookData = $this->passbookService->getPassbookData($user, $year);

            $data = [
                'user' => $user,
                'branch' => optional($user->branch)->name,
                'year' => $year,
                'contributions' => $passbookData['year_contributions'],
                'matrix' => $passbookData['matrix'],
                'month_labels' => $passbookData['month_labels'],
                'grand_total' => $passbookData['grand_total'],
                'bf_total' => $passbookData['bf_total'],
            ];

            $pdf = Pdf::setOptions(['isHtml5ParserEnabled' => false])->loadView('pdfs.passbook', $data);
            return $pdf->download($this->sanitizeFilename('Coop_Statement_' . $user->membership_number . '.pdf'));
        } catch (\Throwable $e) {
            \Log::error('downloadPassbook error', ['exception' => $e->getMessage()]);
            return response()->json(['message' => 'Unable to generate PDF at the moment. Please try again later.'], 422);
        }
    }

    public function downloadPassbookCsv(Request $request)
    {
        $user = $request->user();
        if (!$user) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        try {
            $year = (int) $request->integer('year', now()->year);
            $passbookData = $this->passbookService->getPassbookData($user, $year);

            $filename = $this->sanitizeFilename('Passbook_' . $year . '_' . $user->membership_number . '.csv');
            $headers = [
                'Content-Type' => 'text/csv',
                'Content-Disposition' => "attachment; filename=\"$filename\"",
            ];

            $callback = function () use ($passbookData) {
                $file = fopen('php://output', 'w');

                // Header
                $header = array_merge(['Scheme', 'BF'], $passbookData['month_labels'], ['Total']);
                fputcsv($file, $header);

                foreach ($passbookData['matrix'] as $row) {
                    $months = [];
                    for ($i = 1; $i <= 12; $i++) {
                        $months[] = number_format((float) ($row['months'][$i] ?? 0), 2, '.', '');
                    }
                    $name = $row['scheme_name'];
                    if ($row['is_exceptional'] ?? false) {
                        $name .= ' (Exceptional)';
                    }
                    fputcsv($file, array_merge(
                        [$name, number_format((float) $row['bf'], 2, '.', '')],
                        $months,
                        [number_format((float) $row['total'], 2, '.', '')]
                    ));
                }

                // Grand Total
                $grandTotalRow = ['GRAND TOTAL', number_format((float) $passbookData['bf_total'], 2, '.', '')];
                for ($i = 1; $i <= 12; $i++) {
                    $monthlyTotal = 0;
                    foreach ($passbookData['matrix'] as $row) {
                        if ($row['is_exceptional'] ?? false) continue;
                        $monthlyTotal += (float) ($row['months'][$i] ?? 0);
                    }
                    $grandTotalRow[] = number_format($monthlyTotal, 2, '.', '');
                }
                $grandTotalRow[] = number_format((float) $passbookData['grand_total'], 2, '.', '');
                fputcsv($file, $grandTotalRow);

                fclose($file);
            };

            return response()->stream($callback, 200, $headers);
        } catch (\Throwable $e) {
            \Log::error('downloadPassbookCsv error', ['exception' => $e->getMessage()]);
            return response()->json(['message' => 'Unable to generate CSV.'], 422);
        }
    }

    public function downloadStatement(Request $request)
    {
        $user = $request->user();
        if (! $user) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        try {
            $format = strtolower((string) $request->query('format', 'pdf'));
            $sixMonthsAgo = now()->subMonths(6)->startOfDay();

            // Calculate opening balance
            $openingBalance = (float) WalletTransaction::where('user_id', $user->id)
                ->where('created_at', '<', $sixMonthsAgo)
                ->selectRaw("SUM(CASE WHEN type = 'credit' THEN amount ELSE -amount END) as balance")
                ->value('balance') ?? 0.0;

            $transactions = WalletTransaction::where('user_id', $user->id)
                ->where('created_at', '>=', $sixMonthsAgo)
                ->orderBy('created_at', 'asc')
                ->get();

            $data = [
                'user' => $user,
                'branch' => optional($user->branch)->name,
                'transactions' => $transactions,
                'opening_balance' => $openingBalance,
                'period' => [
                    'from' => $sixMonthsAgo->format('Y-m-d'),
                    'to' => now()->format('Y-m-d'),
                ],
            ];

            if ($format === 'csv') {
                return $this->generateStatementCsv($data);
            }

            $pdf = Pdf::setOptions(['isHtml5ParserEnabled' => false])->loadView('pdfs.bank_statement', $data);
            return $pdf->download($this->sanitizeFilename('Statement_' . $user->membership_number . '.pdf'));
        } catch (\Throwable $e) {
            \Log::error('downloadStatement error', ['exception' => $e->getMessage()]);
            return response()->json(['message' => 'Unable to generate export at the moment.'], 422);
        }
    }

    private function generateStatementCsv(array $data)
    {
        $user = $data['user'];
        $transactions = $data['transactions'];
        $openingBalance = $data['opening_balance'];

        $filename = $this->sanitizeFilename('Statement_' . $user->membership_number . '.csv');
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"$filename\"",
        ];

        $callback = function () use ($transactions, $openingBalance, $data) {
            $file = fopen('php://output', 'w');
            fputcsv($file, ['Date', 'Description', 'Reference', 'Credit', 'Debit', 'Balance'], ",", "\"", "\\");

            $currentBalance = (float) $openingBalance;
            fputcsv($file, [$data['period']['from'], 'OPENING BALANCE', '-', '-', '-', number_format($currentBalance, 2, '.', '')], ",", "\"", "\\");

            foreach ($transactions as $tx) {
                $isCredit = strtolower((string) $tx->type) === 'credit';
                $amt = (float) $tx->amount;
                $currentBalance += ($isCredit ? $amt : -$amt);

                $desc = ucwords(str_replace('_', ' ', (string) $tx->source));
                if ($tx->source === 'p2p_transfer') {
                    $meta = $tx->meta;
                    if ($isCredit && isset($meta['from_name'])) {
                        $desc .= " from " . $meta['from_name'];
                    } elseif (!$isCredit && isset($meta['to_name'])) {
                        $desc .= " to " . $meta['to_name'];
                    }
                }

                fputcsv($file, [
                    $tx->created_at->format('d-m-Y H:i'),
                    $desc,
                    $tx->reference,
                    $isCredit ? number_format($amt, 2, '.', '') : '',
                    ! $isCredit ? number_format($amt, 2, '.', '') : '',
                    number_format($currentBalance, 2, '.', ''),
                ], ",", "\"", "\\");
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    public function downloadLoanSchedule(Request $request, int $id)
    {
        // Increase execution time to 2 minutes for this specific request
        set_time_limit(120);
        $user = $request->user();

        $loan = QardHasan::query()
            ->where('id', $id)
            ->where('user_id', $user->id)
            ->firstOrFail();

        $repayments = QardHasanRepayment::query()
            ->where('qard_hasan_id', $loan->id)
            ->where('status', 'success')
            ->orderBy('paid_at')
            ->get();

        $paidTotal = max((float) $loan->paid_amount, (float) $repayments->sum('amount'));

        // Build schedule using shared model logic
        $baseSchedule = $loan->generateInstallmentSchedule();
        $schedule = [];
        $balance = (float) $loan->principal_amount;

        foreach ($baseSchedule as $item) {
            $applied = min((float)$item['amount'], $balance);
            $schedule[] = [
                'sequence' => $item['index'],
                'due_date' => $item['due_date'],
                'installment_amount' => round($applied, 2),
            ];
            $balance -= $applied;
        }

        // Ensure schedule is ascending by due_date BEFORE applying repayments
        usort($schedule, fn($a, $b) => strcmp($a['due_date'], $b['due_date']));

        // Mark paid installments by applying repayments in order
        $remainingToApply = $paidTotal;
        foreach ($schedule as &$item) {
            if ($remainingToApply <= 0) {
                $item['status'] = 'pending';
                $item['paid_amount'] = 0.0;
                continue;
            }
            $apply = min($item['installment_amount'], $remainingToApply);
            $remainingToApply -= $apply;
            $item['paid_amount'] = round($apply, 2);
            $item['status'] = $apply >= $item['installment_amount'] ? 'paid' : 'partial';
        }
        unset($item);

        $data = [
            'user' => $user,
            'loan' => $loan,
            'schedule' => $schedule,
            'paid_total' => $paidTotal,
            'remaining_principal' => round(max(0.0, (float) $loan->principal_amount - $paidTotal), 2),
        ];

        $pdf = Pdf::setOptions(['isHtml5ParserEnabled' => false])->loadView('pdfs.loan_schedule', $data);
        $filename = $this->sanitizeFilename('Loan_Schedule_' . $loan->qard_id_string . '.pdf');
        return $pdf->download($filename);
    }

    public function downloadLoanAgreement(Request $request, int $id)
    {
        set_time_limit(120);
        $user = $request->user();

        $q = QardHasan::query()->where('id', $id);

        // If not admin, restrict to own loan
        if (!$user->is_admin) {
            $q->where('user_id', $user->id);
        }

        $loan = $q->firstOrFail();
        $borrower = $loan->user;

        // Generate schedule (simplified for agreement)
        $interval = strtolower((string) $loan->interval);
        $cursor = ($loan->approved_at ?: ($loan->created_at ?: now()))->copy();

        $add = function ($date) use ($interval) {
            return match ($interval) {
                'weekly' => $date->copy()->addWeek(),
                'daily' => $date->copy()->addDay(),
                'quarterly' => $date->copy()->addQuarter(),
                'yearly' => $date->copy()->addYear(),
                default => $date->copy()->addMonth(),
            };
        };

        $schedule = [];
        $balance = (float) $loan->principal_amount;
        $installment = (float) $loan->per_installment;
        $totalInstallments = (int) $loan->total_installments;

        for ($i = 1; $i <= $totalInstallments; $i++) {
            $cursor = $add($cursor);
            $applied = min($installment, $balance);
            $schedule[] = [
                'sequence' => $i,
                'due_date' => $cursor->toDateString(),
                'installment_amount' => round($applied, 2),
            ];
            $balance -= $applied;
        }

        $data = [
            'user' => $borrower,
            'loan' => $loan,
            'schedule' => $schedule,
        ];

        $pdf = Pdf::setOptions(['isHtml5ParserEnabled' => false])->loadView('pdfs.loan_agreement', $data);
        $filename = $this->sanitizeFilename('Loan_Agreement_' . $loan->qard_id_string . '.pdf');
        return $pdf->download($filename);
    }

    public function downloadMurabahahAgreement(Request $request, int $id)
    {
        set_time_limit(120);
        $user = $request->user();

        $q = StoreOrder::with('items')->where('id', $id);

        // If not admin, restrict to own order
        if (!$user->is_admin) {
            $q->where('user_id', $user->id);
        }

        $order = $q->firstOrFail();

        $meta = is_array($order->meta) ? $order->meta : [];
        if (($meta['financing']['type'] ?? null) !== 'murabaha') {
            return response()->json(['message' => 'This order is not under Murabahah financing'], 422);
        }

        $data = [
            'user' => $order->user,
            'order' => $order,
        ];

        $pdf = Pdf::setOptions(['isHtml5ParserEnabled' => false])->loadView('pdfs.murabahah_agreement', $data);
        $filename = $this->sanitizeFilename('Murabahah_Agreement_' . $order->reference . '.pdf');
        return $pdf->download($filename);
    }

    public function downloadDividend(Request $request, int $year)
    {
        try {
            $user = $request->user();
            $rate = (float) config('coop.dividend_rate', env('DIVIDEND_RATE', 0.05));

            $totalSavings = (float) Contribution::query()
                ->where('user_id', $user->id)
                ->where('status', 'success')
                ->whereYear('created_at', $year)
                ->whereHas('scheme', function($query) {
                    $query->where('active', true);
                })
                ->sum('amount');

            $dividend = round($totalSavings * $rate, 2);

            $data = [
                'user' => $user,
                'year' => $year,
                'total_savings' => $totalSavings,
                'rate' => $rate,
                'dividend' => $dividend,
            ];

            $pdf = Pdf::loadView('pdfs.dividend', $data)->setOptions(['isHtml5ParserEnabled' => false]);
            $filename = $this->sanitizeFilename('Dividend_Statement_' . $year . '_' . $user->membership_number . '.pdf');
            return $pdf->download($filename);
        } catch (\Throwable $e) {
            \Log::error('downloadDividend error', ['exception' => $e->getMessage()]);
            return response()->json(['message' => 'Unable to generate Dividend PDF at the moment.'], 422);
        }
    }

    public function downloadAppropriation(Request $request, int $year)
    {
        /** @var AccountingReportService $svc */
        $svc = app(AccountingReportService::class);
        $from = Carbon::create($year, 1, 1)->toDateString();
        $to = Carbon::create($year, 12, 31)->toDateString();
        $data = $svc->buildAppropriationAccount($from, $to);
        $data['user'] = $request->user();
        $data['year'] = $year;
        $pdf = Pdf::setOptions(['isHtml5ParserEnabled' => false])->loadView('pdfs.appropriation', $data);
        $filename = $this->sanitizeFilename('Appropriation_Account_' . $year . '.pdf');
        return $pdf->download($filename);
    }

    public function downloadFinancials(Request $request, int $year)
    {
        /** @var AccountingReportService $svc */
        $svc = app(AccountingReportService::class);
        $from = Carbon::create($year, 1, 1)->toDateString();
        $to = Carbon::create($year, 12, 31)->toDateString();
        $ie = $svc->buildIncomeAndExpenditure($from, $to);
        $bs = $svc->buildBalanceSheet($to);
        $data = [
            'user' => $request->user(),
            'year' => $year,
            'income_expenditure' => $ie,
            'balance_sheet' => $bs,
        ];
        $pdf = Pdf::setOptions(['isHtml5ParserEnabled' => true, 'isRemoteEnabled' => true])->loadView('pdfs.financials', $data);
        $filename = $this->sanitizeFilename('Financial_Statements_' . $year . '.pdf');
        return $pdf->download($filename);
    }

    public function downloadWalletReceipt(Request $request, int $id)
    {
        $user = $request->user();
        // Only allow member to download their own receipts
        $tx = WalletTransaction::where('id', $id)->where('user_id', $user->id)->first();
        if (!$tx) {
            return response()->json(['message' => 'Transaction not found'], 404);
        }

        // Build data for receipt
        $branch = optional($user->branch)->name;
        $data = [
            'user' => $user,
            'branch' => $branch,
            'tx' => $tx,
        ];

        try {
            $pdf = Pdf::setOptions(['isHtml5ParserEnabled' => true, 'isRemoteEnabled' => true])->loadView('pdfs.wallet_receipt', $data);
            $filename = $this->sanitizeFilename('Wallet_Receipt_' . ($tx->reference ?: ('TX'.$tx->id)) . '.pdf');
            return $pdf->download($filename);
        } catch (\Throwable $e) {
            \Log::error('downloadWalletReceipt error', ['exception' => $e->getMessage(), 'tx_id' => $id]);
            return response()->json(['message' => 'Unable to generate receipt at the moment. Please try again later.'], 422);
        }
    }

    public function downloadOrderReceipt(Request $request, int $id)
    {
        $user = $request->user();
        // Only allow member to download their own receipts
        $order = StoreOrder::with('items')->where('id', $id)->where('user_id', $user->id)->first();
        if (!$order) {
            return response()->json(['message' => 'Order not found'], 404);
        }

        // Build data for receipt
        $branch = optional($user->branch)->name;
        $data = [
            'user' => $user,
            'branch' => $branch,
            'order' => $order,
        ];

        try {
            $pdf = Pdf::setOptions(['isHtml5ParserEnabled' => true, 'isRemoteEnabled' => true])->loadView('pdfs.order_receipt', $data);
            $filename = $this->sanitizeFilename('Order_Receipt_' . ($order->reference ?: ('ORD'.$order->id)) . '.pdf');
            return $pdf->download($filename);
        } catch (\Throwable $e) {
            \Log::error('downloadOrderReceipt error', ['exception' => $e->getMessage(), 'order_id' => $id]);
            return response()->json(['message' => 'Unable to generate receipt at the moment. Please try again later.'], 422);
        }
    }

    public function downloadZakatReport(Request $request)
    {
        $user = $request->user();
        if (!$user) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        try {
            $data = $this->zakatService->getEstimate($user);
            $data['branch'] = optional($user->branch)->name;

            $pdf = Pdf::setOptions(['isHtml5ParserEnabled' => true, 'isRemoteEnabled' => true])->loadView('pdfs.zakat_report', $data);
            $filename = $this->sanitizeFilename('Zakat_Report_' . $user->membership_number . '_' . now()->format('Ymd') . '.pdf');
            return $pdf->download($filename);
        } catch (\Throwable $e) {
            \Log::error('downloadZakatReport error', ['exception' => $e->getMessage(), 'user_id' => $user->id]);
            return response()->json(['message' => 'Unable to generate Zakat report at the moment.'], 422);
        }
    }

    /**
     * Download the member's full enrolment form (KYC PDF).
     */
    public function downloadMembershipEnrolment(Request $request)
    {
        $user = $request->user();
        if (!$user) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        try {
            // Re-use the existing enrolment PDF template.
            // Note: We pass the $user as 'application' because the view expects that variable name.
            $pdf = Pdf::setOptions(['isHtml5ParserEnabled' => true, 'isRemoteEnabled' => true])->loadView('pdfs.membership_application', ['application' => $user]);
            return $pdf->download($this->sanitizeFilename("Membership_Enrolment_{$user->membership_number}.pdf"));
        } catch (\Throwable $e) {
            \Log::error('downloadMembershipEnrolment error', ['exception' => $e->getMessage()]);
            return response()->json(['message' => 'Unable to generate Enrolment PDF.'], 422);
        }
    }

    /**
     * Download the member's Attestation of Imam.
     */
    public function downloadImamAttestation(Request $request)
    {
        $user = $request->user();
        if (!$user) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        try {
            $pdf = Pdf::setOptions(['isHtml5ParserEnabled' => true, 'isRemoteEnabled' => true])->loadView('pdfs.imam_attestation', ['application' => $user]);
            return $pdf->download($this->sanitizeFilename("Imam_Attestation_{$user->membership_number}.pdf"));
        } catch (\Throwable $e) {
            \Log::error('downloadImamAttestation error', ['exception' => $e->getMessage()]);
            return response()->json(['message' => 'Unable to generate Attestation PDF.'], 422);
        }
    }

    public function downloadLoanAnalysis(Request $request)
    {
        $user = $request->user();
        if (!$user) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        try {
            /** @var AccountingReportService $svc */
            $svc = app(AccountingReportService::class);
            $data = $svc->buildMemberLoanAnalysisReport($user);
            $data['user'] = $user;

            $pdf = Pdf::setOptions(['isHtml5ParserEnabled' => true, 'isRemoteEnabled' => true])->loadView('pdfs.loan_analysis', $data);
            $filename = $this->sanitizeFilename('Loan_Analysis_' . $user->membership_number . '.pdf');
            return $pdf->download($filename);
        } catch (\Throwable $e) {
            \Log::error('downloadLoanAnalysis error', ['exception' => $e->getMessage(), 'user_id' => $user->id]);
            return response()->json(['message' => 'Unable to generate Loan Analysis PDF at the moment.'], 422);
        }
    }

    public function downloadAllSchemesReport(Request $request)
    {
        $user = $request->user();
        if (!$user) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        // Restrict to staff/admin only
        if (!$user->isStaff()) {
            return response()->json(['message' => 'Unauthorized. Only admins can generate this report.'], 403);
        }

        try {
            $from = $request->query('from');
            $to = $request->query('to');
            $format = strtolower((string) $request->query('format', 'pdf'));

            // Support specific user_id if provided (for admin generating report for member)
            $targetUser = $user;
            if ($request->has('user_id')) {
                $targetUser = User::findOrFail($request->query('user_id'));
            }

            /** @var AccountingReportService $svc */
            $svc = app(AccountingReportService::class);
            $reportData = $svc->buildUserSchemeReport($targetUser, $from, $to);

            $filename = 'Personal_Scheme_Report_' . $targetUser->membership_number . '_' . now()->format('Ymd');

            if ($format === 'excel' || $format === 'xlsx') {
                return Excel::download(new UserSchemeReportExport($reportData), $filename . '.xlsx');
            }

            $pdf = Pdf::setOptions(['isHtml5ParserEnabled' => true, 'isRemoteEnabled' => true])
                ->loadView('pdfs.user-scheme-report', $reportData)
                ->setPaper('a4', 'landscape');

            return $pdf->download($this->sanitizeFilename($filename . '.pdf'));
        } catch (\Throwable $e) {
            \Log::error('downloadAllSchemesReport error', ['exception' => $e->getMessage(), 'user_id' => $user->id]);
            return response()->json(['message' => 'Unable to generate report at the moment.'], 422);
        }
    }

    public function downloadContributionsReport(Request $request)
    {
        $user = $request->user();
        if (!$user || !$user->isStaff()) {
            return response()->json(['message' => 'Unauthorized.'], 403);
        }

        try {
            $data = $request->all();

            // Branch Manager restriction
            if ($user->hasRole('Branch Manager')) {
                $data['branch_id'] = $user->branch_id;
            }

            $filename = 'contributions-report-' . now()->format('Y-m-d');
            $format = strtolower((string) $request->query('format', 'xlsx'));

            if ($format === 'pdf') {
                $export = new ContributionReportExport($data);
                $reportData = $export->collection();
                $totalAmount = $reportData->sum('amount');

                $schemeName = 'All';
                if (!empty($data['scheme_id'])) {
                    $schemeName = Scheme::find($data['scheme_id'])?->name ?? 'Unknown';
                } elseif (!empty($data['purpose'])) {
                    $schemeName = $data['purpose'] === 'passbook' ? 'Passbook Schemes' : 'Loan Repayments';
                }

                $pdf = Pdf::setOptions(['isHtml5ParserEnabled' => true, 'isRemoteEnabled' => true])
                    ->loadView('pdfs.contributions_report', [
                        'reportData' => $reportData,
                        'filters' => $data,
                        'totalAmount' => $totalAmount,
                        'schemeName' => $schemeName,
                        'branch' => isset($data['branch_id']) ? Branch::find($data['branch_id'])?->name : 'All Branches',
                        'generatedBy' => $user->full_name,
                    ])->setPaper('a4', 'landscape');

                return $pdf->download($this->sanitizeFilename($filename . '.pdf'));
            }

            return Excel::download(new ContributionReportExport($data), $filename . '.xlsx');
        } catch (\Throwable $e) {
            \Log::error('downloadContributionsReport error', ['exception' => $e->getMessage()]);
            return response()->json(['message' => 'Unable to generate report: ' . $e->getMessage()], 422);
        }
    }

    public function downloadWalletTransactionsReport(Request $request)
    {
        $user = $request->user();
        if (!$user || !$user->isStaff()) {
            return response()->json(['message' => 'Unauthorized.'], 403);
        }

        try {
            $data = $request->all();

            // Branch Manager restriction
            if ($user->hasRole('Branch Manager')) {
                $data['branch_id'] = $user->branch_id;
            }

            $filename = 'wallet-transactions-report-' . now()->format('Y-m-d');
            $format = strtolower((string) $request->query('format', 'xlsx'));

            if ($format === 'pdf') {
                $export = new WalletTransactionReportExport($data);
                $reportData = $export->collection();

                $pdf = Pdf::setOptions(['isHtml5ParserEnabled' => true, 'isRemoteEnabled' => true])
                    ->loadView('pdfs.wallet_transactions_report', [
                        'transactions' => $reportData,
                        'filters' => $data,
                        'branch' => isset($data['branch_id']) ? Branch::find($data['branch_id'])?->name : 'All Branches',
                        'generatedBy' => $user->full_name,
                    ])->setPaper('a4', 'landscape');

                return $pdf->download($this->sanitizeFilename($filename . '.pdf'));
            }

            return Excel::download(new WalletTransactionReportExport($data), $filename . '.xlsx');
        } catch (\Throwable $e) {
            \Log::error('downloadWalletTransactionsReport error', ['exception' => $e->getMessage()]);
            return response()->json(['message' => 'Unable to generate report: ' . $e->getMessage()], 422);
        }
    }

    private function sanitizeFilename(string $filename): string
    {
        return str_replace(['/', '\\'], '_', $filename);
    }
}
