<x-app-layout>
    @include('pickup-tasks.partials.header', ['activeTab' => 'list-penugasan'])

    <style>
        .table-responsive {
            overflow: visible !important;
        }
        .table-responsive-wrapper {
            overflow-x: auto;
            overflow-y: visible;
            -webkit-overflow-scrolling: touch;
            padding-bottom: 120px;
        }
        .action-dropdown .dropdown-menu {
            z-index: 1050;
            position: absolute !important;
        }
        .collapse-indicator {
            transition: transform 0.3s ease;
        }
        tr[aria-expanded="true"] .collapse-indicator {
            transform: rotate(180deg);
        }
        .penugasan-table {
            font-size: 12px;
            color: var(--ink);
        }
        .penugasan-table thead th {
            font-size: 10px !important;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            color: var(--muted) !important;
            background: var(--soft) !important;
            padding: 11px 12px !important;
            border-bottom: 1px solid var(--line) !important;
            white-space: nowrap;
        }
        .penugasan-table tbody td {
            font-size: 12px !important;
            padding: 11px 12px !important;
            border-bottom: 1px solid var(--line) !important;
            color: var(--ink);
            vertical-align: middle;
        }
        .penugasan-table tbody tr:hover {
            background: var(--soft) !important;
        }
    </style>

<!-- Konten List Penugasan -->
<div class="panel data-panel mb-4">
    <div class="data-head">
        <div>
            <h2>Daftar Penugasan</h2>
            <p>Pantau dan kelola penugasan driver.</p>
        </div>
        <span class="badge rounded-pill" style="background: var(--soft); color: var(--muted); border: 1px solid var(--line); font-size: 11px;">
            {{ $assignments->total() }} penugasan
        </span>
    </div>

    <!-- Search & Per-Page Bar -->
    <div class="p-3 border-bottom d-flex flex-wrap align-items-center justify-content-between gap-2" style="border-color: var(--line) !important;">
        <form action="{{ route('pickup-tasks.list-penugasan') }}" method="GET" class="d-flex align-items-center gap-2">
            @if(request('search'))<input type="hidden" name="search" value="{{ request('search') }}">@endif
            @if(request('date'))<input type="hidden" name="date" value="{{ request('date') }}">@endif
            @if(request('date_from'))<input type="hidden" name="date_from" value="{{ request('date_from') }}">@endif
            @if(request('date_to'))<input type="hidden" name="date_to" value="{{ request('date_to') }}">@endif
            @if(request('driver_id'))<input type="hidden" name="driver_id" value="{{ request('driver_id') }}">@endif
            <span style="font-size: 12px; color: var(--muted);">Tampilkan</span>
            <select name="per_page" class="form-select form-select-sm" onchange="this.form.submit()" style="width: auto; height: 34px; border-color: var(--line); background: var(--panel); color: var(--ink); border-radius: 7px;">
                @foreach([20, 50, 100, 200, 'all'] as $opt)
                    <option value="{{ $opt }}" {{ (string) request('per_page', '20') === (string) $opt ? 'selected' : '' }}>
                        {{ $opt === 'all' ? 'All' : $opt }}
                    </option>
                @endforeach
            </select>
            <span style="font-size: 12px; color: var(--muted);">data</span>
        </form>

        <form action="{{ route('pickup-tasks.list-penugasan') }}" method="GET" style="width: 25%; min-width: 220px;">
            <input type="hidden" name="per_page" value="{{ request('per_page', 20) }}">
            <div class="input-group input-group-sm">
                <span class="input-group-text" style="background: var(--soft); border-color: var(--line); color: var(--muted);">
                    <i class="fa-solid fa-magnifying-glass"></i>
                </span>
                <input type="text" name="search" class="form-control form-control-sm" placeholder="Cari No DO, driver…" value="{{ request('search') }}" style="height: 36px; border-color: var(--line); background: var(--panel); color: var(--ink);">
            </div>
        </form>
    </div>

    <div class="card-body p-0">
        <div class="table-responsive-wrapper">
            <div class="table-responsive" style="min-height: 300px;">
                <table class="table penugasan-table align-middle mb-0">
                    <thead>
                        <tr>
                            <th class="ps-4">No. Penugasan</th>
                            <th>Tanggal</th>
                            <th>Driver Utama</th>
                            <th>Co-Driver</th>
                            <th>Kendaraan</th>
                            <th>Hasil Tugas</th>
                            <th class="text-end pe-4">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($assignments as $index => $assignment)
                            @php
                                $subTasks = collect([]);
                                if($assignment->manifest) {
                                    $subTasks = $assignment->manifest->historicalPickupTasks->map(function($t) { $t->type = 'pickup'; return $t; })
                                        ->concat($assignment->manifest->historicalDeliveryAssignments->map(function($t) { $t->type = 'delivery'; return $t; }));
                                }
                                $totalSub = $subTasks->count();
                                $doneSub = $subTasks->filter(fn($t) => in_array($t->status, ['completed', 'delivered']))->count();
                                $failSub = $totalSub - $doneSub;
                                $pct = $totalSub > 0 ? round(($doneSub / $totalSub) * 100) : 0;
                            @endphp
                            <tr data-bs-toggle="collapse" data-bs-target="#collapse-{{ $assignment->id }}" aria-expanded="false" style="cursor: pointer;" title="Klik untuk melihat detail tugas">
                                <td class="ps-4">
                                    <div class="d-flex align-items-center gap-2">
                                        <span style="width: 26px; height: 26px; border-radius: 7px; background: var(--bs); color: var(--blue); display: grid; place-items: center; flex: none;">
                                            <i class="fa-solid fa-chevron-down collapse-indicator" style="font-size: 10px;"></i>
                                        </span>
                                        <div>
                                            <div class="fw-bold" style="color: var(--ink);">{{ $assignment->no_do }}
                                                @if($assignment->deleted_at)<span class="tag red ms-1">Terhapus</span>@endif
                                            </div>
                                            <div style="font-size: 10.5px; color: var(--muted);"><i class="fa-solid fa-user-gear me-1"></i>{{ $assignment->assigned_by_name ?? 'Sistem/Admin' }}</div>
                                        </div>
                                    </div>
                                </td>
                                <td><span style="color: var(--muted);">{{ \Carbon\Carbon::parse($assignment->date)->translatedFormat('d M Y') }}</span></td>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <span style="width: 28px; height: 28px; border-radius: 50%; background: #204a7b; color: #fff; display: grid; place-items: center; font-size: 11px; font-weight: 700; flex: none;">
                                            {{ strtoupper(substr($assignment->driver->full_name ?? '?', 0, 1)) }}
                                        </span>
                                        <div>
                                            <div class="fw-semibold">{{ $assignment->driver->full_name ?? '-' }}</div>
                                            <div style="font-size: 10.5px; color: var(--muted);">Driver utama</div>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    @if($assignment->coDriver)
                                        <div class="d-flex align-items-center gap-2">
                                            <span style="width: 28px; height: 28px; border-radius: 50%; background: #475569; color: #fff; display: grid; place-items: center; font-size: 11px; font-weight: 700; flex: none;">
                                                {{ strtoupper(substr($assignment->coDriver->full_name ?? '?', 0, 1)) }}
                                            </span>
                                            <div>
                                                <div class="fw-semibold">{{ $assignment->coDriver->full_name ?? '-' }}</div>
                                                <div style="font-size: 10.5px; color: var(--muted);">Co-driver</div>
                                            </div>
                                        </div>
                                    @else
                                        <span style="color: var(--muted);">—</span>
                                    @endif
                                </td>
                                <td>
                                    @if($assignment->vehicle)
                                        <div class="fw-bold" style="color: var(--blue);"><i class="fa-solid fa-truck me-1"></i>{{ $assignment->vehicle->plate_number }}</div>
                                        <div style="font-size: 10.5px; color: var(--muted);">{{ $assignment->vehicle->name }}</div>
                                    @else
                                        <span style="color: var(--muted);">—</span>
                                    @endif
                                </td>
                                <td style="min-width: 145px;">
                                    <div class="fw-bold" style="font-size: 11.5px;">{{ $totalSub }} Tugas · {{ $pct }}%</div>
                                    <div class="my-1" style="height: 4px; background: #ef4444; border-radius: 99px; overflow: hidden;">
                                        <div style="width: {{ $pct }}%; height: 100%; background: #10b981;"></div>
                                    </div>
                                    <div style="font-size: 10px;">
                                        <span style="color: #10b981; font-weight: 600;">{{ $doneSub }} selesai</span>
                                        @if($failSub > 0)
                                            <span style="color: var(--muted);"> · </span>
                                            <span style="color: #ef4444; font-weight: 600;">{{ $failSub }} tidak terkirim</span>
                                        @endif
                                    </div>
                                </td>
                                <td class="text-end pe-4">
                                    <div class="dropdown d-inline-block" onclick="event.stopPropagation();">
                                        <button class="btn btn-sm border" type="button" data-bs-toggle="dropdown" aria-expanded="false" style="width: 30px; height: 30px; padding: 0; border-radius: 8px; background: var(--soft); color: var(--ink); border-color: var(--line) !important;">
                                            <i class="fa-solid fa-ellipsis"></i>
                                        </button>
                                        <ul class="dropdown-menu dropdown-menu-end shadow-sm border" style="border-radius: 10px; font-size: 12px;">
                                            <li>
                                                <button type="button" class="dropdown-item py-2" onclick="window.openEditPenugasanModal('{{ $assignment->id }}', '{{ $assignment->no_do }}', '{{ $assignment->driver_id }}', '{{ $assignment->co_driver_id }}', '{{ $assignment->vehicle_id }}', '{{ $assignment->is_out_of_city }}', '{{ $assignment->estimated_arrival }}', '{{ $assignment->date }}')">
                                                    <i class="fa-solid fa-list-check me-2 text-primary"></i> Kelola Tugas
                                                </button>
                                            </li>
                                            <li><button type="button" class="dropdown-item py-2"><i class="fa-solid fa-print me-2 text-info"></i> Cetak DO</button></li>
                                            @if(auth()->user()->hasPermission('Delete Penugasan'))
                                            <li><hr class="dropdown-divider"></li>
                                            <li>
                                                <form action="{{ route('pickup-tasks.penugasan.destroy', $assignment->id) }}" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menghapus penugasan ini?');">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="dropdown-item py-2 text-danger"><i class="fa-regular fa-trash-can me-2"></i> Hapus Penugasan</button>
                                                </form>
                                            </li>
                                            @endif
                                        </ul>
                                    </div>
                                </td>
                            </tr>
                            <tr id="collapse-{{ $assignment->id }}" class="collapse" style="background: var(--soft);">
                                <td colspan="7" class="p-0 border-0">
                                    <div class="p-4 border-bottom" style="background: var(--soft); border-color: var(--line) !important;">
                                        <h6 class="mb-3 fw-bold" style="font-size: 13.5px; color: #145bd4;"><i class="fa-solid fa-list-check me-2"></i>Daftar Tugas ({{ $assignment->no_do }})</h6>
                                        <div class="table-responsive bg-white border rounded-3 shadow-sm">
                                            <table class="table table-sm table-hover align-middle mb-0">
                                                <thead class="table-light">
                                                    <tr>
                                                        <th class="ps-4 text-secondary text-xs">Tipe</th>
                                                        <th class="text-secondary text-xs">No Ref / SO</th>
                                                        <th class="text-secondary text-xs">Tujuan / Lokasi</th>
                                                        <th class="text-secondary text-xs">Status</th>
                                                        <th class="text-end pe-4 text-secondary text-xs">History</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    @php
                                                        $tasks = collect([]);
                                                        if($assignment->manifest) {
                                                            $tasks = $assignment->manifest->historicalPickupTasks->map(function($t) { $t->type = 'pickup'; return $t; })
                                                                ->concat($assignment->manifest->historicalDeliveryAssignments->map(function($t) { $t->type = 'delivery'; return $t; }));
                                                        }
                                                    @endphp
                                                    @forelse($tasks as $task)
                                                        @php
                                                            $refNo = $task->type === 'pickup' ? ($task->reference_number ?? 'N/A') : ($task->salesOrder->so_number ?? 'N/A');
                                                            $locName = $task->type === 'pickup' ? ($task->pickup_name ?? '-') : ($task->salesOrder->customer_name ?? '-');
                                                            $isMovedFromThisManifest = (string) $task->manifest_id !== (string) $assignment->id;
                                                            $displayStatus = $isMovedFromThisManifest ? 'pending' : $task->status;
                                                            if (!$isMovedFromThisManifest && !$assignment->is_out_of_city && !in_array($task->status, ['completed', 'delivered']) && \Carbon\Carbon::parse($assignment->date)->startOfDay()->lt(\Carbon\Carbon::today())) {
                                                                $displayStatus = 'tidak_terkirim';
                                                            }
                                                            if ($displayStatus === 'pending') {
                                                                $displayStatus = 'tertunda';
                                                            } elseif (in_array($displayStatus, ['completed', 'delivered'])) {
                                                                $displayStatus = 'selesai';
                                                            }
                                                            $statusTagClass = match($displayStatus) {
                                                                'selesai' => 'good',
                                                                'tidak_terkirim', 'failed', 'cancelled' => 'red',
                                                                'tertunda', 'assigned' => 'wait',
                                                                default => 'blue',
                                                            };
                                                            $statusLabel = match($displayStatus) {
                                                                'selesai' => 'Selesai',
                                                                'tidak_terkirim' => 'Tidak terkirim',
                                                                default => ucfirst(str_replace('_', ' ', $displayStatus)),
                                                            };
                                                            $historyPayload = [
                                                                'ref' => $refNo,
                                                                'type' => strtoupper($task->type),
                                                                'location' => $locName,
                                                                'do_no' => $assignment->no_do,
                                                                'date' => \Carbon\Carbon::parse($assignment->date)->translatedFormat('d F Y'),
                                                                'status_label' => $statusLabel,
                                                                'status_class' => $statusTagClass,
                                                                'created_by' => $assignment->assigned_by_name ?? 'Admin',
                                                                'created_time' => $task->created_at ? \Carbon\Carbon::parse($task->created_at)->format('H:i') : '—',
                                                                'depart_time' => $task->departed_at ? \Carbon\Carbon::parse($task->departed_at)->format('H:i') : '—',
                                                                'arrived_time' => $task->arrived_at ? \Carbon\Carbon::parse($task->arrived_at)->format('H:i') : '—',
                                                                'done_time' => $task->delivered_at ? \Carbon\Carbon::parse($task->delivered_at)->format('H:i') : ($task->updated_at ? \Carbon\Carbon::parse($task->updated_at)->format('H:i') : '—'),
                                                                'receiver' => $task->receiver_name ?? ($task->recipient_name ?? '—'),
                                                                'condition' => $task->condition ?? 'Baik',
                                                                'raw_status' => $task->status,
                                                            ];
                                                        @endphp
                                                        <tr>
                                                            <td class="ps-4">
                                                                @if($task->type === 'pickup')
                                                                    <span class="tag purple">Pickup</span>
                                                                @else
                                                                    <span class="tag blue">Delivery</span>
                                                                @endif
                                                            </td>
                                                            <td>
                                                                <span class="fw-bold" style="font-size: 13px; color: var(--ink);">{{ $refNo }}</span>
                                                            </td>
                                                            <td style="font-size: 13px; color: var(--ink);">
                                                                {{ $locName }}
                                                            </td>
                                                            <td>
                                                                <span class="tag {{ $statusTagClass }}">{{ $statusLabel }}</span>
                                                            </td>
                                                            <td class="text-end pe-4">
                                                                <div class="d-inline-flex align-items-center gap-1">
                                                                    <button type="button" class="btn btn-sm fw-semibold d-inline-flex align-items-center gap-1"
                                                                        onclick="event.stopPropagation(); window.openHistoryDrawer(this)"
                                                                        data-history='@json($historyPayload)'
                                                                        style="height: 28px; border-radius: 7px; background: var(--bs); color: var(--blue); border: 0; font-size: 11.5px;">
                                                                        <i class="fa-solid fa-clock-rotate-left"></i> History
                                                                    </button>
                                                                    @if(!in_array($task->status, ['completed', 'delivered']))
                                                                        @if((Auth::user()->roleRelation && strtoupper(Auth::user()->roleRelation->name) === 'SUPER ADMIN') || strtoupper(Auth::user()->role) === 'SUPER ADMIN')
                                                                        <form action="{{ route('pickup-tasks.penugasan.remove-task', ['delivery_order' => $assignment->id, 'type' => $task->type, 'taskId' => $task->id]) }}" method="POST" class="d-inline m-0" onsubmit="return confirm('Apakah Anda yakin ingin mencabut tugas ini dari penugasan?');">
                                                                            @csrf
                                                                            @method('DELETE')
                                                                            <button type="submit" onclick="event.stopPropagation();" class="btn btn-sm btn-link text-danger p-0 ms-1" title="Cabut Tugas">
                                                                                <i class="fa-solid fa-xmark" style="font-size: 14px;"></i>
                                                                            </button>
                                                                        </form>
                                                                        @endif
                                                                    @endif
                                                                </div>
                                                            </td>
                                                        </tr>
                                                        <tr id="history-{{ $task->id }}" class="collapse bg-white">
                                                            <td colspan="5" class="p-0 border-0">
                                                                <div class="px-4 py-3 shadow-inner border-bottom" style="background-color: #fafafa;">
                                                                    <h6 class="mb-3 text-secondary fw-bold" style="font-size: 13px;"><i class="fa-solid fa-clock-rotate-left me-2"></i>History Status Tugas ({{ \Carbon\Carbon::parse($assignment->date)->format('d M Y') }})</h6>
                                                                    @php
                                                                        // Hanya ambil history pada tanggal assignment ini saja
                                                                        $assignmentDate = \Carbon\Carbon::parse($assignment->date)->format('Y-m-d');
                                                                        $historyAsc = $task->history()
                                                                                           ->whereDate('created_at', $assignmentDate)
                                                                                           ->orderBy('created_at', 'asc')
                                                                                           ->get();
                                                                    @endphp

                                                                    <div class="ms-2 border-start border-2 ps-3 border-secondary" style="border-color: #dee2e6 !important;">
                                                                        @php
                                                                            $assignedEvent = $historyAsc->where('status', 'assigned')->first();
                                                                            $onRouteEvent = $historyAsc->where('status', 'on_route')->first();
                                                                            $arrivedEvent = $historyAsc->where('status', 'arrived')->first();
                                                                            $finalEvent = $historyAsc->whereIn('status', ['completed', 'delivered', 'failed', 'pending'])->last();
                                                                            
                                                                            $isFailed = $finalEvent && in_array($finalEvent->status, ['failed', 'pending']);
                                                                        @endphp

                                                                        <!-- Persiapan -->
                                                                        <div class="position-relative mb-3">
                                                                            <div class="position-absolute bg-primary rounded-circle shadow-sm" style="width: 12px; height: 12px; left: -23px; top: 3px;"></div>
                                                                            <div class="d-flex justify-content-between align-items-center mb-1">
                                                                                <span class="fw-bold text-dark" style="font-size: 12px;">PERSIAPAN</span>
                                                                                <span class="text-muted" style="font-size: 11px;">
                                                                                    {{ $assignedEvent ? 'Tanggal: '.$assignedEvent->created_at->format('d M Y').' | Jam: '.$assignedEvent->created_at->format('H:i') : '-' }}
                                                                                </span>
                                                                            </div>
                                                                            @if($assignedEvent)
                                                                                @php
                                                                                    $adminName = $assignedEvent->recorder->name ?? ($task->assignedBy->name ?? ($task->assigner->name ?? 'Admin'));
                                                                                @endphp
                                                                                <div class="text-muted" style="font-size: 12px;">Dibuat oleh: <strong>{{ $adminName }}</strong></div>
                                                                            @else
                                                                                <div class="text-muted" style="font-size: 12px;">Dibuat oleh: <strong>{{ $task->assignedBy->name ?? ($task->assigner->name ?? 'Admin') }}</strong></div>
                                                                            @endif
                                                                        </div>

                                                                        <!-- Perjalanan -->
                                                                        <div class="position-relative mb-3">
                                                                            <div class="position-absolute bg-info rounded-circle shadow-sm" style="width: 12px; height: 12px; left: -23px; top: 3px;"></div>
                                                                            <div class="d-flex justify-content-between align-items-center mb-1">
                                                                                <span class="fw-bold text-dark" style="font-size: 12px;">PERJALANAN</span>
                                                                                <span class="text-muted" style="font-size: 11px;">
                                                                                    @if($isFailed && !$onRouteEvent)
                                                                                        <span class="text-danger fw-bold">TIDAK TERKIRIM</span>
                                                                                    @else
                                                                                        {{ $onRouteEvent ? 'Tanggal: '.$onRouteEvent->created_at->format('d M Y').' | Jam: '.$onRouteEvent->created_at->format('H:i') : '-' }}
                                                                                    @endif
                                                                                </span>
                                                                            </div>
                                                                        </div>

                                                                        <!-- Sampai -->
                                                                        <div class="position-relative mb-3">
                                                                            <div class="position-absolute bg-warning rounded-circle shadow-sm" style="width: 12px; height: 12px; left: -23px; top: 3px;"></div>
                                                                            <div class="d-flex justify-content-between align-items-center mb-1">
                                                                                <span class="fw-bold text-dark" style="font-size: 12px;">SAMPAI</span>
                                                                                <span class="text-muted" style="font-size: 11px;">
                                                                                    {{ $arrivedEvent ? 'Tanggal: '.$arrivedEvent->created_at->format('d M Y').' | Jam: '.$arrivedEvent->created_at->format('H:i') : '-' }}
                                                                                </span>
                                                                            </div>
                                                                        </div>

                                                                        <!-- Serah Terima -->
                                                                        <div class="position-relative mb-3">
                                                                            <div class="position-absolute bg-{{ $isFailed ? 'danger' : 'success' }} rounded-circle shadow-sm" style="width: 12px; height: 12px; left: -23px; top: 3px;"></div>
                                                                            <div class="d-flex justify-content-between align-items-center mb-1">
                                                                                <span class="fw-bold text-dark" style="font-size: 12px;">SERAH TERIMA</span>
                                                                                <span class="text-muted" style="font-size: 11px;">
                                                                                    @if($isFailed && !$finalEvent && !$onRouteEvent)
                                                                                        <span class="text-danger fw-bold">TIDAK TERKIRIM</span>
                                                                                    @else
                                                                                        {{ $finalEvent ? 'Tanggal: '.$finalEvent->created_at->format('d M Y').' | Jam: '.$finalEvent->created_at->format('H:i') : '-' }}
                                                                                    @endif
                                                                                </span>
                                                                            </div>
                                                                            
                                                                            @if($finalEvent || in_array($task->status, ['completed', 'delivered', 'failed', 'pending']))
                                                                                <div class="mt-2 p-3 rounded" style="background-color: {{ $isFailed ? '#fff5f5' : '#f0fdf4' }}; border: 1px solid {{ $isFailed ? '#fed7d7' : '#bbf7d0' }};">
                                                                                    @if($isFailed)
                                                                                        <div class="text-danger mb-2 pb-2 border-bottom" style="font-size: 12px; border-color: #fed7d7 !important;">
                                                                                            <i class="fa-solid fa-circle-exclamation me-1"></i> <strong>KENDALA:</strong><br>
                                                                                            <span class="ms-3">{{ $task->failure_reason ?? ($finalEvent->notes ?? 'Tidak ada detail catatan') }}</span>
                                                                                        </div>
                                                                                    @else
                                                                                        <div class="text-success mb-2 pb-2 border-bottom" style="font-size: 12px; border-color: #bbf7d0 !important;">
                                                                                            <i class="fa-solid fa-circle-check me-1"></i> <strong>STATUS: BERHASIL</strong><br>
                                                                                            <span class="ms-3">{{ $finalEvent->notes ?? 'Selesai' }}</span>
                                                                                        </div>
                                                                                    @endif
                                                                                    
                                                                                    <div class="d-flex flex-wrap gap-3">
                                                                                        @if($task->receiver_name)
                                                                                            <div class="text-muted" style="font-size: 12px;">
                                                                                                <i class="fa-solid fa-user-check text-secondary me-1"></i> <strong>Penerima:</strong><br>
                                                                                                <span class="ms-3 text-dark">{{ $task->receiver_name }} {{ $task->receiver_role ? '('.$task->receiver_role.')' : '' }}</span>
                                                                                            </div>
                                                                                        @endif
                                                                                        @if($task->item_condition)
                                                                                            <div class="text-muted" style="font-size: 12px;">
                                                                                                <i class="fa-solid fa-box-open text-secondary me-1"></i> <strong>Kondisi:</strong><br>
                                                                                                <span class="ms-3 text-dark">{{ $task->item_condition }}</span>
                                                                                            </div>
                                                                                        @endif
                                                                                    </div>

                                                                                    @php
                                                                                        $proofImage = $task->proof_of_delivery_path ?? $task->photo_proof ?? null;
                                                                                    @endphp
                                                                                    @if($proofImage)
                                                                                        <div class="mt-3 pt-2 border-top" style="border-color: {{ $isFailed ? '#fed7d7' : '#bbf7d0' }} !important;">
                                                                                            <div class="mb-1" style="font-size: 11px; color: #666;"><i class="fa-solid fa-camera me-1"></i> Foto Bukti:</div>
                                                                                            <a href="{{ Storage::url($proofImage) }}" target="_blank" class="d-inline-block">
                                                                                                <img src="{{ Storage::url($proofImage) }}" class="rounded shadow-sm border" style="height: 70px; width: auto; object-fit: cover;" alt="Bukti Foto">
                                                                                            </a>
                                                                                        </div>
                                                                                    @endif
                                                                                </div>
                                                                            @endif
                                                                        </div>
                                                                    </div>
                                                                </div>
                                                            </td>
                                                        </tr>
                                                    @empty
                                                        <tr>
                                                            <td colspan="5" class="text-center py-4 text-muted" style="font-size: 13px;">Tidak ada detail tugas</td>
                                                        </tr>
                                                    @endforelse
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="text-center py-5">
                                    <div class="text-muted mb-2"><i class="fa-solid fa-clipboard-list fa-3x opacity-50"></i></div>
                                    <h5 class="fw-bold mb-1" style="color:var(--app-text);">Belum Ada Penugasan</h5>
                                    <p class="text-muted small mb-0">Tugas penugasan akan muncul di sini.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    
    @php
        $isPaginator = method_exists($assignments, 'currentPage') && method_exists($assignments, 'lastPage');
        $currentPage = $isPaginator ? $assignments->currentPage() : 1;
        $lastPage = $isPaginator ? $assignments->lastPage() : 1;
        $firstItem = $isPaginator ? ($assignments->firstItem() ?? 0) : ($assignments->count() ? 1 : 0);
        $lastItem = $isPaginator ? ($assignments->lastItem() ?? 0) : $assignments->count();
        $totalItem = $isPaginator ? $assignments->total() : $assignments->count();
    @endphp
    <div class="px-4 py-3 border-top" style="background: var(--panel); border-color: var(--line) !important;">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div class="text-muted small">Menampilkan <strong>{{ $firstItem }}</strong> - <strong>{{ $lastItem }}</strong> dari <strong>{{ $totalItem }}</strong> data</div>
            @if($isPaginator && $lastPage > 1)
                <nav>
                    <ul class="pagination pagination-sm mb-0">
                        <li class="page-item {{ $currentPage <= 1 ? 'disabled' : '' }}">
                            <a class="page-link" href="{{ $currentPage > 1 ? $assignments->previousPageUrl() : '#' }}"><i class="fa-solid fa-chevron-left"></i></a>
                        </li>
                        @for($page = max(1, $currentPage - 1); $page <= min($lastPage, $currentPage + 1); $page++)
                            <li class="page-item {{ $page === $currentPage ? 'active' : '' }}">
                                <a class="page-link" href="{{ $assignments->url($page) }}">{{ $page }}</a>
                            </li>
                        @endfor
                        <li class="page-item {{ $currentPage >= $lastPage ? 'disabled' : '' }}">
                            <a class="page-link" href="{{ $currentPage < $lastPage ? $assignments->nextPageUrl() : '#' }}"><i class="fa-solid fa-chevron-right"></i></a>
                        </li>
                    </ul>
                </nav>
            @endif
        </div>
    </div>
</div>

@include('pickup-tasks.penugasan.partials.edit-penugasan')

<!-- Activity Explorer / History Drawer -->
<style>
    .history-drawer-backdrop {
        display: none;
        position: fixed;
        inset: 0;
        background: rgba(7, 18, 33, 0.55);
        z-index: 1055;
    }
    .history-drawer-backdrop.open { display: block; }
    .history-drawer {
        position: fixed;
        top: 0;
        right: -460px;
        width: min(440px, 100vw);
        height: 100vh;
        background: var(--panel);
        color: var(--ink);
        z-index: 1060;
        display: flex;
        flex-direction: column;
        box-shadow: -12px 0 40px rgba(0, 0, 0, 0.2);
        transition: right 0.25s ease;
    }
    .history-drawer.open { right: 0; }
    .hd-head {
        background: linear-gradient(115deg, #102943, #193f70);
        color: #fff;
        padding: 20px 22px;
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 12px;
    }
    .hd-body {
        flex: 1;
        overflow-y: auto;
        padding: 18px 22px;
        display: grid;
        gap: 16px;
        align-content: start;
    }
    .hd-timeline {
        display: grid;
        gap: 14px;
        position: relative;
        padding-left: 36px;
    }
    .hd-timeline::before {
        content: '';
        position: absolute;
        left: 13px;
        top: 10px;
        bottom: 10px;
        width: 2px;
        background: var(--line);
    }
    .hd-step {
        position: relative;
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        gap: 10px;
    }
    .hd-step-ico {
        position: absolute;
        left: -36px;
        width: 28px;
        height: 28px;
        border-radius: 50%;
        display: grid;
        place-items: center;
        font-size: 11px;
        background: color-mix(in srgb, var(--green) 14%, var(--panel));
        color: var(--green);
        border: 1px solid color-mix(in srgb, var(--green) 35%, var(--panel));
    }
    .hd-foot {
        padding: 14px 22px;
        border-top: 1px solid var(--line);
        display: flex;
        justify-content: flex-end;
        gap: 8px;
        background: var(--panel);
    }
</style>

<div id="historyDrawerBackdrop" class="history-drawer-backdrop" onclick="window.closeHistoryDrawer()"></div>
<aside id="historyDrawer" class="history-drawer" aria-hidden="true">
    <div class="hd-head">
        <div>
            <div style="font-size: 10px; letter-spacing: 1.2px; color: #a9c4e6; font-weight: 700;">ACTIVITY EXPLORER / HISTORY</div>
            <h3 id="hdRef" class="mb-1 mt-1 fw-bold" style="font-size: 22px; color: #fff;">—</h3>
            <div id="hdSub" style="font-size: 12px; color: #c3d7ee;">—</div>
            <div id="hdDo" style="font-size: 11px; color: #a9c4e6; margin-top: 2px;">—</div>
        </div>
        <button type="button" onclick="window.closeHistoryDrawer()" class="btn btn-sm" style="background: rgba(255,255,255,0.12); color: #fff; border: 1px solid rgba(255,255,255,0.2); width: 32px; height: 32px; border-radius: 8px;">×</button>
    </div>
    <div class="hd-body">
        <div class="d-flex align-items-center justify-content-between">
            <span id="hdStatusTag" class="tag good">Selesai</span>
            <span id="hdDate" style="font-size: 12px; color: var(--muted);">—</span>
        </div>
        <div>
            <div class="d-flex align-items-center justify-content-between mb-3">
                <strong style="font-size: 13px;">Activity timeline</strong>
                <span style="font-size: 11px; color: var(--muted);">4 / 4 tahap</span>
            </div>
            <div class="hd-timeline">
                <div class="hd-step">
                    <span class="hd-step-ico"><i class="fa-regular fa-clipboard"></i></span>
                    <div><strong style="font-size: 13px;">Persiapan</strong><div id="hdCreatedBy" style="font-size: 11.5px; color: var(--muted);">Dibuat oleh Admin</div></div>
                    <span id="hdCreatedTime" style="font-size: 12px; color: var(--muted);">—</span>
                </div>
                <div class="hd-step">
                    <span class="hd-step-ico"><i class="fa-solid fa-truck"></i></span>
                    <div><strong style="font-size: 13px;">Perjalanan</strong></div>
                    <span id="hdDepartTime" style="font-size: 12px; color: var(--muted);">—</span>
                </div>
                <div class="hd-step">
                    <span class="hd-step-ico"><i class="fa-solid fa-location-dot"></i></span>
                    <div><strong style="font-size: 13px;">Sampai</strong></div>
                    <span id="hdArrivedTime" style="font-size: 12px; color: var(--muted);">—</span>
                </div>
                <div class="hd-step">
                    <span class="hd-step-ico"><i class="fa-regular fa-circle-check"></i></span>
                    <div><strong style="font-size: 13px;">Serah terima</strong><div id="hdHandoverStatus" style="font-size: 11.5px; color: var(--muted);">Status: —</div></div>
                    <span id="hdDoneTime" style="font-size: 12px; color: var(--muted);">—</span>
                </div>
            </div>
        </div>
        <div class="p-3 rounded-3 border" style="background: var(--soft); border-color: var(--line) !important;">
            <div class="d-flex align-items-center justify-content-between mb-2">
                <strong style="font-size: 12.5px;"><i class="fa-solid fa-box me-1 text-success"></i> Hasil serah terima</strong>
                <span id="hdResultBadge" class="tag good">Berhasil</span>
            </div>
            <div class="row g-2" style="font-size: 12px;">
                <div class="col-6"><div style="color: var(--muted); font-size: 11px;">Penerima</div><strong id="hdReceiver">—</strong></div>
                <div class="col-6"><div style="color: var(--muted); font-size: 11px;">Kondisi barang</div><strong id="hdCondition">Baik</strong></div>
            </div>
        </div>
    </div>
    <div class="hd-foot">
        <button type="button" onclick="window.closeHistoryDrawer()" class="btn btn-sm border fw-semibold" style="border-color: var(--line) !important; color: var(--ink); border-radius: 8px; padding: 7px 14px;">Tutup</button>
        <button type="button" onclick="window.print()" class="btn btn-sm btn-primary fw-semibold" style="background: #145bd4; border-color: #145bd4; border-radius: 8px; padding: 7px 14px;">Cetak history</button>
    </div>
</aside>

<script>
    window.openHistoryDrawer = function (btn) {
        const d = JSON.parse(btn.getAttribute('data-history'));
        document.getElementById('hdRef').textContent = d.ref;
        document.getElementById('hdSub').textContent = d.type + ' · ' + d.location;
        document.getElementById('hdDo').textContent = d.do_no;
        document.getElementById('hdDate').textContent = d.date;
        const st = document.getElementById('hdStatusTag');
        st.className = 'tag ' + (d.status_class || 'blue');
        st.textContent = d.status_label;
        document.getElementById('hdCreatedBy').textContent = 'Dibuat oleh ' + d.created_by;
        document.getElementById('hdCreatedTime').textContent = d.created_time;
        document.getElementById('hdDepartTime').textContent = d.depart_time;
        document.getElementById('hdArrivedTime').textContent = d.arrived_time;
        document.getElementById('hdDoneTime').textContent = d.done_time;
        document.getElementById('hdHandoverStatus').textContent = 'Status: ' + d.status_label.toLowerCase();
        document.getElementById('hdReceiver').textContent = d.receiver;
        document.getElementById('hdCondition').textContent = d.condition;
        document.getElementById('historyDrawerBackdrop').classList.add('open');
        document.getElementById('historyDrawer').classList.add('open');
    };
    window.closeHistoryDrawer = function () {
        document.getElementById('historyDrawerBackdrop').classList.remove('open');
        document.getElementById('historyDrawer').classList.remove('open');
    };
</script>
</x-app-layout>
