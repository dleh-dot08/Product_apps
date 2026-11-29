<x-app-layout>
    @include('pickup-tasks.partials.header', ['activeTab' => 'list-tugas'])

            <!-- Tabel Tugas -->
            <div class="panel data-panel">
                <div class="data-head">
                    <div>
                        <h2>Daftar Tugas Pickup &amp; Pengiriman</h2>
                        <p>Pantau tugas aktif dan perbarui status operasional driver.</p>
                    </div>
                    <span class="badge rounded-pill" style="background: var(--soft); color: var(--muted); border: 1px solid var(--line); font-size: 11px;">
                        {{ $tasks->total() }} tugas
                    </span>
                </div>

                <!-- Filter Bar -->
                <div class="p-3 border-bottom d-flex flex-wrap align-items-center justify-content-between gap-2" style="border-color: var(--line) !important;">
                    <form action="{{ route('pickup-tasks.index') }}" method="GET" class="d-flex align-items-center gap-2">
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

                    <form action="{{ route('pickup-tasks.index') }}" method="GET" style="width: 25%; min-width: 220px;">
                        <input type="hidden" name="per_page" value="{{ request('per_page', 20) }}">
                        <div class="input-group input-group-sm">
                            <span class="input-group-text" style="background: var(--soft); border-color: var(--line); color: var(--muted);">
                                <i class="fa-solid fa-magnifying-glass"></i>
                            </span>
                            <input type="text" name="search" id="tableQuickSearch" class="form-control form-control-sm" placeholder="Cari No. Referensi, rute, driver…" value="{{ request('search') }}" style="height: 36px; border-color: var(--line); background: var(--panel); color: var(--ink);">
                        </div>
                    </form>
                </div>

                <div class="card-body p-0">
                    <div class="table-responsive" style="overflow-x: auto;">
                        <table class="table task-table align-middle mb-0">
                            <thead>
                                <tr>
                                    <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 px-3" style="width: 45px;">No</th>
                                    <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7" data-col="1">No. Referensi <button type="button" class="th-filter-btn" data-col="1" title="Filter &amp; Sort"><i class="fa-solid fa-filter"></i></button></th>
                                    <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7" data-col="2">Tipe <button type="button" class="th-filter-btn" data-col="2" title="Filter &amp; Sort"><i class="fa-solid fa-filter"></i></button></th>
                                    <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7" data-col="3">DO Easy <button type="button" class="th-filter-btn" data-col="3" title="Filter &amp; Sort"><i class="fa-solid fa-filter"></i></button></th>
                                    <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 text-center" data-col="4">Barang <button type="button" class="th-filter-btn" data-col="4" title="Filter &amp; Sort"><i class="fa-solid fa-filter"></i></button></th>
                                    <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7" data-col="5">Rute <button type="button" class="th-filter-btn" data-col="5" title="Filter &amp; Sort"><i class="fa-solid fa-filter"></i></button></th>
                                    <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7" data-col="6">Driver <button type="button" class="th-filter-btn" data-col="6" title="Filter &amp; Sort"><i class="fa-solid fa-filter"></i></button></th>
                                    <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7" data-col="7">Tanggal Penugasan <button type="button" class="th-filter-btn" data-col="7" title="Filter &amp; Sort"><i class="fa-solid fa-filter"></i></button></th>
                                    <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7" data-col="8">Status <button type="button" class="th-filter-btn" data-col="8" title="Filter &amp; Sort"><i class="fa-solid fa-filter"></i></button></th>
                                    <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 text-end px-3">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($tasks as $task)
                                <tr>
                                    <td class="text-center px-3">
                                        <span class="secondary-line">{{ ($tasks->currentPage() - 1) * $tasks->perPage() + $loop->iteration }}</span>
                                    </td>
                                    <td>
                                        <a href="{{ route('pickup-tasks.show', $task->id) }}" class="fw-bold text-decoration-none" style="color: var(--blue);">
                                            {{ $task->task_type === 'pickup' ? $task->reference_number : ($task->salesOrder->so_number ?? '-') }}
                                        </a>
                                        @if($task->deleted_at)
                                            <div class="mt-1"><span class="tag red">Terhapus</span></div>
                                        @endif
                                    </td>
                                    <td>
                                        @if($task->task_type === 'pickup')
                                            <span class="tag purple">Pickup</span>
                                        @else
                                            <span class="tag blue">Delivery</span>
                                        @endif
                                    </td>
                                    <td>
                                        <span class="primary-line fw-semibold">{{ $task->do_easy ?? '-' }}</span>
                                    </td>
                                    <td class="text-center">
                                        @php
                                            $itemsCount = 0;
                                            if ($task->task_type === 'pickup') {
                                                $itemsCount = $task->items ? $task->items->count() : 0;
                                                if ($itemsCount === 0 && !empty($task->item_description)) {
                                                    if (\Illuminate\Support\Str::startsWith($task->item_description, '{')) {
                                                        $json = json_decode($task->item_description, true);
                                                        $itemsCount = count($json['items'] ?? []);
                                                    }
                                                    if ($itemsCount === 0) $itemsCount = 1;
                                                }
                                            } else {
                                                if ($task->salesOrder) {
                                                    $itemsCount = $task->salesOrder->items ? $task->salesOrder->items->count() : 0;
                                                    if ($itemsCount === 0 && is_array($task->salesOrder->source_data)) {
                                                        $itemsCount = count($task->salesOrder->source_data['items'] ?? []);
                                                        if ($itemsCount === 0 && isset($task->salesOrder->source_data['deskripsi_barang'])) {
                                                            $itemsCount = 1;
                                                        }
                                                    }
                                                    if ($itemsCount === 0) $itemsCount = 1;
                                                }
                                            }
                                        @endphp
                                        <span class="text-muted fw-semibold">{{ $itemsCount }} item</span>
                                    </td>
                                    <td>
                                        <div style="display: grid; gap: 4px; font-size: 12px; min-width: 180px;">
                                            <div class="d-flex align-items-center gap-1" style="color: var(--muted);">
                                                <span class="badge" style="background: var(--bs); color: var(--blue); font-size: 9px; padding: 2px 5px;">Dari</span>
                                                <span class="text-truncate" style="max-width: 170px;" title="{{ $task->pickup_name ?? '-' }}">{{ $task->pickup_name ?? '-' }}</span>
                                            </div>
                                            <div class="d-flex align-items-center gap-1" style="color: var(--ink); font-weight: 600;">
                                                <span class="badge" style="background: color-mix(in srgb, var(--green) 14%, var(--panel)); color: var(--green); font-size: 9px; padding: 2px 5px;">Ke</span>
                                                @php $dest = $task->task_type === 'pickup' ? ($task->destination_name ?? '-') : ($task->salesOrder->customer_name ?? '-'); @endphp
                                                <span class="text-truncate" style="max-width: 170px;" title="{{ $dest }}">{{ $dest }}</span>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        @if($task->driver)
                                            @php
                                                $dName = $task->driver->full_name ?? $task->driver->name ?? '-';
                                            @endphp
                                            <div class="d-flex align-items-center gap-2">
                                                <span style="width: 26px; height: 26px; border-radius: 7px; background: #204a7b; color: #fff; display: grid; place-items: center; font-size: 10px; font-weight: 700; flex: none;">
                                                    {{ strtoupper(mb_substr($dName, 0, 1)) }}
                                                </span>
                                                <span class="fw-semibold">{{ $dName }}</span>
                                            </div>
                                        @else
                                            <span class="text-muted fst-italic" style="font-size: 12px;">Belum diassign</span>
                                        @endif
                                    </td>
                                    <td>
                                        <span class="primary-line">
                                            @if($task->assigned_at)
                                                {{ \Carbon\Carbon::parse($task->assigned_at)->format('d M Y, H:i') }}
                                            @else
                                                —
                                            @endif
                                        </span>
                                    </td>
                                    <td>
                                        @php
                                            $tagClass = match($task->status) {
                                                'delivered', 'completed' => 'good',
                                                'assigned', 'pending' => 'wait',
                                                'on_route', 'arrived' => 'blue',
                                                'failed', 'cancelled' => 'red',
                                                default => '',
                                            };
                                        @endphp
                                        <span class="tag {{ $tagClass }}">
                                            {{ ucfirst(str_replace('_', ' ', $task->status)) }}
                                        </span>
                                    </td>

                                    <td class="text-end px-3">
                                        <div class="d-inline-flex align-items-center justify-content-end gap-1">
                                            <a href="{{ route('pickup-tasks.show', ['pickup_task' => $task->id, 'task_type' => $task->task_type]) }}"
                                               class="act-btn act-detail" title="Lihat Detail">
                                                <i class="fa-regular fa-eye"></i>
                                                <span>Detail</span>
                                            </a>

                                            @if(auth()->user()->hasPermission('Edit Tugas'))
                                                @if(in_array($task->status, ['assigned', 'draft', 'pending']))
                                                    <button type="button" class="act-btn act-edit" title="Edit Tugas"
                                                        onclick="openEditTaskModal(this)"
                                                        data-task="{{ json_encode($task) }}"
                                                        data-items="{{ json_encode($task->task_type === 'pickup' ? $task->items : ($task->salesOrder ? $task->salesOrder->items : [])) }}"
                                                        data-url="{{ route('pickup-tasks.update-detail', ['pickup_task' => $task->id, 'task_type' => $task->task_type]) }}">
                                                        <i class="fa-regular fa-pen-to-square"></i>
                                                    </button>
                                                @else
                                                    <span class="act-btn act-disabled" title="Tidak dapat mengedit tugas yang sedang berjalan atau selesai">
                                                        <i class="fa-regular fa-pen-to-square"></i>
                                                    </span>
                                                @endif
                                            @endif

                                            @if(auth()->user()->hasPermission('Delete Tugas'))
                                                <form action="{{ route('pickup-tasks.destroy', ['pickup_task' => $task->id, 'task_type' => $task->task_type]) }}" method="POST" class="m-0 d-inline" onsubmit="return confirm('Apakah Anda yakin ingin menghapus tugas ini?');">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="act-btn act-delete" title="Hapus Tugas">
                                                        <i class="fa-regular fa-trash-can"></i>
                                                    </button>
                                                </form>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="11" class="text-center empty-state">
                                        <div class="empty-icon"><i class="fa-solid fa-inbox"></i></div>
                                        <h5 class="fw-bold mb-1" style="color:var(--app-text);">Belum Ada Tugas</h5>
                                        <p class="secondary-line mb-0">Tugas pickup dan delivery akan muncul di sini.</p>
                                    </td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                @php
                    $isPaginator = method_exists($tasks, 'currentPage') && method_exists($tasks, 'lastPage');
                    $currentPage = $isPaginator ? $tasks->currentPage() : 1;
                    $lastPage = $isPaginator ? $tasks->lastPage() : 1;
                    $firstItem = $isPaginator ? ($tasks->firstItem() ?? 0) : ($tasks->count() ? 1 : 0);
                    $lastItem = $isPaginator ? ($tasks->lastItem() ?? 0) : $tasks->count();
                    $totalItem = $isPaginator ? $tasks->total() : $tasks->count();
                @endphp
                <div class="table-footer">
                    <div>Menampilkan <strong>{{ $firstItem }}</strong> - <strong>{{ $lastItem }}</strong> dari <strong>{{ $totalItem }}</strong> data</div>
                    @if($isPaginator && $lastPage > 1)
                        <div class="table-pagination">
                            <a class="page-chip {{ $currentPage <= 1 ? 'disabled' : '' }}" href="{{ $currentPage > 1 ? $tasks->previousPageUrl() : '#' }}"><i class="fa-solid fa-chevron-left"></i></a>
                            @for($page = max(1, $currentPage - 1); $page <= min($lastPage, $currentPage + 1); $page++)
                                <a class="page-chip {{ $page === $currentPage ? 'active' : '' }}" href="{{ $tasks->url($page) }}">{{ $page }}</a>
                            @endfor
                            <a class="page-chip {{ $currentPage >= $lastPage ? 'disabled' : '' }}" href="{{ $currentPage < $lastPage ? $tasks->nextPageUrl() : '#' }}"><i class="fa-solid fa-chevron-right"></i></a>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>


    <style>
        .th-filter-btn {
            border: 0;
            background: transparent;
            color: var(--muted);
            padding: 2px 5px;
            margin-left: 4px;
            border-radius: 4px;
            font-size: 10px;
            cursor: pointer;
            vertical-align: middle;
        }
        .th-filter-btn:hover, .th-filter-btn.active {
            background: var(--bs);
            color: #145bd4;
        }
        .task-table {
            width: 100% !important;
            table-layout: auto !important;
        }
        .task-table th, .task-table td {
            white-space: nowrap;
        }
        .task-table tbody tr {
            transition: background-color 0.15s ease;
        }
        .task-table tbody tr:hover {
            background-color: var(--soft) !important;
        }
        .act-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 5px;
            height: 30px;
            padding: 0 9px;
            border-radius: 7px;
            font-size: 11.5px;
            font-weight: 600;
            border: 1px solid var(--line);
            background: var(--panel);
            color: var(--ink);
            text-decoration: none;
            cursor: pointer;
            transition: all 0.15s ease;
        }
        .act-detail {
            background: var(--bs);
            color: var(--blue);
            border-color: transparent;
        }
        .act-detail:hover {
            background: #145bd4;
            color: #fff;
        }
        .act-edit:hover {
            border-color: #f59e0b;
            color: #d97706;
            background: color-mix(in srgb, #f59e0b 10%, var(--panel));
        }
        .act-delete:hover {
            border-color: #ef4444;
            color: #dc2626;
            background: color-mix(in srgb, #ef4444 10%, var(--panel));
        }
        .act-disabled {
            opacity: 0.45;
            cursor: not-allowed;
        }
        .excel-filter-popover {
            display: none;
            position: fixed;
            width: 245px;
            background: var(--panel);
            border: 1px solid var(--line);
            border-radius: 10px;
            box-shadow: 0 12px 32px rgba(15, 23, 42, 0.16);
            z-index: 1060;
            padding: 10px;
            font-size: 12px;
            color: var(--ink);
        }
        .excel-filter-popover .ef-sort-btn {
            width: 100%;
            text-align: left;
            border: 0;
            background: transparent;
            color: var(--ink);
            padding: 6px 8px;
            border-radius: 6px;
            font-size: 12px;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .excel-filter-popover .ef-sort-btn:hover {
            background: var(--soft);
            color: #145bd4;
        }
        .excel-filter-list {
            max-height: 170px;
            overflow-y: auto;
            border: 1px solid var(--line);
            border-radius: 6px;
            padding: 6px;
            margin: 8px 0;
            background: var(--soft);
            display: grid;
            gap: 4px;
        }
        .excel-filter-list label {
            display: flex;
            align-items: center;
            gap: 6px;
            font-size: 11.5px;
            cursor: pointer;
            margin: 0;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
    </style>

    <div id="excelFilterPopover" class="excel-filter-popover">
        <div class="d-grid gap-1 pb-2 border-bottom" style="border-color: var(--line) !important;">
            <button type="button" class="ef-sort-btn" id="efSortAsc"><i class="fa-solid fa-arrow-down-a-z text-primary"></i> Sort A to Z</button>
            <button type="button" class="ef-sort-btn" id="efSortDesc"><i class="fa-solid fa-arrow-down-z-a text-primary"></i> Sort Z to A</button>
        </div>
        <div class="mt-2">
            <input type="text" id="efSearchInput" class="form-control form-control-sm" placeholder="Search value…" style="height: 30px; font-size: 11.5px; border-color: var(--line); background: var(--panel); color: var(--ink);">
        </div>
        <div class="excel-filter-list" id="efValueList"></div>
        <div class="d-flex justify-content-between gap-2">
            <button type="button" id="efResetBtn" class="btn btn-sm border flex-grow-1" style="font-size: 11px; border-color: var(--line) !important; color: var(--ink);">Reset</button>
            <button type="button" id="efApplyBtn" class="btn btn-sm btn-primary flex-grow-1" style="font-size: 11px; background: #145bd4; border-color: #145bd4;">Terapkan</button>
        </div>
    </div>

    <script>
        function openEditTaskModal(btn) {
            let task = JSON.parse(btn.getAttribute('data-task'));
            let items = JSON.parse(btn.getAttribute('data-items'));
            task.update_url = btn.getAttribute('data-url');
            window.openTaskModal('edit', task, items);
        }

        document.addEventListener('DOMContentLoaded', function () {
            const table = document.querySelector('.task-table');
            const tbody = table?.querySelector('tbody');
            const popover = document.getElementById('excelFilterPopover');
            const searchInput = document.getElementById('efSearchInput');
            const valueList = document.getElementById('efValueList');
            const quickSearch = document.getElementById('tableQuickSearch');
            if (!table || !tbody || !popover) return;

            let activeCol = null;
            const colFilters = {};

            const getCellText = (tr, col) => (tr.children[col]?.innerText || '').replace(/\s+/g, ' ').trim();

            function applyAllFilters() {
                const q = (quickSearch?.value || '').trim().toLowerCase();
                tbody.querySelectorAll('tr').forEach(tr => {
                    if (tr.children.length <= 1) return;
                    let visible = true;
                    if (q && !tr.innerText.toLowerCase().includes(q)) visible = false;
                    if (visible) {
                        for (const [col, allowed] of Object.entries(colFilters)) {
                            if (allowed && !allowed.has(getCellText(tr, Number(col)))) {
                                visible = false;
                                break;
                            }
                        }
                    }
                    tr.style.display = visible ? '' : 'none';
                });
                document.querySelectorAll('.th-filter-btn').forEach(b => {
                    b.classList.toggle('active', Boolean(colFilters[b.dataset.col]));
                });
            }

            if (quickSearch) {
                quickSearch.addEventListener('input', applyAllFilters);
            }

            function renderValueList(filterText = '') {
                const rows = [...tbody.querySelectorAll('tr')].filter(tr => tr.children.length > 1);
                const unique = [...new Set(rows.map(tr => getCellText(tr, activeCol)))].sort((a, b) => a.localeCompare(b));
                const allowed = colFilters[activeCol];
                const ft = filterText.toLowerCase();
                let html = `<label><input type="checkbox" id="efSelectAll" ${!allowed ? 'checked' : ''}> <strong>(Select All)</strong></label>`;
                unique.filter(v => v.toLowerCase().includes(ft)).forEach(val => {
                    const checked = !allowed || allowed.has(val);
                    const safe = val.replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/"/g,'&quot;');
                    html += `<label><input type="checkbox" class="ef-val-cb" value="${safe}" ${checked ? 'checked' : ''}> <span>${safe || '(Kosong)'}</span></label>`;
                });
                valueList.innerHTML = html;
                document.getElementById('efSelectAll')?.addEventListener('change', e => {
                    valueList.querySelectorAll('.ef-val-cb').forEach(cb => cb.checked = e.target.checked);
                });
            }

            document.querySelectorAll('.th-filter-btn').forEach(btn => {
                btn.addEventListener('click', e => {
                    e.stopPropagation();
                    activeCol = Number(btn.dataset.col);
                    const rect = btn.getBoundingClientRect();
                    popover.style.display = 'block';
                    popover.style.top = (rect.bottom + 6) + 'px';
                    popover.style.left = Math.min(rect.left, window.innerWidth - 260) + 'px';
                    searchInput.value = '';
                    renderValueList();
                });
            });

            popover.addEventListener('click', e => e.stopPropagation());
            document.addEventListener('click', () => popover.style.display = 'none');
            searchInput.addEventListener('input', () => renderValueList(searchInput.value));

            const sortRows = dir => {
                const rows = [...tbody.querySelectorAll('tr')].filter(tr => tr.children.length > 1);
                rows.sort((a, b) => dir * getCellText(a, activeCol).localeCompare(getCellText(b, activeCol), 'id', { numeric: true }));
                rows.forEach(r => tbody.appendChild(r));
                popover.style.display = 'none';
            };
            document.getElementById('efSortAsc').addEventListener('click', () => sortRows(1));
            document.getElementById('efSortDesc').addEventListener('click', () => sortRows(-1));

            document.getElementById('efApplyBtn').addEventListener('click', () => {
                const cbs = [...valueList.querySelectorAll('.ef-val-cb')];
                const checked = cbs.filter(cb => cb.checked).map(cb => cb.value);
                if (checked.length === cbs.length && !searchInput.value) {
                    delete colFilters[activeCol];
                } else {
                    colFilters[activeCol] = new Set(checked);
                }
                applyAllFilters();
                popover.style.display = 'none';
            });

            document.getElementById('efResetBtn').addEventListener('click', () => {
                delete colFilters[activeCol];
                applyAllFilters();
                popover.style.display = 'none';
            });
        });
    </script>
</x-app-layout>
