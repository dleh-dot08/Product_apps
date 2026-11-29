
    <style>
        :root {
            --orange-50: #fff7ed;
            --orange-100: #ffedd5;
            --orange-200: #fed7aa;
            --orange-400: #fb923c;
            --orange-500: #f97316;
            --orange-600: #ea580c;
            --orange-700: #c2410c;
            --orange-800: #9a3412;
            --slate-50: #f8fafc;
            --slate-100: #f1f5f9;
            --slate-200: #e2e8f0;
            --slate-500: #64748b;
            --slate-700: #334155;
            --slate-800: #1e293b;
            --slate-900: #0f172a;
            --app-border: #e8edf3;
            --app-card: #ffffff;
            --app-muted: #64748b;
            --app-text: #172033;
        }

        html[data-bs-theme="dark"] {
            --app-border: #2b2f32;
            --app-card: #0d0f12;
            --app-muted: #94a3b8;
            --app-text: #f8fafc;
        }

        .pickup-page {
            min-height: 100vh;
            background: transparent;
        }

        html[data-bs-theme="dark"] .pickup-page {
            background: transparent;
        }

        .page-shell {
            max-width: 1600px;
            margin: 0 auto;
        }

        .bg-orange-gradient {
            background: linear-gradient(135deg, var(--orange-500) 0%, var(--orange-700) 100%);
        }

        .text-orange { color: var(--orange-600) !important; }
        .bg-orange { background-color: var(--orange-600) !important; }

        .btn-orange {
            background: linear-gradient(135deg, var(--orange-500), var(--orange-600));
            color: #fff;
            border: 0;
            box-shadow: 0 8px 20px rgba(234, 88, 12, .18);
            transition: .2s ease;
        }

        .btn-orange:hover,
        .btn-orange:focus {
            background: linear-gradient(135deg, var(--orange-600), var(--orange-700));
            color: #fff;
            transform: translateY(-1px);
            box-shadow: 0 10px 24px rgba(234, 88, 12, .26);
        }

        .btn-outline-orange {
            color: var(--orange-600);
            border-color: var(--orange-300, #fdba74);
            background: transparent;
        }

        .btn-outline-orange:hover {
            background: var(--orange-600);
            border-color: var(--orange-600);
            color: #fff;
        }

        .hero-panel {
            position: relative;
            overflow: hidden;
            border: 1px solid rgba(249, 115, 22, .12);
            border-radius: 24px;
            padding: 24px 26px;
            background: linear-gradient(135deg, rgba(255,255,255,.96), rgba(255,247,237,.94));
            box-shadow: 0 18px 50px rgba(15, 23, 42, .06);
        }

        .hero-panel::after {
            content: '';
            position: absolute;
            width: 170px;
            height: 170px;
            right: -55px;
            top: -70px;
            border-radius: 50%;
            background: rgba(249, 115, 22, .08);
        }

        html[data-bs-theme="dark"] .hero-panel {
            background: var(--app-card);
            border-color: rgba(251, 146, 60, .18);
            box-shadow: 0 18px 50px rgba(0,0,0,.20);
        }

        .hero-kicker {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            padding: 6px 10px;
            border-radius: 999px;
            background: rgba(249, 115, 22, .10);
            color: var(--orange-700);
            font-size: 11px;
            font-weight: 800;
            letter-spacing: .7px;
            text-transform: uppercase;
            margin-bottom: 10px;
        }

        html[data-bs-theme="dark"] .hero-kicker { color: #fdba74; }

        .hero-title {
            color: var(--app-text);
            font-weight: 800;
            font-size: clamp(22px, 2vw, 30px);
            line-height: 1.15;
            margin-bottom: 7px;
        }

        .hero-subtitle { color: var(--app-muted); margin: 0; font-size: 13px; }

        .card-premium {
            background: var(--app-card);
            border: 1px solid var(--app-border);
            border-radius: 18px;
            box-shadow: 0 10px 30px rgba(15, 23, 42, .055);
            transition: transform .2s ease, box-shadow .2s ease, border-color .2s ease;
        }

        .card-premium:hover {
            border-color: rgba(249, 115, 22, .18);
            box-shadow: 0 16px 36px rgba(15, 23, 42, .08);
        }

        html[data-bs-theme="dark"] .card-premium {
            background: radial-gradient(circle at 96% 10%, rgba(249, 115, 22, .14) 0 74px, transparent 75px), #0d0f12;
            box-shadow: 0 12px 34px rgba(0,0,0,.18);
        }

        .stat-card { position: relative; overflow: hidden; }
        .stat-card::after {
            content: '';
            position: absolute;
            inset: auto -30px -42px auto;
            width: 110px;
            height: 110px;
            border-radius: 50%;
            background: rgba(249, 115, 22, .055);
        }

        .stat-card .card-body { padding: 20px !important; }

        .stat-icon-wrapper {
            width: 46px;
            height: 46px;
            flex: 0 0 46px;
            border-radius: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.1rem;
            box-shadow: inset 0 0 0 1px rgba(255,255,255,.12);
        }

        .stat-label {
            color: var(--app-muted);
            font-size: 10px;
            font-weight: 800;
            letter-spacing: .8px;
            text-transform: uppercase;
            margin-bottom: 4px;
        }

        .stat-value {
            color: var(--app-text);
            font-size: 25px;
            line-height: 1;
            font-weight: 800;
        }

        .stat-icon-bg {
            position: absolute;
            right: 12px;
            bottom: -10px;
            font-size: 4.5rem;
            opacity: .035;
            transform: rotate(-10deg);
        }

        .table-panel .card-header {
            border-bottom: 1px solid var(--app-border) !important;
            padding: 18px 20px !important;
        }

        .table-panel-title {
            color: var(--app-text);
            font-weight: 800;
            font-size: 16px;
            margin: 0;
        }

        .filter-panel {
            background: color-mix(in srgb, var(--app-card) 94%, var(--orange-50));
            border-bottom: 1px solid var(--app-border);
            padding: 14px 18px 16px;
        }

        html[data-bs-theme="dark"] .filter-panel { background: rgba(0,0,0,.15); }

        .filter-control,
        .filter-search {
            min-height: 38px;
            border: 1px solid var(--app-border) !important;
            border-radius: 11px !important;
            background: var(--app-card) !important;
            color: var(--app-text) !important;
            box-shadow: none !important;
            font-size: 12px;
        }

        .filter-search .input-group-text,
        .filter-search .form-control {
            background: transparent !important;
            color: var(--app-text) !important;
        }

        .filter-control:focus,
        .filter-search:focus-within {
            border-color: rgba(249, 115, 22, .55) !important;
            box-shadow: 0 0 0 3px rgba(249, 115, 22, .08) !important;
        }

        .task-table { color: var(--app-text); }
        .task-table thead th {
            background: var(--slate-50);
            color: var(--slate-500);
            border-bottom: 1px solid var(--app-border);
            padding-top: 13px;
            padding-bottom: 13px;
            font-size: 10px;
            font-weight: 800;
            letter-spacing: .7px;
            white-space: nowrap;
        }

        html[data-bs-theme="dark"] .task-table thead th {
            background: rgba(0,0,0,.15);
            color: #94a3b8;
        }

        .task-table tbody td {
            border-bottom: 1px solid var(--app-border);
            padding-top: 15px;
            padding-bottom: 15px;
            vertical-align: middle;
            font-size: 12px;
        }

        .task-table tbody tr:last-child td { border-bottom: 0; }
        .task-table tbody tr:hover { background: rgba(249, 115, 22, .025); }

        .task-kind {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 5px 8px;
            border-radius: 7px;
            font-size: 9px;
            font-weight: 900;
            letter-spacing: .6px;
            text-transform: uppercase;
            margin-bottom: 6px;
        }

        .task-kind.pickup { background: rgba(139, 92, 246, .11); color: #7c3aed; }
        .task-kind.delivery { background: rgba(249, 115, 22, .12); color: var(--orange-700); }
        html[data-bs-theme="dark"] .task-kind.pickup { color: #c4b5fd; }
        html[data-bs-theme="dark"] .task-kind.delivery { color: #fdba74; }

        .primary-line { color: var(--app-text); font-size: 12px; font-weight: 800; }
        .secondary-line { color: var(--app-muted); font-size: 11px; line-height: 1.45; }

        .qty-pill {
            display: inline-flex;
            align-items: center;
            border: 1px solid var(--app-border);
            background: var(--slate-50);
            color: var(--slate-700);
            border-radius: 999px;
            padding: 4px 8px;
            font-size: 10px;
            font-weight: 700;
            margin-top: 5px;
        }

        html[data-bs-theme="dark"] .qty-pill { background: #202b3d; color: #cbd5e1; }

        .status-badge {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 6px 9px;
            border-radius: 999px;
            font-size: 9px;
            font-weight: 900;
            letter-spacing: .45px;
            text-transform: uppercase;
            white-space: nowrap;
            box-shadow: none !important;
        }

        .action-btn {
            width: 34px;
            height: 34px;
            border-radius: 10px !important;
            padding: 0 !important;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border: 1px solid var(--app-border) !important;
            background: var(--app-card) !important;
            box-shadow: none !important;
            transition: .2s ease;
        }

        .action-btn:hover { transform: translateY(-1px); border-color: rgba(249,115,22,.30) !important; }

        .modal-premium .modal-content {
            border: 1px solid rgba(249, 115, 22, .14) !important;
            border-radius: 20px !important;
            background: var(--app-card);
            color: var(--app-text);
            overflow: hidden;
            box-shadow: 0 24px 70px rgba(15,23,42,.18) !important;
        }

        .modal-premium .modal-header { padding: 17px 20px; }
        .modal-premium .modal-body { padding: 20px !important; background: var(--app-card) !important; }
        .modal-premium .modal-footer { padding: 15px 20px !important; background: var(--app-card) !important; border-top: 1px solid var(--app-border) !important; }

        .modal-premium .form-label {
            color: var(--app-muted) !important;
            font-size: 10px !important;
            font-weight: 800 !important;
            letter-spacing: .6px;
        }

        .modal-premium .form-select {
            min-height: 44px;
            border-radius: 11px;
            border: 1px solid var(--app-border) !important;
            background-color: var(--app-card) !important;
            color: var(--app-text) !important;
            font-size: 13px;
            box-shadow: none !important;
        }

        .modal-premium .form-select:focus {
            border-color: rgba(249,115,22,.55) !important;
            box-shadow: 0 0 0 3px rgba(249,115,22,.08) !important;
        }

        .empty-state { padding: 54px 20px !important; }
        .empty-icon {
            width: 58px;
            height: 58px;
            border-radius: 18px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 12px;
            background: rgba(249,115,22,.10);
            color: var(--orange-600);
            font-size: 22px;
        }

        @media (max-width: 767.98px) {
            .hero-panel { padding: 20px; border-radius: 18px; }
            .hero-panel .hero-actions { margin-top: 16px; width: 100%; }
            .hero-panel .hero-actions .btn { width: 100%; }
            .filter-panel { padding: 14px; }
            .stat-card .card-body { padding: 16px !important; }
            .task-table { min-width: 980px; }
        }


        /* =========================================================
        REVISION V2 - mengikuti visual dashboard yang disetujui
        ========================================================= */
        .pickup-page { padding-top: 12px !important; padding-bottom: 16px !important; }
        .page-shell { max-width: 1680px; padding-left: 0; padding-right: 0; }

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
        .hero-panel::after { display:none; }
        .hero-copy { max-width: 700px; position:relative; z-index:3; }
        .hero-kicker { margin-bottom: 13px; padding: 7px 12px; }
        .hero-title { font-size: clamp(27px, 2.3vw, 36px); margin-bottom: 8px; }
        .hero-subtitle { font-size: 13px; }
        .hero-actions { position:relative; z-index:4; }
        .hero-actions .btn { min-height:44px; padding-left:24px !important; padding-right:24px !important; }

        .hero-visual {
            position:absolute;
            right: 380px;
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

        .stats-row { --bs-gutter-x: 22px; }
        .stat-card { min-height: 132px; }
        .stat-card .card-body { padding: 19px 21px !important; display:flex; align-items:center; }
        .stat-content { width:100%; display:flex; align-items:center; gap:15px; position:relative; z-index:2; }
        .stat-text { min-width:0; }
        .stat-icon-wrapper { width:52px; height:52px; flex:0 0 52px; border-radius:14px; }
        .stat-value { font-size:27px; margin-top:1px; }
        .stat-caption { margin-top:10px; font-size:11px; color:var(--app-muted); white-space:nowrap; }
        .stat-spark { margin-left:auto; width:70px; height:30px; opacity:.9; }
        .stat-spark svg { width:100%; height:100%; overflow:visible; }
        .stat-spark path { fill:none; stroke:currentColor; stroke-width:2.2; stroke-linecap:round; stroke-linejoin:round; stroke-dasharray: 200; stroke-dashoffset: 200; animation: drawSpark 1.5s ease-out forwards; }
        @keyframes drawSpark { to { stroke-dashoffset: 0; } }
        .stat-spark.orange{color:#f97316}.stat-spark.amber{color:#f59e0b}.stat-spark.blue{color:#3b82f6}.stat-spark.green{color:#22c55e}
        .stat-icon-bg { display:none; }

        .table-panel { border-radius:20px; overflow:hidden; }
        .table-panel .card-header { min-height:70px; padding:16px 20px !important; position:relative; overflow:hidden; }
        .table-panel-title { font-size:17px; }
        .table-header-art { position:absolute; right:26px; bottom:-8px; font-size:76px; color:var(--orange-500); opacity:.055; transform:rotate(-4deg); }
        .filter-panel { padding:18px 22px; }
        .filter-panel form { margin-bottom:0 !important; }
        .filter-control, .filter-search { min-height:46px; border-radius:12px !important; font-size:12px; }
        .filter-search .form-control { min-height:44px; }
        .filter-actions .btn { min-height:46px; border-radius:11px !important; font-size:12px; display: flex; align-items: center; justify-content: center; gap: 6px; }

        .task-table thead th { padding-top:12px; padding-bottom:12px; font-size:10px; }
        .task-table tbody td { padding-top:12px; padding-bottom:12px; }
        .task-kind { padding:5px 9px; border-radius:7px; }
        .primary-line { font-size:12px; }
        .secondary-line { font-size:11px; }
        .action-btn { width:36px; height:36px; border-radius:10px !important; }

        .table-footer {
            min-height:76px; border-top:1px solid var(--app-border); padding:14px 22px;
            display:flex; align-items:center; justify-content:space-between; gap:16px;
            color:var(--app-muted); font-size:11px;
        }
        .table-pagination { display:flex; align-items:center; gap:7px; }
        .page-chip {
            min-width:38px; height:38px; border:1px solid var(--app-border); border-radius:10px;
            display:inline-flex; align-items:center; justify-content:center; color:var(--app-muted);
            background:var(--app-card); text-decoration:none; font-weight:700;
        }
        .page-chip.active { background:linear-gradient(135deg,var(--orange-500),var(--orange-600)); color:white; border-color:transparent; box-shadow:0 7px 16px rgba(234,88,12,.18); }
        .page-chip.disabled { opacity:.45; pointer-events:none; }

        @media (max-width: 1199.98px) { .hero-visual { right:190px; opacity:.65; } .stat-spark { display:none; } }
        @media (max-width: 991.98px) { .hero-visual { display:none; } .hero-panel { min-height:auto; } .stat-caption { white-space:normal; } }
        @media (max-width: 767.98px) { .page-shell{padding-left:0;padding-right:0}.hero-panel{padding:20px; border-radius:0; top: 0;}.table-footer{align-items:flex-start;flex-direction:column}.stats-row{--bs-gutter-x:12px}.stat-card{min-height:110px} }

    </style>

    <div class="pickup-page py-4">
        <div class="container-fluid page-shell">
            <!-- Header -->
            <div class="hero">
                <div>
                    <div class="eyebrow">FLEET OPERATIONS / DRIVER DISPATCH</div>
                    <h1>Tugas Driver &amp; Pickup</h1>
                    <p>Kelola pickup, delivery, penugasan dan monitoring driver.</p>
                </div>
                <div class="hero-actions">
                    @if(auth()->user()->hasPermission('Create Tugas'))
                    <button type="button" class="btn btn-primary btn-sm px-3 py-2 fw-semibold" onclick="window.openTaskModal('create')" style="background:#2977f5; border-color:#2977f5;">
                        <i class="fa-solid fa-plus me-1"></i> Buat Tugas
                    </button>
                    @endif

                    @if(auth()->user()->hasPermission('Create Penugasan'))
                    <button type="button" class="btn btn-sm px-3 py-2 fw-semibold" onclick="window.openAssignmentModal('create')" style="background:#24496f; color:#fff; border-color:#527ba8;">
                        <i class="fa-solid fa-clipboard-check me-1"></i> Tambah Penugasan
                    </button>
                    @endif
                </div>
            </div>

            <!-- Alert Success -->
            @if(session('success'))
                <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm rounded-4 mb-4" role="alert">
                    <div class="d-flex align-items-center">
                        <i class="fa-solid fa-circle-check fs-4 me-2"></i>
                        <strong>Berhasil!</strong> {{ session('success') }}
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif
            @if($errors->any())
                <div class="alert alert-danger border-0 shadow-sm rounded-4 mb-4" role="alert">
                    <div class="d-flex align-items-center mb-2">
                        <i class="fa-solid fa-triangle-exclamation fs-4 me-2"></i>
                        <strong>Terdapat kesalahan input:</strong>
                    </div>
                    <ul class="mb-0">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <!-- Statistik Tugas -->
            <section class="kpis">
                <article class="kpi" style="--accent: var(--blue);">
                    <div class="kpi-head">
                        <span class="tile-icon"><i class="fa-solid fa-list-check"></i></span>
                        <span class="kpi-label">Total tugas</span>
                    </div>
                    <div class="value">{{ $totalTasks }}</div>
                    <small>Semua tugas tercatat</small>
                </article>
                <article class="kpi" style="--accent: var(--orange);">
                    <div class="kpi-head">
                        <span class="tile-icon" style="background: color-mix(in srgb, var(--orange) 12%, var(--panel));"><i class="fa-solid fa-clock"></i></span>
                        <span class="kpi-label">Baru (Assigned)</span>
                    </div>
                    <div class="value">{{ $assignedTasks }}</div>
                    <small>Menunggu proses</small>
                </article>
                <article class="kpi" style="--accent: var(--blue);">
                    <div class="kpi-head">
                        <span class="tile-icon"><i class="fa-solid fa-truck-fast"></i></span>
                        <span class="kpi-label">Sedang jalan</span>
                    </div>
                    <div class="value">{{ $onRouteTasks }}</div>
                    <small>Dalam perjalanan</small>
                </article>
                <article class="kpi" style="--accent: var(--green);">
                    <div class="kpi-head">
                        <span class="tile-icon" style="background: color-mix(in srgb, var(--green) 12%, var(--panel));"><i class="fa-solid fa-check-double"></i></span>
                        <span class="kpi-label">Selesai</span>
                    </div>
                    <div class="value">{{ $completedTasks }}</div>
                    <small>Tugas selesai</small>
                </article>
            </section>

            @php
                $exportRoute = match($activeTab ?? 'list-tugas') {
                    'list-penugasan' => route('pickup-tasks.list-penugasan.export'),
                    'monitoring' => route('pickup-tasks.monitoring.export'),
                    default => route('pickup-tasks.export'),
                };
                $currentRoute = match($activeTab ?? 'list-tugas') {
                    'list-penugasan' => route('pickup-tasks.list-penugasan'),
                    'monitoring' => route('pickup-tasks.monitoring'),
                    default => route('pickup-tasks.index'),
                };
            @endphp

            <!-- Global Period, Driver & Export Bar -->
            <form id="globalFilterForm" action="{{ $currentRoute }}" method="GET" class="panel d-flex flex-wrap align-items-center justify-content-between gap-2 p-2 px-3 mb-3 position-relative" style="border-radius: 12px; z-index: 20;">
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <!-- Custom Period Picker -->
                    <div class="position-relative" id="periodPickerWrap">
                        <input type="hidden" name="date" id="periodDateInput" value="{{ request('date') }}">
                        <input type="hidden" name="date_from" id="periodFromInput" value="{{ request('date_from', request('date')) }}">
                        <input type="hidden" name="date_to" id="periodToInput" value="{{ request('date_to', request('date')) }}">
                        <button type="button" id="periodTriggerBtn" class="btn btn-sm d-inline-flex align-items-center gap-2 fw-semibold" style="height: 36px; border-radius: 8px; background: var(--panel); color: var(--ink); border: 1.5px solid #145bd4;">
                            <i class="fa-regular fa-calendar" style="color: #145bd4;"></i>
                            <span id="periodTriggerLabel">
                                @if(request('date_from') && request('date_to') && request('date_from') !== request('date_to'))
                                    {{ \Carbon\Carbon::parse(request('date_from'))->format('d M Y') }} – {{ \Carbon\Carbon::parse(request('date_to'))->format('d M Y') }}
                                @elseif(request('date_from') || request('date'))
                                    {{ \Carbon\Carbon::parse(request('date_from') ?: request('date'))->format('d M Y') }}
                                @else
                                    Semua periode
                                @endif
                            </span>
                            <i class="fa-solid fa-chevron-down" style="font-size: 10px; color: var(--muted);"></i>
                        </button>

                        <div id="periodDropdown" class="shadow-lg" style="display: none; position: absolute; top: calc(100% + 6px); left: 0; width: 490px; max-width: 92vw; background: var(--panel); border: 1px solid var(--line); border-radius: 12px; z-index: 1050; overflow: hidden;">
                            <div class="d-flex flex-column flex-sm-row">
                                <!-- Quick Presets -->
                                <div class="p-2 border-end" style="min-width: 165px; background: var(--soft); border-color: var(--line) !important;">
                                    <div class="px-2 py-1 fw-bold text-uppercase" style="font-size: 10px; color: var(--muted); letter-spacing: .5px;">PILIHAN CEPAT</div>
                                    <div class="d-grid gap-1 mt-1" id="periodPresets">
                                        @foreach([
                                            ['all', 'Semua Periode'],
                                            ['today', 'Hari Ini'],
                                            ['yesterday', 'Kemarin'],
                                            ['thisweek', 'Minggu Ini'],
                                            ['last7', '7 Hari Terakhir'],
                                            ['thismonth', 'Bulan Ini'],
                                            ['last3m', '3 Bulan Terakhir'],
                                            ['thisyear', 'Tahun Ini'],
                                        ] as [$key, $label])
                                            <button type="button" class="btn btn-sm text-start border-0 px-2 py-1 period-preset-btn {{ ($key === 'all' && !request('date') && !request('date_from')) ? 'active' : '' }}" data-preset="{{ $key }}" style="font-size: 12px; border-radius: 6px;">
                                                {{ $label }}
                                            </button>
                                        @endforeach
                                    </div>
                                </div>

                                <!-- Calendar -->
                                <div class="p-3 flex-grow-1">
                                    <div class="d-flex align-items-center justify-content-between mb-2">
                                        <strong id="calMonthLabel" style="font-size: 13px; color: var(--ink); text-transform: uppercase;"></strong>
                                        <div class="d-flex gap-1">
                                            <button type="button" id="calPrevBtn" class="btn btn-sm border rounded-circle p-0" style="width: 26px; height: 26px; border-color: var(--line) !important; color: var(--ink);"><i class="fa-solid fa-chevron-left" style="font-size: 10px;"></i></button>
                                            <button type="button" id="calNextBtn" class="btn btn-sm border rounded-circle p-0" style="width: 26px; height: 26px; border-color: var(--line) !important; color: var(--ink);"><i class="fa-solid fa-chevron-right" style="font-size: 10px;"></i></button>
                                        </div>
                                    </div>
                                    <div id="calGrid" style="display: grid; grid-template-columns: repeat(7, 1fr); gap: 2px; text-align: center; font-size: 12px;"></div>
                                </div>
                            </div>

                            <!-- Footer -->
                            <div class="d-flex align-items-center justify-content-between px-3 py-2 border-top" style="border-color: var(--line) !important; background: var(--panel);">
                                <div style="font-size: 11px; color: var(--muted);">
                                    Pilihan: <strong id="periodFooterLabel" style="color: #145bd4;">{{ request('date') ? \Carbon\Carbon::parse(request('date'))->format('d M Y') : 'Semua Periode' }}</strong>
                                </div>
                                <div class="d-flex gap-2">
                                    <button type="button" id="periodResetBtn" class="btn btn-sm border fw-semibold" style="font-size: 11px; border-radius: 6px; border-color: var(--line) !important; color: var(--ink);">Reset Semua</button>
                                    <button type="button" id="periodApplyBtn" class="btn btn-sm btn-primary fw-semibold" style="font-size: 11px; border-radius: 6px; background: #145bd4; border-color: #145bd4;">Terapkan</button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <style>
                        .period-preset-btn { color: var(--ink); background: transparent; }
                        .period-preset-btn:hover { background: var(--bs); color: var(--blue); }
                        .period-preset-btn.active { background: #145bd4 !important; color: #fff !important; font-weight: 600; }
                        .cal-day-btn { border: 0; background: transparent; color: var(--ink); border-radius: 6px; padding: 5px 0; font-size: 12px; cursor: pointer; position: relative; }
                        .cal-day-btn:hover { background: var(--soft); }
                        .cal-day-btn.selected { background: #145bd4; color: #fff; font-weight: 700; }
                        .cal-day-btn.in-range { background: var(--bs); color: var(--blue); border-radius: 0; }
                        .cal-day-btn.today::after { content: ''; position: absolute; bottom: 2px; left: 50%; transform: translateX(-50%); width: 4px; height: 4px; border-radius: 50%; background: #145bd4; }
                        .cal-day-btn.selected.today::after { background: #fff; }
                    </style>

                    @if(isset($drivers))
                    <select name="driver_id" class="form-select form-select-sm" onchange="this.form.submit()" style="width: auto; min-width: 165px; height: 36px; border-color: var(--line); background: var(--panel); color: var(--ink); border-radius: 7px;">
                        <option value="">Semua Driver</option>
                        @foreach($drivers as $driver)
                            <option value="{{ $driver->id }}" {{ request('driver_id') == $driver->id ? 'selected' : '' }}>{{ $driver->full_name }}</option>
                        @endforeach
                    </select>
                    @endif
                </div>

                <div class="d-flex align-items-center gap-2">
                    <button type="submit" formaction="{{ $exportRoute }}" class="btn btn-sm border fw-semibold d-inline-flex align-items-center gap-1" style="height: 36px; border-radius: 8px; background: var(--panel); color: var(--ink); border-color: var(--line) !important;">
                        <i class="fa-solid fa-download" style="font-size: 12px;"></i> Ekspor
                    </button>
                    <a href="{{ $currentRoute }}" class="btn btn-sm fw-semibold d-inline-flex align-items-center gap-1" style="height: 36px; border-radius: 8px; background: var(--bs); color: var(--blue); border: 1px solid var(--line);">
                        <i class="fa-solid fa-rotate-right" style="font-size: 12px;"></i> Refresh
                    </a>
                </div>
            </form>

            <div class="module-tabs">
                <a href="{{ route('pickup-tasks.index') }}" class="{{ (isset($activeTab) && $activeTab == 'list-tugas') ? 'active' : '' }}">
                    List Tugas <span class="count">{{ $totalTasks }}</span>
                </a>
                <a href="{{ route('pickup-tasks.list-penugasan') }}" class="{{ (isset($activeTab) && $activeTab == 'list-penugasan') ? 'active' : '' }}">
                    List Penugasan <span class="count">{{ $assignedTasks }}</span>
                </a>
                <a href="{{ route('pickup-tasks.monitoring') }}" class="{{ (isset($activeTab) && $activeTab == 'monitoring') ? 'active' : '' }}">
                    Monitoring Driver <span class="count">{{ $onRouteTasks }}</span>
                </a>
            </div>
            
            @include('pickup-tasks.list-tugas.partials.create-modal')
            @include('pickup-tasks.penugasan.partials.create-penugasan')

<script>
document.addEventListener('DOMContentLoaded', function () {
    const triggerBtn = document.getElementById('periodTriggerBtn');
    const dropdown = document.getElementById('periodDropdown');
    const dateInput = document.getElementById('periodDateInput');
    const fromInput = document.getElementById('periodFromInput');
    const toInput = document.getElementById('periodToInput');
    const footerLabel = document.getElementById('periodFooterLabel');
    const triggerLabel = document.getElementById('periodTriggerLabel');
    const calGrid = document.getElementById('calGrid');
    const calMonthLabel = document.getElementById('calMonthLabel');
    const form = document.getElementById('globalFilterForm');
    if (!triggerBtn || !dropdown) return;

    const months = ['JANUARI','FEBRUARI','MARET','APRIL','MEI','JUNI','JULI','AGUSTUS','SEPTEMBER','OKTOBER','NOVEMBER','DESEMBER'];
    const days = ['S','M','T','W','T','F','S'];
    const today = new Date();
    const fmt = d => `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;

    let pendingFrom = fromInput.value || '';
    let pendingTo = toInput.value || pendingFrom;
    let pendingLabel = pendingFrom ? (pendingTo && pendingTo !== pendingFrom ? `${pendingFrom} – ${pendingTo}` : pendingFrom) : 'Semua Periode';
    let viewDate = pendingFrom ? new Date(pendingFrom + 'T00:00:00') : new Date(today.getFullYear(), today.getMonth(), 1);

    function renderCal() {
        const y = viewDate.getFullYear(), m = viewDate.getMonth();
        calMonthLabel.textContent = `${months[m]} ${y}`;
        const firstDay = new Date(y, m, 1).getDay();
        const totalDays = new Date(y, m + 1, 0).getDate();
        let html = days.map(d => `<div style="font-size:11px;font-weight:700;color:var(--muted);padding:4px 0;">${d}</div>`).join('');
        for (let i = 0; i < firstDay; i++) html += '<div></div>';
        for (let d = 1; d <= totalDays; d++) {
            const ds = `${y}-${String(m + 1).padStart(2, '0')}-${String(d).padStart(2, '0')}`;
            const isToday = ds === fmt(today);
            const isSel = ds === pendingFrom || ds === pendingTo;
            const inRange = pendingFrom && pendingTo && ds > pendingFrom && ds < pendingTo;
            html += `<button type="button" class="cal-day-btn ${isToday ? 'today' : ''} ${inRange ? 'in-range' : ''} ${isSel ? 'selected' : ''}" data-date="${ds}">${d}</button>`;
        }
        calGrid.innerHTML = html;
    }

    triggerBtn.addEventListener('click', e => {
        e.stopPropagation();
        const open = dropdown.style.display === 'block';
        dropdown.style.display = open ? 'none' : 'block';
        if (!open) renderCal();
    });

    dropdown.addEventListener('click', e => {
        e.stopPropagation();
    });

    document.addEventListener('click', e => {
        if (!document.getElementById('periodPickerWrap').contains(e.target)) {
            dropdown.style.display = 'none';
        }
    });

    document.getElementById('calPrevBtn').addEventListener('click', () => { viewDate.setMonth(viewDate.getMonth() - 1); renderCal(); });
    document.getElementById('calNextBtn').addEventListener('click', () => { viewDate.setMonth(viewDate.getMonth() + 1); renderCal(); });

    calGrid.addEventListener('click', e => {
        const btn = e.target.closest('[data-date]');
        if (!btn) return;
        const clicked = btn.dataset.date;
        if (!pendingFrom || pendingFrom !== pendingTo) {
            // Klik pertama (atau reset dari rentang): pilih 1 tanggal
            pendingFrom = clicked;
            pendingTo = clicked;
            pendingLabel = clicked;
        } else if (clicked === pendingFrom) {
            // Klik tanggal yang sama: tetap 1 tanggal
            pendingTo = clicked;
            pendingLabel = clicked;
        } else {
            // Klik kedua di tanggal berbeda: jadikan rentang From - To
            if (clicked < pendingFrom) {
                pendingTo = pendingFrom;
                pendingFrom = clicked;
            } else {
                pendingTo = clicked;
            }
            pendingLabel = `${pendingFrom} – ${pendingTo}`;
        }
        footerLabel.textContent = pendingLabel;
        document.querySelectorAll('.period-preset-btn').forEach(b => b.classList.remove('active'));
        renderCal();
    });

    document.getElementById('periodPresets').addEventListener('click', e => {
        const btn = e.target.closest('.period-preset-btn');
        if (!btn) return;
        document.querySelectorAll('.period-preset-btn').forEach(b => b.classList.remove('active'));
        btn.classList.add('active');
        const p = btn.dataset.preset;
        const end = new Date(today);
        const start = new Date(today);

        if (p === 'all') {
            pendingFrom = '';
            pendingTo = '';
            pendingLabel = 'Semua Periode';
        } else if (p === 'today') {
            pendingFrom = fmt(start);
            pendingTo = fmt(end);
            pendingLabel = 'Hari Ini';
        } else if (p === 'yesterday') {
            start.setDate(start.getDate() - 1);
            pendingFrom = fmt(start);
            pendingTo = fmt(start);
            pendingLabel = 'Kemarin';
        } else if (p === 'thisweek') {
            const day = start.getDay();
            start.setDate(start.getDate() - (day === 0 ? 6 : day - 1));
            pendingFrom = fmt(start);
            pendingTo = fmt(end);
            pendingLabel = 'Minggu Ini';
        } else if (p === 'last7') {
            start.setDate(start.getDate() - 6);
            pendingFrom = fmt(start);
            pendingTo = fmt(end);
            pendingLabel = '7 Hari Terakhir';
        } else if (p === 'thismonth') {
            start.setDate(1);
            pendingFrom = fmt(start);
            pendingTo = fmt(end);
            pendingLabel = 'Bulan Ini';
        } else if (p === 'last3m') {
            start.setMonth(start.getMonth() - 3);
            pendingFrom = fmt(start);
            pendingTo = fmt(end);
            pendingLabel = '3 Bulan Terakhir';
        } else if (p === 'thisyear') {
            start.setMonth(0, 1);
            pendingFrom = fmt(start);
            pendingTo = fmt(end);
            pendingLabel = 'Tahun Ini';
        }
        footerLabel.textContent = pendingLabel;
        renderCal();
    });

    document.getElementById('periodResetBtn').addEventListener('click', () => {
        dateInput.value = '';
        fromInput.value = '';
        toInput.value = '';
        triggerLabel.textContent = 'Semua periode';
        form.submit();
    });

    document.getElementById('periodApplyBtn').addEventListener('click', () => {
        fromInput.value = pendingFrom;
        toInput.value = pendingTo || pendingFrom;
        dateInput.value = pendingFrom;
        triggerLabel.textContent = pendingLabel;
        form.submit();
    });
});
</script>
