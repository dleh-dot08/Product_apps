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
        return $this->rows;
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
            'Driver',
            'Mobil / Kendaraan',
            'Tanggal Pengiriman',
            'Biaya Pengiriman Internal',
            'Biaya Expedisi',
            'Biaya Packaging',
            'Total',
        ];
    }

    public function map($row): array
    {
        $tasks = $row['details']['internal_tasks'] ?? [];
        $count = count($tasks);

        if ($count === 0) {
            $drivers = '-';
            $vehicles = '-';
            $dates = '-';
        } elseif ($count === 1) {
            $drivers = $tasks[0]['driver'] ?? '-';
            $vehicles = $tasks[0]['vehicle'] ?? '-';
            $dates = $tasks[0]['date'] ?? '-';
        } else {
            $drivers = collect($tasks)->map(fn($t, $i) => ($i + 1) . '. ' . ($t['driver'] ?? '-'))->implode(' | ');
            $vehicles = collect($tasks)->map(fn($t, $i) => ($i + 1) . '. ' . ($t['vehicle'] ?? '-'))->implode(' | ');
            $dates = collect($tasks)->map(fn($t, $i) => ($i + 1) . '. ' . ($t['date'] ?? '-'))->implode(' | ');
        }

        return [
            $row['ref_no'] ?? '-',
            $row['customer'] ?? '-',
            $drivers,
            $vehicles,
            $dates,
            (float)($row['internal_cost'] ?? 0),
            (float)($row['expedition_cost'] ?? 0),
            (float)($row['packaging_cost'] ?? 0),
            (float)($row['total_logistics_cost'] ?? 0),
        ];
    }

    public function columnFormats(): array
    {
        return [
            'F' => '"Rp "#,##0',
            'G' => '"Rp "#,##0',
            'H' => '"Rp "#,##0',
            'I' => '"Rp "#,##0',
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

