<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class LogisticsSummarySheet implements FromCollection, WithTitle, WithHeadings, WithMapping, ShouldAutoSize, WithStyles, WithColumnFormatting
{
    protected $rows;

    public function __construct($rows)
    {
        $this->rows = collect($rows);
    }

    public function collection()
    {
        // Satu baris untuk setiap No DO. Biaya internal dan packaging saat ini
        // tersimpan pada level SO/PO, jadi dibagi rata ke DO terkait agar total
        // SO/PO tetap sama dan tidak terduplikasi.
        return $this->rows->flatMap(function ($row) {
            $doNumbers = array_values(array_filter(array_map(
                'trim',
                explode(',', (string) ($row['do_easy'] ?? '-'))
            ), fn ($do) => $do !== '' && $do !== '-'));

            if (empty($doNumbers)) {
                $doNumbers = ['-'];
            }

            $count = count($doNumbers);
            $internalPerDo = (float) ($row['internal_cost'] ?? 0) / $count;
            $packagingPerDo = (float) ($row['packaging_cost'] ?? 0) / $count;
            $expeditionByDo = [];
            foreach (($row['details']['expeditions'] ?? []) as $expedition) {
                $do = trim((string) ($expedition->do_easy ?? ''));
                if ($do !== '' && $do !== '-') {
                    $expeditionByDo[$do] = ($expeditionByDo[$do] ?? 0) + (float) ($expedition->cost_amount ?? 0);
                }
            }

            return array_map(function ($do) use ($row, $internalPerDo, $packagingPerDo, $expeditionByDo, $count) {
                $expeditionCost = !empty($expeditionByDo)
                    ? (float) ($expeditionByDo[$do] ?? 0)
                    : (float) ($row['expedition_cost'] ?? 0) / $count;

                return array_merge($row, [
                    'do_easy' => $do,
                    'internal_cost' => $internalPerDo,
                    'expedition_cost' => $expeditionCost,
                    'packaging_cost' => $packagingPerDo,
                    'total_logistics_cost' => $internalPerDo + $expeditionCost + $packagingPerDo,
                ]);
            }, $doNumbers);
        })->values();
    }

    public function title(): string
    {
        return 'REPORT BIAYA LOGISTIK';
    }

    public function headings(): array
    {
        return [
            'Nomor SO',
            'Costumer',
            'No DO',
            'Biaya Pengiriman Internal',
            'Biaya Expedisi',
            'Biaya Packaging',
            'Total',
        ];
    }

    public function map($row): array
    {
        return [
            $row['ref_no'] ?? '-',
            $row['customer'] ?? '-',
            $row['do_easy'] ?? '-',
            (float)($row['internal_cost'] ?? 0),
            (float)($row['expedition_cost'] ?? 0),
            (float)($row['packaging_cost'] ?? 0),
            (float)($row['total_logistics_cost'] ?? 0),
        ];
    }

    public function columnFormats(): array
    {
        return [
            'D' => '"Rp "#,##0',
            'E' => '"Rp "#,##0',
            'F' => '"Rp "#,##0',
            'G' => '"Rp "#,##0',
        ];
    }

    public function styles(Worksheet $sheet)
    {
        return [
            1 => [
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => [
                    'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                    'startColor' => ['rgb' => '2563EB']
                ]
            ],
        ];
    }
}

