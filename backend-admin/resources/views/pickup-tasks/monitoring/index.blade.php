<x-app-layout>
    @include('pickup-tasks.partials.header', ['activeTab' => 'monitoring'])

<!-- Konten Monitoring Driver -->
<div class="panel data-panel mb-4">
    <div class="data-head">
        <div>
            <h2>Monitoring Driver</h2>
            <p>Data aktivitas shift driver dan pelaporan tugas harian.</p>
        </div>
        <span class="badge rounded-pill" style="background: var(--soft); color: var(--muted); border: 1px solid var(--line); font-size: 11px;">
            {{ $activeShifts->total() }} shift
        </span>
    </div>

    <!-- Search & Per-Page Bar -->
    <div class="p-3 border-bottom d-flex flex-wrap align-items-center justify-content-between gap-2" style="border-color: var(--line) !important;">
        <form action="{{ route('pickup-tasks.monitoring') }}" method="GET" class="d-flex align-items-center gap-2">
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

        <form action="{{ route('pickup-tasks.monitoring') }}" method="GET" style="width: 25%; min-width: 220px;">
            <input type="hidden" name="per_page" value="{{ request('per_page', 20) }}">
            <div class="input-group input-group-sm">
                <span class="input-group-text" style="background: var(--soft); border-color: var(--line); color: var(--muted);">
                    <i class="fa-solid fa-magnifying-glass"></i>
                </span>
                <input type="text" name="search" class="form-control form-control-sm" placeholder="Cari Driver / Plat Mobil…" value="{{ request('search') }}" style="height: 36px; border-color: var(--line); background: var(--panel); color: var(--ink);">
            </div>
        </form>
    </div>

    <div class="card-body p-0">
        <div class="table-responsive" style="min-height: 250px;">
            <table class="table task-table align-middle mb-0">
                <thead>
                    <tr>
                        <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 px-4" style="width: 50px;">No</th>
                        <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7" data-col="1">Driver <button type="button" class="th-filter-btn" data-col="1" title="Filter &amp; Sort"><i class="fa-solid fa-filter"></i></button></th>
                        <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7" data-col="2">Mobil <button type="button" class="th-filter-btn" data-col="2" title="Filter &amp; Sort"><i class="fa-solid fa-filter"></i></button></th>
                        <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7" data-col="3">Clock In <button type="button" class="th-filter-btn" data-col="3" title="Filter &amp; Sort"><i class="fa-solid fa-filter"></i></button></th>
                        <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7" data-col="4">Clock Out <button type="button" class="th-filter-btn" data-col="4" title="Filter &amp; Sort"><i class="fa-solid fa-filter"></i></button></th>
                        <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7" data-col="5">Total KM <button type="button" class="th-filter-btn" data-col="5" title="Filter &amp; Sort"><i class="fa-solid fa-filter"></i></button></th>
                        <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 text-center" data-col="6">Lap. Tugas <button type="button" class="th-filter-btn" data-col="6" title="Filter &amp; Sort"><i class="fa-solid fa-filter"></i></button></th>
                        <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 text-center" data-col="7">Lap. Pengeluaran <button type="button" class="th-filter-btn" data-col="7" title="Filter &amp; Sort"><i class="fa-solid fa-filter"></i></button></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($activeShifts as $index => $shift)
                        <tr>
                            <td class="text-center px-4">
                                <span class="secondary-line">{{ ($activeShifts->currentPage() - 1) * $activeShifts->perPage() + $loop->iteration }}</span>
                            </td>
                            <td>
                                <div class="d-flex align-items-center">
                                    <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center me-2" style="width: 35px; height: 35px; font-size: 14px; font-weight: bold;">
                                        {{ strtoupper(substr($shift->driver->full_name ?? ($shift->driver->name ?? '?'), 0, 1)) }}
                                    </div>
                                    <div>
                                        <div class="primary-line fw-bold">{{ $shift->driver->full_name ?? ($shift->driver->name ?? '-') }}</div>
                                    </div>
                                </div>
                            </td>
                            <td>
                                @if($shift->vehicle)
                                    <span class="qty-pill m-0">
                                        <i class="fa-solid fa-truck me-1 text-muted"></i> [{{ $shift->vehicle->plate_number }}] {{ $shift->vehicle->name }}
                                    </span>
                                @else
                                    <span class="secondary-line">-</span>
                                @endif
                            </td>
                            <td>
                                <span class="primary-line fw-bold">{{ \Carbon\Carbon::parse($shift->check_in_at)->format('H:i') }}</span>
                                <div class="secondary-line">{{ \Carbon\Carbon::parse($shift->check_in_at)->translatedFormat('d M Y') }}</div>
                            </td>
                            <td>
                                @if($shift->check_out_at)
                                    <span class="primary-line fw-bold">{{ \Carbon\Carbon::parse($shift->check_out_at)->format('H:i') }}</span>
                                    <div class="secondary-line">{{ \Carbon\Carbon::parse($shift->check_out_at)->translatedFormat('d M Y') }}</div>
                                @else
                                    <span class="badge bg-warning text-dark"><i class="fa-solid fa-spinner fa-spin me-1"></i> Berjalan</span>
                                @endif
                            </td>
                            <td>
                                <span class="primary-line fw-bold">{{ $shift->total_distance }} KM</span>
                            </td>
                            <td class="text-center">
                                @if($shift->has_tasks)
                                    <i class="fa-solid fa-circle-check text-success fs-5"></i>
                                @else
                                    <i class="fa-solid fa-circle-xmark text-danger fs-5"></i>
                                @endif
                            </td>
                            <td class="text-center">
                                @if($shift->has_expenses)
                                    <i class="fa-solid fa-circle-check text-success fs-5"></i>
                                @else
                                    <i class="fa-solid fa-circle-xmark text-danger fs-5"></i>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center empty-state py-5">
                                <div class="empty-icon"><i class="fa-solid fa-map-location-dot"></i></div>
                                <h5 class="fw-bold mb-1" style="color:var(--app-text);">Belum Ada Driver Aktif</h5>
                                <p class="secondary-line mb-0">Shift driver yang berjalan hari ini akan muncul di sini.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    
    @php
        $isPaginator = method_exists($activeShifts, 'currentPage') && method_exists($activeShifts, 'lastPage');
        $currentPage = $isPaginator ? $activeShifts->currentPage() : 1;
        $lastPage = $isPaginator ? $activeShifts->lastPage() : 1;
        $firstItem = $isPaginator ? ($activeShifts->firstItem() ?? 0) : ($activeShifts->count() ? 1 : 0);
        $lastItem = $isPaginator ? ($activeShifts->lastItem() ?? 0) : $activeShifts->count();
        $totalItem = $isPaginator ? $activeShifts->total() : $activeShifts->count();
    @endphp
    <div class="table-footer">
        <div>Menampilkan <strong>{{ $firstItem }}</strong> - <strong>{{ $lastItem }}</strong> dari <strong>{{ $totalItem }}</strong> data</div>
        @if($isPaginator && $lastPage > 1)
            <div class="table-pagination">
                <a class="page-chip {{ $currentPage <= 1 ? 'disabled' : '' }}" href="{{ $currentPage > 1 ? $activeShifts->appends(request()->query())->previousPageUrl() : '#' }}"><i class="fa-solid fa-chevron-left"></i></a>
                @for($page = max(1, $currentPage - 1); $page <= min($lastPage, $currentPage + 1); $page++)
                    <a class="page-chip {{ $page === $currentPage ? 'active' : '' }}" href="{{ $activeShifts->appends(request()->query())->url($page) }}">{{ $page }}</a>
                @endfor
                <a class="page-chip {{ $currentPage >= $lastPage ? 'disabled' : '' }}" href="{{ $currentPage < $lastPage ? $activeShifts->appends(request()->query())->nextPageUrl() : '#' }}"><i class="fa-solid fa-chevron-right"></i></a>
            </div>
        @endif
    </div>
</div>
<style>
    .th-filter-btn { border: 0; background: transparent; color: var(--muted); padding: 2px 5px; margin-left: 4px; border-radius: 4px; font-size: 10px; cursor: pointer; vertical-align: middle; }
    .th-filter-btn:hover, .th-filter-btn.active { background: var(--bs); color: #145bd4; }
    .excel-filter-popover { display: none; position: fixed; width: 245px; background: var(--panel); border: 1px solid var(--line); border-radius: 10px; box-shadow: 0 12px 32px rgba(15, 23, 42, 0.16); z-index: 1060; padding: 10px; font-size: 12px; color: var(--ink); }
    .excel-filter-popover .ef-sort-btn { width: 100%; text-align: left; border: 0; background: transparent; color: var(--ink); padding: 6px 8px; border-radius: 6px; font-size: 12px; display: flex; align-items: center; gap: 8px; }
    .excel-filter-popover .ef-sort-btn:hover { background: var(--soft); color: #145bd4; }
    .excel-filter-list { max-height: 170px; overflow-y: auto; border: 1px solid var(--line); border-radius: 6px; padding: 6px; margin: 8px 0; background: var(--soft); display: grid; gap: 4px; }
    .excel-filter-list label { display: flex; align-items: center; gap: 6px; font-size: 11.5px; cursor: pointer; margin: 0; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
</style>

<div id="monExcelFilterPopover" class="excel-filter-popover">
    <div class="d-grid gap-1 pb-2 border-bottom" style="border-color: var(--line) !important;">
        <button type="button" class="ef-sort-btn" id="monEfSortAsc"><i class="fa-solid fa-arrow-down-a-z text-primary"></i> Sort A to Z</button>
        <button type="button" class="ef-sort-btn" id="monEfSortDesc"><i class="fa-solid fa-arrow-down-z-a text-primary"></i> Sort Z to A</button>
    </div>
    <div class="mt-2">
        <input type="text" id="monEfSearchInput" class="form-control form-control-sm" placeholder="Search value…" style="height: 30px; font-size: 11.5px; border-color: var(--line); background: var(--panel); color: var(--ink);">
    </div>
    <div class="excel-filter-list" id="monEfValueList"></div>
    <div class="d-flex justify-content-between gap-2">
        <button type="button" id="monEfResetBtn" class="btn btn-sm border flex-grow-1" style="font-size: 11px; border-color: var(--line) !important; color: var(--ink);">Reset</button>
        <button type="button" id="monEfApplyBtn" class="btn btn-sm btn-primary flex-grow-1" style="font-size: 11px; background: #145bd4; border-color: #145bd4;">Terapkan</button>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const tbody = document.querySelector('.task-table tbody');
    const popover = document.getElementById('monExcelFilterPopover');
    const searchInput = document.getElementById('monEfSearchInput');
    const valueList = document.getElementById('monEfValueList');
    if (!tbody || !popover) return;
    let activeCol = null;
    const colFilters = {};
    const getCellText = (tr, col) => (tr.children[col]?.innerText || '').replace(/\s+/g, ' ').trim();

    function applyAllFilters() {
        tbody.querySelectorAll('tr').forEach(tr => {
            if (tr.children.length <= 1) return;
            let visible = true;
            for (const [col, allowed] of Object.entries(colFilters)) {
                if (allowed && !allowed.has(getCellText(tr, Number(col)))) { visible = false; break; }
            }
            tr.style.display = visible ? '' : 'none';
        });
        document.querySelectorAll('.th-filter-btn').forEach(b => b.classList.toggle('active', Boolean(colFilters[b.dataset.col])));
    }

    function renderValueList(ft = '') {
        const rows = [...tbody.querySelectorAll('tr')].filter(tr => tr.children.length > 1);
        const unique = [...new Set(rows.map(tr => getCellText(tr, activeCol)))].sort((a, b) => a.localeCompare(b));
        const allowed = colFilters[activeCol];
        let html = `<label><input type="checkbox" id="monEfSelectAll" ${!allowed ? 'checked' : ''}> <strong>(Select All)</strong></label>`;
        unique.filter(v => v.toLowerCase().includes(ft.toLowerCase())).forEach(val => {
            const checked = !allowed || allowed.has(val);
            const safe = val.replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/"/g,'&quot;');
            html += `<label><input type="checkbox" class="mon-ef-val-cb" value="${safe}" ${checked ? 'checked' : ''}> <span>${safe || '(Kosong)'}</span></label>`;
        });
        valueList.innerHTML = html;
        document.getElementById('monEfSelectAll')?.addEventListener('change', e => valueList.querySelectorAll('.mon-ef-val-cb').forEach(cb => cb.checked = e.target.checked));
    }

    document.querySelectorAll('.th-filter-btn').forEach(btn => btn.addEventListener('click', e => {
        e.stopPropagation();
        activeCol = Number(btn.dataset.col);
        const rect = btn.getBoundingClientRect();
        popover.style.display = 'block';
        popover.style.top = (rect.bottom + 6) + 'px';
        popover.style.left = Math.min(rect.left, window.innerWidth - 260) + 'px';
        searchInput.value = '';
        renderValueList();
    }));

    popover.addEventListener('click', e => e.stopPropagation());
    document.addEventListener('click', () => popover.style.display = 'none');
    searchInput.addEventListener('input', () => renderValueList(searchInput.value));
    const sortRows = dir => {
        const rows = [...tbody.querySelectorAll('tr')].filter(tr => tr.children.length > 1);
        rows.sort((a, b) => dir * getCellText(a, activeCol).localeCompare(getCellText(b, activeCol), 'id', { numeric: true }));
        rows.forEach(r => tbody.appendChild(r));
        popover.style.display = 'none';
    };
    document.getElementById('monEfSortAsc').addEventListener('click', () => sortRows(1));
    document.getElementById('monEfSortDesc').addEventListener('click', () => sortRows(-1));
    document.getElementById('monEfApplyBtn').addEventListener('click', () => {
        const cbs = [...valueList.querySelectorAll('.mon-ef-val-cb')];
        const checked = cbs.filter(cb => cb.checked).map(cb => cb.value);
        if (checked.length === cbs.length && !searchInput.value) delete colFilters[activeCol];
        else colFilters[activeCol] = new Set(checked);
        applyAllFilters();
        popover.style.display = 'none';
    });
    document.getElementById('monEfResetBtn').addEventListener('click', () => {
        delete colFilters[activeCol];
        applyAllFilters();
        popover.style.display = 'none';
    });
});
</script>
</x-app-layout>
