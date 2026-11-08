<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class SchemeBranchReportExport implements FromCollection, WithHeadings, ShouldAutoSize, WithStyles
{
    protected $reportData;

    public function __construct(array $reportData)
    {
        $this->reportData = $reportData;
    }

    public function collection()
    {
        $rows = collect();
        $schemes = $this->reportData['schemes'];

        foreach ($this->reportData['branches'] as $branch) {
            foreach ($branch['members'] as $member) {
                $row = [
                    'branch' => $branch['branch_name'],
                    'member' => $member['member_name'],
                    'membership_no' => $member['membership_number'],
                ];

                foreach ($schemes as $scheme) {
                    $row['scheme_' . $scheme['id']] = $member['schemes'][$scheme['id']] ?? 0;
                }

                $row['total'] = $member['total'];
                $rows->push($row);
            }

            // Branch Total Row
            $branchTotalRow = [
                'branch' => $branch['branch_name'] . ' TOTAL',
                'member' => '',
                'membership_no' => '',
            ];

            foreach ($schemes as $scheme) {
                $branchTotalRow['scheme_' . $scheme['id']] = $branch['totals'][$scheme['id']] ?? 0;
            }
            $branchTotalRow['total'] = $branch['branch_total'];
            $rows->push($branchTotalRow);

            // Empty row for spacing
            $rows->push([]);
        }

        // Grand Total Row
        if (count($this->reportData['branches']) > 1) {
            $grandTotalRow = [
                'branch' => 'GRAND TOTAL',
                'member' => $this->reportData['grand_total_members_count'] . ' members',
                'membership_no' => '',
            ];

            foreach ($schemes as $scheme) {
                $grandTotalRow['scheme_' . $scheme['id']] = $this->reportData['grand_totals'][$scheme['id']] ?? 0;
            }
            $grandTotalRow['total'] = $this->reportData['grand_total_all'];
            $rows->push($grandTotalRow);
        }

        return $rows;
    }

    public function headings(): array
    {
        $headers = ['Branch', 'Member', 'Membership #'];
        foreach ($this->reportData['schemes'] as $scheme) {
            $headers[] = $scheme['name'];
        }
        $headers[] = 'Total';

        return $headers;
    }

    public function styles(Worksheet $sheet)
    {
        return [
            1 => ['font' => ['bold' => true]],
        ];
    }
}
