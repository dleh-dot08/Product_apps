<style>
    .app-sidebar.aqpa-sidebar {
        background: var(--side) !important;
        border-right: 1px solid var(--line) !important;
        box-shadow: none !important;
        display: flex !important;
        flex-direction: column !important;
        min-width: 0;
        width: 236px;
        transition: width 0.2s ease, transform 0.2s ease, background 0.2s ease;
        z-index: 1038;
    }

    .app-sidebar.aqpa-sidebar .sidebar-wrapper {
        display: flex !important;
        flex-direction: column !important;
        flex: 1 1 auto !important;
        height: 100% !important;
        padding: 18px 12px !important;
        gap: 16px;
        overflow-y: auto;
        overflow-x: hidden;
    }

    .aqpa-brand {
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 0 4px 6px;
        text-decoration: none;
        color: var(--ink) !important;
    }

    .aqpa-brand-text b {
        font-size: 23px;
        letter-spacing: -1px;
        font-style: italic;
        display: block;
        line-height: 1;
        color: var(--ink);
    }

    .aqpa-brand-text small {
        font-size: 8px;
        letter-spacing: 1px;
        color: var(--muted);
        white-space: nowrap;
        display: block;
        margin-top: 2px;
    }

    .aqpa-nav-groups {
        display: grid;
        gap: 18px;
    }

    .aqpa-group-title {
        color: var(--muted);
        font-size: 10px;
        font-weight: 700;
        letter-spacing: 0.8px;
        padding: 0 10px 6px;
        text-transform: uppercase;
    }

    .app-sidebar.aqpa-sidebar .nav-item {
        width: 100%;
        margin: 0;
    }

    .app-sidebar.aqpa-sidebar .nav-link {
        width: 100%;
        display: flex !important;
        align-items: center !important;
        gap: 10px;
        padding: 9px 10px !important;
        margin: 1px 0 !important;
        border: 0;
        border-radius: 7px !important;
        background: transparent;
        color: var(--ink) !important;
        font-size: 13px;
        font-weight: 500;
        min-height: 38px;
        white-space: nowrap;
        transition: background 0.15s ease, color 0.15s ease;
    }

    .app-sidebar.aqpa-sidebar .nav-link .nav-icon,
    .app-sidebar.aqpa-sidebar .nav-link i {
        color: var(--muted);
        width: 19px;
        text-align: center;
        font-size: 14px;
        flex: none;
    }

    .app-sidebar.aqpa-sidebar .nav-link:hover:not(.active) {
        background: var(--soft) !important;
        color: var(--ink) !important;
    }

    .app-sidebar.aqpa-sidebar .nav-link.active {
        background: #145bd4 !important;
        color: #ffffff !important;
        box-shadow: 0 3px 8px rgba(20, 91, 212, 0.17);
        font-weight: 600;
    }

    .app-sidebar.aqpa-sidebar .nav-link.active .nav-icon,
    .app-sidebar.aqpa-sidebar .nav-link.active i {
        color: #ffffff !important;
    }

    .app-sidebar.aqpa-sidebar .nav-treeview {
        padding-left: 14px;
        margin-top: 2px;
    }

    .app-sidebar.aqpa-sidebar .nav-treeview .nav-link {
        font-size: 12.5px;
        min-height: 34px;
        padding: 7px 10px !important;
    }

    .aqpa-account {
        margin-top: auto;
        display: flex;
        gap: 9px;
        align-items: center;
        background: var(--soft);
        padding: 9px;
        border-radius: 9px;
        border: 1px solid var(--line);
    }

    .aqpa-avatar {
        width: 34px;
        height: 34px;
        display: grid;
        place-items: center;
        border-radius: 8px;
        background: #204a7b;
        color: #fff;
        font-weight: 700;
        font-size: 12px;
        flex: none;
    }

    .aqpa-account-text {
        min-width: 0;
        flex: 1;
    }

    .aqpa-account-text b {
        font-size: 12px;
        display: block;
        color: var(--ink);
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .aqpa-account-text small {
        display: block;
        color: var(--muted);
        margin-top: 2px;
        font-size: 10px;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .aqpa-logout-btn {
        width: 28px;
        height: 28px;
        border-radius: 6px;
        border: 1px solid var(--line);
        background: var(--panel);
        color: var(--muted);
        display: grid;
        place-items: center;
        flex: none;
        transition: color 0.15s ease, border-color 0.15s ease;
    }

    .aqpa-logout-btn:hover {
        color: #ef4444;
        border-color: #ef4444;
    }

    /* Collapse state */
    @media (min-width: 992px) {
        body.sidebar-collapse .app-sidebar.aqpa-sidebar,
        body.sidebar-collapse .app-sidebar.aqpa-sidebar:hover {
            width: 72px !important;
            min-width: 72px !important;
            max-width: 72px !important;
        }

        body.sidebar-collapse .app-sidebar.aqpa-sidebar .sidebar-wrapper {
            padding: 18px 10px !important;
        }

        body.sidebar-collapse .app-sidebar.aqpa-sidebar .aqpa-brand-text,
        body.sidebar-collapse .app-sidebar.aqpa-sidebar .aqpa-group-title,
        body.sidebar-collapse .app-sidebar.aqpa-sidebar .nav-link p,
        body.sidebar-collapse .app-sidebar.aqpa-sidebar .aqpa-arrow,
        body.sidebar-collapse .app-sidebar.aqpa-sidebar .aqpa-account-text,
        body.sidebar-collapse .app-sidebar.aqpa-sidebar .aqpa-logout-btn {
            display: none !important;
        }

        body.sidebar-collapse .app-sidebar.aqpa-sidebar .aqpa-brand,
        body.sidebar-collapse .app-sidebar.aqpa-sidebar .nav-link,
        body.sidebar-collapse .app-sidebar.aqpa-sidebar .aqpa-account {
            justify-content: center !important;
        }

        body.sidebar-collapse .app-sidebar.aqpa-sidebar .nav-link {
            padding: 9px 0 !important;
        }

        body.sidebar-collapse .app-sidebar.aqpa-sidebar .nav-treeview {
            padding-left: 0 !important;
        }
    }

    @media (max-width: 991.98px) {
        .app-sidebar.aqpa-sidebar {
            position: fixed;
            top: 0;
            bottom: 0;
            left: 0;
            transform: translateX(-100%);
        }
        body.sidebar-open .app-sidebar.aqpa-sidebar {
            transform: translateX(0);
            box-shadow: 0 0 30px rgba(0, 0, 0, 0.25) !important;
        }
    }
</style>

@php
    $user = Auth::user();
    $userName = $user->full_name ?? $user->username ?? 'Administrator';
    $userRole = $user->roleRelation->name ?? $user->role ?? 'Super Admin';
    $nameParts = preg_split('/\s+/', trim($userName));
    $initials = strtoupper(mb_substr($nameParts[0] ?? 'A', 0, 1) . mb_substr($nameParts[1] ?? ($nameParts[0] ?? 'D'), 1, 1));
    if (count($nameParts) >= 2) {
        $initials = strtoupper(mb_substr($nameParts[0], 0, 1) . mb_substr($nameParts[1], 0, 1));
    }
@endphp

<aside class="app-sidebar aqpa-sidebar">
    <div class="sidebar-wrapper">
        <!-- Brand Logo -->
        <a href="{{ route('dashboard') }}" class="aqpa-brand">
            <div class="brand-logo-box">A</div>
            <div class="aqpa-brand-text">
                <b>AQPA</b>
                <small>MOBILITY SYSTEM</small>
            </div>
        </a>

        <!-- Navigation -->
        <nav class="aqpa-nav-groups" aria-label="Navigasi utama">
            <!-- WORKSPACE -->
            @if(auth()->check())
            <div>
                <div class="aqpa-group-title">WORKSPACE</div>
                <ul class="nav sidebar-menu flex-column" data-lte-toggle="treeview" role="menu" data-accordion="false">
                    <li class="nav-item">
                        <a href="{{ route('dashboard') }}" class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}">
                            <i class="nav-icon fa-solid fa-table-cells-large"></i>
                            <p class="mb-0">Dashboard</p>
                        </a>
                    </li>
                </ul>
            </div>
            @endif

            <!-- OPERASIONAL -->
            @if(auth()->user()->hasPermission('View Packing') || auth()->user()->hasPermission('View Tugas') || auth()->user()->hasPermission('View Daftar Tugas') || auth()->user()->hasPermission('View Find Driver') || auth()->user()->hasPermission('View Ekspedisi') || auth()->user()->hasPermission('View Vendor Ekspedisi'))
            <div>
                <div class="aqpa-group-title">OPERASIONAL</div>
                <ul class="nav sidebar-menu flex-column" data-lte-toggle="treeview" role="menu" data-accordion="false">
                    @if(auth()->user()->hasPermission('View Packing'))
                    <li class="nav-item">
                        <a href="{{ route('packaging.index') }}" class="nav-link {{ request()->routeIs('packaging.*') ? 'active' : '' }}">
                            <i class="nav-icon fa-solid fa-box"></i>
                            <p class="mb-0">Packing</p>
                        </a>
                    </li>
                    @endif

                    @if(auth()->user()->hasPermission('View Tugas'))
                    <li class="nav-item">
                        <a href="{{ route('pickup-tasks.index') }}" class="nav-link {{ request()->routeIs('pickup-tasks.*') ? 'active' : '' }}">
                            <i class="nav-icon fa-regular fa-paper-plane"></i>
                            <p class="mb-0">Tugas Driver</p>
                        </a>
                    </li>
                    @endif

                    @if(auth()->user()->hasPermission('View Daftar Tugas'))
                    <li class="nav-item">
                        <a href="{{ route('daftar-tugas.index') }}" class="nav-link {{ request()->routeIs('daftar-tugas.*') ? 'active' : '' }}">
                            <i class="nav-icon fa-solid fa-clipboard-list"></i>
                            <p class="mb-0">Daftar Tugas</p>
                        </a>
                    </li>
                    @endif

                    @if(auth()->user()->hasPermission('View Find Driver'))
                    <li class="nav-item">
                        <a href="{{ route('find-driver') }}" class="nav-link {{ request()->routeIs('find-driver') ? 'active' : '' }}">
                            <i class="nav-icon fa-solid fa-map-location-dot"></i>
                            <p class="mb-0">Find Driver</p>
                        </a>
                    </li>
                    @endif

                    @if(auth()->user()->hasPermission('View Ekspedisi') || auth()->user()->hasPermission('View Vendor Ekspedisi'))
                    <li class="nav-item {{ request()->routeIs('ekspedisi.*') ? 'menu-open' : '' }}">
                        <a href="#" class="nav-link {{ request()->routeIs('ekspedisi.*') ? 'active' : '' }}">
                            <i class="nav-icon fa-solid fa-plane-departure"></i>
                            <p class="mb-0 w-100 d-flex justify-content-between align-items-center">
                                Ekspedisi
                                <i class="fa-solid fa-angle-down aqpa-arrow" style="font-size: 0.75rem;"></i>
                            </p>
                        </a>
                        <ul class="nav nav-treeview">
                            @if(auth()->user()->hasPermission('View Ekspedisi'))
                            <li class="nav-item">
                                <a href="{{ route('ekspedisi.index') }}" class="nav-link {{ request()->routeIs('ekspedisi.index') ? 'active' : '' }}">
                                    <i class="nav-icon fa-solid fa-dolly"></i>
                                    <p class="mb-0">Pengiriman</p>
                                </a>
                            </li>
                            @endif
                            @if(auth()->user()->hasPermission('View Vendor Ekspedisi'))
                            <li class="nav-item">
                                <a href="{{ route('ekspedisi.vendors.index') }}" class="nav-link {{ request()->routeIs('ekspedisi.vendors.*') ? 'active' : '' }}">
                                    <i class="nav-icon fa-solid fa-handshake"></i>
                                    <p class="mb-0">Master Vendor</p>
                                </a>
                            </li>
                            @endif
                        </ul>
                    </li>
                    @endif
                </ul>
            </div>
            @endif

            <!-- DATA & FINANCE -->
            @if(auth()->user()->hasPermission('View Data SO') || auth()->user()->hasPermission('View Data PO') || auth()->user()->hasPermission('View HPP Ritase') || auth()->user()->hasPermission('Validasi HPP') || (auth()->user()->roleRelation && strtoupper(auth()->user()->roleRelation->name) === 'SUPER ADMIN') || auth()->user()->hasPermission('View Laporan') || auth()->user()->hasPermission('View Laporan Logistik') || auth()->user()->hasPermission('View Pengeluaran'))
            <div>
                <div class="aqpa-group-title">DATA &amp; FINANCE</div>
                <ul class="nav sidebar-menu flex-column" data-lte-toggle="treeview" role="menu" data-accordion="false">
                    @if(auth()->user()->hasPermission('View Data SO') || auth()->user()->hasPermission('View Data PO'))
                    <li class="nav-item {{ (request()->routeIs('sales-orders.*') || request()->routeIs('purchase-orders.*') || request()->routeIs('vehicle-services.*')) ? 'menu-open' : '' }}">
                        <a href="#" class="nav-link {{ (request()->routeIs('sales-orders.*') || request()->routeIs('purchase-orders.*') || request()->routeIs('vehicle-services.*')) ? 'active' : '' }}">
                            <i class="nav-icon fa-solid fa-database"></i>
                            <p class="mb-0 w-100 d-flex justify-content-between align-items-center">
                                Data Akurasi
                                <i class="fa-solid fa-angle-down aqpa-arrow" style="font-size: 0.75rem;"></i>
                            </p>
                        </a>
                        <ul class="nav nav-treeview">
                            @if(auth()->user()->hasPermission('View Data SO'))
                            <li class="nav-item">
                                <a href="{{ route('sales-orders.index') }}" class="nav-link {{ request()->routeIs('sales-orders.*') ? 'active' : '' }}">
                                    <i class="nav-icon fa-solid fa-bag-shopping"></i>
                                    <p class="mb-0">Penjualan (SO)</p>
                                </a>
                            </li>
                            @endif
                            @if(auth()->user()->hasPermission('View Data PO'))
                            <li class="nav-item">
                                <a href="{{ route('purchase-orders.index') }}" class="nav-link {{ request()->routeIs('purchase-orders.*') ? 'active' : '' }}">
                                    <i class="nav-icon fa-solid fa-cart-shopping"></i>
                                    <p class="mb-0">Pembelian (PO)</p>
                                </a>
                            </li>
                            @endif
                            <li class="nav-item">
                                <a href="{{ route('vehicle-services.index') }}" class="nav-link {{ request()->routeIs('vehicle-services.*') ? 'active' : '' }}">
                                    <i class="nav-icon fa-solid fa-wrench"></i>
                                    <p class="mb-0">Service Mobil</p>
                                </a>
                            </li>
                        </ul>
                    </li>
                    @endif

                    @if(auth()->check() && (auth()->user()->hasPermission('View HPP Ritase') || auth()->user()->hasPermission('Validasi HPP') || (auth()->user()->roleRelation && strtoupper(auth()->user()->roleRelation->name) === 'SUPER ADMIN')))
                    <li class="nav-item">
                        <a href="{{ route('hpp.index') }}" class="nav-link {{ request()->routeIs('hpp.*') ? 'active' : '' }}">
                            <i class="nav-icon fa-solid fa-wallet"></i>
                            <p class="mb-0">HPP Ritase</p>
                        </a>
                    </li>
                    @endif

                    @if(auth()->user()->hasPermission('View Laporan') || auth()->user()->hasPermission('View Laporan Logistik') || auth()->user()->hasPermission('View Pengeluaran'))
                    <li class="nav-item {{ (request()->routeIs('reports.*') || request()->routeIs('expenses.*')) ? 'menu-open' : '' }}">
                        <a href="#" class="nav-link {{ (request()->routeIs('reports.*') || request()->routeIs('expenses.*')) ? 'active' : '' }}">
                            <i class="nav-icon fa-solid fa-file-invoice"></i>
                            <p class="mb-0 w-100 d-flex justify-content-between align-items-center">
                                Laporan
                                <i class="fa-solid fa-angle-down aqpa-arrow" style="font-size: 0.75rem;"></i>
                            </p>
                        </a>
                        <ul class="nav nav-treeview">
                            @if(auth()->user()->hasPermission('View Laporan Logistik'))
                            <li class="nav-item">
                                <a href="{{ route('reports.logistics') }}" class="nav-link {{ request()->routeIs('reports.logistics') ? 'active' : '' }}">
                                    <i class="nav-icon fa-solid fa-boxes-packing"></i>
                                    <p class="mb-0">Logistik &amp; Distribusi</p>
                                </a>
                            </li>
                            @endif
                            @if(auth()->user()->hasPermission('View Laporan'))
                            <li class="nav-item">
                                <a href="{{ route('reports.driver') }}" class="nav-link {{ request()->routeIs('reports.driver') ? 'active' : '' }}">
                                    <i class="nav-icon fa-solid fa-id-card"></i>
                                    <p class="mb-0">Laporan Driver</p>
                                </a>
                            </li>
                            @endif
                            @if(auth()->user()->hasPermission('View Pengeluaran'))
                            <li class="nav-item">
                                <a href="{{ route('expenses.index') }}" class="nav-link {{ request()->routeIs('expenses.*') ? 'active' : '' }}">
                                    <i class="nav-icon fa-solid fa-money-bill-wave"></i>
                                    <p class="mb-0">Laporan Keuangan</p>
                                </a>
                            </li>
                            @endif
                        </ul>
                    </li>
                    @endif
                </ul>
            </div>
            @endif

            <!-- ADMINISTRASI -->
            @if(auth()->user()->hasPermission('View Daftar Pengguna') || auth()->user()->hasPermission('View Daftar Kendaraan'))
            <div>
                <div class="aqpa-group-title">ADMINISTRASI</div>
                <ul class="nav sidebar-menu flex-column" data-lte-toggle="treeview" role="menu" data-accordion="false">
                    @if(auth()->user()->hasPermission('View Daftar Pengguna'))
                    <li class="nav-item">
                        <a href="{{ route('users.index') }}" class="nav-link {{ request()->routeIs('users.*') ? 'active' : '' }}">
                            <i class="nav-icon fa-regular fa-user"></i>
                            <p class="mb-0">User Management</p>
                        </a>
                    </li>
                    @endif

                    @if(auth()->user()->hasPermission('View Daftar Kendaraan'))
                    <li class="nav-item">
                        <a href="{{ route('vehicles.index') }}" class="nav-link {{ request()->routeIs('vehicles.*') ? 'active' : '' }}">
                            <i class="nav-icon fa-solid fa-truck"></i>
                            <p class="mb-0">Kendaraan</p>
                        </a>
                    </li>
                    @endif
                </ul>
            </div>
            @endif
        </nav>

        <!-- Account Footer -->
        <div class="aqpa-account">
            <a href="{{ route('profile.edit') }}" class="aqpa-avatar text-decoration-none" title="{{ $userName }}">
                {{ $initials }}
            </a>
            <a href="{{ route('profile.edit') }}" class="aqpa-account-text text-decoration-none">
                <b>{{ $userName }}</b>
                <small>{{ $userRole }}</small>
            </a>
            <form method="POST" action="{{ route('logout') }}" class="m-0">
                @csrf
                <button type="submit" class="aqpa-logout-btn" title="Keluar">
                    <i class="fa-solid fa-arrow-right-from-bracket" style="font-size: 12px;"></i>
                </button>
            </form>
        </div>
    </div>
</aside>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const body = document.body;
        const savedState = localStorage.getItem('sidebarState');
        if (savedState === 'collapsed' && window.innerWidth >= 992) {
            body.classList.add('sidebar-collapse');
        }
    });
</script>
