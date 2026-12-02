<?php

namespace App\Exports;

use App\Models\Shift;
use App\Services\HppCalculationService;
use Carbon\Carbon;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Concerns\WithMapping;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;

class LogRitaseSheet implements FromCollection, WithHeadings, WithTitle, WithMapping, WithColumnFormatting
{
    protected array $filters;

    public function __construct(array $filters = [])
    {
        $this->filters = $filters;
    }

    public function collection()
    {
        $query = Shift::with([
            'vehicle',
            'driver',
            'pickupTasks.items',
            'deliveryAssignments.salesOrder.items',
            'expenses',
        ])->orderBy('work_date', 'desc')->orderBy('check_in_at', 'desc');

        if (!empty($this->filters['start_date'])) {
            $query->whereDate('work_date', '>=', $this->filters['start_date']);
        }
        if (!empty($this->filters['end_date'])) {
            $query->whereDate('work_date', '<=', $this->filters['end_date']);
        }
        if (!empty($this->filters['driver_id'])) {
            $query->where('driver_id', $this->filters['driver_id']);
        }
        if (!empty($this->filters['vehicle_id'])) {
            $query->where('vehicle_id', $this->filters['vehicle_id']);
        }

        return $query->get();
    }

    public function headings(): array
    {
        return [
            'ID Trip',
            'Tanggal',
            'Plat Nomor',
            'Driver',
            'Jarak Tempuh (KM)',
            'Biaya BBM',
            'Biaya Manpower',
            'Biaya Tol',
            'Biaya Parkir',
            'Biaya Lainnya',
            'Total Biaya',
            'Status'
        ];
    }

    public function map($shift): array
    {
        $tanggal = null;
        if (!empty($shift->work_date)) {
            try {
                $tanggal = Date::dateTimeToExcel(Carbon::parse($shift->work_date)->startOfDay());
            } catch (\Exception $e) {
                $tanggal = null;
            }
        }

        $distanceKm = ($shift->end_odometer !== null && $shift->start_odometer !== null)
            ? max(0, $shift->end_odometer - $shift->start_odometer)
            : 0;

        $hpp = app(HppCalculationService::class)->getSavedOrCalculateProrata($shift);
        $costs = $hpp['costs'] ?? [];

        return [
            $shift->id,
            $tanggal,
            $shift->vehicle->plate_number ?? '-',
            $shift->driver->full_name ?? $shift->driver->name ?? '-',
            $distanceKm,
            $costs['fuel'] ?? 0,
            $costs['manpower'] ?? 0,
            $costs['toll'] ?? 0,
            $costs['parking'] ?? 0,
            $costs['other'] ?? 0,
            $costs['total'] ?? 0,
            $shift->check_out_at ? 'completed' : 'active',
        ];
    }

    public function columnFormats(): array
    {
        return [
            'B' => 'm/d/yyyy',
            'E' => '#,##0',
            'F' => '"Rp "#,##0',
            'G' => '"Rp "#,##0',
            'H' => '"Rp "#,##0',
            'I' => '"Rp "#,##0',
            'J' => '"Rp "#,##0',
            'K' => '"Rp "#,##0',
        ];
    }

    public function title(): string
    {
        return 'Log Ritase';
    }
}
