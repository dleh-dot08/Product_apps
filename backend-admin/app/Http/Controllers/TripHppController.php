<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Shift;
use App\Services\HppCalculationService;

class TripHppController extends Controller
{
    protected $hppService;

    public function __construct(HppCalculationService $hppService)
    {
        $this->hppService = $hppService;
    }

    public function index(Request $request)
    {
        // 1. Load Shifts (Armada Internal)
        $shiftQuery = Shift::with(['vehicle', 'driver', 'pickupTasks.items', 'deliveryAssignments.salesOrder.items', 'expenses'])
            ->orderBy('work_date', 'desc');

        if ($request->filled('start_date')) {
            $shiftQuery->whereDate('work_date', '>=', $request->start_date);
        }
        if ($request->filled('end_date')) {
            $shiftQuery->whereDate('work_date', '<=', $request->end_date);
        }

        $allShifts = $shiftQuery->get();

        $totalTrips = $allShifts->count();
        
        $totalCost = 0;
        $totalItems = 0;
        $totalJarak = 0;
        $totalDurasi = 0;
        $costComposition = [
            'BBM' => 0,
            'Manpower' => 0,
            'Tol' => 0,
            'Parkir' => 0,
            'Lainnya' => 0,
            'Depresiasi' => 0,
            'Ekspedisi' => 0,
        ];

        // Process each shift and attach calculated properties
        foreach ($allShifts as $shift) {
            $shift->is_expedition = false;
            $calc = $this->hppService->getSavedOrCalculateProrata($shift);
            $shift->calc_details = $calc;
            $shift->total_cost = $calc['costs']['total'];
            $shift->sort_date = $shift->work_date ? $shift->work_date->timestamp : 0;

            $totalCost += $calc['costs']['total'];
            $totalItems += $shift->pickupTasks->sum('quantity') + 
                           $shift->deliveryAssignments->sum(function($d) { return $d->salesOrder->ordered_quantity ?? 0; });

            if ($shift->start_odometer && $shift->end_odometer) {
                $totalJarak += max(0, $shift->end_odometer - $shift->start_odometer);
            }
            if ($shift->check_in_at && $shift->check_out_at) {
                $totalDurasi += $shift->check_in_at->diffInMinutes($shift->check_out_at);
            }

            $costComposition['BBM'] += $calc['costs']['fuel'];
            $costComposition['Manpower'] += $calc['costs']['manpower'];
            $costComposition['Tol'] += $calc['costs']['toll'];
            $costComposition['Parkir'] += $calc['costs']['parking'];
            $costComposition['Lainnya'] += $calc['costs']['other'];
            $costComposition['Depresiasi'] += $calc['costs']['depreciation'] ?? 0;
        }

        // 2. Load Expeditions (Vendor 3PL / Kargo)
        $expQuery = \App\Models\Expedition::with(['items', 'vendor'])
            ->orderBy('shipping_date', 'desc');

        if ($request->filled('start_date')) {
            $expQuery->whereDate('shipping_date', '>=', $request->start_date);
        }
        if ($request->filled('end_date')) {
            $expQuery->whereDate('shipping_date', '<=', $request->end_date);
        }

        $allExpeditions = $expQuery->get();

        $totalExpeditions = $allExpeditions->count();
        $totalExpeditionCost = 0;
        $totalExpeditionItems = 0;

        foreach ($allExpeditions as $expedition) {
            $expedition->is_expedition = true;
            $calc = $this->hppService->calculateExpeditionProrata($expedition);
            $expedition->calc_details = $calc;
            $expCost = (float) ($expedition->cost_amount ?? 0);
            $expedition->total_cost = $expCost;
            $expedition->sort_date = $expedition->shipping_date 
                ? $expedition->shipping_date->timestamp 
                : ($expedition->created_at ? $expedition->created_at->timestamp : 0);

            $totalExpeditionCost += $expCost;
            $itemQtySum = $expedition->items->sum('quantity');
            $totalExpeditionItems += ($itemQtySum > 0 ? $itemQtySum : ($expedition->total_colli ?: 1));
        }

        $costComposition['Ekspedisi'] = $totalExpeditionCost;

        // Akumulasi Keseluruhan HPP Logistik
        $grandTotalCost = $totalCost + $totalExpeditionCost;
        $grandTotalItems = $totalItems + $totalExpeditionItems;
        $avgHppPerItem = $grandTotalItems > 0 ? $grandTotalCost / $grandTotalItems : 0;

        // Gabungkan seluruh logistik (Armada Internal + Vendor Ekspedisi) diurutkan berdasarkan tanggal terbaru
        $combinedLogistics = $allShifts->concat($allExpeditions)->sortByDesc('sort_date')->values();

        // Collect all driver & vehicle options before filtering
        $allDriverOptions = $allShifts->map(fn($s) => $s->driver?->name)->filter()->unique()->sort()->values();
        $allVehicleOptions = $allShifts->map(fn($s) => $s->vehicle?->plate_number)->filter()->unique()->sort()->values();

        // Server-side filtering across ALL pages
        $search = strtolower(trim((string) $request->get('search', '')));
        $statusFilter = strtolower(trim((string) $request->get('status', '')));
        $driverFilter = strtolower(trim((string) $request->get('driver', '')));
        $vehicleFilter = strtolower(trim((string) $request->get('vehicle', '')));

        if ($search !== '' || $statusFilter !== '' || $driverFilter !== '' || $vehicleFilter !== '') {
            $combinedLogistics = $combinedLogistics->filter(function ($item) use ($search, $statusFilter, $driverFilter, $vehicleFilter) {
                $isExp = !empty($item->is_expedition);
                $driverName = $isExp ? ($item->vendor_name ?? '') : ($item->driver?->name ?? '');
                $plateNumber = $isExp ? ($item->tracking_number ?? '') : ($item->vehicle?->plate_number ?? '');
                $statusVal = strtolower((string) ($item->status ?? ''));

                if ($statusFilter !== '' && !str_contains($statusVal, $statusFilter)) {
                    return false;
                }
                if ($driverFilter !== '' && strtolower($driverName) !== $driverFilter) {
                    return false;
                }
                if ($vehicleFilter !== '' && strtolower($plateNumber) !== $vehicleFilter) {
                    return false;
                }
                if ($search !== '') {
                    $haystackParts = [$driverName, $plateNumber, $statusVal];
                    if ($isExp) {
                        $haystackParts[] = $item->expedition_number ?? '';
                        $haystackParts[] = $item->reference_number ?? '';
                        $haystackParts[] = $item->customer_vendor_name ?? '';
                    } else {
                        foreach ($item->pickupTasks as $pt) {
                            $haystackParts[] = $pt->reference_number ?? '';
                            $haystackParts[] = $pt->pickup_name ?? '';
                            $haystackParts[] = $pt->destination_name ?? '';
                        }
                        foreach ($item->deliveryAssignments as $da) {
                            $haystackParts[] = $da->salesOrder?->so_number ?? '';
                            $haystackParts[] = $da->salesOrder?->customer_name ?? '';
                        }
                    }
                    $haystack = strtolower(implode(' ', $haystackParts));
                    if (!str_contains($haystack, $search)) {
                        return false;
                    }
                }
                return true;
            })->values();
        }

        // Paginate the combined collection manually for the table
        $perPage = $request->get('per_page', 10);
        $page = \Illuminate\Pagination\Paginator::resolveCurrentPage() ?: 1;
        
        $shifts = new \Illuminate\Pagination\LengthAwarePaginator(
            $combinedLogistics->forPage($page, $perPage),
            $combinedLogistics->count(),
            $perPage,
            $page,
            ['path' => \Illuminate\Pagination\Paginator::resolveCurrentPath(), 'query' => $request->query()]
        );

        return view('hpp.index', compact(
            'shifts',
            'totalTrips',
            'totalCost',
            'totalExpeditions',
            'totalExpeditionCost',
            'grandTotalCost',
            'grandTotalItems',
            'avgHppPerItem',
            'costComposition',
            'totalJarak',
            'totalDurasi',
            'allDriverOptions',
            'allVehicleOptions'
        ));
    }

    public function show($id)
    {
        $shift = Shift::with(['vehicle', 'driver', 'pickupTasks.items', 'deliveryAssignments.salesOrder.items', 'expenses'])->findOrFail($id);
        
        $prorataDetails = $this->hppService->getSavedOrCalculateProrata($shift);

        return view('hpp.show', compact('shift', 'prorataDetails'));
    }

    public function comparison(Request $request)
    {
        $shiftQuery = Shift::with(['vehicle', 'driver', 'deliveryAssignments.salesOrder.items', 'pickupTasks.items', 'expenses'])
            ->where(function ($q) {
                $q->has('deliveryAssignments')->orHas('pickupTasks');
            })
            ->orderBy('work_date', 'desc')
            ->orderBy('id', 'desc');

        if ($request->filled('start_date')) {
            $shiftQuery->whereDate('work_date', '>=', $request->start_date);
        }
        if ($request->filled('end_date')) {
            $shiftQuery->whereDate('work_date', '<=', $request->end_date);
        }

        $shiftsList = $shiftQuery->limit(50)->get();

        $selectedShift = null;
        if ($request->filled('shift_id')) {
            $selectedShift = $shiftsList->firstWhere('id', (int) $request->shift_id)
                ?? Shift::with(['vehicle', 'driver', 'deliveryAssignments.salesOrder.items', 'pickupTasks.items', 'expenses'])->find($request->shift_id);
        } else {
            $selectedShift = $shiftsList->first();
        }

        $prorataDetails = $selectedShift
            ? $this->hppService->getSavedOrCalculateProrata($selectedShift)
            : null;

        return view('hpp.comparison', compact('shiftsList', 'selectedShift', 'prorataDetails'));
    }

    public function export(Request $request)
    {
        $filters = [
            'start_date' => $request->input('date_from'),
            'end_date' => $request->input('date_to'),
            'driver_id' => $request->input('driver_id'),
            'vehicle_id' => $request->input('vehicle_id'),
        ];

        return \Maatwebsite\Excel\Facades\Excel::download(new \App\Exports\HppRitaseExport(null, $filters), 'Laporan_HPP_Ritase_' . date('Ymd_His') . '.xlsx');
    }

    public function destroy($id)
    {
        // Hanya Super Admin yang boleh delete
        if (!auth()->check() || !auth()->user()->roleRelation || strtoupper(auth()->user()->roleRelation->name) !== 'SUPER ADMIN') {
            return redirect()->back()->with('error', 'Anda tidak memiliki hak akses untuk menghapus data ini.');
        }

        $shift = Shift::findOrFail($id);
        $shift->delete();

        return redirect()->route('hpp.index')->with('success', 'Data HPP / Trip berhasil dihapus.');
    }

    public function recalculateAll()
    {
        $count = $this->hppService->recalculateAll();
        return redirect()->route('hpp.index')->with('success', "Berhasil menyinkronkan dan menghitung ulang HPP untuk {$count} data ritase!");
    }
}
