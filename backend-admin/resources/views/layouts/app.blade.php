<!DOCTYPE html>
<html lang="id" data-bs-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ config('app.name', 'AQPA Dashboard') }}</title>
    <link rel="icon" type="image/png" href="{{ asset('logo/driver-apps-icon.png') }}">

    <!-- Google Fonts: Inter -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <!-- AdminLTE v4 CSS (Bootstrap 5 included/extended) -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/admin-lte@4.0.0-beta2/dist/css/adminlte.min.css">
    
    <!-- FontAwesome 6 -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <!-- Select2 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <link href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css" rel="stylesheet" />

    @stack('styles')

    <!-- Custom Tweaks for Modern Look (AQPA Prototype Theme) -->
    <style>
        :root, html[data-bs-theme="light"] {
            --bg: #eef2f7;
            --panel: #ffffff;
            --side: #ffffff;
            --soft: #f2f6fa;
            --line: #dce4ee;
            --ink: #15283e;
            --muted: #586e87;
            --blue: #145bd4;
            --bs: #e8f0ff;
            --green: #087e58;
            --orange: #a85d14;
            --purple: #7957c1;
        }

        html[data-bs-theme="dark"] {
            --bg: #0b111b;
            --panel: #151f2d;
            --side: #101b2b;
            --soft: #1c2b3c;
            --line: #29384c;
            --ink: #edf3fc;
            --muted: #9aadc4;
            --blue: #83b6ff;
            --bs: #203752;
            --green: #53d6a7;
            --orange: #f8b45d;
            --purple: #bda7ff;
            color-scheme: dark;
        }

        body {
            font-family: 'Inter', Arial, sans-serif;
            letter-spacing: -0.2px;
            background-color: var(--bg) !important;
            color: var(--ink) !important;
        }

        .app-main {
            background-color: var(--bg) !important;
        }

        /* Brand Styling */
        .brand-logo-box {
            display: grid;
            place-items: center;
            background: #145bd4;
            color: #ffffff;
            width: 38px;
            height: 38px;
            border-radius: 9px;
            font-weight: 900;
            font-size: 24px;
            font-style: italic;
            flex: none;
        }

        body.sidebar-collapse .brand-link {
            justify-content: center !important;
            padding-left: 0 !important;
            padding-right: 0 !important;
        }
        body.sidebar-collapse .brand-text {
            display: none !important;
        }

        /* Topbar Tweaks */
        .app-header {
            height: 64px;
            background: var(--panel) !important;
            border-bottom: 1px solid var(--line) !important;
            box-shadow: none !important;
        }

        /* Utilities */
        .shadow-sm { box-shadow: 0 1px 2px 0 rgba(0, 0, 0, 0.05) !important; }
        .shadow-md { box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06) !important; }

        /* Shared Workspace V2 Components */
        .hero {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 18px;
            background:
                radial-gradient(circle at 92% 18%, rgba(56, 189, 248, 0.12), transparent 42%),
                var(--panel);
            color: var(--ink);
            border: 1px solid var(--line);
            border-radius: 14px;
            padding: 22px 24px;
            position: relative;
            overflow: hidden;
            margin-bottom: 16px;
            box-shadow: 0 3px 12px rgba(15, 23, 42, 0.04);
        }
        .hero > * { z-index: 1; }
        .hero .eyebrow { font-size: 10px; letter-spacing: 1.2px; font-weight: 700; color: var(--muted); text-transform: uppercase; }
        .hero h1 { margin: 6px 0 6px; font-size: 24px; font-weight: 800; line-height: 1.2; letter-spacing: -0.5px; color: var(--blue); }
        .hero p { margin: 0; color: var(--muted); font-size: 12.5px; line-height: 1.6; }
        .hero-actions { display: flex; gap: 8px; flex-wrap: wrap; }
        .hero-actions .btn:not(.btn-primary) {
            background: var(--soft) !important;
            color: var(--ink) !important;
            border: 1px solid var(--line) !important;
        }
        .hero-actions .btn-primary {
            background: #145bd4 !important;
            border-color: #145bd4 !important;
            color: #fff !important;
        }

        .kpis { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 12px; margin-bottom: 16px; }
        .panel, .kpi {
            background: var(--panel);
            border: 1px solid var(--line);
            border-radius: 12px;
            min-width: 0;
            box-shadow: 0 3px 9px #0b244508;
        }
        .kpi { padding: 14px; display: flex; flex-direction: column; gap: 10px; min-height: 125px; }
        .kpi-head { display: flex; gap: 9px; align-items: center; min-height: 34px; }
        .tile-icon {
            width: 36px; height: 36px; display: grid; place-items: center;
            border-radius: 9px; background: var(--bs); color: var(--accent, var(--blue)); flex: none; font-size: 15px;
        }
        .kpi-label { font-size: 10px; text-transform: uppercase; letter-spacing: .35px; font-weight: 700; color: var(--muted); line-height: 1.35; }
        .kpi .value { font-size: 28px; font-weight: 750; letter-spacing: -1px; font-variant-numeric: tabular-nums; line-height: 1.1; margin: 0; color: var(--ink); }
        .kpi .value.money { font-size: clamp(17px, 1.8vw, 24px); letter-spacing: -0.6px; }
        .kpi small { color: var(--muted); font-size: 11px; line-height: 1.4; }

        .module-tabs {
            display: flex; gap: 4px; background: var(--panel); border: 1px solid var(--line);
            padding: 5px; border-radius: 9px; overflow: auto; margin-bottom: 16px;
        }
        .module-tabs a, .module-tabs button {
            flex: 1; background: transparent; border: 0; color: var(--muted); font-weight: 650;
            padding: 10px 12px; border-radius: 6px; white-space: nowrap; font-size: 12px;
            text-decoration: none; text-align: center; display: inline-flex; align-items: center; justify-content: center; gap: 6px;
        }
        .module-tabs a.active, .module-tabs button.active { background: var(--bs); color: var(--blue); }
        .module-tabs .count {
            font-size: 10px; background: var(--soft); border: 1px solid var(--line);
            border-radius: 6px; padding: 2px 6px; color: var(--muted);
        }

        .data-panel { padding: 0; overflow: hidden; }
        .data-head {
            padding: 16px; display: flex; align-items: center; justify-content: space-between;
            gap: 10px; flex-wrap: wrap; border-bottom: 1px solid var(--line);
        }
        .data-head h2, .data-head h5 { font-size: 15px; font-weight: 700; margin: 0 0 4px; color: var(--ink); }
        .data-head p { font-size: 11px; color: var(--muted); margin: 0; }

        .tag {
            display: inline-flex; align-items: center; gap: 5px; font-size: 10px; font-weight: 650;
            white-space: nowrap; padding: 4px 7px; border-radius: 5px; background: var(--soft); color: var(--muted);
        }
        .tag:before { content: ''; width: 6px; height: 6px; border-radius: 50%; background: currentColor; }
        .tag.good { color: var(--green); background: color-mix(in srgb, var(--green) 11%, var(--panel)); }
        .tag.wait { color: var(--orange); background: color-mix(in srgb, var(--orange) 11%, var(--panel)); }
        .tag.blue { color: var(--blue); background: var(--bs); }
        .tag.purple { color: var(--purple); background: color-mix(in srgb, var(--purple) 10%, var(--panel)); }
        .tag.red { color: #d84958; background: color-mix(in srgb, #d84958 10%, var(--panel)); }

        @media (max-width: 1190px) {
            .kpis { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        }
        @media (max-width: 650px) {
            .hero { padding: 16px; flex-direction: column; align-items: flex-start; gap: 12px; }
            .hero h1 { font-size: 22px; }
        }
    </style>
</head>
<body class="layout-fixed sidebar-expand-lg sidebar-mini bg-body-tertiary">

    <div class="app-wrapper">
        <!-- Header -->
        @include('layouts.header')

        <!-- Sidebar -->
        @include('layouts.sidebar')

        <!-- Main Content -->
        <main class="app-main">
            <!-- App Content Header -->
            <div class="app-content-header">
                <div class="container-fluid">
                    <div class="row">
                        <div class="col-sm-6">
                            @isset($header)
                                <h3 class="mb-0 fw-bold" style="letter-spacing: -0.5px;">{{ $header }}</h3>
                            @endisset
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- App Content -->
            <div class="app-content">
                <div class="container-fluid">
                    {{ $slot ?? '' }}
                    @yield('content')
                </div>
            </div>
        </main>

        <!-- Footer -->
        <footer class="app-footer text-muted" style="font-size: 0.85rem;">
            <div class="float-end d-none d-sm-inline">
                Version 1.0.0
            </div>
            <strong>Copyright &copy; <script>document.write(new Date().getFullYear())</script> AQPA Indonesia.</strong> All rights reserved.
        </footer>
    </div>

    <!-- AdminLTE v4 JS -->
    <script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.11.8/dist/umd/popper.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/admin-lte@4.0.0-beta2/dist/js/adminlte.min.js"></script>
    
    <!-- jQuery and Select2 -->
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

    <!-- Scripts for Interactivity -->
    <script>
        // Theme Toggle (Dark/Light Mode)
        const themeToggleBtn = document.getElementById('themeToggle');
        if (themeToggleBtn) {
            const themeIcon = themeToggleBtn.querySelector('i');
            const htmlElement = document.documentElement;
            
            // Cek LocalStorage untuk tema yang tersimpan
            const savedTheme = localStorage.getItem('theme');
            if (savedTheme) {
                htmlElement.setAttribute('data-bs-theme', savedTheme);
                updateThemeIcon(savedTheme);
            }

            themeToggleBtn.addEventListener('click', function(e) {
                e.preventDefault();
                const currentTheme = htmlElement.getAttribute('data-bs-theme');
                const newTheme = currentTheme === 'light' ? 'dark' : 'light';
                
                htmlElement.setAttribute('data-bs-theme', newTheme);
                localStorage.setItem('theme', newTheme);
                updateThemeIcon(newTheme);
            });

            function updateThemeIcon(theme) {
                if (theme === 'dark') {
                    themeIcon.classList.remove('fa-moon');
                    themeIcon.classList.add('fa-sun');
                } else {
                    themeIcon.classList.remove('fa-sun');
                    themeIcon.classList.add('fa-moon');
                }
            }
        }
    </script>
    
    @stack('scripts')
</body>
</html>
