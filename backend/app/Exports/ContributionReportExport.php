<?php

namespace App\Exports;

use App\Models\Contribution;
use App\Models\Scheme;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Events\AfterSheet;
use Illuminate\Support\Collection;

class ContributionReportExport implements FromCollection, WithHeadings, WithMapping, WithEvents
{
    protected $filters;

    public function __construct(array $filters)
    {
        $this->filters = $filters;
    }

    public function collection()
    {
        $query = Contribution::with(['user.branch', 'scheme'])->orderBy('paid_at', 'desc');

        if (!empty($this->filters['from_date'])) {
            $query->whereDate('paid_at', '>=', $this->filters['from_date']);
        }

        if (!empty($this->filters['to_date'])) {
            $query->whereDate('paid_at', '<=', $this->filters['to_date']);
        }

        if (!empty($this->filters['scheme_id'])) {
            $query->where('scheme_id', $this->filters['scheme_id']);
        }

        if (!empty($this->filters['status'])) {
            $query->where('status', $this->filters['status']);
        }

        if (!empty($this->filters['branch_id'])) {
            $query->whereHas('user', function($q) {
                $q->where('branch_id', $this->filters['branch_id']);
            });
        }

        if (!empty($this->filters['purpose'])) {
            if ($this->filters['purpose'] === 'passbook') {
                $query->whereHas('scheme', function($q) {
                    $q->whereIn('name', ['Savings', 'Shares', 'Ordinary Savings', 'Share Capital', 'Special Savings']);
                });
            } elseif ($this->filters['purpose'] === 'loan_repayment') {
                $query->whereHas('scheme', function($q) {
                    $q->where('name', 'Loan Repayment');
                });
            }
        }

        return $query->get();
    }

    public function headings(): array
    {
        return [
            'Date',
            'Member',
            'Membership #',
            'Branch',
            'Scheme',
            'Amount',
            'Reference',
            'Status',
        ];
    }

    public function map($contribution): array
    {
        return [
            $contribution->paid_at ? $contribution->paid_at->format('Y-m-d H:i') : $contribution->created_at->format('Y-m-d H:i'),
            $contribution->user?->full_name ?? 'N/A',
            $contribution->user?->membership_number ?? 'N/A',
            $contribution->user?->branch?->name ?? 'Unassigned',
            $contribution->scheme?->name ?? 'N/A',
            number_format($contribution->amount, 2),
            $contribution->reference,
            ucfirst($contribution->status),
        ];
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function(AfterSheet $event) {
                $event->sheet->getDelegate()->getPageSetup()->setOrientation(\PhpOffice\PhpSpreadsheet\Worksheet\PageSetup::ORIENTATION_LANDSCAPE);
            },
        ];
    }
}
