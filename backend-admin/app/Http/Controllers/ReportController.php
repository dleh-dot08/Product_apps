<?php

namespace App\Http\Controllers;

use App\Exports\DriverReportExport;
use App\Exports\ExpenseExport;
use App\Exports\HppRitaseExport;
use App\Exports\ListTugasExport;
use App\Exports\SalesOrderExport;
use App\Models\DeliveryAssignment;
use App\Models\Expense;
use App\Models\PickupTask;
use App\Models\SalesOrder;
use App\Models\Shift;
use App\Models\User;
use App\Models\Vehicle;
use App\Services\HppCalculationService;
use App\Services\LogisticsReportService;
use App\Exports\LogisticsReportExport;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\Paginator;
use Maatwebsite\Excel\Facades\Excel;

class ReportController extends Controller
{
    protected $hppService;
    protected $logisticsService;

    public function __construct(HppCalculationService $hppService, LogisticsReportService $logisticsService)
    {
        $this->hppService = $hppService;
        $this->logisticsService = $logisticsService;
    }

    /**
     * Parse date range from request or defaults
     */
    protected function getDateRange(Request $request): array
    {
        $preset = $request->input('preset', 'this_month');
        $today = Carbon::today();

        switch ($preset) {
            case 'today':
                $startDate = $today->copy()->startOfDay();
                $endDate = $today->copy()->endOfDay();
                break;
            case 'this_week':
                $startDate = $today->copy()->startOfWeek();
                $endDate = $today->copy()->endOfWeek();
                break;
            case 'last_month':
                $startDate = $today->copy()->subMonth()->startOfMonth();
                $endDate = $today->copy()->subMonth()->endOfMonth();
                break;
            case 'all':
                $startDate = Carbon::parse('2020-01-01')->startOfDay();
                $endDate = $today->copy()->endOfDay();
                break;
            case 'custom':
                $startDate = $request->filled('start_date') 
                    ? Carbon::parse($request->input('start_date'))->startOfDay() 
                    : $today->copy()->startOfMonth();
                $endDate = $request->filled('end_date') 
                    ? Carbon::parse($request->input('end_date'))->endOfDay() 
                    : $today->copy()->endOfDay();
                break;
            case 'this_month':
            default:
                $preset = 'this_month';
                $startDate = $today->copy()->startOfMonth();
                $endDate = $today->copy()->endOfDay();
                break;
        }

        return [$startDate, $endDate, $preset];
    }

    /**
     * Resolve vehicle for a shift, prioritizing the vehicle assigned in task_manifests.
     */
    private function resolveShiftVehicle($shift)
    {
        foreach ($shift->pickupTasks as $task) {
            if ($task->manifest && $task->manifest->vehicle) {
                return $task->manifest->vehicle;
            }
        }
        foreach ($shift->deliveryAssignments as $task) {
            if ($task->manifest && $task->manifest->vehicle) {
                return $task->manifest->vehicle;
            }
        }

        return $shift->vehicle;
    }

    /**
     * Laporan Utama: Laporan Driver & Utilisasi Kendaraan
     */
    public function driverReport(Request $request)
    {
        if (auth()->check() && !auth()->user()->hasPermission('View Laporan')) {
            abort(403, 'Anda tidak memiliki hak akses untuk melihat Laporan.');
        }

        [$startDate, $endDate, $preset] = $this->getDateRange($request);
        
        $driverIds = $request->input('driver_id', []);
        if (!is_array($driverIds)) {
            $driverIds = $driverIds ? [$driverIds] : [];
        }
        $driverIds = array_values(array_filter($driverIds));

        $vehicleIds = $request->input('vehicle_id', []);
        if (!is_array($vehicleIds)) {
            $vehicleIds = $vehicleIds ? [$vehicleIds] : [];
        }
        $vehicleIds = array_values(array_filter($vehicleIds));

        $status = $request->input('status');

        // 1. QUERY SHIFTS / PERJALANAN
        $query = Shift::with([
            'driver:id,name,full_name',
            'vehicle:id,name,plate_number',
            'attachments',
            'expenses',
            'pickupTasks.attachments',
            'pickupTasks.manifest.vehicle:id,name,plate_number',
            'deliveryAssignments.salesOrder:id,so_number',
            'deliveryAssignments.attachments',
            'deliveryAssignments.manifest.vehicle:id,name,plate_number'
        ])
            ->whereBetween('work_date', [$startDate->toDateString(), $endDate->toDateString()]);

        if (!empty($driverIds)) {
            $query->whereIn('driver_id', $driverIds);
        }
        if (!empty($vehicleIds)) {
            $query->whereIn('vehicle_id', $vehicleIds);
        }
        if ($status === 'completed') {
            $query->whereNotNull('check_out_at');
        } elseif ($status === 'active') {
            $query->whereNull('check_out_at');
        }

        $shifts = $query->orderBy('work_date', 'desc')->orderBy('check_in_at', 'desc')->get();

        // Cek kontinuitas odometer per kendaraan (dari perjalanan terlama ke terbaru)
        $odoWarningsByShiftId = [];
        $lastOdoByVehicle = [];
        foreach ($shifts->reverse() as $s) {
            $vId = $s->vehicle_id;
            if (!$vId) {
                continue;
            }
            $sOdoStart = $s->start_odometer ?? 0;
            $sOdoEnd = $s->end_odometer ?? 0;
            if (isset($lastOdoByVehicle[$vId]) && $lastOdoByVehicle[$vId] > 0) {
                if ((float) $sOdoStart < (float) $lastOdoByVehicle[$vId]) {
                    $odoWarningsByShiftId[$s->id] = 'Odo awal (' . number_format($sOdoStart, 0, ',', '.') . ') lebih kecil dari odo akhir perjalanan sebelumnya (' . number_format($lastOdoByVehicle[$vId], 0, ',', '.') . ')';
                }
            }
            if ($sOdoEnd > 0) {
                $lastOdoByVehicle[$vId] = $sOdoEnd;
            }
        }

        // 2. MASTER DATA
        $allVehicles = Vehicle::where('active', true)->orderBy('name')->get();
        $drivers = User::where('role', 'driver')
            ->orWhereHas('roleRelation', function ($q) {
                $q->whereRaw('LOWER(name) = ?', ['driver']);
            })
            ->orderBy('name')
            ->get();

        $targetVehicles = !empty($vehicleIds)
            ? $allVehicles->whereIn('id', $vehicleIds)
            : $allVehicles;

        $targetDrivers = !empty($driverIds)
            ? $drivers->whereIn('id', $driverIds)
            : $drivers;

        // 3. KALKULASI STATISTIK, TABEL DATA & METRIK GRAFIK
        $tableData = [];
        $totalKmAll = 0;
        $totalDurasiMenitAll = 0;
        $totalTasksAll = 0;

        $kmPerVehicleMap = [];
        $opsPerVehicleMap = [];
        $kmPerDriverMap = [];
        $tasksPerDriverMap = [];
        $usedVehicleIds = [];

        // Inisialisasi Kendaraan (sesuai filter)
        foreach ($targetVehicles as $v) {
            $vLabel = $v->plate_number ? $v->plate_number : $v->name;
            $kmPerVehicleMap[$vLabel] = 0;
            $opsPerVehicleMap[$vLabel] = [
                'operasional' => 0,
                'standby' => 0,
            ];
        }

        // Inisialisasi Driver (sesuai filter)
        foreach ($targetDrivers as $d) {
            $dName = $d->full_name ?? $d->name ?? ('Driver #' . substr($d->id, 0, 4));
            $kmPerDriverMap[$dName] = 0;
            $tasksPerDriverMap[$dName] = 0;
        }

        foreach ($shifts as $shift) {
            $odoStart = (int) ($shift->start_odometer ?? 0);
            $odoEnd = (int) ($shift->end_odometer ?? 0);
            $tripKm = ($odoEnd && $odoStart) ? max(0, $odoEnd - $odoStart) : 0;
            $totalKmAll += $tripKm;

            $driverName = $shift->driver->full_name ?? $shift->driver->name ?? 'Belum Ditugaskan';
            $vehicleLabel = $shift->vehicle ? $shift->vehicle->plate_number : 'Lainnya';

            // Durasi
            $durasiMenit = 0;
            $durasiFormatted = '-';
            if ($shift->check_in_at && $shift->check_out_at) {
                $durasiMenit = $shift->check_in_at->diffInMinutes($shift->check_out_at);
                $totalDurasiMenitAll += $durasiMenit;
                $diff = $shift->check_in_at->diff($shift->check_out_at);
                $durasiFormatted = sprintf('%d Jam %d Menit', ($diff->days * 24) + $diff->h, $diff->i);
            } elseif ($shift->check_in_at) {
                $durasiFormatted = 'Sedang Berjalan';
            }

            // Tugas (urutkan kronologis agar odo awal/akhir berantai dari clock-in shift & tugas sebelumnya)
            $rawTasks = [];
            foreach ($shift->pickupTasks as $p) {
                $pAttachments = [];
                foreach ($p->attachments as $pAtt) {
                    if ($pAtt->file_path) {
                        $pAttachments[] = [
                            'file_name' => $pAtt->file_name ?? basename($pAtt->file_path),
                            'url' => $pAtt->file_path,
                            'category' => $pAtt->category ?? $pAtt->document_type ?? 'Bukti Pickup',
                            'notes' => $pAtt->notes ?? null,
                        ];
                    }
                }
                $rawTasks[] = [
                    'id' => $p->id,
                    'type' => 'Pickup',
                    'ref' => !empty($p->po_number)
                        ? ($p->po_number . ' (DO: ' . ($p->reference_number ?? '-') . ')')
                        : ($p->reference_number ?? '-'),
                    'status' => $p->status ?? '-',
                    'odo_start_raw' => $p->start_odometer ?? $p->odo_start ?? $p->odometer_start ?? null,
                    'odo_end_raw' => $p->completed_odometer ?? $p->odo_end ?? $p->odometer_end ?? null,
                    'start_time' => $p->started_at ? $p->started_at->format('H:i') : '-',
                    'start_date' => $p->started_at ? $p->started_at->format('d/m/Y') : '-',
                    'start_date_raw' => $p->started_at ? $p->started_at->format('Y-m-d') : '',
                    'end_time' => $p->completed_at ? $p->completed_at->format('H:i') : '-',
                    'end_date' => $p->completed_at ? $p->completed_at->format('d/m/Y') : '-',
                    'end_date_raw' => $p->completed_at ? $p->completed_at->format('Y-m-d') : '',
                    'attachments' => $pAttachments,
                    'sort_ts' => ($p->started_at ?? $p->completed_at ?? $p->created_at)?->timestamp ?? 0,
                ];
            }
            foreach ($shift->deliveryAssignments as $d) {
                $dAttachments = [];
                foreach ($d->attachments as $dAtt) {
                    if ($dAtt->file_path) {
                        $dAttachments[] = [
                            'file_name' => $dAtt->file_name ?? basename($dAtt->file_path),
                            'url' => $dAtt->file_path,
                            'category' => $dAtt->category ?? $dAtt->document_type ?? 'Bukti Delivery / BAST',
                            'notes' => $dAtt->notes ?? null,
                        ];
                    }
                }
                $rawTasks[] = [
                    'id' => $d->id,
                    'type' => 'Delivery',
                    'ref' => ($d->salesOrder->so_number ?? '-') . (!empty($d->do_number ?? $d->reference_number) ? ' (DO: ' . ($d->do_number ?? $d->reference_number) . ')' : ''),
                    'status' => $d->status ?? '-',
                    'odo_start_raw' => $d->start_odometer ?? $d->odo_start ?? $d->odometer_start ?? null,
                    'odo_end_raw' => $d->completed_odometer ?? $d->odo_end ?? $d->odometer_end ?? null,
                    'start_time' => $d->started_at ? $d->started_at->format('H:i') : '-',
                    'start_date' => $d->started_at ? $d->started_at->format('d/m/Y') : '-',
                    'start_date_raw' => $d->started_at ? $d->started_at->format('Y-m-d') : '',
                    'end_time' => $d->completed_at ? $d->completed_at->format('H:i') : '-',
                    'end_date' => $d->completed_at ? $d->completed_at->format('d/m/Y') : '-',
                    'end_date_raw' => $d->completed_at ? $d->completed_at->format('Y-m-d') : '',
                    'attachments' => $dAttachments,
                    'sort_ts' => ($d->started_at ?? $d->completed_at ?? $d->created_at)?->timestamp ?? 0,
                ];
            }

            usort($rawTasks, fn($a, $b) => $a['sort_ts'] <=> $b['sort_ts']);

            $taskList = [];
            $currentOdo = $odoStart > 0 ? $odoStart : null;
            foreach ($rawTasks as $rt) {
                $taskOdoStart = $rt['odo_start_raw'] !== null ? $rt['odo_start_raw'] : $currentOdo;
                $taskOdoEnd = $rt['odo_end_raw'];
                if ($taskOdoEnd !== null) {
                    $currentOdo = $taskOdoEnd;
                }
                $taskList[] = [
                    'id' => $rt['id'],
                    'type' => $rt['type'],
                    'ref' => $rt['ref'],
                    'status' => $rt['status'],
                    'odo_start' => $taskOdoStart,
                    'odo_end' => $taskOdoEnd,
                    'start_time' => $rt['start_time'],
                    'start_date' => $rt['start_date'],
                    'start_date_raw' => $rt['start_date_raw'],
                    'end_time' => $rt['end_time'],
                    'end_date' => $rt['end_date'],
                    'end_date_raw' => $rt['end_date_raw'],
                    'attachments' => $rt['attachments'],
                ];
            }
            $taskCount = count($taskList);
            $totalTasksAll += $taskCount;

            // Tracking used vehicle
            if ($shift->vehicle_id) {
                $usedVehicleIds[$shift->vehicle_id] = true;
            }

            // Akumulasi metric per kendaraan (hanya jika sesuai filter)
            if (isset($kmPerVehicleMap[$vehicleLabel])) {
                $kmPerVehicleMap[$vehicleLabel] += $tripKm;
                $opsPerVehicleMap[$vehicleLabel]['operasional'] += 1;
            } elseif (empty($vehicleIds)) {
                $kmPerVehicleMap[$vehicleLabel] = $tripKm;
                $opsPerVehicleMap[$vehicleLabel] = ['operasional' => 1, 'standby' => 0];
            }

            // Akumulasi metric per driver (hanya jika sesuai filter)
            if (isset($kmPerDriverMap[$driverName])) {
                $kmPerDriverMap[$driverName] += $tripKm;
                $tasksPerDriverMap[$driverName] += $taskCount;
            } elseif (empty($driverIds)) {
                $kmPerDriverMap[$driverName] = $tripKm;
                $tasksPerDriverMap[$driverName] = $taskCount;
            }

            // Kumpulkan file upload (Shift vehicle check-in/out, Tugas attachments, Bon pengeluaran)
            $uploadedFiles = [];

            // 1. Lampiran Foto Shift (Check-in/Check-out armada & odometer)
            foreach ($shift->attachments as $att) {
                if ($att->file_path) {
                    $uploadedFiles[] = [
                        'source' => 'Shift Kendaraan',
                        'category' => $att->category ?? $att->document_type ?? 'Kondisi Armada',
                        'title' => $att->category ?? 'Kondisi Kendaraan',
                        'file_name' => $att->file_name ?? basename($att->file_path),
                        'url' => $att->file_path,
                        'notes' => $att->notes ?? null,
                        'created_at' => $att->created_at ? $att->created_at->format('d M Y, H:i') : '-',
                    ];
                }
            }

            // 2. Lampiran Foto Tugas Pickup
            foreach ($shift->pickupTasks as $p) {
                foreach ($p->attachments as $pAtt) {
                    if ($pAtt->file_path) {
                        $uploadedFiles[] = [
                            'source' => 'Pickup Task (' . ($p->reference_number ?? '-') . ')',
                            'category' => $pAtt->category ?? $pAtt->document_type ?? 'Bukti Pickup',
                            'title' => 'Pickup: ' . ($p->reference_number ?? '-'),
                            'file_name' => $pAtt->file_name ?? basename($pAtt->file_path),
                            'url' => $pAtt->file_path,
                            'notes' => $pAtt->notes ?? null,
                            'created_at' => $pAtt->created_at ? $pAtt->created_at->format('d M Y, H:i') : '-',
                        ];
                    }
                }
            }

            // 3. Lampiran Foto Tugas Delivery
            foreach ($shift->deliveryAssignments as $d) {
                $soNumber = $d->salesOrder->so_number ?? '-';
                foreach ($d->attachments as $dAtt) {
                    if ($dAtt->file_path) {
                        $uploadedFiles[] = [
                            'source' => 'Delivery SO (' . $soNumber . ')',
                            'category' => $dAtt->category ?? $dAtt->document_type ?? 'Bukti Delivery / BAST',
                            'title' => 'Delivery SO: ' . $soNumber,
                            'file_name' => $dAtt->file_name ?? basename($dAtt->file_path),
                            'url' => $dAtt->file_path,
                            'notes' => $dAtt->notes ?? null,
                            'created_at' => $dAtt->created_at ? $dAtt->created_at->format('d M Y, H:i') : '-',
                        ];
                    }
                }
            }

            // 4. Lampiran Struk Bon Pengeluaran (BBM, Tol, Parkir, dll)
            foreach ($shift->expenses as $exp) {
                if ($exp->receipt_url) {
                    $uploadedFiles[] = [
                        'source' => 'Pengeluaran (' . ucfirst($exp->category ?? 'Bon') . ')',
                        'category' => 'Struk Bon ' . ucfirst($exp->category ?? 'Operasional'),
                        'title' => 'Bon Rp ' . number_format($exp->amount ?? 0, 0, ',', '.') . ' - ' . ($exp->description ?? ucfirst($exp->category ?? '')),
                        'file_name' => basename($exp->receipt_url),
                        'url' => $exp->receipt_url,
                        'notes' => $exp->description ?? ('Nominal: Rp ' . number_format($exp->amount ?? 0, 0, ',', '.')),
                        'created_at' => $exp->occurred_at ? $exp->occurred_at->format('d M Y, H:i') : ($exp->created_at ? $exp->created_at->format('d M Y, H:i') : '-'),
                    ];
                }
            }

            $rowWarnings = [];
            if (isset($odoWarningsByShiftId[$shift->id])) {
                $rowWarnings[] = $odoWarningsByShiftId[$shift->id];
            }
            if ($tripKm > 0 && $shift->check_in_at && $shift->check_out_at) {
                $hours = $durasiMenit / 60;
                if (($durasiMenit <= 0 && $tripKm > 5) || ($hours > 0 && ($tripKm / $hours) >= 90)) {
                    $rowWarnings[] = 'Jarak tempuh tidak wajar (' . number_format($tripKm, 0, ',', '.') . ' KM dalam ' . $durasiFormatted . ')';
                }
            }

            $resolvedVehicle = $this->resolveShiftVehicle($shift);

            $tableData[] = [
                'id' => $shift->id,
                'driver_name' => $driverName,
                'vehicle_name' => $resolvedVehicle->name ?? '-',
                'vehicle_plate' => $resolvedVehicle->plate_number ?? '-',
                'odo_start' => $odoStart,
                'odo_end' => $odoEnd,
                'total_odo' => $tripKm,
                'start_time' => $shift->check_in_at ? $shift->check_in_at->format('H:i') : '-',
                'start_date' => $shift->check_in_at ? $shift->check_in_at->format('d/m/Y') : '-',
                'start_date_raw' => $shift->check_in_at ? $shift->check_in_at->format('Y-m-d') : '',
                'end_time' => $shift->check_out_at ? $shift->check_out_at->format('H:i') : '-',
                'end_date' => $shift->check_out_at ? $shift->check_out_at->format('d/m/Y') : '-',
                'end_date_raw' => $shift->check_out_at ? $shift->check_out_at->format('Y-m-d') : '',
                'durasi' => $durasiFormatted,
                'tasks' => $taskList,
                'task_count' => $taskCount,
                'status' => $shift->check_out_at ? 'Selesai' : 'Aktif',
                'files' => $uploadedFiles,
                'files_count' => count($uploadedFiles),
                'odo_warning' => !empty($rowWarnings),
                'odo_warning_msg' => !empty($rowWarnings) ? implode(' | ', $rowWarnings) : null,
            ];
        }

        // Hitung standby per kendaraan
        $totalDaysInPeriod = max(1, $startDate->diffInDays($endDate) + 1);
        foreach ($opsPerVehicleMap as $vKey => &$ops) {
            $ops['standby'] = max(0, $totalDaysInPeriod - $ops['operasional']);
        }
        unset($ops);

        // GRAFIK 1: Persentase Pemakaian Kendaraan (Operasional vs Service vs Standby)
        $totalVehiclesCount = $targetVehicles->count();
        $operasionalVehiclesCount = 0;
        $serviceVehiclesCount = 0;
        $standbyVehiclesCount = 0;

        foreach ($targetVehicles as $tv) {
            if (isset($usedVehicleIds[$tv->id])) {
                $operasionalVehiclesCount++;
            } elseif (in_array(strtolower($tv->status ?? ''), ['service', 'maintenance', 'servis', 'perbaikan'])) {
                $serviceVehiclesCount++;
            } else {
                $standbyVehiclesCount++;
            }
        }

        $pctOperasional = $totalVehiclesCount > 0 ? round(($operasionalVehiclesCount / $totalVehiclesCount) * 100, 1) : 0;
        $pctService = $totalVehiclesCount > 0 ? round(($serviceVehiclesCount / $totalVehiclesCount) * 100, 1) : 0;
        $pctStandby = $totalVehiclesCount > 0 ? round(($standbyVehiclesCount / $totalVehiclesCount) * 100, 1) : 0;

        $chartVehicleStatus = [
            'labels' => [
                'Operasional (' . $operasionalVehiclesCount . ' Armada)',
                'Service (' . $serviceVehiclesCount . ' Armada)',
                'Standby (' . $standbyVehiclesCount . ' Armada)',
            ],
            'data' => [$operasionalVehiclesCount, $serviceVehiclesCount, $standbyVehiclesCount],
            'percentages' => [$pctOperasional, $pctService, $pctStandby],
        ];

        // Filter kendaraan untuk chart pemakaian
        $filteredVehiclesForChart = [];
        foreach ($opsPerVehicleMap as $plate => $val) {
            if (!empty($vehicleIds) || $val['operasional'] > 0 || count($filteredVehiclesForChart) < 8) {
                $filteredVehiclesForChart[$plate] = $val;
            }
        }

        // GRAFIK 2: Pemakaian per Kendaraan (Standby & Operasional)
        $chartUsagePerVehicle = [
            'labels' => array_keys($filteredVehiclesForChart),
            'operasional' => array_column($filteredVehiclesForChart, 'operasional'),
            'standby' => array_column($filteredVehiclesForChart, 'standby'),
        ];

        // GRAFIK 3: Jarak Tempuh per Kendaraan (KM)
        // Sort descending
        arsort($kmPerVehicleMap);
        if (empty($vehicleIds)) {
            $kmWithVal = array_filter($kmPerVehicleMap, fn($v) => $v > 0);
            $topKmPerVehicle = !empty($kmWithVal) ? array_slice($kmWithVal, 0, 12, true) : array_slice($kmPerVehicleMap, 0, 8, true);
        } else {
            $topKmPerVehicle = $kmPerVehicleMap;
        }
        $chartKmPerVehicle = [
            'labels' => array_keys($topKmPerVehicle),
            'data' => array_values($topKmPerVehicle),
        ];

        // GRAFIK 4: Jarak Tempuh per Driver (KM)
        arsort($kmPerDriverMap);
        if (empty($driverIds)) {
            $driverKmWithVal = array_filter($kmPerDriverMap, fn($v) => $v > 0);
            $finalKmDriver = !empty($driverKmWithVal) ? array_slice($driverKmWithVal, 0, 12, true) : array_slice($kmPerDriverMap, 0, 8, true);
        } else {
            $finalKmDriver = $kmPerDriverMap;
        }
        $chartKmPerDriver = [
            'labels' => array_keys($finalKmDriver),
            'data' => array_values($finalKmDriver),
        ];

        // GRAFIK 5: Tugas yang Didapat per Driver
        arsort($tasksPerDriverMap);
        if (empty($driverIds)) {
            $driverTasksWithVal = array_filter($tasksPerDriverMap, fn($v) => $v > 0);
            $finalTasksDriver = !empty($driverTasksWithVal) ? array_slice($driverTasksWithVal, 0, 12, true) : array_slice($tasksPerDriverMap, 0, 8, true);
        } else {
            $finalTasksDriver = $tasksPerDriverMap;
        }
        $chartTasksPerDriver = [
            'labels' => array_keys($finalTasksDriver),
            'data' => array_values($finalTasksDriver),
        ];

        $driverId = count($driverIds) === 1 ? $driverIds[0] : null;
        $vehicleId = count($vehicleIds) === 1 ? $vehicleIds[0] : null;
        $hasDriverFilter = !empty($driverIds);
        $hasVehicleFilter = !empty($vehicleIds);

        return view('reports.driver', compact(
            'startDate',
            'endDate',
            'preset',
            'driverId',
            'vehicleId',
            'driverIds',
            'vehicleIds',
            'status',
            'drivers',
            'allVehicles',
            'tableData',
            'shifts',
            'totalKmAll',
            'totalTasksAll',
            'totalDurasiMenitAll',
            'totalVehiclesCount',
            'operasionalVehiclesCount',
            'serviceVehiclesCount',
            'standbyVehiclesCount',
            'pctOperasional',
            'pctService',
            'pctStandby',
            'chartVehicleStatus',
            'chartUsagePerVehicle',
            'chartKmPerVehicle',
            'chartKmPerDriver',
            'chartTasksPerDriver',
            'hasDriverFilter',
            'hasVehicleFilter'
        ));
    }

    /**
     * Update Shift & Tugas Terkait dari Laporan Driver (Khusus Role SPV)
     */
    public function updateDriverShift(Request $request, $shiftId)
    {
        $user = auth()->user();
        $userRole = strtolower($user->role ?? '');
        $relRole = strtolower($user->roleRelation->name ?? '');
        $isSpv = $user && (
            str_contains($userRole, 'spv') || str_contains($userRole, 'supervisor') || in_array($userRole, ['admin', 'super_admin', 'superadmin']) ||
            str_contains($relRole, 'spv') || str_contains($relRole, 'supervisor') || in_array($relRole, ['admin', 'super_admin', 'superadmin'])
        );
        if (!$isSpv) {
            abort(403, 'Hanya role SPV yang dapat mengubah data laporan driver.');
        }

        $shift = Shift::findOrFail($shiftId);

        $validated = $request->validate([
            'odo_start' => 'required|numeric|min:0',
            'odo_end' => 'nullable|numeric|min:0',
            'start_date' => 'nullable|date',
            'start_time' => 'nullable|string',
            'end_date' => 'nullable|date',
            'end_time' => 'nullable|string',
            'tasks' => 'nullable|array',
            'tasks.*.id' => 'required',
            'tasks.*.type' => 'required|in:Pickup,Delivery',
            'tasks.*.odo_start' => 'nullable|numeric|min:0',
            'tasks.*.odo_end' => 'nullable|numeric|min:0',
            'tasks.*.start_date' => 'nullable|date',
            'tasks.*.start_time' => 'nullable|string',
            'tasks.*.end_date' => 'nullable|date',
            'tasks.*.end_time' => 'nullable|string',
        ]);

        $shiftBefore = [
            'odo_start' => $shift->start_odometer,
            'odo_end' => $shift->end_odometer,
            'check_in_at' => $shift->check_in_at?->toDateTimeString(),
            'check_out_at' => $shift->check_out_at?->toDateTimeString(),
        ];

        $shift->start_odometer = $validated['odo_start'];
        if (array_key_exists('odo_end', $validated)) {
            $shift->end_odometer = $validated['odo_end'];
        }

        if (!empty($validated['start_date'])) {
            $time = !empty($validated['start_time']) ? $validated['start_time'] : '00:00';
            $shift->check_in_at = Carbon::parse($validated['start_date'] . ' ' . $time);
            $shift->work_date = $validated['start_date'];
        }

        if (!empty($validated['end_date'])) {
            $time = !empty($validated['end_time']) ? $validated['end_time'] : '00:00';
            $shift->check_out_at = Carbon::parse($validated['end_date'] . ' ' . $time);
        } elseif ($request->has('end_date') && empty($validated['end_date'])) {
            $shift->check_out_at = null;
        }

        $shift->save();

        $shiftAfter = [
            'odo_start' => $shift->start_odometer,
            'odo_end' => $shift->end_odometer,
            'check_in_at' => $shift->check_in_at?->toDateTimeString(),
            'check_out_at' => $shift->check_out_at?->toDateTimeString(),
        ];

        $tasksChanges = [];
        if (!empty($validated['tasks'])) {
            foreach ($validated['tasks'] as $tData) {
                $model = $tData['type'] === 'Pickup'
                    ? \App\Models\PickupTask::where('id', $tData['id'])->where('shift_id', $shift->id)->first()
                    : \App\Models\DeliveryAssignment::where('id', $tData['id'])->where('shift_id', $shift->id)->first();

                if (!$model) {
                    continue;
                }

                $taskBefore = [
                    'odo_start' => $model->start_odometer,
                    'odo_end' => $model->completed_odometer,
                    'started_at' => $model->started_at?->toDateTimeString(),
                    'completed_at' => $model->completed_at?->toDateTimeString(),
                ];

                if (array_key_exists('odo_start', $tData)) {
                    $model->start_odometer = $tData['odo_start'];
                }
                if (array_key_exists('odo_end', $tData)) {
                    $model->completed_odometer = $tData['odo_end'];
                }
                if (!empty($tData['start_date'])) {
                    $tStartTime = !empty($tData['start_time']) ? $tData['start_time'] : '00:00';
                    $model->started_at = Carbon::parse($tData['start_date'] . ' ' . $tStartTime);
                }
                if (!empty($tData['end_date'])) {
                    $tEndTime = !empty($tData['end_time']) ? $tData['end_time'] : '00:00';
                    $model->completed_at = Carbon::parse($tData['end_date'] . ' ' . $tEndTime);
                }

                $model->save();

                $tasksChanges[] = [
                    'type' => $tData['type'],
                    'id' => $model->id,
                    'before' => $taskBefore,
                    'after' => [
                        'odo_start' => $model->start_odometer,
                        'odo_end' => $model->completed_odometer,
                        'started_at' => $model->started_at?->toDateTimeString(),
                        'completed_at' => $model->completed_at?->toDateTimeString(),
                    ],
                ];
            }
        }

        $shift->refresh();
        $this->hppService->calculateProrata($shift);

        \Illuminate\Support\Facades\Log::info('SPV Update Driver Shift', [
            'user_id' => $user->id,
            'user_name' => $user->full_name ?? $user->name ?? '-',
            'user_role' => $user->role ?? $relRole,
            'shift_id' => $shift->id,
            'before' => $shiftBefore,
            'after' => $shiftAfter,
            'tasks_changes' => $tasksChanges,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Data perjalanan dan tugas berhasil diperbarui.',
        ]);
    }

    /**
     * Export Excel Laporan Driver (Dengan Grafik & Data)
     */
    public function exportDriverReport(Request $request)
    {
        if (auth()->check() && !auth()->user()->hasPermission('Export Laporan')) {
            abort(403, 'Anda tidak memiliki hak akses untuk mengekspor Laporan.');
        }

        [$startDate, $endDate, $preset] = $this->getDateRange($request);
        
        $driverIds = $request->input('driver_id', []);
        if (!is_array($driverIds)) {
            $driverIds = $driverIds ? [$driverIds] : [];
        }
        $driverIds = array_values(array_filter($driverIds));

        $vehicleIds = $request->input('vehicle_id', []);
        if (!is_array($vehicleIds)) {
            $vehicleIds = $vehicleIds ? [$vehicleIds] : [];
        }
        $vehicleIds = array_values(array_filter($vehicleIds));

        $status = $request->input('status');

        $query = Shift::with(['driver', 'vehicle', 'pickupTasks', 'deliveryAssignments.salesOrder'])
            ->whereBetween('work_date', [$startDate->toDateString(), $endDate->toDateString()]);

        if (!empty($driverIds)) {
            $query->whereIn('driver_id', $driverIds);
        }
        if (!empty($vehicleIds)) {
            $query->whereIn('vehicle_id', $vehicleIds);
        }
        if ($status === 'completed') {
            $query->whereNotNull('check_out_at');
        } elseif ($status === 'active') {
            $query->whereNull('check_out_at');
        }

        $shifts = $query->orderBy('work_date', 'desc')->orderBy('check_in_at', 'desc')->get();

        // Cek kontinuitas odometer per kendaraan (dari perjalanan terlama ke terbaru)
        $odoWarningsByShiftId = [];
        $lastOdoByVehicle = [];
        foreach ($shifts->reverse() as $s) {
            $vId = $s->vehicle_id;
            if (!$vId) {
                continue;
            }
            $sOdoStart = $s->start_odometer ?? 0;
            $sOdoEnd = $s->end_odometer ?? 0;
            if (isset($lastOdoByVehicle[$vId]) && $lastOdoByVehicle[$vId] > 0) {
                if ((float) $sOdoStart < (float) $lastOdoByVehicle[$vId]) {
                    $odoWarningsByShiftId[$s->id] = 'Odo awal (' . number_format($sOdoStart, 0, ',', '.') . ') lebih kecil dari odo akhir perjalanan sebelumnya (' . number_format($lastOdoByVehicle[$vId], 0, ',', '.') . ')';
                }
            }
            if ($sOdoEnd > 0) {
                $lastOdoByVehicle[$vId] = $sOdoEnd;
            }
        }

        // Summary metrics
        $allVehicles = Vehicle::where('active', true)->get();
        $targetVehicles = !empty($vehicleIds) ? $allVehicles->whereIn('id', $vehicleIds) : $allVehicles;
        $totalVehicles = $targetVehicles->count();
        $targetVehicleIds = $targetVehicles->pluck('id')->all();
        $usedVehicles = $shifts->pluck('vehicle_id')->filter()->unique()->intersect($targetVehicleIds)->count();
        $standbyVehicles = max(0, $totalVehicles - $usedVehicles);
        $totalKm = $shifts->sum(function($s) {
            return ($s->end_odometer && $s->start_odometer) ? max(0, $s->end_odometer - $s->start_odometer) : 0;
        });
        $totalTasks = $shifts->sum(function($s) {
            return $s->pickupTasks->count() + $s->deliveryAssignments->count();
        });

        $summary = [
            'period' => $startDate->translatedFormat('d M Y') . ' - ' . $endDate->translatedFormat('d M Y'),
            'total_shifts' => $shifts->count(),
            'total_km' => $totalKm,
            'total_vehicles' => $totalVehicles,
            'operasional_vehicles' => $usedVehicles,
            'standby_vehicles' => $standbyVehicles,
            'pct_operasional' => $totalVehicles > 0 ? round(($usedVehicles / $totalVehicles) * 100, 1) : 0,
            'pct_standby' => $totalVehicles > 0 ? round(($standbyVehicles / $totalVehicles) * 100, 1) : 0,
            'total_tasks' => $totalTasks,
        ];

        // Process base64 chart images if posted
        $chartImages = [];
        $chartKeys = ['chart_vehicle_pct', 'chart_usage', 'chart_km_vehicle', 'chart_km_driver', 'chart_tasks_driver'];

        foreach ($chartKeys as $key) {
            $b64 = $request->input($key);
            if ($b64 && str_contains($b64, 'base64,')) {
                $parts = explode('base64,', $b64);
                $imgData = base64_decode($parts[1]);
                if ($imgData !== false) {
                    $tmpPath = tempnam(sys_get_temp_dir(), 'exp_chart_') . '.png';
                    file_put_contents($tmpPath, $imgData);
                    $chartImages[$key] = $tmpPath;
                }
            }
        }

        $filename = 'Laporan_Driver_Grafik_' . $startDate->format('Ymd') . '_' . $endDate->format('Ymd') . '.xlsx';
        return Excel::download(new DriverReportExport($shifts, $summary, $chartImages), $filename);
    }

    /**
     * Index redirecting to driverReport
     */
    public function index(Request $request)
    {
        return $this->driverReport($request);
    }

    /**
     * Laporan Logistik & Distribusi (Submenu Baru)
     */
    public function logisticsReport(Request $request)
    {
        [$startDate, $endDate] = $this->logisticsService->parseDateRange($request);

        $filters = [
            'start_date' => $startDate,
            'end_date' => $endDate,
            'search' => $request->input('search'),
            'customer' => $request->input('customer'),
            'task_type' => $request->input('task_type'),
            'status' => $request->input('status'),
        ];

        $cacheKey = 'logistics_report_' . md5(json_encode([
            'start_date' => $startDate->toDateTimeString(),
            'end_date' => $endDate->toDateTimeString(),
            'search' => $filters['search'],
            'customer' => $filters['customer'],
            'task_type' => $filters['task_type'],
            'status' => $filters['status'],
        ]));

        $reportData = \Illuminate\Support\Facades\Cache::remember($cacheKey, 60, function () use ($filters) {
            return [
                'logistics' => $this->logisticsService->getLogisticsReport($filters),
                'expedition' => $this->logisticsService->getExpeditionReport($filters),
                'internal' => $this->logisticsService->getInternalShippingReport($filters),
            ];
        });

        $logistics = $reportData['logistics'];
        $expedition = $reportData['expedition'];
        $internal = $reportData['internal'];

        // Kumpulkan list customer unik untuk filter dropdown
        $allCustomers = collect($logistics['rows'])->pluck('customer')
            ->merge(collect($expedition['rows'])->pluck('customer'))
            ->merge(collect($internal['rows'])->pluck('customer'))
            ->filter(fn($c) => $c && $c !== '-')
            ->unique()
            ->sort()
            ->values();

        // Kumpulkan list jenis tugas unik
        $allTaskTypes = collect($logistics['rows'])->pluck('task_type')
            ->merge(collect($expedition['rows'])->pluck('task_type'))
            ->merge(collect($internal['rows'])->pluck('task_type'))
            ->filter(fn($t) => $t && $t !== '-')
            ->unique()
            ->sort()
            ->values();

        $activeTab = $request->input('tab', 'logistics');
        $perPage = (int) $request->input('per_page', 15);
        if ($perPage < 5 || $perPage > 100) $perPage = 15;

        // Siapkan Pagination untuk masing-masing tab
        $pageLogistics = (int) $request->input('page_logistics', ($activeTab === 'logistics' ? $request->input('page', 1) : 1));
        $logisticsCollection = collect($logistics['rows']);
        $paginatedLogisticsRows = new LengthAwarePaginator(
            $logisticsCollection->forPage($pageLogistics, $perPage)->values(),
            $logisticsCollection->count(),
            $perPage,
            $pageLogistics,
            ['path' => Paginator::resolveCurrentPath(), 'pageName' => 'page_logistics', 'query' => $request->query()]
        );

        $pageExpedition = (int) $request->input('page_expedition', ($activeTab === 'expedition' ? $request->input('page', 1) : 1));
        $expeditionCollection = collect($expedition['rows']);
        $paginatedExpeditionRows = new LengthAwarePaginator(
            $expeditionCollection->forPage($pageExpedition, $perPage)->values(),
            $expeditionCollection->count(),
            $perPage,
            $pageExpedition,
            ['path' => Paginator::resolveCurrentPath(), 'pageName' => 'page_expedition', 'query' => $request->query()]
        );

        $pageInternal = (int) $request->input('page_internal', ($activeTab === 'internal' ? $request->input('page', 1) : 1));
        $internalCollection = collect($internal['rows']);
        $paginatedInternalRows = new LengthAwarePaginator(
            $internalCollection->forPage($pageInternal, $perPage)->values(),
            $internalCollection->count(),
            $perPage,
            $pageInternal,
            ['path' => Paginator::resolveCurrentPath(), 'pageName' => 'page_internal', 'query' => $request->query()]
        );

        return view('reports.logistics', compact(
            'logistics',
            'expedition',
            'internal',
            'paginatedLogisticsRows',
            'paginatedExpeditionRows',
            'paginatedInternalRows',
            'startDate',
            'endDate',
            'filters',
            'allCustomers',
            'allTaskTypes',
            'activeTab',
            'perPage'
        ));
    }

    /**
     * Export Excel Laporan Logistik & Distribusi
     */
    public function exportLogistics(Request $request)
    {
        [$startDate, $endDate] = $this->logisticsService->parseDateRange($request);

        $filters = [
            'start_date' => $startDate,
            'end_date' => $endDate,
            'search' => $request->input('search'),
            'customer' => $request->input('customer'),
            'task_type' => $request->input('task_type'),
            'status' => $request->input('status'),
        ];

        $data = [
            'logistics' => $this->logisticsService->getLogisticsReport($filters),
            'expedition' => $this->logisticsService->getExpeditionReport($filters),
            'internal' => $this->logisticsService->getInternalShippingReport($filters),
        ];

        $activeTab = $request->input('tab', 'logistics');
        $filename = 'Laporan_Logistik_Distribusi_' . $startDate->format('Ymd') . '_' . $endDate->format('Ymd') . '.xlsx';

        return Excel::download(new LogisticsReportExport($data, $activeTab), $filename);
    }
}
