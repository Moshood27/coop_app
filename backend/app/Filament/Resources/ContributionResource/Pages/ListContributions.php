<?php

namespace App\Filament\Resources\ContributionResource\Pages;

use App\Filament\Traits\HasWipeAction;

use App\Filament\Resources\ContributionResource;
use App\Filament\Resources\ContributionResource\Widgets\ContributionStats;
use App\Filament\Pages\ContributionBranchReport;
use App\Filament\Pages\SchemeBranchReport;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;
use Filament\Tables;

class ListContributions extends ListRecords
{
    use HasWipeAction;

    protected static string $resource = ContributionResource::class;

    public function getSubheading(): ?string
    {
        return 'Monitor and track periodic contributions and member subscriptions.';
    }

    protected function getHeaderWidgets(): array
    {
        return [
            ContributionStats::class,
        ];
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make()
                ->label('New Contribution')
                ->icon('heroicon-m-plus'),

            Actions\ActionGroup::make([
                Actions\Action::make('passbookAllocationsReport')
                    ->label('Passbook Allocations')
                    ->icon('heroicon-m-book-open')
                    ->form($this->getReportForm(['purpose' => 'passbook']))
                    ->action(fn(array $data) => $this->downloadReport(array_merge($data, ['purpose' => 'passbook']))),

                Actions\Action::make('loanRepaymentsReport')
                    ->label('Loan Repayment Allocations')
                    ->icon('heroicon-m-banknotes')
                    ->form($this->getReportForm(['purpose' => 'loan_repayment']))
                    ->action(fn(array $data) => $this->downloadReport(array_merge($data, ['purpose' => 'loan_repayment']))),

                Actions\Action::make('customDetailedReport')
                    ->label('Custom Detailed Report')
                    ->icon('heroicon-m-document-magnifying-glass')
                    ->form($this->getReportForm())
                    ->action(fn(array $data) => $this->downloadReport($data)),

                Actions\Action::make('branchReport')
                    ->label('Contribution Summary')
                    ->icon('heroicon-m-document-chart-bar')
                    ->url(fn () => ContributionBranchReport::getUrl()),

                Actions\Action::make('branchSchemeReport')
                    ->label('All Schemes Report')
                    ->icon('heroicon-m-chart-pie')
                    ->url(fn (): string => SchemeBranchReport::getUrl()),
            ])
            ->label('Reports & Exports')
            ->icon('heroicon-m-arrow-down-tray')
            ->button()
            ->color('info'),

            $this->getWipeHeaderAction()
                ->icon('heroicon-m-trash'),
        ];
    }

    protected function getReportForm(array $defaults = []): array
    {
        return [
            \Filament\Forms\Components\DatePicker::make('from_date')
                ->label('From Date')
                ->default($defaults['from_date'] ?? now()->startOfYear()),
            \Filament\Forms\Components\DatePicker::make('to_date')
                ->label('To Date')
                ->default($defaults['to_date'] ?? now()),
            \Filament\Forms\Components\Select::make('scheme_id')
                ->label('Specific Scheme')
                ->options(\App\Models\Scheme::getSortedOptions())
                ->searchable()
                ->default($defaults['scheme_id'] ?? null),
            \Filament\Forms\Components\Select::make('status')
                ->label('Status')
                ->options([
                    'success' => 'Success',
                    'pending' => 'Pending',
                    'failed' => 'Failed',
                ])
                ->default($defaults['status'] ?? 'success'),
            \Filament\Forms\Components\Select::make('branch_id')
                ->label('Branch')
                ->options(\App\Models\Branch::pluck('name', 'id'))
                ->visible(fn() => auth()->user()->hasRole('super_admin'))
                ->searchable()
                ->default($defaults['branch_id'] ?? null),
            \Filament\Forms\Components\Select::make('format')
                ->label('Format')
                ->options([
                    'pdf' => 'PDF (.pdf)',
                    'xlsx' => 'Excel (.xlsx)',
                ])
                ->default($defaults['format'] ?? 'xlsx')
                ->required(),
        ];
    }

    protected function downloadReport(array $data)
    {
        $user = auth()->user();
        if ($user->hasRole('Branch Manager')) {
            $data['branch_id'] = $user->branch_id;
        }

        $filename = 'contributions-report-' . now()->format('Y-m-d');
        $format = $data['format'] ?? 'xlsx';

        if ($format === 'pdf') {
            $export = new \App\Exports\ContributionReportExport($data);
            $reportData = $export->collection();
            $totalAmount = $reportData->sum('amount');

            $schemeName = 'All';
            if (!empty($data['scheme_id'])) {
                $schemeName = \App\Models\Scheme::find($data['scheme_id'])?->name ?? 'Unknown';
            } elseif (!empty($data['purpose'])) {
                $schemeName = $data['purpose'] === 'passbook' ? 'Passbook Schemes' : 'Loan Repayments';
            }

            $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('pdfs.contributions_report', [
                'reportData' => $reportData,
                'filters' => $data,
                'totalAmount' => $totalAmount,
                'schemeName' => $schemeName,
                'branch' => isset($data['branch_id']) ? \App\Models\Branch::find($data['branch_id'])?->name : 'All Branches',
                'generatedBy' => $user->full_name,
            ])->setPaper('a4', 'landscape');

            return response()->streamDownload(fn () => print($pdf->output()), $filename . '.pdf');
        }

        return \Maatwebsite\Excel\Facades\Excel::download(
            new \App\Exports\ContributionReportExport($data),
            $filename . '.xlsx'
        );
    }

    protected function getTableHeaderActions(): array
    {
        return [
            Tables\Actions\Action::make('print')
                ->label('Print List')
                ->icon('heroicon-m-printer')
                ->color('gray')
                ->extraAttributes(['onclick' => 'window.print()']),
        ];
    }
}
