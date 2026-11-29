<x-app-layout>
    <!-- Tambahkan CSS Leaflet -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin=""/>
    
    <style>
        .map-container {
            border-radius: 14px;
            overflow: hidden;
            box-shadow: 0 4px 20px -2px rgba(0, 0, 0, 0.1);
            height: 70vh;
            border: 1px solid rgba(255,255,255,0.1);
        }
        
        /* Animasi fade in & slide up untuk Leaflet Popup */
        /* .leaflet-popup {
            animation: slideUpFadeIn 0.4s ease-out forwards;
        }
        @keyframes slideUpFadeIn {
            0% { opacity: 0; transform: translateY(20px); }
            100% { opacity: 1; transform: translateY(0); }
        } */
        
        /* Modifikasi Popup Leaflet agar lebih cantik */
        .leaflet-popup-content-wrapper {
            border-radius: 12px;
            box-shadow: 0 10px 25px rgba(0,0,0,0.15);
            padding: 0;
            overflow: hidden;
        }
        .leaflet-popup-content {
            margin: 0;
            line-height: 1.5;
        }

        /* Hero Panel CSS disamakan dengan Tugas Driver */
        .hero-panel {
            min-height: 140px;
            padding: 18px 22px;
            display: flex;
            align-items: center;
            border-radius: 24px;
            background:
                radial-gradient(circle at 96% 10%, rgba(249,115,22,.13) 0 74px, transparent 75px),
                linear-gradient(115deg, #ffffff 0%, #fffdfa 60%, #fff1e6 100%);
            position: relative;
            z-index: 10;
        }
        html[data-bs-theme="dark"] .hero-panel {
            background: radial-gradient(circle at 96% 10%, rgba(249, 115, 22, .14) 0 74px, transparent 75px), #0d0f12;
        }
        .hero-kicker { 
            display: inline-flex;
            align-items: center;
            gap: 7px;
            padding: 7px 12px;
            border-radius: 999px;
            background: rgba(249, 115, 22, .10);
            color: #c2410c; /* orange-700 */
            font-size: 11px;
            font-weight: 800;
            letter-spacing: .7px;
            text-transform: uppercase;
            margin-bottom: 13px;
        }
        html[data-bs-theme="dark"] .hero-kicker { color: #fdba74; }
        .hero-title { font-size: clamp(27px, 2.3vw, 36px); margin-bottom: 8px; font-weight: 800; color: #172033; }
        html[data-bs-theme="dark"] .hero-title { color: #f8fafc; }
        .hero-subtitle { font-size: 13px; color: #64748b; margin:0; }
        html[data-bs-theme="dark"] .hero-subtitle { color: #94a3b8; }
        .hero-copy { max-width: 700px; position:relative; z-index:3; }
        
        .hero-visual {
            position:absolute;
            right: 180px;
            bottom: 0;
            width: 290px;
            height: 132px;
            pointer-events:none;
            opacity:.92;
            z-index:1;
        }
        .hero-city { position:absolute; right:0; bottom:0; width:210px; height:95px; opacity:.18; }
        .hero-city span { position:absolute; bottom:0; background:#94a3b8; border-radius:3px 3px 0 0; }
        .hero-city span:nth-child(1){left:4px;width:26px;height:48px}.hero-city span:nth-child(2){left:38px;width:35px;height:72px}
        .hero-city span:nth-child(3){left:82px;width:24px;height:58px}.hero-city span:nth-child(4){left:114px;width:42px;height:88px}
        .hero-city span:nth-child(5){left:164px;width:32px;height:64px}
        .hero-truck {
            position:absolute; left:2px; bottom:12px; width:154px; height:72px;
            color:rgba(249,115,22,.88); font-size:74px; display:flex; align-items:center;
            filter:drop-shadow(0 8px 12px rgba(234,88,12,.10));
        }
        .hero-boxes { position:absolute; right:4px; bottom:6px; display:flex; align-items:flex-end; gap:4px; opacity:.42; }
        .hero-boxes span { width:35px; height:26px; background:#fdba74; border:1px solid #fb923c; border-radius:3px; }
        .hero-boxes span:nth-child(2){height:38px}.hero-boxes span:nth-child(3){height:22px}
        
        @media (max-width: 991.98px) { .hero-visual { display:none; } .hero-panel { min-height:auto; } }
        @media (max-width: 767.98px) { .hero-panel{padding:20px; border-radius:18px;} }
    </style>

    <div class="hero">
        <div>
            <div class="eyebrow">FLEET OPERATIONS / LIVE TRACKING</div>
            <h1>Find Driver</h1>
            <p>Pantau lokasi dan kondisi driver aktif dalam satu workspace.</p>
        </div>
        <div class="hero-actions">
            <button type="button" class="btn btn-primary btn-sm px-3 py-2 fw-semibold" onclick="window.location.reload()" style="background:#2977f5; border-color:#2977f5;">
                <i class="fa-solid fa-rotate-right me-1"></i> Refresh
            </button>
        </div>
    </div>

    @php
        $activeShifts = \App\Models\Shift::with(['driver', 'vehicle', 'pickupTasks', 'deliveryAssignments.salesOrder'])
            ->whereNull('check_out_at')
            ->latest('check_in_at')
            ->get();
    @endphp

    <div class="row g-3">
        <!-- 20% Left: Active Driver List -->
        <div class="col-12 col-lg-3">
            <div class="panel p-3 h-100 d-flex flex-column" style="max-height: 70vh;">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <h2 class="mb-0" style="font-size: 14px; font-weight: 700;">Driver Aktif</h2>
                    <span class="tag blue">{{ $activeShifts->count() }} aktif</span>
                </div>
                <div class="mb-2">
                    <input type="text" id="findDriverSearch" class="form-control form-control-sm" placeholder="Cari driver / plat…" style="height: 34px; border-color: var(--line); background: var(--soft); color: var(--ink); border-radius: 7px;">
                </div>
                <div class="overflow-auto flex-grow-1 d-grid gap-2 align-content-start" id="activeDriverList">
                    @forelse($activeShifts as $shift)
                        @php
                            $dName = $shift->driver->full_name ?? $shift->driver->name ?? 'Driver';
                            $vPlate = $shift->vehicle->plate_number ?? '-';
                            $vName = $shift->vehicle->name ?? 'Kendaraan';
                            $tasks = $shift->pickupTasks->map(fn($t) => [
                                'ref' => $t->reference_number ?? 'PCK',
                                'status' => $t->status,
                            ])->concat($shift->deliveryAssignments->map(fn($t) => [
                                'ref' => $t->salesOrder->so_number ?? 'DLV',
                                'status' => $t->status,
                            ]));
                        @endphp
                        <div class="p-2 rounded-3 border driver-card-item" data-search="{{ strtolower($dName . ' ' . $vPlate . ' ' . $vName) }}" style="background: var(--soft); border-color: var(--line) !important;">
                            <div class="d-flex align-items-center justify-content-between gap-2" data-bs-toggle="collapse" data-bs-target="#fd-tasks-{{ $shift->id }}" style="cursor: pointer;">
                                <div class="d-flex align-items-center gap-2 min-w-0">
                                    <span style="width: 28px; height: 28px; border-radius: 50%; background: #204a7b; color: #fff; display: grid; place-items: center; font-size: 11px; font-weight: 700; flex: none;">
                                        {{ strtoupper(mb_substr($dName, 0, 1)) }}
                                    </span>
                                    <div class="min-w-0">
                                        <div class="fw-bold text-truncate" style="font-size: 12px; color: var(--ink);">{{ $dName }}</div>
                                        <div class="text-truncate" style="font-size: 10.5px; color: var(--blue); font-weight: 600;">
                                            <i class="fa-solid fa-truck me-1"></i>{{ $vPlate }} · {{ $vName }}
                                        </div>
                                    </div>
                                </div>
                                <i class="fa-solid fa-chevron-down" style="font-size: 10px; color: var(--muted);"></i>
                            </div>
                            <div id="fd-tasks-{{ $shift->id }}" class="collapse mt-2 pt-2 border-top" style="border-color: var(--line) !important;">
                                @forelse($tasks as $t)
                                    @php
                                        $st = $t['status'];
                                        $stLabel = in_array($st, ['delivered', 'completed']) ? 'Selesai' : (in_array($st, ['on_route', 'arrived']) ? 'Berjalan' : 'Menunggu');
                                        $stClass = $stLabel === 'Selesai' ? 'good' : ($stLabel === 'Berjalan' ? 'blue' : 'wait');
                                    @endphp
                                    <div class="d-flex align-items-center justify-content-between py-1" style="font-size: 11px;">
                                        <span class="fw-semibold text-truncate" style="color: var(--ink);">{{ $t['ref'] }}</span>
                                        <span class="tag {{ $stClass }}">{{ $stLabel }}</span>
                                    </div>
                                @empty
                                    <div style="font-size: 11px; color: var(--muted);">Belum ada tugas.</div>
                                @endforelse
                            </div>
                        </div>
                    @empty
                        <div class="text-center py-4" style="color: var(--muted); font-size: 12px;">
                            <i class="fa-solid fa-truck mb-2 d-block" style="font-size: 20px; color: var(--blue);"></i>
                            Belum ada driver aktif saat ini.
                        </div>
                    @endforelse
                </div>
            </div>
        </div>

        <!-- 80% Right: Live Track Map -->
        <div class="col-12 col-lg-9">
            <div class="panel p-0 overflow-hidden map-container">
                <div id="driverMap" style="width: 100%; height: 100%;"></div>
            </div>
        </div>
    </div>

    <script>
        document.getElementById('findDriverSearch')?.addEventListener('input', function () {
            const q = this.value.trim().toLowerCase();
            document.querySelectorAll('.driver-card-item').forEach(el => {
                el.style.display = el.dataset.search.includes(q) ? '' : 'none';
            });
        });
    </script>

    <!-- Tambahkan JS Leaflet -->
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
    
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Inisialisasi Peta (Default ke Jakarta)
            var map = L.map('driverMap').setView([-6.200000, 106.816666], 11);

            L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
                maxZoom: 19,
                attribution: '&copy; <a href="http://www.openstreetmap.org/copyright">OpenStreetMap</a>'
            }).addTo(map);

            var markers = {}; // Menyimpan referensi marker per user_id

            // Custom Icon untuk mobil/truk
            var driverIcon = L.icon({
                iconUrl: 'https://cdn-icons-png.flaticon.com/512/3097/3097180.png',
                iconSize: [38, 38], // size of the icon
                iconAnchor: [19, 19], // Pusat icon sebagai penanda
                popupAnchor: [0, -25] // Popup berada di atas icon
            });

            function fetchDriverLocations() {
                fetch('/api/driver/locations', {
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-API-Key': 'cHJvZHVjdF9hcHBzX2FwaV9yb3V0ZXJfMjAyNg=='
                    }
                })
                .then(response => response.json())
                .then(data => {
                    if(data.data) {
                        data.data.forEach(location => {
                            let lat = parseFloat(location.latitude);
                            let lng = parseFloat(location.longitude);
                            
                            let driverName = location.user.full_name || 'Driver Tidak Diketahui';
                            let popupHtml = `
                                <div style="min-width: 220px;">
                                    <div class="bg-primary text-white p-3 border-bottom d-flex align-items-center">
                                        <i class="fa-solid fa-user-circle fa-2x me-2 opacity-75"></i>
                                        <h6 class="mb-0 fw-bold" style="font-size: 1.1rem; color: #fff;">${driverName}</h6>
                                    </div>
                                    <div class="p-3 bg-white text-dark">
                                        <div class="d-flex align-items-start mb-2">
                                            <i class="fa-solid fa-clipboard-list text-secondary mt-1 me-2" style="width: 16px;"></i>
                                            <div>
                                                <span class="d-block text-muted" style="font-size: 0.75rem; text-transform: uppercase; letter-spacing: 0.5px;">Tugas Aktif</span>
                                                <span class="fw-medium">${location.task ? (location.task.reference_number + ' - ' + (location.task.pickup_name || '')) : (location.delivery_task && location.delivery_task.sales_order ? (location.delivery_task.sales_order.so_number + ' - ' + (location.delivery_task.sales_order.customer_name || '')) : 'Tugas Aktif')}</span>
                                            </div>
                                        </div>
                                        <div class="d-flex align-items-start">
                                            <i class="fa-solid fa-location-crosshairs text-secondary mt-1 me-2" style="width: 16px;"></i>
                                            <div>
                                                <span class="d-block text-muted" style="font-size: 0.75rem; text-transform: uppercase; letter-spacing: 0.5px;">Koordinat</span>
                                                <span class="fw-medium" style="font-size: 0.85rem;">${lat.toFixed(5)}, ${lng.toFixed(5)}</span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            `;

                            if (markers[location.user_id]) {
                                // Update posisi marker yang sudah ada
                                markers[location.user_id].setLatLng([lat, lng]);
                                // Update isi popup barangkali tugas berubah
                                markers[location.user_id].getPopup().setContent(popupHtml);
                            } else {
                                // Buat marker baru
                                let marker = L.marker([lat, lng], {icon: driverIcon}).addTo(map)
                                    .bindPopup(popupHtml);
                                markers[location.user_id] = marker;
                            }
                        });
                        
                        // Jika baru pertama load dan ada data, sesuaikan view ke semua marker
                        if(Object.keys(markers).length > 0 && !window.mapCentered) {
                            var group = new L.featureGroup(Object.values(markers));
                            map.fitBounds(group.getBounds().pad(0.1));
                            window.mapCentered = true;
                        }
                    }
                })
                .catch(error => console.error('Error fetching driver locations:', error));
            }

            // Ambil data pertama kali
            fetchDriverLocations();

            // Refresh data setiap 10 detik
            setInterval(fetchDriverLocations, 10000);
        });
    </script>
</x-app-layout>
