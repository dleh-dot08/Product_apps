@extends('layouts.app')

@section('title', 'Service Mobil - Data Akurasi')

@section('content')
<div class="container-fluid py-3">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
        <div>
            <h4 class="fw-bold mb-1">Service Mobil</h4>
            <p class="text-muted small mb-0">
                Data status &amp; service armada periode:
                <span class="fw-semibold text-dark">{{ \Carbon\Carbon::parse($startDate)->translatedFormat('d M Y') }}</span>
                s/d
                <span class="fw-semibold text-dark">{{ \Carbon\Carbon::parse($endDate)->translatedFormat('d M Y') }}</span>
                @if($syncedAt)
                    &bull; Disinkronkan: {{ $syncedAt }}
                @endif
            </p>
        </div>
        <a href="{{ route('vehicle-services.index', array_merge(request()->query(), ['refresh' => 1])) }}" class="btn btn-primary btn-sm px-3">
            <i class="fa-solid fa-rotate me-1"></i> Sync Hari Ini dari API
        </a>
    </div>

    @if($apiError)
        <div class="alert alert-danger d-flex align-items-center gap-2">
            <i class="fa-solid fa-triangle-exclamation"></i>
            <span>{{ $apiError }}</span>
        </div>
    @endif

    <div class="row g-3 mb-3">
        <div class="col-12 col-md-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="rounded-3 bg-primary-subtle text-primary p-3">
                        <i class="fa-solid fa-car-side fs-4"></i>
                    </div>
                    <div>
                        <div class="text-muted small fw-semibold">Total Armada</div>
                        <div class="fs-4 fw-bold">{{ $totalVehicles }}</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-12 col-md-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="rounded-3 bg-success-subtle text-success p-3">
                        <i class="fa-solid fa-circle-check fs-4"></i>
                    </div>
                    <div>
                        <div class="text-muted small fw-semibold">Ready / Operasional</div>
                        <div class="fs-4 fw-bold text-success">{{ $readyCount }}</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-12 col-md-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="rounded-3 bg-warning-subtle text-warning-emphasis p-3">
                        <i class="fa-solid fa-wrench fs-4"></i>
                    </div>
                    <div>
                        <div class="text-muted small fw-semibold">Sedang Service / Non-Ready</div>
                        <div class="fs-4 fw-bold text-warning-emphasis">{{ $serviceCount }}</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-header bg-transparent py-3 border-bottom">
            <form method="GET" action="{{ route('vehicle-services.index') }}" id="vehicleServiceFilterForm" class="row g-2 align-items-center">
                <div class="col-6 col-md-2">
                    <div class="input-group input-group-sm">
                        <span class="input-group-text bg-light">Dari</span>
                        <input type="date" name="start_date" id="vsStartDate" value="{{ $startDate }}" class="form-control">
                    </div>
                </div>
                <div class="col-6 col-md-2">
                    <div class="input-group input-group-sm">
                        <span class="input-group-text bg-light">Sampai</span>
                        <input type="date" name="end_date" id="vsEndDate" value="{{ $endDate }}" class="form-control">
                    </div>
                </div>
                <div class="col-12 col-md-3">
                    <div class="input-group input-group-sm">
                        <span class="input-group-text bg-light"><i class="fa-solid fa-magnifying-glass text-muted"></i></span>
                        <input type="text" name="search" value="{{ request('search') }}" class="form-control" placeholder="Cari Plat Nomor, Nama, atau No. Aset...">
                    </div>
                </div>
                <div class="col-6 col-md-2">
                    <select name="status" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="">Semua Status</option>
                        <option value="ready" {{ request('status') === 'ready' ? 'selected' : '' }}>Ready</option>
                        <option value="service" {{ request('status') === 'service' ? 'selected' : '' }}>Sedang Service</option>
                    </select>
                </div>
                <div class="col-6 col-md-3 d-flex gap-2">
                    <button type="submit" class="btn btn-sm btn-primary px-3">Filter</button>
                    <a href="{{ route('vehicle-services.index') }}" class="btn btn-sm btn-outline-secondary px-3">Reset</a>
                </div>
                <div class="col-12 d-flex flex-wrap gap-1 pt-1">
                    <span class="small text-muted me-1 align-self-center">Preset:</span>
                    <a href="{{ route('vehicle-services.index', ['start_date' => now()->toDateString(), 'end_date' => now()->toDateString()]) }}" class="btn btn-sm btn-outline-primary py-0 px-2" style="font-size: 0.72rem;">Harian (Hari Ini)</a>
                    <a href="{{ route('vehicle-services.index', ['start_date' => now()->startOfWeek()->toDateString(), 'end_date' => now()->endOfWeek()->toDateString()]) }}" class="btn btn-sm btn-outline-primary py-0 px-2" style="font-size: 0.72rem;">Mingguan</a>
                    <a href="{{ route('vehicle-services.index', ['start_date' => now()->startOfMonth()->toDateString(), 'end_date' => now()->endOfMonth()->toDateString()]) }}" class="btn btn-sm btn-outline-primary py-0 px-2" style="font-size: 0.72rem;">Bulanan</a>
                    <a href="{{ route('vehicle-services.index', ['start_date' => now()->startOfYear()->toDateString(), 'end_date' => now()->endOfYear()->toDateString()]) }}" class="btn btn-sm btn-outline-primary py-0 px-2" style="font-size: 0.72rem;">Tahunan</a>
                </div>
            </form>
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0" style="font-size: 0.85rem;">
                <thead class="table-light">
                    <tr>
                        <th class="text-center" style="width: 50px;">No</th>
                        <th>No. Aset</th>
                        <th>Plat Nomor</th>
                        <th>Nama Kendaraan</th>
                        <th>Tipe / Merk</th>
                        <th>Perusahaan / Dept</th>
                        <th class="text-center">Status</th>
                        <th class="text-center">Under Service</th>
                        <th>List Tanggal Service</th>
                        <th class="text-center">Waktu Sync</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($vehicles as $idx => $v)
                        @php $isService = $v->is_under_service || strtolower($v->status ?? '') !== 'ready'; @endphp
                        <tr>
                            <td class="text-center text-muted">{{ $idx + 1 }}</td>
                            <td class="font-monospace small text-muted">{{ $v->asset_number ?? '-' }}</td>
                            <td>
                                <span class="badge bg-light text-dark border font-monospace">{{ $v->license_plate ?? '-' }}</span>
                            </td>
                            <td class="fw-semibold">{{ $v->vehicle_name ?? '-' }}</td>
                            <td>
                                <div>{{ $v->vehicle_type ?? '-' }} &bull; {{ $v->brand ?? '-' }}</div>
                                <small class="text-muted">{{ $v->model ?? '-' }} ({{ $v->year ?? '-' }})</small>
                            </td>
                            <td>
                                <div class="small fw-semibold">{{ $v->company_name ?? '-' }}</div>
                                <small class="text-muted">{{ $v->department ?? '-' }}</small>
                            </td>
                            <td class="text-center">
                                <span class="badge {{ $isService ? 'bg-warning-subtle text-warning-emphasis border border-warning' : 'bg-success-subtle text-success border border-success' }}">
                                    {{ $v->status ?? '-' }}
                                </span>
                            </td>
                            <td class="text-center">
                                @if($v->is_under_service)
                                    <span class="badge bg-danger-subtle text-danger border border-danger">Ya (Service)</span>
                                @else
                                    <span class="badge bg-light text-muted border">Tidak</span>
                                @endif
                            </td>
                            <td>
                                @php $dates = $serviceDatesByPlate[$v->license_plate] ?? collect(); @endphp
                                @if($dates->isNotEmpty())
                                    <div class="d-flex flex-wrap gap-1 align-items-center">
                                        <span class="badge bg-warning-subtle text-warning-emphasis border border-warning fw-bold">{{ $dates->count() }} Hari</span>
                                        @foreach($dates as $dt)
                                            <span class="badge bg-light text-dark border font-monospace" style="font-size: 0.7rem;">{{ $dt }}</span>
                                        @endforeach
                                    </div>
                                @else
                                    <span class="text-muted small">-</span>
                                @endif
                            </td>
                            <td class="text-center font-monospace small text-muted">
                                {{ $v->updated_at ? $v->updated_at->format('d/m/Y H:i') : '-' }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10" class="text-center py-4 text-muted">
                                Tidak ada data snapshot service kendaraan untuk periode {{ \Carbon\Carbon::parse($startDate)->format('d/m/Y') }} s/d {{ \Carbon\Carbon::parse($endDate)->format('d/m/Y') }}.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
