<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\PickupTask;
use App\Models\DeliveryAssignment;
use App\Models\Expense;
use Illuminate\Support\Facades\Auth;

class ExpenseController extends Controller
{
    /**
     * Store a newly created expense from mobile app during a task.
     */
    public function storeFromTask(Request $request, $id)
    {
        $request->validate([
            'amount' => 'required|numeric',
            'category' => 'required|string', // e.g. BBM, Tol, Parkir, Lainnya
        ]);

        $task = PickupTask::find($id);
        if (!$task) {
            $task = DeliveryAssignment::find($id);
        }

        if (!$task) {
            return response()->json(['message' => 'Tugas tidak ditemukan'], 404);
        }

        if (in_array(strtolower((string) $task->status), ['completed', 'delivered'])) {
            $completedAt = $task->completed_at ?? $task->updated_at;
            if ($completedAt && \Carbon\Carbon::parse($completedAt)->startOfDay()->addDays(3)->endOfDay()->isPast()) {
                return response()->json(['message' => 'Batas pengisian biaya maksimal H+3 setelah tugas selesai'], 422);
            }
        }

        if (!$task->shift_id) {
            // Auto create shift for backward compatibility if task is already on_route or arrived
            if (in_array($task->status, ['on_route', 'arrived'])) {
                $vehicle = \App\Models\Vehicle::find($task->vehicle_id);
                $driver = \App\Models\User::find($task->driver_id);
                $rateHour = $driver ? ($driver->manpower_rate_per_hour ?? 0) : 0;

                $shift = \App\Models\Shift::create([
                    'driver_id' => $task->driver_id,
                    'vehicle_id' => $task->vehicle_id ?? null,
                    'work_date' => now()->toDateString(),
                    'check_in_at' => $task->started_at ?? now(),
                    'start_odometer' => $task->start_odometer ?? 0,
                    'fuel_price_per_liter' => $vehicle ? $vehicle->fuel_price_per_liter : 0,
                    'km_per_liter' => $vehicle ? $vehicle->km_per_liter : 0,
                    'manpower_rate_per_hour' => $rateHour,
                    'manpower_rate_per_minute' => $rateHour / 60,
                    'manpower_rate_per_second' => $rateHour / 3600,
                    'manpower_count' => $driver ? ($driver->manpower_count ?? 1) : 1,
                    'source' => 'task',
                    'task_reference' => $task->reference_number ?? ('TASK-' . $task->id),
                ]);
                $task->update(['shift_id' => $shift->id]);
                // Re-fetch or update the task's shift_id in memory
                $task->shift_id = $shift->id;
            } else {
                return response()->json(['message' => 'Mulai perjalanan terlebih dahulu (Shift belum aktif)'], 409);
            }
        }

        // Map UI category to DB enum
        $dbCategory = 'other';
        $uiCategory = strtolower($request->category);
        if ($uiCategory === 'bbm') $dbCategory = 'fuel';
        elseif ($uiCategory === 'tol') $dbCategory = 'toll';
        elseif ($uiCategory === 'parkir') $dbCategory = 'parking';
        
        $expense = new Expense();
        $expense->shift_id = $task->shift_id;
        $expense->driver_id = Auth::id() ?? $task->driver_id;
        $expense->category = $dbCategory;
        $expense->amount = $request->amount;
        $expense->description = $request->description; // Custom category if 'Lainnya'
        $expense->notes = $request->notes; // Additional notes
        
        if ($request->hasFile('receipt')) {
            $file = $request->file('receipt');
            $fileName = time() . '_' . preg_replace('/[^a-zA-Z0-9_\-\.]/', '_', $file->getClientOriginalName());
            $path = "task-driver/{$id}/expenses/{$fileName}";
            
            $minio = new \App\Services\Storage\MinioService();
            try {
                $minio->getClient()->putObject([
                    'Bucket' => 'driver-apps',
                    'Key'    => $path,
                    'SourceFile' => $file->getRealPath(),
                    'ContentType' => $file->getMimeType(),
                ]);
                $expense->receipt_url = $path;
            } catch (\Exception $e) {
                \Illuminate\Support\Facades\Log::error("MinIO Upload Error: " . $e->getMessage());
                return response()->json(['message' => 'Gagal upload receipt: ' . $e->getMessage()], 500);
            }
        }

        $expense->save();

        return response()->json([
            'message' => 'Pengeluaran berhasil disimpan',
            'data' => $expense
        ], 201);
    }

    /**
     * Store a newly created expense from mobile app during a manifest/DO.
     */
    public function storeFromManifest(Request $request, $id)
    {
        $request->validate([
            'amount' => 'required|numeric',
            'category' => 'required|string',
        ]);

        $manifest = \App\Models\TaskManifest::find($id);
        if (!$manifest) {
            return response()->json(['message' => 'Delivery Order tidak ditemukan'], 404);
        }

        // Get active shift for driver or create one
        $driverId = Auth::id() ?? $manifest->driver_id;
        
        $shift = \App\Models\Shift::where('driver_id', $driverId)
            ->whereNull('check_out_at')
            ->first();

        if (!$shift) {
            return response()->json(['message' => 'Mulai perjalanan (Clock-in) terlebih dahulu sebelum menambah pengeluaran'], 409);
        }

        $dbCategory = 'other';
        $uiCategory = strtolower($request->category);
        if ($uiCategory === 'bbm') $dbCategory = 'fuel';
        elseif ($uiCategory === 'tol') $dbCategory = 'toll';
        elseif ($uiCategory === 'parkir') $dbCategory = 'parking';
        
        $expense = new Expense();
        $expense->shift_id = $shift->id;
        $expense->driver_id = $driverId;
        $expense->category = $dbCategory;
        $expense->amount = $request->amount;
        $expense->description = $request->description;
        $expense->notes = $request->notes;
        
        if ($request->hasFile('receipt')) {
            $file = $request->file('receipt');
            $fileName = time() . '_' . preg_replace('/[^a-zA-Z0-9_\-\.]/', '_', $file->getClientOriginalName());
            $path = "manifests/{$id}/expenses/{$fileName}";
            
            $minio = new \App\Services\Storage\MinioService();
            try {
                $minio->getClient()->putObject([
                    'Bucket' => 'driver-apps',
                    'Key'    => $path,
                    'SourceFile' => $file->getRealPath(),
                    'ContentType' => $file->getMimeType(),
                ]);
                $expense->receipt_url = $path;
            } catch (\Exception $e) {
                \Illuminate\Support\Facades\Log::error("MinIO Upload Error: " . $e->getMessage());
                return response()->json(['message' => 'Gagal upload receipt: ' . $e->getMessage()], 500);
            }
        }

        $expense->save();

        return response()->json([
            'message' => 'Pengeluaran berhasil disimpan',
            'data' => $expense
        ], 201);
    }

    /**
     * Store a newly created expense for a specific shift.
     */
    public function storeForShift(Request $request, $shift_id)
    {
        $request->validate([
            'amount' => 'required|numeric',
            'category' => 'required|string',
        ]);

        $shift = \App\Models\Shift::find($shift_id);
        if (!$shift) {
            return response()->json(['message' => 'Shift tidak ditemukan'], 404);
        }

        if ($shift->check_out_at && \Carbon\Carbon::parse($shift->check_out_at)->startOfDay()->addDays(3)->endOfDay()->isPast()) {
            return response()->json(['message' => 'Batas pengisian biaya maksimal H+3 setelah shift selesai'], 422);
        }

        $driverId = Auth::id() ?? $shift->driver_id;

        $dbCategory = 'other';
        $uiCategory = strtolower($request->category);
        if ($uiCategory === 'bbm') $dbCategory = 'fuel';
        elseif ($uiCategory === 'tol') $dbCategory = 'toll';
        elseif ($uiCategory === 'parkir') $dbCategory = 'parking';
        
        $expense = new Expense();
        $expense->shift_id = $shift->id;
        $expense->driver_id = $driverId;
        $expense->task_manifest_id = $request->task_manifest_id ?? null;
        $expense->category = $dbCategory;
        $expense->amount = $request->amount;
        $expense->description = $request->description;
        $expense->notes = $request->notes;
        
        if ($request->hasFile('receipt')) {
            $file = $request->file('receipt');
            $fileName = time() . '_' . preg_replace('/[^a-zA-Z0-9_\-\.]/', '_', $file->getClientOriginalName());
            $path = "shifts/{$shift->id}/expenses/{$fileName}";
            
            $minio = new \App\Services\Storage\MinioService();
            try {
                $minio->getClient()->putObject([
                    'Bucket' => 'driver-apps',
                    'Key'    => $path,
                    'SourceFile' => $file->getRealPath(),
                    'ContentType' => $file->getMimeType(),
                ]);
                $expense->receipt_url = $path;
            } catch (\Exception $e) {
                \Illuminate\Support\Facades\Log::error("MinIO Upload Error: " . $e->getMessage());
                return response()->json(['message' => 'Gagal upload receipt: ' . $e->getMessage()], 500);
            }
        }

        $expense->save();

        return response()->json([
            'message' => 'Pengeluaran berhasil disimpan',
            'data' => $expense
        ], 201);
    }
}
