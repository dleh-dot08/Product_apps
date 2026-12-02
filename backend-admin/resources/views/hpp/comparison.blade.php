<x-app-layout>
@if(auth()->check() && (auth()->user()->hasPermission('Validasi HPP') || (auth()->user()->roleRelation && strtoupper(auth()->user()->roleRelation->name) === 'SUPER ADMIN')))

@php
    $costs = $prorataDetails['costs'] ?? [
        'fuel' => 0, 'manpower' => 0, 'toll' => 0,
        'parking' => 0, 'other' => 0, 'depreciation' => 0, 'total' => 0,
    ];

    $startOdo = (float) ($selectedShift->start_odometer ?? 0);
    $endOdo = (float) ($selectedShift->end_odometer ?? 0);
    $konsumsiBbm = ($selectedShift && $selectedShift->vehicle && $selectedShift->vehicle->km_per_liter > 0)
        ? (float) $selectedShift->vehicle->km_per_liter
        : (float) ($selectedShift->km_per_liter ?? 10);
    if ($konsumsiBbm <= 0) $konsumsiBbm = 10;

    $hargaBbm = ($selectedShift && $selectedShift->vehicle && $selectedShift->vehicle->fuel_price_per_liter > 0)
        ? (float) $selectedShift->vehicle->fuel_price_per_liter
        : (float) ($selectedShift->fuel_price_per_liter ?? 15000);
    if ($hargaBbm <= 0) $hargaBbm = 15000;

    $jamKerja = 8;
    if ($selectedShift && $selectedShift->check_in_at && $selectedShift->check_out_at) {
        $jamKerja = max(1, round($selectedShift->check_in_at->diffInMinutes($selectedShift->check_out_at) / 60, 2));
    }
    $biayaDriverPerJam = $jamKerja > 0 && ($costs['manpower'] ?? 0) > 0
        ? round(($costs['manpower'] ?? 0) / $jamKerja, 0)
        : 20000;

    $destList = [];
    $itemsList = [];
    $lastCompletedOdo = $startOdo;

    if ($selectedShift) {
        $tasks = collect()
            ->merge($selectedShift->deliveryAssignments)
            ->merge($selectedShift->pickupTasks)
            ->sortBy(function ($t) {
                $dt = $t->started_at ?? $t->completed_at ?? $t->assigned_at ?? $t->created_at;
                return $dt ? $dt->timestamp : PHP_INT_MAX;
            })
            ->values();

        $totalStops = $tasks->count();
        $actualSpan = max(0, $endOdo - $startOdo);
        $stepKm = $totalStops > 0 && $actualSpan > 0 ? round($actualSpan / $totalStops, 1) : 25;
        $runningOdo = $startOdo;
        $prevValidOdo = $startOdo;

        $idxCounter = 1;
        foreach ($tasks as $task) {
            $isDelivery = $task instanceof \App\Models\DeliveryAssignment;
            $completedOdo = (float) ($task->completed_odometer ?? 0);
            if ($completedOdo > 0) {
                $runningOdo = $completedOdo;
                $segFromCheckpoint = max(0, $completedOdo - $prevValidOdo);
                if ($completedOdo >= $prevValidOdo) {
                    $prevValidOdo = $completedOdo;
                }
                $lastCompletedOdo = max($lastCompletedOdo, $completedOdo);
            } else {
                $runningOdo += $stepKm;
                $segFromCheckpoint = $stepKm;
            }

            if ($isDelivery) {
                $so = $task->salesOrder;
                if (!$so) continue;
                $soCode = $so->so_number ?? ('SO-' . $idxCounter);
                $dist1Arah = (float) ($so->distance_km ?? 0);
                if ($dist1Arah <= 0) {
                    $dist1Arah = round($segFromCheckpoint, 1);
                }
                $destList[] = [
                    'so' => $soCode,
                    'odometer' => round($runningOdo, 1),
                    'jarak1Arah' => $dist1Arah,
                    'ket' => ($so->customer_name ?? 'Tujuan ' . $idxCounter) . ' (Delivery)',
                ];

                if ($so->items && $so->items->count() > 0) {
                    foreach ($so->items as $it) {
                        $qty = max(1, (float) ($it->quantity ?? 1));
                        $lineTotal = (float) ($it->line_total ?? 0);
                        if ($lineTotal <= 0) {
                            $lineTotal = (float) ($it->price ?? $it->unit_price ?? 0) * $qty;
                        }
                        $unitPrice = $qty > 0 ? ($lineTotal / $qty) : $lineTotal;
                        $itemsList[] = [
                            'so' => $soCode,
                            'name' => $it->item_description ?? $it->item_name ?? $it->product_name ?? 'Barang Pengiriman',
                            'price' => round($unitPrice, 2),
                            'qty' => $qty,
                        ];
                    }
                } else {
                    $qty = max(1, (float) ($so->ordered_quantity ?? 1));
                    $lineTotal = (float) ($so->total_amount ?? 0);
                    $itemsList[] = [
                        'so' => $soCode,
                        'name' => $so->item_description ?? 'Barang Pengiriman',
                        'price' => $qty > 0 ? round($lineTotal / $qty, 2) : $lineTotal,
                        'qty' => $qty,
                    ];
                }
            } else {
                $ptCode = $task->reference_number ?? ('PICKUP-' . $idxCounter);
                $destList[] = [
                    'so' => $ptCode,
                    'odometer' => round($runningOdo, 1),
                    'jarak1Arah' => round($segFromCheckpoint, 1),
                    'ket' => ($task->pickup_name ?? $task->destination_name ?? 'Tujuan ' . $idxCounter) . ' (Pickup)',
                ];

                if ($task->items && $task->items->count() > 0) {
                    foreach ($task->items as $it) {
                        $qty = max(1, (float) ($it->quantity ?? 1));
                        $lineTotal = (float) ($it->line_total ?? 0);
                        if ($lineTotal <= 0) {
                            $lineTotal = (float) ($it->price ?? $it->unit_price ?? 0) * $qty;
                        }
                        $unitPrice = $qty > 0 ? ($lineTotal / $qty) : $lineTotal;
                        $itemsList[] = [
                            'so' => $ptCode,
                            'name' => $it->item_description ?? $it->item_name ?? $it->description ?? 'Barang Pickup',
                            'price' => round($unitPrice, 2),
                            'qty' => $qty,
                        ];
                    }
                } else {
                    $qty = max(1, (float) ($task->quantity ?? 1));
                    $lineTotal = (float) ($task->line_total ?? $task->total_amount ?? 0);
                    $itemsList[] = [
                        'so' => $ptCode,
                        'name' => $task->item_description ?? 'Paket/Barang',
                        'price' => $qty > 0 ? round($lineTotal / $qty, 2) : $lineTotal,
                        'qty' => $qty,
                    ];
                }
            }
            $idxCounter++;
        }
    }

    $jarakPulang = ($endOdo > $lastCompletedOdo && $lastCompletedOdo > $startOdo)
        ? round($endOdo - $lastCompletedOdo, 1)
        : 0;

    $initParams = [
        'konsumsiBbm' => $konsumsiBbm,
        'biayaDriver' => $biayaDriverPerJam,
        'depresiasi' => (float) ($costs['depreciation'] ?? 0),
        'hargaBbm' => $hargaBbm,
        'odometerAwal' => $startOdo,
        'jamKerja' => $jamKerja,
        'hariTrip' => 1,
        'jarakPulang' => $jarakPulang,
        'tol' => (float) ($costs['toll'] ?? 0),
        'parkir' => (float) ($costs['parking'] ?? 0),
        'biayaLain' => (float) ($costs['other'] ?? 0),
        'bobotJarak' => 0.2,
        'bobotNilai' => 0.8,
        'dbTotalHpp' => (float) ($costs['total'] ?? 0),
        'dbFuel' => (float) ($costs['fuel'] ?? 0),
    ];
@endphp

<style>
    .cmp-wrap { padding: 20px 24px; max-width: 1380px; margin: 0 auto; }
    .cmp-header { display: flex; flex-wrap: wrap; justify-content: space-between; align-items: flex-end; gap: 16px; margin-bottom: 18px; }
    .cmp-title { font-size: 1.4rem; font-weight: 700; color: #0f172a; margin: 0; }
    .cmp-sub { font-size: 0.875rem; color: #64748b; margin-top: 4px; }
    .cmp-badge { display: inline-flex; align-items: center; gap: 6px; background: #eff6ff; color: #1d4ed8; font-size: 0.78rem; font-weight: 600; padding: 5px 12px; border-radius: 999px; }

    .cmp-filter { background: #fff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 14px 18px; margin-bottom: 18px; display: flex; flex-wrap: wrap; gap: 12px; align-items: flex-end; box-shadow: 0 1px 3px rgba(15,23,42,0.04); }
    .cmp-field { display: flex; flex-direction: column; gap: 4px; min-width: 160px; }
    .cmp-field label { font-size: 0.75rem; font-weight: 600; color: #64748b; text-transform: uppercase; }
    .cmp-field input, .cmp-field select { padding: 7px 10px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 0.85rem; background: #fff; }
    .cmp-btn { padding: 8px 16px; border-radius: 8px; font-size: 0.85rem; font-weight: 600; border: none; background: #2563eb; color: #fff; cursor: pointer; }
    .cmp-btn:hover { background: #1d4ed8; }
    .cmp-btn-outline { padding: 7px 14px; border-radius: 8px; font-size: 0.82rem; font-weight: 600; border: 1px solid #cbd5e1; background: #fff; color: #0f172a; cursor: pointer; }
    .cmp-btn-outline:hover { background: #f8fafc; }

    /* Tabs */
    .cmp-tabs { display: flex; gap: 6px; border-bottom: 1px solid #e2e8f0; margin-bottom: 20px; overflow-x: auto; }
    .cmp-tab-btn { background: transparent; border: none; padding: 10px 16px; font-size: 0.88rem; font-weight: 600; color: #64748b; cursor: pointer; border-bottom: 2px solid transparent; white-space: nowrap; transition: all 0.15s; }
    .cmp-tab-btn:hover { color: #0f172a; }
    .cmp-tab-btn.active { color: #2563eb; border-bottom-color: #2563eb; }
    .cmp-tab-panel { display: none; }
    .cmp-tab-panel.active { display: block; }

    .cmp-kpis { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 16px; margin-bottom: 20px; }
    .cmp-kpi { background: #fff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 16px 18px; box-shadow: 0 1px 3px rgba(15,23,42,0.04); }
    .cmp-kpi-label { font-size: 0.75rem; font-weight: 600; color: #64748b; text-transform: uppercase; }
    .cmp-kpi-val { font-size: 1.35rem; font-weight: 700; color: #0f172a; margin-top: 6px; font-variant-numeric: tabular-nums; }
    .cmp-kpi-sub { font-size: 0.78rem; color: #64748b; margin-top: 4px; }
    .cmp-kpi-sub.good { color: #059669; font-weight: 600; }
    .cmp-kpi-sub.warn { color: #d97706; font-weight: 600; }

    .cmp-stack { display: flex; flex-direction: column; gap: 20px; }
    .cmp-card { background: #fff; border: 1px solid #e2e8f0; border-radius: 12px; box-shadow: 0 1px 3px rgba(15,23,42,0.04); overflow: hidden; }
    .cmp-card-head { padding: 14px 18px; border-bottom: 1px solid #e2e8f0; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px; }
    .cmp-card-title { font-size: 0.98rem; font-weight: 700; color: #0f172a; }
    .cmp-card-sub { font-size: 0.8rem; color: #64748b; }
    .cmp-card-body { padding: 18px; }

    .cmp-table-wrap { overflow-x: auto; }
    .cmp-table { width: 100%; border-collapse: collapse; font-size: 0.85rem; }
    .cmp-table th, .cmp-table td { padding: 10px 14px; border-bottom: 1px solid #e2e8f0; text-align: left; }
    .cmp-table th { background: #f8fafc; font-size: 0.75rem; font-weight: 600; color: #64748b; text-transform: uppercase; white-space: nowrap; }
    .cmp-table td.num, .cmp-table th.num { text-align: right; font-variant-numeric: tabular-nums; }
    .cmp-table tr.total-row td { background: #f8fafc; font-weight: 700; border-top: 2px solid #cbd5e1; }
    .cmp-input { width: 100%; max-width: 150px; padding: 5px 8px; border: 1px solid #cbd5e1; border-radius: 6px; text-align: right; font-size: 0.83rem; font-variant-numeric: tabular-nums; }
    .cmp-input-text { width: 100%; padding: 5px 8px; border: 1px solid #cbd5e1; border-radius: 6px; font-size: 0.83rem; }
    .cmp-select-sm { padding: 5px 8px; border: 1px solid #cbd5e1; border-radius: 6px; font-size: 0.83rem; background: #fff; }
    .cmp-tag-ok { background: #ecfdf5; color: #059669; padding: 2px 8px; border-radius: 999px; font-size: 0.75rem; font-weight: 600; }
    .cmp-tag-warn { background: #fffbeb; color: #d97706; padding: 2px 8px; border-radius: 999px; font-size: 0.75rem; font-weight: 600; }
    .cmp-notes { list-style: none; padding: 0; margin: 0; display: flex; flex-direction: column; gap: 10px; font-size: 0.85rem; color: #475569; }
    .cmp-notes li { padding-left: 12px; border-left: 3px solid #2563eb; }
    .cmp-del-btn { background: transparent; border: none; color: #dc2626; cursor: pointer; font-weight: 700; padding: 4px 8px; border-radius: 6px; }
    .cmp-del-btn:hover { background: #fef2f2; }
</style>

<div class="cmp-wrap">
    <div class="cmp-header">
        <div>
            <h1 class="cmp-title">PERBANDINGAN HPP RITASE — {{ count($destList) }} TUJUAN (SO/TASK)</h1>
            <p class="cmp-sub">Pembanding alokasi <strong>Metode Saat Ini</strong> vs <strong>Metode Usulan (Hybrid 80% Nilai + 20% Fixed KM PP)</strong> dari data ritase aktual.</p>
        </div>
        <div style="display:flex; gap:10px; align-items:center;">
            <span class="cmp-badge">Akses Terbatas • Validasi HPP</span>
            <button type="button" class="cmp-btn-outline" onclick="loadExcelExample()">Muat Contoh Excel (5 SO)</button>
            @if($selectedShift)
                <button type="button" class="cmp-btn-outline" onclick="resetToDb()">Reset ke Data DB</button>
            @endif
        </div>
    </div>

    <form method="GET" action="{{ route('hpp.comparison') }}" class="cmp-filter">
        <div class="cmp-field">
            <label>Tanggal Mulai</label>
            <input type="date" name="start_date" value="{{ request('start_date') }}">
        </div>
        <div class="cmp-field">
            <label>Tanggal Akhir</label>
            <input type="date" name="end_date" value="{{ request('end_date') }}">
        </div>
        <div class="cmp-field" style="flex:1; min-width:260px;">
            <label>Pilih Ritase / Trip</label>
            <select name="shift_id">
                @forelse($shiftsList as $s)
                    <option value="{{ $s->id }}" {{ ($selectedShift && $selectedShift->id === $s->id) ? 'selected' : '' }}>
                        #{{ $s->id }} • {{ $s->work_date ? $s->work_date->format('d M Y') : '-' }} • {{ $s->driver->name ?? 'Driver -' }} ({{ $s->vehicle->plate_number ?? '-' }})
                    </option>
                @empty
                    <option value="">Belum ada data ritase</option>
                @endforelse
            </select>
        </div>
        <button type="submit" class="cmp-btn">Tampilkan</button>
    </form>

    @if($selectedShift)
        <div class="cmp-tabs">
            <button type="button" class="cmp-tab-btn active" onclick="switchCmpTab('tab-ringkasan', this)">1. Perbandingan HPP Ritase</button>
            <button type="button" class="cmp-tab-btn" onclick="switchCmpTab('tab-input', this)">2. Input Data (Editable)</button>
            <button type="button" class="cmp-tab-btn" onclick="switchCmpTab('tab-saat-ini', this)">3. Metode Saat Ini</button>
            <button type="button" class="cmp-tab-btn" onclick="switchCmpTab('tab-usulan', this)">4. Metode Usulan Hybrid</button>
            <button type="button" class="cmp-tab-btn" onclick="switchCmpTab('tab-panduan', this)">5. Panduan & Logika Formula</button>
        </div>

        <!-- TAB 1: PERBANDINGAN HPP RITASE -->
        <div id="tab-ringkasan" class="cmp-tab-panel active">
            <div class="cmp-kpis" id="cmpKpis"></div>

            <div class="cmp-stack">
                <div class="cmp-card">
                    <div class="cmp-card-head">
                        <div>
                            <div class="cmp-card-title">A. Ringkasan hasil</div>
                            <div class="cmp-card-sub">Perbandingan agregat antara Metode Saat Ini dan Metode Usulan</div>
                        </div>
                    </div>
                    <div class="cmp-table-wrap"><table class="cmp-table" id="cmpSummaryTable"></table></div>
                </div>

                <div class="cmp-card">
                    <div class="cmp-card-head">
                        <div>
                            <div class="cmp-card-title">B. Perbandingan HPP per SO</div>
                            <div class="cmp-card-sub">Ritase #{{ $selectedShift->id }} • {{ $selectedShift->driver->name ?? '-' }} ({{ $selectedShift->vehicle->plate_number ?? '-' }})</div>
                        </div>
                    </div>
                    <div class="cmp-table-wrap"><table class="cmp-table" id="cmpSoTable"></table></div>
                </div>

                <div class="cmp-card">
                    <div class="cmp-card-head"><div class="cmp-card-title">C. Catatan penting</div></div>
                    <div class="cmp-card-body">
                        <ul class="cmp-notes">
                            <li><strong>1.</strong> Data biaya dan parameter ritase diambil langsung dari database trip terpilih dan dapat disimulasikan di tab <em>Input Data</em>.</li>
                            <li><strong>2.</strong> Input berisi seluruh SO/Pickup beserta item barang (qty, harga satuan) dan jarak kantor ke setiap tujuan.</li>
                            <li><strong>3.</strong> Kolom <em>KM odometer saat tiba</em> digunakan untuk menghitung <em>KM segmen aktual</em> metode saat ini. Kolom <em>jarak kantor ke SO (1 arah)</em> digunakan untuk <em>Fixed KM</em> metode usulan.</li>
                            <li><strong>4.</strong> Metode saat ini mengikuti formula file sumber: bobot jarak = 20% dan bobot nilai = 80%, dengan pembagi jarak total KM aktual termasuk perjalanan pulang.</li>
                            <li><strong>5.</strong> Metode usulan: <code>Fixed KM PP = jarak kantor ke SO × 2</code>; alokasi = <code>HPP ritase × (20% × proporsi Fixed KM + 80% × proporsi nilai barang)</code>.</li>
                            <li><strong>6.</strong> BBM dihitung hanya dari total KM aktual odometer, bukan dari jumlah Fixed KM. Fixed KM hanya untuk pembagian biaya agar BBM tidak dihitung ganda.</li>
                            <li><strong>7.</strong> Seluruh angka pada tab Input Data dapat diubah untuk simulasi dan seluruh tabel akan menghitung ulang otomatis.</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>

        <!-- TAB 2: INPUT DATA -->
        <div id="tab-input" class="cmp-tab-panel">
            <div class="cmp-stack">
                <div class="cmp-card">
                    <div class="cmp-card-head">
                        <div>
                            <div class="cmp-card-title">A. Parameter biaya ritase (diambil dari database trip)</div>
                            <div class="cmp-card-sub">Ubah nilai untuk simulasi langsung</div>
                        </div>
                    </div>
                    <div class="cmp-table-wrap"><table class="cmp-table" id="cmpParamTable"></table></div>
                </div>

                <div class="cmp-card">
                    <div class="cmp-card-head">
                        <div>
                            <div class="cmp-card-title">B. Data tujuan – jarak kantor ke masing-masing SO dan odometer saat tiba</div>
                        </div>
                    </div>
                    <div class="cmp-table-wrap"><table class="cmp-table" id="cmpDestTable"></table></div>
                </div>

                <div class="cmp-card">
                    <div class="cmp-card-head">
                        <div>
                            <div class="cmp-card-title">C. Detail barang – dapat ditambah/diedit; setiap SO memiliki lebih dari satu barang</div>
                        </div>
                        <button type="button" class="cmp-btn" onclick="addItemRow()">+ Tambah Barang</button>
                    </div>
                    <div class="cmp-table-wrap"><table class="cmp-table" id="cmpItemsTable"></table></div>
                </div>

                <div class="cmp-card">
                    <div class="cmp-card-head">
                        <div class="cmp-card-title">D. Rekap nilai barang per SO (otomatis)</div>
                    </div>
                    <div class="cmp-table-wrap"><table class="cmp-table" id="cmpRekapTable"></table></div>
                </div>
            </div>
        </div>

        <!-- TAB 3: METODE SAAT INI -->
        <div id="tab-saat-ini" class="cmp-tab-panel">
            <div class="cmp-stack">
                <div class="cmp-card">
                    <div class="cmp-card-head"><div class="cmp-card-title">A. Total biaya ritase</div></div>
                    <div class="cmp-table-wrap"><table class="cmp-table" id="cmpCostTableCurr"></table></div>
                </div>
                <div class="cmp-card">
                    <div class="cmp-card-head"><div class="cmp-card-title">B. Alokasi HPP ke SO (Metode Saat Ini)</div></div>
                    <div class="cmp-table-wrap"><table class="cmp-table" id="cmpAllocTableCurr"></table></div>
                </div>
            </div>
        </div>

        <!-- TAB 4: METODE USULAN -->
        <div id="tab-usulan" class="cmp-tab-panel">
            <div class="cmp-stack">
                <div class="cmp-card">
                    <div class="cmp-card-head"><div class="cmp-card-title">A. Total biaya ritase</div></div>
                    <div class="cmp-table-wrap"><table class="cmp-table" id="cmpCostTableProp"></table></div>
                </div>
                <div class="cmp-card">
                    <div class="cmp-card-head"><div class="cmp-card-title">B. Alokasi HPP ke SO (Usulan Hybrid 80% Nilai + 20% Fixed KM PP)</div></div>
                    <div class="cmp-table-wrap"><table class="cmp-table" id="cmpAllocTableProp"></table></div>
                </div>
            </div>
        </div>

        <!-- TAB 5: PANDUAN -->
        <div id="tab-panduan" class="cmp-tab-panel">
            <div class="cmp-card">
                <div class="cmp-card-head"><div class="cmp-card-title">PANDUAN PENGISIAN & LOGIKA FORMULA</div></div>
                <div class="cmp-table-wrap">
                    <table class="cmp-table">
                        <thead><tr><th>Bagian</th><th>Yang diisi / rumus</th><th>Tujuan</th><th>Catatan</th></tr></thead>
                        <tbody>
                            <tr><td><strong>Parameter biaya</strong></td><td>Edit nilai pada tab Input Data bagian A</td><td>Atur konsumsi, harga BBM, manpower, depresiasi, bobot</td><td>Bobot jarak + nilai harus 100%</td></tr>
                            <tr><td><strong>KM odometer tiba</strong></td><td>Angka odometer kumulatif saat kendaraan tiba di masing-masing SO</td><td>Menghitung jarak segmen aktual</td><td>Harus meningkat sesuai urutan perjalanan</td></tr>
                            <tr><td><strong>Jarak kantor ke SO</strong></td><td>Jarak satu arah dari kantor ke masing-masing pelanggan</td><td>Dasar Fixed KM usulan</td><td>Tidak sama dengan odometer kumulatif</td></tr>
                            <tr><td><strong>Fixed KM PP</strong></td><td><code>Jarak kantor ke SO × 2</code></td><td>Beban jarak pulang-pergi per SO</td><td>Digunakan hanya untuk alokasi</td></tr>
                            <tr><td><strong>Detail barang</strong></td><td>SO, nama barang, harga satuan, qty</td><td>Hitung nilai setiap SO</td><td>Bisa lebih dari satu barang dan qty bebas</td></tr>
                            <tr><td><strong>Metode saat ini</strong></td><td>20% proporsi KM segmen aktual + 80% proporsi nilai</td><td>Pembanding formula existing dari file sumber</td><td>Dapat menyisakan HPP belum teralokasi</td></tr>
                            <tr><td><strong>Metode usulan</strong></td><td>20% proporsi Fixed KM PP + 80% proporsi nilai</td><td>Mendistribusikan 100% HPP ritase</td><td>Fixed KM dinormalisasi terhadap total Fixed KM</td></tr>
                            <tr><td><strong>HPP ritase</strong></td><td>BBM + tol + parkir + biaya lain + depresiasi + driver</td><td>Total biaya satu ritase</td><td>BBM berdasarkan total KM aktual</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @else
        <div class="cmp-card" style="padding:24px; text-align:center; color:#64748b;">
            Tidak ada data ritase pada rentang tanggal yang dipilih.
        </div>
    @endif
</div>

@if($selectedShift)
<script>
    const DB_INIT = {
        params: @json($initParams),
        destinations: @json($destList),
        items: @json($itemsList)
    };

    let state = JSON.parse(JSON.stringify(DB_INIT));

    const fmtRp = (n) => {
        const rounded = Math.round(n) || 0;
        return 'Rp ' + (rounded === 0 ? 0 : rounded).toLocaleString('id-ID');
    };
    const fmtNum = (n, d = 0) => Number(n).toLocaleString('id-ID', { minimumFractionDigits: d, maximumFractionDigits: d });
    const fmtPct = (n) => (n * 100).toFixed(2) + '%';

    function switchCmpTab(id, btn) {
        document.querySelectorAll('.cmp-tab-panel').forEach(p => p.classList.remove('active'));
        document.querySelectorAll('.cmp-tab-btn').forEach(b => b.classList.remove('active'));
        document.getElementById(id).classList.add('active');
        btn.classList.add('active');
    }

    const EXCEL_EXAMPLE = {
        params: {
            konsumsiBbm: 10, biayaDriver: 20000, depresiasi: 300000, hargaBbm: 15000,
            odometerAwal: 1000, jamKerja: 8, hariTrip: 1, jarakPulang: 300,
            tol: 400000, parkir: 30000, biayaLain: 10000, bobotJarak: 0.2, bobotNilai: 0.8
        },
        destinations: [
            { so: 'SO-1', odometer: 1080, jarak1Arah: 80, ket: 'Tujuan 1' },
            { so: 'SO-2', odometer: 1125, jarak1Arah: 19, ket: 'Tujuan 2' },
            { so: 'SO-3', odometer: 1185, jarak1Arah: 45, ket: 'Tujuan 3' },
            { so: 'SO-4', odometer: 1220, jarak1Arah: 110, ket: 'Tujuan 4' },
            { so: 'SO-5', odometer: 1300, jarak1Arah: 32, ket: 'Tujuan 5' }
        ],
        items: [
            { so: 'SO-1', name: 'Barang A', price: 250000, qty: 4 },
            { so: 'SO-1', name: 'Barang B', price: 1200000, qty: 3 },
            { so: 'SO-1', name: 'Barang C', price: 85000, qty: 12 },
            { so: 'SO-2', name: 'Barang A', price: 3500000, qty: 2 },
            { so: 'SO-2', name: 'Barang B', price: 450000, qty: 5 },
            { so: 'SO-2', name: 'Barang C', price: 175000, qty: 4 },
            { so: 'SO-3', name: 'Barang A', price: 700000, qty: 6 },
            { so: 'SO-3', name: 'Barang B', price: 2100000, qty: 3 },
            { so: 'SO-3', name: 'Barang C', price: 125000, qty: 8 },
            { so: 'SO-4', name: 'Barang A', price: 5000000, qty: 2 },
            { so: 'SO-4', name: 'Barang B', price: 350000, qty: 4 },
            { so: 'SO-4', name: 'Barang C', price: 900000, qty: 3 },
            { so: 'SO-5', name: 'Barang A', price: 950000, qty: 3 },
            { so: 'SO-5', name: 'Barang B', price: 175000, qty: 10 },
            { so: 'SO-5', name: 'Barang C', price: 2500000, qty: 2 }
        ]
    };

    function loadExcelExample() {
        state = JSON.parse(JSON.stringify(EXCEL_EXAMPLE));
        renderAll();
    }

    function resetToDb() {
        state = JSON.parse(JSON.stringify(DB_INIT));
        renderAll();
    }

    function addItemRow() {
        const defaultSo = state.destinations.length > 0 ? state.destinations[0].so : 'SO-1';
        state.items.push({ so: defaultSo, name: 'Barang Baru', price: 100000, qty: 1 });
        renderAll();
    }

    function calculate() {
        const p = state.params;
        const lastOdo = state.destinations.length > 0
            ? state.destinations[state.destinations.length - 1].odometer
            : p.odometerAwal;
        const totalKmAktual = Math.max(0, lastOdo - p.odometerAwal) + (Number(p.jarakPulang) || 0);
        const biayaBbm = p.konsumsiBbm > 0 ? (totalKmAktual / p.konsumsiBbm) * p.hargaBbm : 0;
        const biayaDepresiasi = p.depresiasi * p.hariTrip;
        const biayaDriver = p.biayaDriver * p.jamKerja;
        const totalHpp = biayaBbm + p.tol + p.parkir + p.biayaLain + biayaDepresiasi + biayaDriver;

        const nilaiMap = {};
        state.destinations.forEach(d => nilaiMap[d.so] = 0);
        state.items.forEach(it => {
            if (nilaiMap[it.so] !== undefined) {
                nilaiMap[it.so] += (Number(it.price) || 0) * (Number(it.qty) || 0);
            }
        });
        const totalNilai = Object.values(nilaiMap).reduce((a, b) => a + b, 0);

        let prevOdo = p.odometerAwal;
        const rows = state.destinations.map(d => {
            const odo = Number(d.odometer) || 0;
            const segmen = Math.max(0, odo - prevOdo);
            prevOdo = Math.max(prevOdo, odo);
            const fixedKm = (Number(d.jarak1Arah) || 0) * 2;
            const nilai = nilaiMap[d.so] || 0;
            return { ...d, segmen, fixedKm, nilai };
        });

        const totalFixedKm = rows.reduce((a, r) => a + r.fixedKm, 0);

        const currentRows = rows.map(r => {
            const pctJarak = totalKmAktual > 0 ? r.segmen / totalKmAktual : (rows.length > 0 ? 1 / rows.length : 0);
            const pctNilai = totalNilai > 0 ? r.nilai / totalNilai : (rows.length > 0 ? 1 / rows.length : 0);
            const bobot = p.bobotJarak * pctJarak + p.bobotNilai * pctNilai;
            const hpp = totalHpp * bobot;
            return { ...r, pctJarak, pctNilai, bobot, hpp, sisaNilai: r.nilai - hpp };
        });
        const currentAllocated = currentRows.reduce((a, r) => a + r.hpp, 0);
        const currentUnallocated = totalHpp - currentAllocated;
        const currentPctAllocated = totalHpp > 0 ? currentAllocated / totalHpp : 0;

        const proposedRows = rows.map(r => {
            const pctJarak = totalFixedKm > 0 ? r.fixedKm / totalFixedKm : (rows.length > 0 ? 1 / rows.length : 0);
            const pctNilai = totalNilai > 0 ? r.nilai / totalNilai : (rows.length > 0 ? 1 / rows.length : 0);
            const bobot = p.bobotJarak * pctJarak + p.bobotNilai * pctNilai;
            const hpp = totalHpp * bobot;
            return { ...r, pctJarak, pctNilai, bobot, hpp, sisaNilai: r.nilai - hpp };
        });
        const proposedAllocated = proposedRows.reduce((a, r) => a + r.hpp, 0);
        const proposedUnallocated = totalHpp - proposedAllocated;
        const proposedPctAllocated = totalHpp > 0 ? proposedAllocated / totalHpp : 0;

        return {
            p, lastOdo, totalKmAktual, biayaBbm, biayaDepresiasi, biayaDriver, totalHpp,
            totalNilai, totalFixedKm,
            currentRows, currentAllocated, currentUnallocated, currentPctAllocated,
            proposedRows, proposedAllocated, proposedUnallocated, proposedPctAllocated
        };
    }

    function renderAll() {
        const c = calculate();

        // KPIs
        document.getElementById('cmpKpis').innerHTML = `
            <div class="cmp-kpi"><div class="cmp-kpi-label">Total HPP Ritase</div><div class="cmp-kpi-val">${fmtRp(c.totalHpp)}</div><div class="cmp-kpi-sub">Total KM Aktual: ${fmtNum(c.totalKmAktual, 1)} KM</div></div>
            <div class="cmp-kpi"><div class="cmp-kpi-label">Teralokasi (Saat Ini)</div><div class="cmp-kpi-val">${fmtRp(c.currentAllocated)}</div><div class="cmp-kpi-sub warn">${fmtPct(c.currentPctAllocated)} • Sisa ${fmtRp(c.currentUnallocated)}</div></div>
            <div class="cmp-kpi"><div class="cmp-kpi-label">Teralokasi (Usulan)</div><div class="cmp-kpi-val">${fmtRp(c.proposedAllocated)}</div><div class="cmp-kpi-sub good">${fmtPct(c.proposedPctAllocated)} • Sisa ${fmtRp(c.proposedUnallocated)}</div></div>
            <div class="cmp-kpi"><div class="cmp-kpi-label">Total Nilai Barang</div><div class="cmp-kpi-val">${fmtRp(c.totalNilai)}</div><div class="cmp-kpi-sub">${c.currentRows.length} tujuan dalam ritase ini</div></div>
        `;

        // Tab 1A: Ringkasan Hasil
        document.getElementById('cmpSummaryTable').innerHTML = `
            <thead><tr><th>Indikator</th><th class="num">Metode Saat Ini</th><th class="num">Metode Usulan</th><th class="num">Selisih</th><th>Satuan</th><th>Catatan</th></tr></thead>
            <tbody>
                <tr><td><strong>Total KM aktual</strong></td><td class="num">${fmtNum(c.totalKmAktual, 1)}</td><td class="num">${fmtNum(c.totalKmAktual, 1)}</td><td class="num">0</td><td>KM</td><td>Biaya BBM memakai KM aktual</td></tr>
                <tr><td><strong>Total HPP ritase</strong></td><td class="num">${fmtRp(c.totalHpp)}</td><td class="num">${fmtRp(c.totalHpp)}</td><td class="num">Rp 0</td><td>Rp</td><td>Sama pada kedua metode</td></tr>
                <tr><td><strong>HPP teralokasi</strong></td><td class="num">${fmtRp(c.currentAllocated)}</td><td class="num">${fmtRp(c.proposedAllocated)}</td><td class="num">${fmtRp(c.proposedAllocated - c.currentAllocated)}</td><td>Rp</td><td>Metode usulan menargetkan 100%</td></tr>
                <tr><td><strong>HPP belum teralokasi</strong></td><td class="num"><span class="cmp-tag-warn">${fmtRp(c.currentUnallocated)}</span></td><td class="num"><span class="cmp-tag-ok">${fmtRp(c.proposedUnallocated)}</span></td><td class="num">${fmtRp(c.proposedUnallocated - c.currentUnallocated)}</td><td>Rp</td><td>Target usulan Rp 0</td></tr>
                <tr><td><strong>Persentase teralokasi</strong></td><td class="num">${fmtPct(c.currentPctAllocated)}</td><td class="num">${fmtPct(c.proposedPctAllocated)}</td><td class="num">${fmtPct(c.proposedPctAllocated - c.currentPctAllocated)}</td><td>%</td><td>Target usulan 100%</td></tr>
            </tbody>
        `;

        // Tab 1B: Perbandingan HPP per SO
        document.getElementById('cmpSoTable').innerHTML = `
            <thead><tr><th>SO</th><th class="num">Nilai Barang</th><th class="num">HPP Saat Ini</th><th class="num">HPP Usulan</th><th class="num">Selisih</th><th class="num">Fixed KM PP</th></tr></thead>
            <tbody>
                ${c.currentRows.map((cr, i) => {
                    const pr = c.proposedRows[i];
                    return `<tr>
                        <td><strong>${cr.so}</strong><br><span style="font-size:0.75rem;color:#64748b;">${cr.ket}</span></td>
                        <td class="num">${fmtRp(cr.nilai)}</td>
                        <td class="num">${fmtRp(cr.hpp)}</td>
                        <td class="num"><strong>${fmtRp(pr.hpp)}</strong></td>
                        <td class="num">${fmtRp(pr.hpp - cr.hpp)}</td>
                        <td class="num">${fmtNum(pr.fixedKm)} KM</td>
                    </tr>`;
                }).join('')}
                <tr class="total-row">
                    <td>TOTAL</td>
                    <td class="num">${fmtRp(c.totalNilai)}</td>
                    <td class="num">${fmtRp(c.currentAllocated)}</td>
                    <td class="num">${fmtRp(c.proposedAllocated)}</td>
                    <td class="num">${fmtRp(c.proposedAllocated - c.currentAllocated)}</td>
                    <td class="num">${fmtNum(c.totalFixedKm)} KM</td>
                </tr>
            </tbody>
        `;

        // Tab 2A: Parameter biaya ritase
        const paramDefs = [
            ['konsumsiBbm', 'Konsumsi BBM', 'KM/liter', 'Dari database kendaraan'],
            ['biayaDriver', 'Biaya driver', 'Rp/jam', 'Manpower / jam kerja'],
            ['depresiasi', 'Depresiasi kendaraan', 'Rp/hari', 'Dari database trip'],
            ['hargaBbm', 'Harga BBM', 'Rp/liter', 'Asumsi harga BBM'],
            ['odometerAwal', 'Odometer awal', 'KM', 'Odometer start shift'],
            ['jamKerja', 'Jam kerja driver', 'jam', 'Durasi check-in s/d check-out'],
            ['hariTrip', 'Jumlah hari trip', 'hari', 'Jumlah hari'],
            ['jarakPulang', 'Jarak pulang ke gudang', 'KM', 'Tambahan KM pulang'],
            ['tol', 'Tol', 'Rp', 'Dari database trip'],
            ['parkir', 'Parkir', 'Rp', 'Dari database trip'],
            ['biayaLain', 'Biaya lainnya', 'Rp', 'Dari database trip'],
            ['bobotJarak', 'Bobot jarak (0.2 = 20%)', '%', 'Bobot jarak'],
            ['bobotNilai', 'Bobot nilai barang (0.8 = 80%)', '%', 'Bobot nilai barang']
        ];
        document.getElementById('cmpParamTable').innerHTML = `
            <thead><tr><th>Parameter</th><th class="num">Nilai</th><th>Satuan</th><th>Catatan</th></tr></thead>
            <tbody>
                ${paramDefs.map(([key, label, unit, note]) => `
                    <tr>
                        <td>${label}</td>
                        <td class="num"><input type="number" step="any" class="cmp-input" value="${state.params[key]}" onchange="state.params['${key}'] = parseFloat(this.value) || 0; renderAll();"></td>
                        <td>${unit}</td>
                        <td style="color:#64748b;">${note}</td>
                    </tr>
                `).join('')}
            </tbody>
        `;

        // Tab 2B: Data Tujuan
        document.getElementById('cmpDestTable').innerHTML = `
            <thead><tr><th>SO</th><th class="num">KM Odometer Saat Tiba</th><th class="num">Jarak Kantor → SO (1 arah)</th><th class="num">KM Segmen Aktual</th><th>Keterangan</th></tr></thead>
            <tbody>
                ${c.currentRows.map((r, idx) => `
                    <tr>
                        <td><strong>${r.so}</strong></td>
                        <td class="num"><input type="number" step="any" class="cmp-input" value="${r.odometer}" onchange="state.destinations[${idx}].odometer = parseFloat(this.value) || 0; renderAll();"></td>
                        <td class="num"><input type="number" step="any" class="cmp-input" value="${r.jarak1Arah}" onchange="state.destinations[${idx}].jarak1Arah = parseFloat(this.value) || 0; renderAll();"></td>
                        <td class="num">${fmtNum(r.segmen, 1)} KM</td>
                        <td style="color:#64748b;">${r.ket}</td>
                    </tr>
                `).join('')}
            </tbody>
        `;

        // Tab 2C: Detail Barang
        document.getElementById('cmpItemsTable').innerHTML = `
            <thead><tr><th>SO</th><th>Kode/Nama Barang</th><th class="num">Harga per Barang (Rp)</th><th class="num">Qty</th><th class="num">Subtotal (Rp)</th><th style="width:44px;"></th></tr></thead>
            <tbody>
                ${state.items.map((it, idx) => `
                    <tr>
                        <td>
                            <select class="cmp-select-sm" onchange="state.items[${idx}].so = this.value; renderAll();">
                                ${state.destinations.map(d => `<option value="${d.so}" ${it.so === d.so ? 'selected' : ''}>${d.so}</option>`).join('')}
                            </select>
                        </td>
                        <td><input type="text" class="cmp-input-text" value="${it.name}" onchange="state.items[${idx}].name = this.value;"></td>
                        <td class="num"><input type="number" class="cmp-input" value="${it.price}" onchange="state.items[${idx}].price = parseFloat(this.value) || 0; renderAll();"></td>
                        <td class="num"><input type="number" class="cmp-input" style="max-width:85px;" value="${it.qty}" onchange="state.items[${idx}].qty = parseFloat(this.value) || 0; renderAll();"></td>
                        <td class="num">${fmtRp((it.price || 0) * (it.qty || 0))}</td>
                        <td><button type="button" class="cmp-del-btn" onclick="state.items.splice(${idx}, 1); renderAll();">✕</button></td>
                    </tr>
                `).join('')}
            </tbody>
        `;

        // Tab 2D: Rekap nilai barang per SO
        document.getElementById('cmpRekapTable').innerHTML = `
            <thead><tr><th>SO</th><th class="num">Total Nilai Barang</th><th class="num">Jarak 1 Arah</th><th class="num">Fixed KM PP</th><th>Catatan</th></tr></thead>
            <tbody>
                ${c.proposedRows.map(r => `
                    <tr>
                        <td><strong>${r.so}</strong></td>
                        <td class="num">${fmtRp(r.nilai)}</td>
                        <td class="num">${fmtNum(r.jarak1Arah)} KM</td>
                        <td class="num">${fmtNum(r.fixedKm)} KM</td>
                        <td style="color:#64748b;">Fixed KM = jarak kantor ke SO × 2</td>
                    </tr>
                `).join('')}
                <tr class="total-row">
                    <td>TOTAL</td>
                    <td class="num">${fmtRp(c.totalNilai)}</td>
                    <td class="num">-</td>
                    <td class="num">${fmtNum(c.totalFixedKm)} KM</td>
                    <td></td>
                </tr>
            </tbody>
        `;

        // Tab 3A & 4A: Total Biaya Ritase
        const costHtml = `
            <thead><tr><th>Komponen</th><th class="num">Nilai</th><th>Satuan</th><th>Formula / sumber</th></tr></thead>
            <tbody>
                <tr><td>KM Odometer Awal</td><td class="num">${fmtNum(c.p.odometerAwal, 1)}</td><td>KM</td><td>Input</td></tr>
                <tr><td>KM Odometer SO Terakhir</td><td class="num">${fmtNum(c.lastOdo, 1)}</td><td>KM</td><td>Odometer terakhir</td></tr>
                <tr><td>Jarak pulang ke gudang</td><td class="num">${fmtNum(c.p.jarakPulang, 1)}</td><td>KM</td><td>Input</td></tr>
                <tr><td><strong>Total KM aktual</strong></td><td class="num"><strong>${fmtNum(c.totalKmAktual, 1)}</strong></td><td>KM</td><td>(KM akhir - KM awal) + pulang</td></tr>
                <tr><td>Biaya BBM</td><td class="num">${fmtRp(c.biayaBbm)}</td><td>Rp</td><td>Total KM aktual / konsumsi × harga BBM</td></tr>
                <tr><td>Tol</td><td class="num">${fmtRp(c.p.tol)}</td><td>Rp</td><td>Input / DB</td></tr>
                <tr><td>Parkir</td><td class="num">${fmtRp(c.p.parkir)}</td><td>Rp</td><td>Input / DB</td></tr>
                <tr><td>Biaya lainnya</td><td class="num">${fmtRp(c.p.biayaLain)}</td><td>Rp</td><td>Input / DB</td></tr>
                <tr><td>Depresiasi</td><td class="num">${fmtRp(c.biayaDepresiasi)}</td><td>Rp</td><td>Depresiasi × jumlah hari</td></tr>
                <tr><td>Biaya driver</td><td class="num">${fmtRp(c.biayaDriver)}</td><td>Rp</td><td>Tarif per jam × jam kerja</td></tr>
                <tr class="total-row"><td>TOTAL HPP RITASE</td><td class="num">${fmtRp(c.totalHpp)}</td><td>Rp</td><td>Total seluruh biaya</td></tr>
            </tbody>
        `;
        document.getElementById('cmpCostTableCurr').innerHTML = costHtml;
        document.getElementById('cmpCostTableProp').innerHTML = costHtml;

        // Tab 3B & 4B: Alokasi HPP
        const buildAlloc = (rows, alloc, unalloc, pctAlloc, kmKey, ketText) => `
            <thead><tr><th>SO</th><th class="num">Nilai Barang</th><th class="num">KM Dasar</th><th class="num">% Jarak</th><th class="num">% Nilai</th><th class="num">Bobot Kombinasi</th><th class="num">Alokasi HPP</th><th class="num">Nilai Barang - HPP</th></tr></thead>
            <tbody>
                ${rows.map(r => `
                    <tr>
                        <td><strong>${r.so}</strong></td>
                        <td class="num">${fmtRp(r.nilai)}</td>
                        <td class="num">${fmtNum(r[kmKey], 1)} KM</td>
                        <td class="num">${fmtPct(r.pctJarak)}</td>
                        <td class="num">${fmtPct(r.pctNilai)}</td>
                        <td class="num">${fmtPct(r.bobot)}</td>
                        <td class="num"><strong>${fmtRp(r.hpp)}</strong></td>
                        <td class="num">${fmtRp(r.sisaNilai)}</td>
                    </tr>
                `).join('')}
                <tr class="total-row">
                    <td>TOTAL</td>
                    <td class="num">${fmtRp(c.totalNilai)}</td>
                    <td class="num">${fmtNum(rows.reduce((a, r) => a + r[kmKey], 0), 1)} KM</td>
                    <td class="num">${fmtPct(rows.reduce((a, r) => a + r.pctJarak, 0))}</td>
                    <td class="num">${fmtPct(rows.reduce((a, r) => a + r.pctNilai, 0))}</td>
                    <td class="num">${fmtPct(pctAlloc)}</td>
                    <td class="num">${fmtRp(alloc)}</td>
                    <td class="num">${fmtRp(c.totalNilai - alloc)}</td>
                </tr>
                <tr><td colspan="6" class="num"><strong>HPP belum teralokasi</strong></td><td class="num"><strong>${fmtRp(unalloc)}</strong></td><td></td></tr>
                <tr><td colspan="6" class="num"><strong>Persentase teralokasi</strong></td><td class="num"><strong>${fmtPct(pctAlloc)}</strong></td><td></td></tr>
                <tr><td colspan="8" style="color:#64748b;font-size:0.82rem;"><strong>Keterangan:</strong> ${ketText}</td></tr>
            </tbody>
        `;

        document.getElementById('cmpAllocTableCurr').innerHTML = buildAlloc(
            c.currentRows, c.currentAllocated, c.currentUnallocated, c.currentPctAllocated, 'segmen',
            'Mengikuti logika file sumber: KM segmen antar-SO dibagi total KM aktual ritase. Karena denominator mencakup perjalanan pulang, persentase jarak alokasi tidak otomatis berjumlah 100%; gabungan bobot 80:20 juga dapat menyisakan HPP.'
        );
        document.getElementById('cmpAllocTableProp').innerHTML = buildAlloc(
            c.proposedRows, c.proposedAllocated, c.proposedUnallocated, c.proposedPctAllocated, 'fixedKm',
            'Fixed KM per SO = jarak kantor ke SO × 2. Proporsi Fixed KM dinormalisasi terhadap total Fixed KM seluruh SO. Gabungkan dengan proporsi nilai barang sesuai bobot 20% jarak dan 80% nilai.'
        );
    }

    renderAll();
</script>
@endif

@else
<div style="padding:40px; text-align:center; color:#dc2626; font-weight:600;">
    Anda tidak memiliki izin untuk mengakses halaman laporan perbandingan HPP ini.
</div>
@endif
</x-app-layout>
