<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class UserSchemeReportExport implements FromCollection, WithHeadings, WithMapping, ShouldAutoSize, WithStyles
{
    protected $reportData;

    public function __construct(array $reportData)
    {
        $this->reportData = $reportData;
    }

    public function collection()
    {
        return $this->reportData['contributions'];
    }

    public function headings(): array
    {
        return [
            ['Personal Scheme Report'],
            ['Member:', $this->reportData['user']['name']],
            ['Membership #:', $this->reportData['user']['membership_number']],
            ['Branch:', $this->reportData['user']['branch']],
            ['Period:', ($this->reportData['from'] ?? 'Start') . ' to ' . ($this->reportData['to'] ?? 'Now')],
            [''],
            ['Date', 'Scheme', 'Reference', 'Amount']
        ];
    }

    public function map($contribution): array
    {
        return [
            $contribution->paid_at ? $contribution->paid_at->format('Y-m-d H:i') : $contribution->created_at->format('Y-m-d H:i'),
            optional($contribution->scheme)->name,
            $contribution->reference,
            number_format($contribution->amount, 2, '.', '')
        ];
    }

    public function styles(Worksheet $sheet)
    {
        return [
            7 => ['font' => ['bold' => true]],
        ];
    }
}
