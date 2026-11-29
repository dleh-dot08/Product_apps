<style>
    .aqpa-topbar {
        height: 64px;
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 0 22px;
        background: var(--panel);
        border-bottom: 1px solid var(--line);
    }

    .aqpa-iconbtn {
        width: 40px;
        height: 40px;
        display: grid;
        place-items: center;
        background: var(--soft);
        border: 1px solid var(--line);
        border-radius: 8px;
        color: var(--ink);
        flex: none;
        cursor: pointer;
        transition: background 0.15s ease;
    }

    .aqpa-iconbtn:hover {
        background: var(--line);
    }

    .aqpa-crumb {
        color: var(--muted);
        white-space: nowrap;
        font-size: 13px;
    }

    .aqpa-crumb b {
        color: var(--ink);
    }

    .aqpa-mobile-title {
        display: none;
        font-size: 18px;
        font-weight: 800;
        font-style: italic;
        color: var(--ink);
    }

    .aqpa-search {
        display: flex;
        align-items: center;
        gap: 8px;
        color: var(--muted);
        background: var(--soft);
        border: 1px solid var(--line);
        padding: 9px 12px;
        border-radius: 8px;
        font-size: 12px;
        min-width: 220px;
    }

    .aqpa-topbar-avatar {
        width: 34px;
        height: 34px;
        display: grid;
        place-items: center;
        border-radius: 8px;
        background: #204a7b;
        color: #fff;
        font-weight: 700;
        font-size: 12px;
        text-decoration: none;
        flex: none;
    }

    @media (max-width: 991.98px) {
        .aqpa-search {
            display: none;
        }
    }

    @media (max-width: 650px) {
        .aqpa-topbar {
            height: 58px;
            padding: 0 12px;
            gap: 8px;
        }
        .aqpa-crumb {
            display: none;
        }
        .aqpa-mobile-title {
            display: block;
        }
        .aqpa-topbar-avatar {
            display: none;
        }
    }
</style>

@php
    $user = Auth::user();
    $userName = $user->full_name ?? $user->username ?? 'Administrator';
    $nameParts = preg_split('/\s+/', trim($userName));
    $initials = count($nameParts) >= 2
        ? strtoupper(mb_substr($nameParts[0], 0, 1) . mb_substr($nameParts[1], 0, 1))
        : strtoupper(mb_substr($userName, 0, 2));

    $pageTitle = 'Dashboard';
    if (request()->routeIs('packaging.*')) $pageTitle = 'Packing';
    elseif (request()->routeIs('pickup-tasks.*')) $pageTitle = 'Tugas Driver';
    elseif (request()->routeIs('daftar-tugas.*')) $pageTitle = 'Daftar Tugas';
    elseif (request()->routeIs('find-driver')) $pageTitle = 'Find Driver';
    elseif (request()->routeIs('ekspedisi.*')) $pageTitle = 'Ekspedisi';
    elseif (request()->routeIs('sales-orders.*')) $pageTitle = 'Penjualan (SO)';
    elseif (request()->routeIs('purchase-orders.*')) $pageTitle = 'Pembelian (PO)';
    elseif (request()->routeIs('hpp.*')) $pageTitle = 'HPP Ritase';
    elseif (request()->routeIs('reports.*')) $pageTitle = 'Laporan';
    elseif (request()->routeIs('expenses.*')) $pageTitle = 'Laporan Keuangan';
    elseif (request()->routeIs('users.*')) $pageTitle = 'User Management';
    elseif (request()->routeIs('vehicles.*')) $pageTitle = 'Kendaraan';
    elseif (request()->routeIs('profile.*')) $pageTitle = 'Profil';
@endphp

<header class="app-header aqpa-topbar">
    <button type="button" class="aqpa-iconbtn" id="topbarSidebarToggle" aria-label="Buka atau ringkas sidebar">
        <i class="fa-solid fa-bars"></i>
    </button>

    <div class="aqpa-crumb">Workspace / <b>{{ $pageTitle }}</b></div>
    <div class="aqpa-mobile-title">AQPA</div>

    <div class="ms-auto d-flex align-items-center gap-2">
        <div class="aqpa-search">
            <i class="fa-solid fa-magnifying-glass"></i>
            <span>Cari penugasan, kendaraan…</span>
        </div>

        <button type="button" id="themeToggle" class="aqpa-iconbtn" aria-label="Ganti tema" title="Ganti Tema">
            <i class="fa-regular fa-sun" id="themeToggleIcon"></i>
        </button>

        <div class="dropdown">
            <a href="#" class="aqpa-topbar-avatar" data-bs-toggle="dropdown" aria-expanded="false" title="{{ $userName }}">
                {{ $initials }}
            </a>
            <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                <li>
                    <a class="dropdown-item" href="{{ route('profile.edit') }}">
                        <i class="fa-regular fa-user me-2"></i> Profil Saya
                    </a>
                </li>
                <li><hr class="dropdown-divider"></li>
                <li>
                    <form method="POST" action="{{ route('logout') }}" class="m-0">
                        @csrf
                        <button type="submit" class="dropdown-item text-danger">
                            <i class="fa-solid fa-arrow-right-from-bracket me-2"></i> Keluar
                        </button>
                    </form>
                </li>
            </ul>
        </div>
    </div>
</header>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const body = document.body;
        const toggleBtn = document.getElementById('topbarSidebarToggle');

        if (toggleBtn) {
            toggleBtn.addEventListener('click', function (e) {
                e.preventDefault();
                if (window.innerWidth < 992) {
                    body.classList.toggle('sidebar-open');
                } else {
                    body.classList.toggle('sidebar-collapse');
                    localStorage.setItem('sidebarState', body.classList.contains('sidebar-collapse') ? 'collapsed' : 'expanded');
                }
            });
        }

        const html = document.documentElement;
        const themeBtn = document.getElementById('themeToggle');
        const themeIcon = document.getElementById('themeToggleIcon');

        function applyTheme(theme) {
            html.setAttribute('data-bs-theme', theme);
            if (themeIcon) {
                themeIcon.className = theme === 'dark' ? 'fa-regular fa-moon' : 'fa-regular fa-sun';
            }
        }

        const savedTheme = localStorage.getItem('themeState') || 'light';
        applyTheme(savedTheme);

        if (themeBtn) {
            themeBtn.addEventListener('click', function () {
                const next = html.getAttribute('data-bs-theme') === 'dark' ? 'light' : 'dark';
                localStorage.setItem('themeState', next);
                applyTheme(next);
            });
        }
    });
</script>
