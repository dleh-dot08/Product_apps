<?php

namespace App\Http\Controllers;

use App\Models\Vehicle;
use App\Models\VehicleServiceLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class VehicleServiceController extends Controller
{
    public function index(Request $request)
    {
        $today = now()->toDateString();
        $startDate = $request->filled('start_date') ? $request->get('start_date') : $today;
        $endDate = $request->filled('end_date') ? $request->get('end_date') : $today;
        if ($startDate > $endDate) {
            [$startDate, $endDate] = [$endDate, $startDate];
        }
        $apiError = null;
        $syncedAt = null;

        // Ambil daftar plat nomor dari Master Data Kendaraan
        $masterPlates = Vehicle::pluck('plate_number')
            ->map(fn($p) => strtoupper(trim((string) $p)))
            ->filter()
            ->unique()
            ->values();

        // Tarik & simpan snapshot dari API jika rentang mencakup hari ini atau diminta refresh
        if (($startDate <= $today && $endDate >= $today) || $request->boolean('refresh')) {
            $apiKey = env('VEHICLE_STATUS_API_KEY', 'acbb5441bdec6a5717b1936249d739872822b441aaa0e63169e115077e90de3a');
            try {
                $response = Http::withOptions(['verify' => false])
                    ->timeout(10)
                    ->withHeaders([
                        'Accept' => 'application/json',
                        'X-API-Key' => $apiKey,
                    ])
                    ->get('https://intern.gte.co.id/api/v1/vehicles');

                if ($response->successful()) {
                    $apiVehicles = $response->json('data', []);
                    foreach ($apiVehicles as $v) {
                        $plate = strtoupper(trim((string) ($v['license_plate'] ?? '')));
                        if ($plate === '' || ($masterPlates->isNotEmpty() && !$masterPlates->contains($plate))) {
                            continue;
                        }
                        VehicleServiceLog::updateOrCreate(
                            [
                                'recorded_date' => $today,
                                'license_plate' => $plate,
                            ],
                            [
                                'external_vehicle_id' => $v['id'] ?? null,
                                'asset_number' => $v['asset_number'] ?? null,
                                'vehicle_name' => $v['name'] ?? null,
                                'vehicle_type' => $v['vehicle_type'] ?? null,
                                'brand' => $v['brand'] ?? null,
                                'model' => $v['model'] ?? null,
                                'year' => $v['year'] ?? null,
                                'company_name' => $v['company']['name'] ?? null,
                                'department' => $v['department'] ?? null,
                                'status' => $v['status'] ?? 'Ready',
                                'is_under_service' => !empty($v['is_under_service']),
                            ]
                        );
                    }
                    $syncedAt = now()->format('d/m/Y H:i:s');
                } else {
                    $apiError = 'Gagal mengambil data dari API (HTTP ' . $response->status() . ')';
                }
            } catch (\Throwable $e) {
                $apiError = 'Koneksi ke API gagal: ' . $e->getMessage();
            }
        }

        // Ambil snapshot terbaru per plat nomor dalam rentang tanggal
        $latestLogsQuery = VehicleServiceLog::whereBetween('recorded_date', [$startDate, $endDate]);
        if ($masterPlates->isNotEmpty()) {
            $latestLogsQuery->whereIn('license_plate', $masterPlates->all());
        }

        $allForRange = $latestLogsQuery->orderBy('recorded_date', 'desc')
            ->orderBy('license_plate')
            ->get()
            ->unique('license_plate')
            ->values();

        // Hitung total hari service & list tanggal service per plat nomor dalam rentang tanggal
        $serviceLogs = VehicleServiceLog::whereBetween('recorded_date', [$startDate, $endDate])
            ->where(function ($q) {
                $q->where('is_under_service', true)
                  ->orWhereRaw("LOWER(status) != 'ready'");
            })
            ->orderBy('recorded_date', 'desc')
            ->get(['license_plate', 'recorded_date']);

        $serviceDatesByPlate = $serviceLogs->groupBy('license_plate')
            ->map(fn($rows) => $rows->pluck('recorded_date')->map(fn($d) => $d->format('d/m/Y'))->unique()->values());

        $totalVehicles = $allForRange->count();
        $serviceCount = $allForRange->filter(fn($v) => ($serviceDatesByPlate[$v->license_plate] ?? collect())->isNotEmpty() || $v->is_under_service || strtolower($v->status ?? '') !== 'ready')->count();
        $readyCount = $totalVehicles - $serviceCount;

        $vehicles = $allForRange;

        $search = strtolower(trim((string) $request->get('search', '')));
        $statusFilter = trim((string) $request->get('status', ''));

        if ($search !== '') {
            $vehicles = $vehicles->filter(function ($v) use ($search) {
                $haystack = strtolower(
                    ($v->license_plate ?? '') . ' ' .
                    ($v->vehicle_name ?? '') . ' ' .
                    ($v->asset_number ?? '') . ' ' .
                    ($v->brand ?? '') . ' ' .
                    ($v->model ?? '')
                );
                return str_contains($haystack, $search);
            });
        }

        if ($statusFilter === 'service') {
            $vehicles = $vehicles->filter(fn($v) => $v->is_under_service || strtolower($v->status ?? '') !== 'ready');
        } elseif ($statusFilter === 'ready') {
            $vehicles = $vehicles->filter(fn($v) => !$v->is_under_service && strtolower($v->status ?? '') === 'ready');
        }

        $vehicles = $vehicles->values();

        return view('vehicle_services.index', compact(
            'vehicles',
            'startDate',
            'endDate',
            'totalVehicles',
            'readyCount',
            'serviceCount',
            'serviceDatesByPlate',
            'apiError',
            'syncedAt'
        ));
    }
}
