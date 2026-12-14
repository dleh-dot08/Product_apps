<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\PickupTask;
use App\Http\Requests\StorePickupTaskRequest;
use App\Http\Requests\UpdatePickupTaskStatusRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PickupTaskController extends Controller
{
    /**
     * GET /api/pickup
     * Menampilkan daftar tugas
     */
    public function index(Request $request)
    {
        $user = Auth::user();
        
        // Cek Role
        $roleName = strtolower($user->roleRelation->name ?? $user->role->name ?? '');
        
        $statusPickupSelect = $roleName === 'driver' 
            ? DB::raw("CASE WHEN (pickup_tasks.driver_id IS NULL OR (pickup_tasks.driver_id != '" . $user->id . "' AND pickup_tasks.co_driver_id != '" . $user->id . "') OR (DATE(pickup_tasks.assigned_at) < CURRENT_DATE AND pickup_tasks.status NOT IN ('completed', 'delivered') AND COALESCE(pickup_tasks.is_out_of_city, false) = false)) THEN 'Tidak Terkirim' ELSE pickup_tasks.status END as status")
            : 'pickup_tasks.status';

        $statusDeliverySelect = $roleName === 'driver'
            ? DB::raw("CASE WHEN (delivery_assignments.driver_id IS NULL OR (delivery_assignments.driver_id != '" . $user->id . "' AND delivery_assignments.co_driver_id != '" . $user->id . "') OR (DATE(delivery_assignments.assigned_at) < CURRENT_DATE AND delivery_assignments.status NOT IN ('completed', 'delivered') AND COALESCE(delivery_assignments.is_out_of_city, false) = false)) THEN 'Tidak Terkirim' ELSE delivery_assignments.status END as status")
            : 'delivery_assignments.status';

        $pickups = DB::table('pickup_tasks')
            ->whereNull('pickup_tasks.deleted_at')
            ->where(function ($q) {
                $q->whereNull('pickup_tasks.status')
                  ->orWhere('pickup_tasks.status', '!=', 'draft');
            })
            ->when(!$request->boolean('show_all'), function ($q) use ($user) {
                $q->where(function ($sub) use ($user) {
                    $sub->where('pickup_tasks.driver_id', $user->id)
                        ->orWhere('pickup_tasks.co_driver_id', $user->id)
                        ->orWhereExists(function ($manifestQuery) use ($user) {
                            $manifestQuery->select(DB::raw(1))
                                ->from('task_manifests')
                                ->whereColumn('task_manifests.id', 'pickup_tasks.manifest_id')
                                ->where(function ($manifestUser) use ($user) {
                                    $manifestUser->where('task_manifests.driver_id', $user->id)
                                        ->orWhere('task_manifests.co_driver_id', $user->id);
                                });
                        });
                });
            })
            ->leftJoin('vehicles', 'pickup_tasks.vehicle_id', '=', 'vehicles.id')
            ->leftJoin('users as driver', 'pickup_tasks.driver_id', '=', 'driver.id')
            ->leftJoin('users as co_driver', 'pickup_tasks.co_driver_id', '=', 'co_driver.id')
            ->select(
                'pickup_tasks.id', 
                'pickup_tasks.reference_number', 
                'pickup_tasks.pickup_name', 
                'pickup_tasks.pickup_location', 
                'pickup_tasks.destination', 
                'pickup_tasks.assigned_at', 
                'pickup_tasks.shift_id',
                $statusPickupSelect, 
                DB::raw("'pickup' as task_type"),
                'pickup_tasks.quantity',
                'pickup_tasks.unit',
                DB::raw("NULL as item_category"),
                'vehicles.plate_number as vehicle_plate_number',
                'vehicles.name as vehicle_name',
                'driver.full_name as driver_name',
                'co_driver.full_name as co_driver_name',
                'pickup_tasks.dispatch_date',
                'pickup_tasks.estimated_arrival',
                'pickup_tasks.proof_photo',
                'pickup_tasks.failure_reason',
                'pickup_tasks.completed_odometer',
                'pickup_tasks.start_odometer',
                'pickup_tasks.start_fuel',
                'pickup_tasks.departure_notes',
                'pickup_tasks.receiver_name',
                'pickup_tasks.receiver_role',
                'pickup_tasks.item_condition',
                'pickup_tasks.has_issue'
            );
            
        $deliveries = DB::table('delivery_assignments')
            ->whereNull('delivery_assignments.deleted_at')
            ->where(function ($q) {
                $q->whereNull('delivery_assignments.status')
                  ->orWhere('delivery_assignments.status', '!=', 'draft');
            })
            ->when(!$request->boolean('show_all'), function ($q) use ($user) {
                $q->where(function ($sub) use ($user) {
                    $sub->where('delivery_assignments.driver_id', $user->id)
                        ->orWhere('delivery_assignments.co_driver_id', $user->id)
                        ->orWhereExists(function ($manifestQuery) use ($user) {
                            $manifestQuery->select(DB::raw(1))
                                ->from('task_manifests')
                                ->whereColumn('task_manifests.id', 'delivery_assignments.manifest_id')
                                ->where(function ($manifestUser) use ($user) {
                                    $manifestUser->where('task_manifests.driver_id', $user->id)
                                        ->orWhere('task_manifests.co_driver_id', $user->id);
                                });
                        });
                });
            })
            ->join('sales_orders', 'delivery_assignments.sales_order_id', '=', 'sales_orders.id')
            ->leftJoin('vehicles', 'delivery_assignments.vehicle_id', '=', 'vehicles.id')
            ->leftJoin('users as driver', 'delivery_assignments.driver_id', '=', 'driver.id')
            ->leftJoin('users as co_driver', 'delivery_assignments.co_driver_id', '=', 'co_driver.id')
            ->select(
                'delivery_assignments.id', 
                'sales_orders.so_number as reference_number', 
                DB::raw("COALESCE(delivery_assignments.pickup_name, 'Gudang AQPA') as pickup_name"), 
                DB::raw("COALESCE(delivery_assignments.pickup_location, '-') as pickup_location"), 
                'sales_orders.customer_name as destination', 
                'delivery_assignments.assigned_at', 
                'delivery_assignments.shift_id',
                $statusDeliverySelect, 
                DB::raw("'delivery' as task_type"),
                'sales_orders.ordered_quantity as quantity',
                'sales_orders.unit',
                'sales_orders.item_description as item_category',
                'vehicles.plate_number as vehicle_plate_number',
                'vehicles.name as vehicle_name',
                'driver.full_name as driver_name',
                'co_driver.full_name as co_driver_name',
                'delivery_assignments.dispatch_date',
                'delivery_assignments.estimated_arrival',
                'delivery_assignments.proof_photo',
                'delivery_assignments.failure_reason',
                'delivery_assignments.completed_odometer',
                'delivery_assignments.start_odometer',
                'delivery_assignments.start_fuel',
                'delivery_assignments.departure_notes',
                'delivery_assignments.receiver_name',
                'delivery_assignments.receiver_role',
                'delivery_assignments.item_condition',
                'delivery_assignments.has_issue'
            );

        if (!$request->boolean('show_all')) {
            $pickups->where(function ($q) use ($user) {
                $q->where('pickup_tasks.driver_id', $user->id)
                  ->orWhere('pickup_tasks.co_driver_id', $user->id)
                  ->orWhereExists(function ($query) use ($user) {
                      $query->select(DB::raw(1))
                            ->from('task_manifests')
                            ->whereColumn('task_manifests.id', 'pickup_tasks.manifest_id')
                            ->where(function ($sub) use ($user) {
                                $sub->where('task_manifests.driver_id', $user->id)
                                    ->orWhere('task_manifests.co_driver_id', $user->id);
                            });
                  })
                  ->orWhereExists(function ($query) use ($user) {
                      $query->select(DB::raw(1))
                            ->from('tasks_manifest_history')
                            ->join('task_manifests', 'tasks_manifest_history.manifest_id', '=', 'task_manifests.id')
                            ->whereColumn('tasks_manifest_history.task_id', 'pickup_tasks.id')
                            ->where('tasks_manifest_history.task_type', 'pickup')
                            ->where(function ($sub) use ($user) {
                                $sub->where('task_manifests.driver_id', $user->id)
                                    ->orWhere('task_manifests.co_driver_id', $user->id);
                            });
                  });
            });
            $deliveries->where(function ($q) use ($user) {
                $q->where('delivery_assignments.driver_id', $user->id)
                  ->orWhere('delivery_assignments.co_driver_id', $user->id)
                  ->orWhereExists(function ($query) use ($user) {
                      $query->select(DB::raw(1))
                            ->from('task_manifests')
                            ->whereColumn('task_manifests.id', 'delivery_assignments.manifest_id')
                            ->where(function ($sub) use ($user) {
                                $sub->where('task_manifests.driver_id', $user->id)
                                    ->orWhere('task_manifests.co_driver_id', $user->id);
                            });
                  })
                  ->orWhereExists(function ($query) use ($user) {
                      $query->select(DB::raw(1))
                            ->from('tasks_manifest_history')
                            ->join('task_manifests', 'tasks_manifest_history.manifest_id', '=', 'task_manifests.id')
                            ->whereColumn('tasks_manifest_history.task_id', 'delivery_assignments.id')
                            ->where('tasks_manifest_history.task_type', 'delivery')
                            ->where(function ($sub) use ($user) {
                                $sub->where('task_manifests.driver_id', $user->id)
                                    ->orWhere('task_manifests.co_driver_id', $user->id);
                            });
                  });
            });
        }

        $unionQuery = $pickups->unionAll($deliveries);
        
        $baseQuery = DB::query()->fromSub($unionQuery, 'tasks');

        // Filter type (task_type)
        if ($request->filled('type') && $request->type !== 'all') {
            $baseQuery->where('task_type', $request->type);
        }

        // Fitur Search
        if ($request->filled('search')) {
            $search = $request->search;
            $baseQuery->where(function($q) use ($search) {
                $q->where('reference_number', 'like', "%{$search}%")
                  ->orWhere('pickup_name', 'like', "%{$search}%")
                  ->orWhere('destination', 'like', "%{$search}%");
            });
        }

        // Filter date
        if ($request->filled('date')) {
            $baseQuery->whereDate('assigned_at', $request->date);
        }
        
        if ($request->filled('start_date')) {
            try {
                $startDate = \Carbon\Carbon::parse(str_replace('/', '-', $request->start_date))->format('Y-m-d');
                $baseQuery->whereDate('assigned_at', '>=', $startDate);
            } catch (\Exception $e) {
                $baseQuery->whereDate('assigned_at', '>=', $request->start_date);
            }
        }
        
        if ($request->filled('end_date')) {
            try {
                $endDate = \Carbon\Carbon::parse(str_replace('/', '-', $request->end_date))->format('Y-m-d');
                $baseQuery->whereDate('assigned_at', '<=', $endDate);
            } catch (\Exception $e) {
                $baseQuery->whereDate('assigned_at', '<=', $request->end_date);
            }
        }

        // Hitung Summary Status (Global dari baseQuery sebelum difilter tab status aktif)
        $summary = (clone $baseQuery)->selectRaw("
            COUNT(*) as total,
            SUM(CASE WHEN status IN ('on_route', 'arrived') THEN 1 ELSE 0 END) as running,
            SUM(CASE WHEN status = 'assigned' THEN 1 ELSE 0 END) as waiting,
            SUM(CASE WHEN status IN ('delivered', 'completed') THEN 1 ELSE 0 END) as completed,
            SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
            SUM(CASE WHEN status = 'Tidak Terkirim' THEN 1 ELSE 0 END) as not_delivered
        ")->first();

        $query = clone $baseQuery;

        // Filter status tab
        if ($request->filled('status') && $request->status !== 'all') {
            if ($request->status === 'berlangsung' || $request->status === 'on_route') {
                $query->whereIn('status', ['on_route', 'arrived']);
            } elseif ($request->status === 'menunggu' || $request->status === 'assigned') {
                $query->where('status', 'assigned');
            } elseif ($request->status === 'selesai' || $request->status === 'delivered') {
                $query->whereIn('status', ['delivered', 'completed']);
            } else {
                $query->where('status', $request->status);
            }
        }

        // Paginasi: default 15 item per halaman, bisa diatur via per_page (maks 200)
        $perPage = min(max((int) $request->input('per_page', 15), 1), 200);
        $tasks = $query->orderBy('assigned_at', 'desc')->paginate($perPage);

        return response()->json([
            'status' => 'success',
            'data' => $tasks->items(),
            'meta' => [
                'current_page' => $tasks->currentPage(),
                'last_page' => $tasks->lastPage(),
                'total' => $tasks->total(),
            ],
            'summary' => [
                'total' => (int) ($summary->total ?? 0),
                'running' => (int) ($summary->running ?? 0),
                'waiting' => (int) ($summary->waiting ?? 0),
                'completed' => (int) ($summary->completed ?? 0),
                'pending' => (int) ($summary->pending ?? 0),
                'not_delivered' => (int) ($summary->not_delivered ?? 0),
            ]
        ]);
    }

    /**
     * GET /api/pickup/{id}
     * Menampilkan detail satu tugas
     */
    public function show($id)
    {
        if (!\Illuminate\Support\Str::isUuid($id)) {
            return response()->json(['status' => 'error', 'message' => 'Invalid ID format'], 404);
        }

        $user = Auth::user();
        $roleName = strtolower($user->roleRelation->name ?? $user->role->name ?? '');

        $task = PickupTask::with(['driver', 'coDriver', 'assignedBy', 'vehicle', 'shift.expenses', 'items', 'attachments.uploader'])->find($id);

        if ($task) {
            $task->task_type = 'pickup';
            $task->histories = \App\Models\TaskHistory::where('task_id', $task->id)->orderBy('created_at', 'asc')->get();
            if (!request()->boolean('show_all')) {
                $isExpired = $task->assigned_at && \Carbon\Carbon::parse($task->assigned_at)->startOfDay()->lt(now()->startOfDay());
                if ($task->driver_id === null || ($task->driver_id != $user->id && $task->co_driver_id != $user->id) || ($isExpired && !in_array($task->status, ['completed', 'delivered']) && !$task->is_out_of_city)) {
                    $task->status = 'Tidak Terkirim';
                }
            }
            return response()->json([
                'status' => 'success',
                'data' => $task
            ]);
        }

        $delivery = \App\Models\DeliveryAssignment::with(['driver', 'coDriver', 'assignedBy', 'vehicle', 'shift.expenses', 'salesOrder.items', 'attachments.uploader'])->find($id);

        if ($delivery) {
            $delivery->task_type = 'delivery';
            $delivery->histories = \App\Models\TaskHistory::where('task_id', $delivery->id)->orderBy('created_at', 'asc')->get();
            
            if (!request()->boolean('show_all')) {
                $isExpired = $delivery->assigned_at && \Carbon\Carbon::parse($delivery->assigned_at)->startOfDay()->lt(now()->startOfDay());
                if ($delivery->driver_id === null || ($delivery->driver_id != $user->id && $delivery->co_driver_id != $user->id) || ($isExpired && !in_array($delivery->status, ['completed', 'delivered']) && !$delivery->is_out_of_city)) {
                    $delivery->status = 'Tidak Terkirim';
                }
            }
            
            // Mapping for frontend
            $delivery->reference_number = $delivery->salesOrder->so_number ?? '-';
            $delivery->pickup_name = $delivery->pickup_name ?: 'Gudang AQPA';
            $delivery->pickup_location = $delivery->pickup_location ?: '-';
            $delivery->destination = $delivery->salesOrder->customer_name ?? '-';
            $delivery->quantity = $delivery->salesOrder->ordered_quantity ?? 0;
            $delivery->unit_measure = $delivery->salesOrder->unit ?? '-';
            $delivery->item_description = $delivery->salesOrder->item_description ?? '-';
            $delivery->items = $delivery->salesOrder->items ?? [];

            return response()->json([
                'status' => 'success',
                'data' => $delivery
            ]);
        }

        return response()->json([
            'status' => 'error',
            'message' => 'Tugas tidak ditemukan'
        ], 404);
    }

    /**
     * POST /api/pickup
     * Membuat tugas baru
     */
    public function store(StorePickupTaskRequest $request)
    {
        $data = $request->validated();
        $data['assigned_by'] = Auth::id();
        
        // Generate Reference Number
        if (empty($data['reference_number'])) {
            $data['reference_number'] = 'MAN-' . now()->format('YmdHis') . '-' . strtoupper(Str::random(4));
        }

        // Hitung line_total
        if (isset($data['quantity']) && isset($data['unit_price'])) {
            $data['line_total'] = $data['quantity'] * $data['unit_price'];
        }
        
        $task = PickupTask::create($data);

        return response()->json([
            'status' => 'success',
            'message' => 'Tugas pickup berhasil dibuat.',
            'data' => $task
        ], 201);
    }

    /**
     * PATCH /api/pickup/{id}/status
     * Mengupdate status tugas
     */
    public function updateStatus(UpdatePickupTaskStatusRequest $request, $id)
    {
        $isPickup = true;
        
        // Prevent searching for non-uuid strings which crashes Postgres
        if (!\Illuminate\Support\Str::isUuid($id)) {
            return response()->json(['status' => 'error', 'message' => 'Invalid ID format'], 400);
        }

        $task = PickupTask::find($id);
        
        if (!$task) {
            $task = \App\Models\DeliveryAssignment::find($id);
            $isPickup = false;
        }

        if (!$task) {
            return response()->json(['message' => 'Tugas tidak ditemukan'], 404);
        }

        $user = Auth::user();
        $roleName = strtolower($user->roleRelation->name ?? $user->role->name ?? '');
        
        if ($roleName === 'driver' && $task->driver_id !== $user->id && $task->co_driver_id !== $user->id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $newStatus = $request->input('status');

        if (in_array($newStatus, ['arrived', 'delivered']) && filter_var($request->input('has_issue'), FILTER_VALIDATE_BOOLEAN)) {
            $newStatus = 'pending';
        }

        $updateData = ['status' => $newStatus];

        $scalarFields = [
            'departure_notes', 'arrival_notes',
            'receiver_name', 'receiver_role', 'item_condition', 
            'failure_reason', 'completed_odometer', 'start_odometer', 'start_fuel'
        ];
        foreach ($scalarFields as $field) {
            if ($request->has($field)) {
                $updateData[$field] = $request->input($field);
            }
        }
        if ($request->filled('recipient_name') && empty($updateData['receiver_name'])) {
            $updateData['receiver_name'] = $request->input('recipient_name');
        }

        if ($request->has('has_issue')) {
            $updateData['has_issue'] = filter_var($request->input('has_issue'), FILTER_VALIDATE_BOOLEAN);
        }

        // Handle departure_checklist (JSON)
        if ($request->has('departure_checklist')) {
            $checklist = $request->input('departure_checklist');
            $updateData['departure_checklist'] = is_string($checklist) ? json_decode($checklist, true) : $checklist;
        }

        // Handle arrival_checklist (JSON)
        if ($request->has('arrival_checklist')) {
            $checklist = $request->input('arrival_checklist');
            $updateData['arrival_checklist'] = is_string($checklist) ? json_decode($checklist, true) : $checklist;
        }

        // Backward compatibility for proof_photo
        if ($newStatus === 'delivered') {
            if ($request->hasFile('proof_photo')) {
                $file = $request->file('proof_photo');
                $fileName = time() . '_' . $file->getClientOriginalName();
                $path = $file->storeAs('uploads/proofs', $fileName, 'public');
                $updateData['proof_photo'] = "storage/" . $path;
            } elseif ($request->has('proof_photo')) {
                $updateData['proof_photo'] = $request->input('proof_photo');
            }
        }

        // Link to active shift when driver is working on the task (also updates if reassigned from another driver's shift)
        if (in_array($newStatus, ['on_route', 'arrived', 'delivered'])) {
            $driverId = $task->driver_id ?? $request->user()?->id;
            if ($driverId) {
                $activeShift = \App\Models\Shift::where('driver_id', $driverId)
                    ->whereNull('check_out_at')
                    ->first();
                if ($activeShift && $task->shift_id !== $activeShift->id) {
                    $updateData['shift_id'] = $activeShift->id;
                }
            }
        }

        switch ($newStatus) {
            case 'on_route':
                if (!$task->started_at) $updateData['started_at'] = now();
                if (!$task->start_odometer && !$request->filled('odometer')) {
                    $shiftId = $updateData['shift_id'] ?? $task->shift_id;
                    $shift = $activeShift ?? ($shiftId ? \App\Models\Shift::find($shiftId) : null);
                    $prevEndOdo = null;

                    if ($shiftId) {
                        $prevPickup = \App\Models\PickupTask::where('shift_id', $shiftId)
                            ->where('id', '!=', $task->id)
                            ->whereNotNull('completed_odometer')
                            ->orderByDesc('completed_at')
                            ->orderByDesc('updated_at')
                            ->first();

                        if ($prevPickup) {
                            $prevEndOdo = $prevPickup->completed_odometer;
                        }
                    }

                    if ($prevEndOdo !== null) {
                        $updateData['start_odometer'] = $prevEndOdo;
                    } elseif ($shift && $shift->start_odometer !== null) {
                        $updateData['start_odometer'] = $shift->start_odometer;
                    }
                }
                break;
            case 'pending':
            case 'arrived':
                if ($isPickup && !$task->arrived_at) $updateData['arrived_at'] = now();
                break;
            case 'delivered':
            case 'failed':
            case 'cancelled':
                if (!$task->completed_at) $updateData['completed_at'] = now();
                break;
        }

        $task->update($updateData);

        $historyNotes = 'Status diubah menjadi ' . strtoupper(str_replace('_', ' ', $newStatus)) . ' melalui aplikasi mobile';
        if ($newStatus === 'pending' && $request->has('arrival_notes')) {
            $historyNotes = 'Alasan tertunda/gagal: ' . $request->input('arrival_notes');
        } elseif ($newStatus === 'failed' && ($request->has('failure_reason') || $request->has('arrival_notes'))) {
            $historyNotes = 'Alasan gagal: ' . ($request->input('failure_reason') ?? $request->input('arrival_notes'));
        } elseif ($request->has('departure_notes') && $newStatus === 'on_route') {
            $historyNotes = 'Catatan: ' . $request->input('departure_notes');
        }

        \App\Models\TaskHistory::create([
            'task_id' => $task->id,
            'task_type' => $isPickup ? 'pickup' : 'delivery',
            'driver_id' => $user->id,
            'status' => $newStatus,
            'notes' => $historyNotes,
            'recorded_by' => $user->id,
        ]);

        if ($task->manifest_id) {
            \DB::table('tasks_manifest_history')
                ->where('manifest_id', $task->manifest_id)
                ->where('task_id', $task->id)
                ->update(['status' => $newStatus, 'updated_at' => now()]);
        }

        // 2. Handle Attachments (Polymorphic) – legacy single-file categories
        $attachmentCategories = [
            'keberangkatan_depan', 'keberangkatan_muatan', 'keberangkatan_surat',
            'tiba_lokasi', 'tiba_gudang',
            'serah_terima_barang', 'serah_terima_penerima', 'serah_terima_surat', 'serah_terima_ttd'
        ];
        
        foreach ($attachmentCategories as $category) {
            if ($request->hasFile($category)) {
                $file = $request->file($category);
                $fileName = time() . '_' . $category . '_' . preg_replace('/[^a-zA-Z0-9_\-\.]/', '_', $file->getClientOriginalName());
                $path = "task-driver/{$id}/admin-docs/{$fileName}";
                
                $minio = new \App\Services\Storage\MinioService();
                try {
                    $minio->getClient()->putObject([
                        'Bucket' => 'driver-apps',
                        'Key'    => $path,
                        'SourceFile' => $file->getRealPath(),
                        'ContentType' => $file->getMimeType(),
                    ]);
                } catch (\Exception $e) {
                    \Illuminate\Support\Facades\Log::error("MinIO Upload Error: " . $e->getMessage());
                    return response()->json(['status' => 'error', 'message' => 'Gagal upload file lampiran: ' . $e->getMessage()], 500);
                }
                
                $task->attachments()->create([
                    'category' => $category,
                    'file_path' => $path,
                    'uploaded_by' => Auth::id(),
                ]);
            }
        }

        // 3. Handle dynamic attachments[] array
        if ($request->hasFile('attachments')) {
            $categoryMap = [
                'on_route' => 'bukti_keberangkatan',
                'arrived' => 'bukti_kedatangan',
                'delivered' => 'bukti_serah_terima'
            ];
            $attCategory = $request->input('attachment_category', $categoryMap[$newStatus] ?? 'attachments');

            $files = $request->file('attachments');
            foreach ($files as $index => $file) {
                $fileName = time() . '_' . $index . '_' . preg_replace('/[^a-zA-Z0-9_\-\.]/', '_', $file->getClientOriginalName());
                $path = "task-driver/{$id}/admin-docs/{$fileName}";

                $minio = new \App\Services\Storage\MinioService();
                try {
                    $minio->getClient()->putObject([
                        'Bucket' => 'driver-apps',
                        'Key'    => $path,
                        'SourceFile' => $file->getRealPath(),
                        'ContentType' => $file->getMimeType(),
                    ]);
                } catch (\Exception $e) {
                    \Illuminate\Support\Facades\Log::error("MinIO Upload Error: " . $e->getMessage());
                    return response()->json(['status' => 'error', 'message' => 'Gagal upload file attachments: ' . $e->getMessage()], 500);
                }

                $task->attachments()->create([
                    'category' => $attCategory,
                    'file_path' => $path,
                    'uploaded_by' => Auth::id(),
                ]);
            }
        }

        return response()->json([
            'status' => 'success',
            'message' => "Status tugas berhasil diperbarui menjadi {$newStatus}.",
            'data' => $task
        ]);
    }
}
