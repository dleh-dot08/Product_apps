<x-app-layout>
    <style>
        .dashboard-page {
            color: var(--ink);
            display: grid;
            gap: 16px;
            padding-bottom: 1rem;
        }

        .hero {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 18px;
            background: linear-gradient(115deg, #102943, #193f70);
            color: #fff;
            border-radius: 12px;
            padding: 23px;
            position: relative;
            overflow: hidden;
        }

        .hero:after {
            content: '';
            position: absolute;
            right: -30px;
            top: 0;
            width: 45%;
            height: 100%;
            background: repeating-linear-gradient(135deg, transparent 0 30px, #95baff15 31px 32px);
            pointer-events: none;
        }

        .hero > * {
            z-index: 1;
        }

        .eyebrow {
            font-size: 10px;
            letter-spacing: 1.2px;
            font-weight: 700;
            color: #a9c4e6;
            text-transform: uppercase;
        }

        .hero h1 {
            margin: 9px 0 7px;
            font-size: 27px;
            font-weight: 700;
            line-height: 1.15;
            letter-spacing: -0.7px;
            color: #fff;
        }

        .hero p {
            margin: 0;
            color: #c3d7ee;
            font-size: 12px;
            line-height: 1.6;
        }

        .hero-date-box {
            background: #24496f;
            border: 1px solid #476b93;
            border-radius: 9px;
            padding: 12px;
            min-width: 155px;
        }

        .hero-date-box small {
            color: #b6cce7;
            font-size: 10px;
            display: block;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .hero-date-box b {
            display: block;
            margin-top: 6px;
            font-size: 13px;
            color: #fff;
        }

        .kpis {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 12px;
        }

        .panel, .kpi {
            background: var(--panel);
            border: 1px solid var(--line);
            border-radius: 12px;
            min-width: 0;
            box-shadow: 0 3px 9px #0b244508;
        }

        .kpi {
            padding: 14px;
            display: flex;
            flex-direction: column;
            gap: 10px;
            min-height: 133px;
        }

        .kpi-head {
            display: flex;
            gap: 9px;
            align-items: center;
            min-height: 34px;
        }

        .tile-icon {
            width: 36px;
            height: 36px;
            display: grid;
            place-items: center;
            border-radius: 9px;
            background: var(--bs);
            color: var(--accent, var(--blue));
            flex: none;
            font-size: 15px;
        }

        .kpi:nth-child(2) .tile-icon {
            background: color-mix(in srgb, var(--green) 12%, var(--panel));
        }

        .kpi:nth-child(3) .tile-icon {
            background: color-mix(in srgb, var(--orange) 12%, var(--panel));
        }

        .kpi:nth-child(4) .tile-icon {
            background: color-mix(in srgb, var(--purple) 12%, var(--panel));
        }

        .kpi-label {
            font-size: 10px;
            text-transform: uppercase;
            letter-spacing: 0.35px;
            font-weight: 700;
            color: var(--muted);
            line-height: 1.35;
        }

        .kpi .value {
            font-size: 30px;
            font-weight: 750;
            letter-spacing: -1px;
            font-variant-numeric: tabular-nums;
            overflow-wrap: anywhere;
            line-height: 1.1;
            margin: 0;
        }

        .kpi .value.money {
            font-size: clamp(17px, 1.8vw, 24px);
            letter-spacing: -0.6px;
        }

        .kpi small {
            color: var(--muted);
            font-size: 11px;
            line-height: 1.4;
        }

        .rule {
            height: 4px;
            background: var(--line);
            border-radius: 10px;
            overflow: hidden;
        }

        .rule i {
            display: block;
            height: 100%;
            background: var(--green);
            border-radius: 10px;
        }

        .charts {
            display: grid;
            grid-template-columns: minmax(0, 1.65fr) minmax(0, 1fr);
            gap: 14px;
        }

        .panel {
            padding: 16px;
        }

        .panel h2 {
            font-size: 15px;
            font-weight: 700;
            margin: 0 0 5px;
            letter-spacing: -0.2px;
            color: var(--ink);
        }

        .panel p {
            font-size: 11px;
            color: var(--muted);
            margin: 0;
            line-height: 1.45;
        }

        .panelhead {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 10px;
            flex-wrap: wrap;
            margin-bottom: 14px;
        }

        .tabs {
            display: flex;
            gap: 2px;
            background: var(--soft);
            padding: 3px;
            border: 1px solid var(--line);
            border-radius: 7px;
        }

        .tabs .segment-btn {
            padding: 6px 9px;
            font-size: 10px;
            font-weight: 600;
            color: var(--muted);
            background: transparent;
            border: 0;
            border-radius: 5px;
            cursor: pointer;
            transition: all 0.15s ease;
        }

        .tabs .segment-btn.active {
            color: #fff;
            background: #145bd4;
        }

        .chart-wrap {
            position: relative;
            width: 100%;
            min-height: 245px;
        }

        .cost-legend {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 8px;
            margin-top: 12px;
        }

        .cost-legend span {
            padding: 8px;
            border: 1px solid var(--line);
            border-radius: 7px;
            font-size: 11px;
            color: var(--muted);
            display: flex;
            align-items: center;
        }

        .dot {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            display: inline-block;
            background: var(--dot);
            margin-right: 6px;
            flex: none;
        }

        .btn-all-task {
            font-size: 11px;
            font-weight: 600;
            color: var(--blue);
            text-decoration: none;
            padding: 6px 10px;
            border-radius: 7px;
            background: var(--bs);
        }

        .dashboard-table {
            font-size: 12px;
            color: var(--ink);
        }

        .dashboard-table thead th {
            font-size: 10px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: var(--muted);
            border-bottom: 1px solid var(--line);
            background: transparent;
            padding: 10px 12px;
        }

        .dashboard-table tbody td {
            border-bottom: 1px solid var(--line);
            padding: 10px 12px;
            background: transparent;
            color: var(--ink);
        }

        .task-code {
            font-family: monospace;
            font-weight: 700;
            color: var(--blue);
        }

        .driver-cell {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .driver-avatar {
            width: 28px;
            height: 28px;
            border-radius: 7px;
            background: var(--bs);
            color: var(--blue);
            display: grid;
            place-items: center;
            font-weight: 700;
            font-size: 11px;
            flex: none;
        }

        .btn-view-task {
            display: inline-grid;
            place-items: center;
            width: 30px;
            height: 30px;
            border-radius: 7px;
            background: var(--soft);
            border: 1px solid var(--line);
            color: var(--ink);
            text-decoration: none;
        }

        .empty-state {
            padding: 24px 12px;
            text-align: center;
            background: var(--soft);
            border-radius: 8px;
            color: var(--muted);
        }

        @media (max-width: 1190px) {
            .kpis {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
            .charts {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 650px) {
            .hero {
                padding: 16px;
                align-items: flex-start;
                flex-direction: column;
                gap: 12px;
            }
            .hero h1 {
                font-size: 22px;
            }
            .hero-date-box {
                padding: 8px 10px;
                min-width: 0;
                display: flex;
                align-items: center;
                gap: 8px;
            }
            .hero-date-box b {
                margin: 0;
                font-size: 11px;
            }
            .kpis {
                gap: 9px;
            }
            .kpi {
                padding: 11px;
                min-height: 120px;
            }
            .kpi .value {
                font-size: 24px;
            }
            .kpi .value.money {
                font-size: 17px;
            }
        }
    </style>

    <div class="dashboard-page">
        <!-- Hero -->
        <section class="hero">
            <div>
                <div class="eyebrow">FLEET OPERATIONS / COMMAND CENTER</div>
                <h1>Operational Overview</h1>
                <p>Kendalikan penugasan, armada, packaging dan biaya operasional.</p>
            </div>
            <div class="hero-date-box">
                <small>PERIODE HARI INI</small>
                <b>{{ now()->translatedFormat('d F Y') }}</b>
            </div>
        </section>

        <!-- KPIs -->
        <section class="kpis">
            <article class="kpi" style="--accent: var(--blue);">
                <div class="kpi-head">
                    <span class="tile-icon"><i class="fa-solid fa-truck"></i></span>
                    <span class="kpi-label">Total tugas driver</span>
                </div>
                <div class="value">{{ number_format($totalTugasDriver, 0, ',', '.') }}</div>
                <div class="rule"></div>
                <small>Total penugasan tercatat</small>
            </article>

            <article class="kpi" style="--accent: var(--green);">
                <div class="kpi-head">
                    <span class="tile-icon"><i class="fa-solid fa-box"></i></span>
                    <span class="kpi-label">Packaging selesai</span>
                </div>
                <div class="value">{{ $packagingPercentage }}%</div>
                <div class="rule"><i style="width: {{ min(100, max(0, (float) $packagingPercentage)) }}%;"></i></div>
                <small>Persentase penyelesaian</small>
            </article>

            <article class="kpi" style="--accent: var(--orange);">
                <div class="kpi-head">
                    <span class="tile-icon"><i class="fa-solid fa-users"></i></span>
                    <span class="kpi-label">User aktif</span>
                </div>
                <div class="value">{{ number_format($totalUserAktif, 0, ',', '.') }}</div>
                <div class="rule"></div>
                <small>Akun berstatus aktif</small>
            </article>

            <article class="kpi" style="--accent: var(--purple);">
                <div class="kpi-head">
                    <span class="tile-icon"><i class="fa-solid fa-wallet"></i></span>
                    <span class="kpi-label">HPP ritase bulan ini</span>
                </div>
                <div class="value money">Rp {{ number_format($totalHpp, 0, ',', '.') }}</div>
                <div class="rule"></div>
                <small>Akumulasi biaya bulanan</small>
            </article>
        </section>

        <!-- Charts -->
        <section class="charts">
            <article class="panel">
                <div class="panelhead">
                    <div>
                        <h2 id="chartTitle">Aktivitas Operasional</h2>
                        <p id="chartSubtitle">Perbandingan tugas driver dan packaging selesai</p>
                    </div>
                    <div class="tabs" role="group" aria-label="Filter periode grafik">
                        <button type="button" class="segment-btn active" id="btnWeekly" onclick="updateChartData('weekly', 'Mingguan')">Mingguan</button>
                        <button type="button" class="segment-btn" id="btnMonthly" onclick="updateChartData('monthly', 'Bulanan')">Bulanan</button>
                        <button type="button" class="segment-btn" id="btnYearly" onclick="updateChartData('yearly', 'Tahunan')">Tahunan</button>
                    </div>
                </div>
                <div class="chart-wrap">
                    <canvas id="taskChart"></canvas>
                </div>
            </article>

            <article class="panel">
                <div class="panelhead">
                    <div>
                        <h2>Komposisi HPP Ritase</h2>
                        <p>Distribusi biaya bulan berjalan</p>
                    </div>
                </div>
                <div class="chart-wrap" style="min-height: 215px;">
                    <canvas id="hppChart"></canvas>
                </div>
                <div class="cost-legend">
                    <span><i class="dot" style="--dot:#e65361"></i>BBM</span>
                    <span><i class="dot" style="--dot:#f59e0b"></i>Tol</span>
                    <span><i class="dot" style="--dot:#397cf1"></i>Parkir</span>
                    <span><i class="dot" style="--dot:#8b5cf6"></i>Lain-lain</span>
                </div>
            </article>
        </section>

        <!-- Active Tasks -->
        <article class="panel">
            <div class="panelhead">
                <div>
                    <h2>Tugas Aktif Terbaru</h2>
                    <p>Daftar penugasan driver yang masih perlu dipantau</p>
                </div>
                <a href="{{ route('pickup-tasks.index') }}" class="btn-all-task">
                    Lihat Semua <i class="fa-solid fa-arrow-right ms-1"></i>
                </a>
            </div>

            <div class="table-responsive">
                <table class="table dashboard-table align-middle mb-0">
                    <thead>
                        <tr>
                            <th>ID Tugas</th>
                            <th>Driver</th>
                            <th>Rute / Deskripsi</th>
                            <th>Tanggal Dibuat</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($activeTasks as $task)
                            @php
                                $driverName = $task->driver ? $task->driver->full_name : 'Belum Ditugaskan';
                                $driverInitial = strtoupper(mb_substr($driverName, 0, 1));
                            @endphp
                            <tr>
                                <td><span class="task-code">#{{ substr($task->id, 0, 8) }}</span></td>
                                <td>
                                    <div class="driver-cell">
                                        <div class="driver-avatar">{{ $driverInitial }}</div>
                                        <div>{{ $driverName }}</div>
                                    </div>
                                </td>
                                <td>
                                    <div title="{{ $task->pickup_address ?? 'Tidak ada deskripsi' }}">
                                        {{ $task->pickup_address ?? 'Tidak ada deskripsi' }}
                                    </div>
                                </td>
                                <td>
                                    <div>{{ $task->created_at->format('d M Y') }}</div>
                                    <small style="color: var(--muted);">{{ $task->created_at->format('H:i') }} WIB</small>
                                </td>
                                <td class="text-end">
                                    <a href="{{ route('pickup-tasks.show', $task->id) }}" class="btn-view-task" title="Lihat detail">
                                        <i class="fa-solid fa-arrow-up-right-from-square"></i>
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5">
                                    <div class="empty-state">
                                        <div class="fw-bold mb-1">Tidak ada tugas aktif</div>
                                        <div class="small">Semua tugas saat ini sudah tertangani.</div>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </article>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        const rawData = @json($chartData);
        const totalHpp = Number(@json($totalHpp));
        let taskChart;
        let hppChart;

        document.addEventListener('DOMContentLoaded', function () {
            const htmlElement = document.documentElement;
            let isDark = htmlElement.getAttribute('data-bs-theme') === 'dark';

            const getChartColors = () => ({
                text: isDark ? '#9aadc4' : '#586e87',
                strong: isDark ? '#edf3fc' : '#15283e',
                grid: isDark ? 'rgba(255,255,255,.07)' : 'rgba(15,23,42,.06)',
                tooltipBg: isDark ? '#151f2d' : '#ffffff',
                tooltipBorder: isDark ? '#29384c' : '#dce4ee'
            });

            let chartColors = getChartColors();
            const ctxTask = document.getElementById('taskChart').getContext('2d');

            taskChart = new Chart(ctxTask, {
                type: 'bar',
                data: {
                    labels: rawData.weekly.labels,
                    datasets: [
                        {
                            label: 'Tugas Driver',
                            data: rawData.weekly.tugas,
                            backgroundColor: '#397cf1',
                            borderWidth: 0,
                            borderRadius: 6,
                            borderSkipped: false,
                            barPercentage: .62,
                            categoryPercentage: .72
                        },
                        {
                            label: 'Packaging Selesai',
                            data: rawData.weekly.packaging,
                            backgroundColor: '#20bb93',
                            borderWidth: 0,
                            borderRadius: 6,
                            borderSkipped: false,
                            barPercentage: .62,
                            categoryPercentage: .72
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    interaction: { mode: 'index', intersect: false },
                    animation: { duration: 550, easing: 'easeOutQuart' },
                    scales: {
                        y: {
                            beginAtZero: true,
                            grid: { color: chartColors.grid, drawTicks: false },
                            ticks: { color: chartColors.text, stepSize: 1, padding: 10 },
                            border: { display: false }
                        },
                        x: {
                            grid: { display: false },
                            ticks: { color: chartColors.text, padding: 10, maxRotation: 0 },
                            border: { display: false }
                        }
                    },
                    plugins: {
                        legend: {
                            position: 'top',
                            align: 'start',
                            labels: {
                                color: chartColors.text,
                                usePointStyle: true,
                                pointStyle: 'circle',
                                boxWidth: 8,
                                boxHeight: 8,
                                padding: 16,
                                font: { size: 11, weight: '600' }
                            }
                        },
                        tooltip: {
                            backgroundColor: chartColors.tooltipBg,
                            titleColor: chartColors.strong,
                            bodyColor: chartColors.text,
                            borderColor: chartColors.tooltipBorder,
                            borderWidth: 1,
                            padding: 12,
                            cornerRadius: 10,
                            displayColors: true,
                            boxPadding: 5
                        }
                    }
                }
            });

            const centerTextPlugin = {
                id: 'centerText',
                afterDraw(chart) {
                    const { ctx, chartArea } = chart;
                    if (!chartArea) return;
                    const x = (chartArea.left + chartArea.right) / 2;
                    const y = (chartArea.top + chartArea.bottom) / 2;

                    ctx.save();
                    ctx.textAlign = 'center';
                    ctx.textBaseline = 'middle';
                    ctx.fillStyle = chartColors.text;
                    ctx.font = '600 10px sans-serif';
                    ctx.fillText('TOTAL HPP', x, y - 10);

                    ctx.fillStyle = chartColors.strong;
                    ctx.font = '800 15px sans-serif';
                    const shortValue = new Intl.NumberFormat('id-ID', {
                        notation: 'compact',
                        maximumFractionDigits: 1
                    }).format(totalHpp);
                    ctx.fillText('Rp ' + shortValue, x, y + 11);
                    ctx.restore();
                }
            };

            const ctxHpp = document.getElementById('hppChart').getContext('2d');
            hppChart = new Chart(ctxHpp, {
                type: 'doughnut',
                data: {
                    labels: ['Bensin/BBM', 'Tol', 'Parkir', 'Lain-lain'],
                    datasets: [{
                        data: [
                            {{ $hppBensin }},
                            {{ $hppTol }},
                            {{ $hppParkir }},
                            {{ $hppLainnya }}
                        ],
                        backgroundColor: ['#e65361', '#f59e0b', '#397cf1', '#8b5cf6'],
                        borderWidth: 4,
                        borderColor: isDark ? '#151f2d' : '#ffffff',
                        hoverOffset: 5
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    cutout: '73%',
                    animation: { duration: 650, easing: 'easeOutQuart' },
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            backgroundColor: chartColors.tooltipBg,
                            titleColor: chartColors.strong,
                            bodyColor: chartColors.text,
                            borderColor: chartColors.tooltipBorder,
                            borderWidth: 1,
                            padding: 11,
                            cornerRadius: 10,
                            callbacks: {
                                label(context) {
                                    const value = Number(context.raw || 0);
                                    return ' ' + context.label + ': Rp ' + new Intl.NumberFormat('id-ID').format(value);
                                }
                            }
                        }
                    }
                },
                plugins: [centerTextPlugin]
            });

            const observer = new MutationObserver(function (mutations) {
                mutations.forEach(function (mutation) {
                    if (mutation.attributeName !== 'data-bs-theme') return;

                    isDark = htmlElement.getAttribute('data-bs-theme') === 'dark';
                    chartColors = getChartColors();

                    taskChart.options.scales.y.grid.color = chartColors.grid;
                    taskChart.options.scales.y.ticks.color = chartColors.text;
                    taskChart.options.scales.x.ticks.color = chartColors.text;
                    taskChart.options.plugins.legend.labels.color = chartColors.text;
                    taskChart.options.plugins.tooltip.backgroundColor = chartColors.tooltipBg;
                    taskChart.options.plugins.tooltip.titleColor = chartColors.strong;
                    taskChart.options.plugins.tooltip.bodyColor = chartColors.text;
                    taskChart.options.plugins.tooltip.borderColor = chartColors.tooltipBorder;
                    taskChart.update();

                    hppChart.data.datasets[0].borderColor = isDark ? '#151f2d' : '#ffffff';
                    hppChart.options.plugins.tooltip.backgroundColor = chartColors.tooltipBg;
                    hppChart.options.plugins.tooltip.titleColor = chartColors.strong;
                    hppChart.options.plugins.tooltip.bodyColor = chartColors.text;
                    hppChart.options.plugins.tooltip.borderColor = chartColors.tooltipBorder;
                    hppChart.update();
                });
            });

            observer.observe(htmlElement, { attributes: true });
        });

        window.updateChartData = function (timeframe, title) {
            const titleEl = document.getElementById('chartTitle');
            const subtitleEl = document.getElementById('chartSubtitle');
            titleEl.innerText = 'Aktivitas Operasional';
            subtitleEl.innerText = 'Perbandingan tugas driver dan packaging selesai secara ' + title.toLowerCase() + '.';

            ['btnWeekly', 'btnMonthly', 'btnYearly'].forEach(id => {
                document.getElementById(id).classList.remove('active');
            });

            const activeMap = {
                weekly: 'btnWeekly',
                monthly: 'btnMonthly',
                yearly: 'btnYearly'
            };
            document.getElementById(activeMap[timeframe]).classList.add('active');

            if (!taskChart || !rawData[timeframe]) return;

            const newData = rawData[timeframe];
            taskChart.data.labels = newData.labels;
            taskChart.data.datasets[0].data = newData.tugas;
            taskChart.data.datasets[1].data = newData.packaging;

            const barSize = timeframe === 'monthly' ? .8 : .62;
            taskChart.data.datasets[0].barPercentage = barSize;
            taskChart.data.datasets[1].barPercentage = barSize;
            taskChart.update();
        };
    </script>
</x-app-layout>
