import React, { useState, useEffect, useCallback } from 'react';
import { useNavigate } from 'react-router-dom';
import {
  Menu, Bell, Clock, Navigation, LogOut, Truck, CheckCircle2, Calendar,
  FileText, AlertTriangle, PlayCircle, Camera, ChevronRight, Award,
  Sun, Moon, Power, ArrowRight, ArrowUpRight, RefreshCw, MapPin,
} from 'lucide-react';
import api from '../services/api';
import { requestScreenWakeLock } from '../services/location';
import { BottomNav } from '../components/BottomNav';
import { ClockInModal } from '../components/modals/ClockInModal';
import { ClockOutModal } from '../components/modals/ClockOutModal';
import { ExpenseModal } from '../components/modals/ExpenseModal';
import { NotificationModal } from '../components/modals/NotificationModal';
import './DashboardPage.css';

type Theme = 'light' | 'dark';
type Period = 'today' | 'week' | 'month';
const THEME_KEY = 'aqpa_driver_dashboard_theme';
const PERIODS: { value: Period; label: string }[] = [
  { value: 'today', label: 'Hari Ini' },
  { value: 'week', label: 'Minggu Ini' },
  { value: 'month', label: 'Bulan Ini' },
];

const getInitialTheme = (): Theme => {
  try { return localStorage.getItem(THEME_KEY) === 'dark' ? 'dark' : 'light'; }
  catch { return 'light'; }
};

const getStatusBadge = (status: string) => {
  switch (status?.toLowerCase()) {
    case 'on_route': return { label: 'Sedang Berjalan', tone: 'success' };
    case 'arrived': return { label: 'Tiba di Lokasi', tone: 'warning' };
    case 'delivered': return { label: 'Selesai', tone: 'blue' };
    default: return { label: 'Dijadwalkan', tone: 'blue' };
  }
};

const StatusBadge = ({ status }: { status: string }) => {
  const badge = getStatusBadge(status);
  return <span className={`aqd-badge aqd-tone-${badge.tone}`}>{badge.label}</span>;
};

// Only this component re-renders each second while a shift is active.
const ShiftTimer = ({ active, startTime }: { active: boolean; startTime?: string | number }) => {
  const start = startTime == null ? NaN : new Date(startTime).getTime();
  const [now, setNow] = useState(Date.now);
  useEffect(() => {
    setNow(Date.now());
    if (!active || !Number.isFinite(start)) return;
    const timer = window.setInterval(() => setNow(Date.now()), 1000);
    return () => window.clearInterval(timer);
  }, [active, start]);
  const seconds = active && Number.isFinite(start) ? Math.max(0, Math.floor((now - start) / 1000)) : 0;
  const time = active && !Number.isFinite(start) ? '—:—:—' : [
    Math.floor(seconds / 3600), Math.floor(seconds / 60) % 60, seconds % 60,
  ].map(n => String(n).padStart(2, '0')).join(':');
  return <div className="aqd-shift-timer" aria-label={`Durasi shift ${time}`}>{time}</div>;
};

const TruckIllustration = () => (
  <svg className="aqd-truck-art" viewBox="0 0 150 100" fill="none" aria-hidden="true">
    <g stroke="currentColor" strokeWidth="1.4" strokeLinecap="round" strokeLinejoin="round">
      <path opacity=".38" d="M5 87h140M22 94h105M8 78h135M13 12h103M22 6h84" />
      <path d="M12 64V22L81 15l12 8v41M12 22l13-8h58l-2 1M81 15v49M93 33h22l19 25v11H93M100 39h12l14 18h-26zM12 64h11m20 0h55m21 0h18M16 27h60M16 33h60M16 39h60M16 45h60M16 51h60M16 57h60M93 59h10m23 1h8M12 69h10m22 0h55m20 0h18" />
      <circle cx="33" cy="69" r="11" fill="#102c50"/><circle cx="33" cy="69" r="5"/>
      <circle cx="109" cy="69" r="11" fill="#102c50"/><circle cx="109" cy="69" r="5"/>
      <path opacity=".6" d="M93 26h20M139 63v7M7 25v34M10 10v7M135 11v29" strokeDasharray="3 4"/>
    </g>
  </svg>
);

const PerformanceGauge = ({ score }: { score: number | null }) => {
  const value = score == null ? 0 : score;
  return (
    <div className="aqd-gauge" role="img" aria-label={score == null ? 'Belum ada skor performa' : `Skor performa ${score}%`}>
      <svg viewBox="0 0 140 120" aria-hidden="true">
        <path className="aqd-gauge-track" d="M25 91 A52 52 0 1 1 115 91" pathLength="100" />
        <path className="aqd-gauge-fill" d="M25 91 A52 52 0 1 1 115 91" pathLength="100" strokeDasharray={`${value} 100`} opacity={value > 0 ? 1 : 0}/>
        {Array.from({ length: 13 }, (_, i) => {
          const a = (150 + i * 20) * Math.PI / 180;
          return <line key={i} className="aqd-gauge-tick" x1={70 + 40 * Math.cos(a)} y1={65 + 40 * Math.sin(a)} x2={70 + 35 * Math.cos(a)} y2={65 + 35 * Math.sin(a)} />;
        })}
      </svg>
      <div className="aqd-gauge-value"><strong>{score == null ? '—' : `${score}%`}</strong><span>Skor performa</span></div>
    </div>
  );
};

export const DashboardPage: React.FC = () => {
  const navigate = useNavigate();
  const [driverUser] = useState(() => {
    try { return JSON.parse(localStorage.getItem('driver_user') || '{}') || {}; }
    catch { return {}; }
  });
  const [theme, setTheme] = useState<Theme>(getInitialTheme);
  const [dashboardData, setDashboardData] = useState<any>(null);
  const [loading, setLoading] = useState(true);
  const [refreshing, setRefreshing] = useState(false);
  const [error, setError] = useState(false);
  const [online, setOnline] = useState(() => typeof navigator === 'undefined' || navigator.onLine);
  const [isClockInModalVisible, setClockInModalVisible] = useState(false);
  const [isClockOutModalVisible, setClockOutModalVisible] = useState(false);
  const [isExpenseModalVisible, setExpenseModalVisible] = useState(false);
  const [isNotificationModalVisible, setNotificationModalVisible] = useState(false);
  const [period, setPeriod] = useState<Period>('today');

  useEffect(() => {
    try { localStorage.setItem(THEME_KEY, theme); } catch { /* theme remains in memory */ }
  }, [theme]);
  useEffect(() => {
    const update = () => setOnline(navigator.onLine);
    window.addEventListener('online', update);
    window.addEventListener('offline', update);
    return () => { window.removeEventListener('online', update); window.removeEventListener('offline', update); };
  }, []);

  const fetchDashboard = useCallback(async () => {
    try {
      setRefreshing(true);
      setError(false);
      const res = await api.get(`/driver/dashboard?period=${period}`);
      if (res.data?.status === 'success' || res.data?.data) {
        setDashboardData(res.data.data || res.data);
      } else { setError(true); }
    } catch (err) {
      console.error('Failed to fetch dashboard', err);
      setError(true);
    } finally {
      setLoading(false);
      setRefreshing(false);
    }
  }, [period]);

  useEffect(() => { requestScreenWakeLock(); fetchDashboard(); }, [fetchDashboard]);
  useEffect(() => {
    const onTasksUpdated = () => { fetchDashboard(); };
    window.addEventListener('driver-tasks-updated', onTasksUpdated);
    return () => window.removeEventListener('driver-tasks-updated', onTasksUpdated);
  }, [fetchDashboard]);

  const handleLogout = () => {
    if (window.confirm('Apakah Anda yakin ingin keluar?')) {
      localStorage.removeItem('driver_token');
      localStorage.removeItem('driver_user');
      navigate('/login');
    }
  };
  const getGreeting = () => {
    const hour = new Date().getHours();
    if (hour < 11) return 'Selamat pagi';
    if (hour < 15) return 'Selamat siang';
    if (hour < 18) return 'Selamat sore';
    return 'Selamat malam';
  };
  const driverName = driverUser.name || 'Driver AQPA';
  const driverInitial = driverName.split(' ').filter(Boolean).map((part: string) => part.charAt(0)).join('').slice(0, 2).toUpperCase();
  const todayTasks: any[] = dashboardData?.today_tasks?.filter(
    (t: any) => !['failed', 'cancelled', 'terkendala'].includes(t.status?.toLowerCase() ?? '')
  ) ?? [];
  const activeTask = dashboardData?.active_task ?? null;
  const activeShift = dashboardData?.active_shift ?? null;
  const vehiclePlate = activeTask?.vehicle_plate_number || activeTask?.vehicle?.plate_number || activeShift?.vehicle_plate_number || (todayTasks.length > 0 ? todayTasks[0].vehicle_plate_number : null) || 'Belum Ada';
  const vehicleName = activeTask?.vehicle_name || activeTask?.vehicle?.vehicle_name || activeTask?.vehicle?.name || activeShift?.vehicle_name || (todayTasks.length > 0 ? todayTasks[0].vehicle_name : null) || '-';
  const totalTrips = dashboardData?.today_trips_count ?? todayTasks.length ?? 0;
  const completedTrips = dashboardData?.completed_trips_count ?? 0;
  const distance = Number(dashboardData?.distance_today ?? 0).toFixed(0);
  const rawOnTime = dashboardData?.performance?.on_time_percentage;
  const onTime = Math.min(Math.max(rawOnTime ?? 0, 0), 100);
  // Presentation only: no percentage when API omitted it or today's trip count is zero.
  const score = rawOnTime == null || !Number.isFinite(onTime) || (period === 'today' && Number(totalTrips) === 0 && onTime === 0) ? null : onTime;
  const scoreLabel = score == null ? '—' : `${score}%`;
  const openActiveTask = () => {
    if (activeTask) navigate(`/tasks/${activeTask.id}`);
    else alert('Belum ada penugasan aktif.');
  };
  const metrics = [
    { label: 'Tugas', value: totalTrips, Icon: FileText, tone: 'blue' },
    { label: 'Selesai', value: completedTrips, Icon: CheckCircle2, tone: 'success' },
    { label: 'Tepat waktu', value: scoreLabel, Icon: Clock, tone: 'warning' },
    { label: 'Jarak (km)', value: distance, Icon: Navigation, tone: 'violet' },
  ];
  const actions = [
    { label: 'Mulai Tugas', desc: 'Penugasan driver', Icon: PlayCircle, tone: 'blue', action: openActiveTask },
    { label: 'Update Status', desc: 'Progres perjalanan', Icon: FileText, tone: 'teal', action: openActiveTask },
    { label: 'Kendala', desc: 'Laporan insiden', Icon: AlertTriangle, tone: 'warning', action: () => alert('Fitur Laporkan Kendala sedang dipersiapkan.') },
    { label: 'Biaya / BBM', desc: 'Pengeluaran', Icon: Camera, tone: 'violet', action: () => setExpenseModalVisible(true) },
  ];

  return (
    <div className="aqd" data-aqd-theme={theme}>
      <header className="aqd-header">
        <div className="aqd-header-inner">
          <button type="button" className="aqd-icon-button" aria-label="Menu operasional" onClick={() => alert('Menu Operasional AQPA')}><Menu /></button>
          <div className="aqd-brand"><strong>AQPA<i /></strong><span>MOBILITY SYSTEM</span></div>
          <div className="aqd-header-actions">
            <div className="aqd-theme-switch" role="group" aria-label="Tema dashboard">
              <button type="button" aria-label="Light Mode" title="Light Mode" aria-pressed={theme === 'light'} onClick={() => setTheme('light')}><Sun /></button>
              <button type="button" aria-label="Dark Mode" title="Dark Mode" aria-pressed={theme === 'dark'} onClick={() => setTheme('dark')}><Moon /></button>
            </div>
            <button type="button" className="aqd-icon-button" aria-label="Notifikasi" onClick={() => setNotificationModalVisible(true)}><Bell />{todayTasks.some(t => t.status === 'assigned') && <span className="aqd-notification-dot" />}</button>
            <button type="button" className="aqd-icon-button aqd-logout" aria-label="Logout" title="Logout" onClick={handleLogout}><LogOut /></button>
          </div>
        </div>
      </header>

      <main className="aqd-main" aria-busy={loading || refreshing}>
        <div className="aqd-profile">
          <div className="aqd-avatar">{driverInitial}<span className={online ? 'is-online' : 'is-offline'} /></div>
          <div className="aqd-profile-text"><p>{getGreeting()},</p><h1>{driverName}</h1><span>{driverUser?.role?.name || 'Driver'}</span></div>
          <span className="aqd-online"><i className={online ? 'is-online' : 'is-offline'} />{online ? 'Online' : 'Offline'}</span>
        </div>

        {error && <div className="aqd-feedback" role="alert"><AlertTriangle /><span>{dashboardData ? 'Gagal memperbarui data. Menampilkan data terakhir.' : 'Dashboard belum dapat dimuat.'}</span><button type="button" onClick={fetchDashboard} disabled={refreshing}><RefreshCw /> Coba lagi</button></div>}
        {loading ? <div className="aqd-panel aqd-loading" role="status"><RefreshCw className="aqd-spin" /> Memuat dashboard...</div> : !dashboardData ? null : (
          <div className="aqd-layout">
            <div className="aqd-column aqd-column-primary">
              <section className="aqd-shift" aria-labelledby="aqd-shift-title">
                <div className="aqd-shift-head"><h2 id="aqd-shift-title"><span className="aqd-signal" />SHIFT CONTROL</h2><span className={`aqd-shift-status ${activeShift ? 'is-active' : ''}`}><i />{activeShift ? 'Sedang Aktif' : 'Belum Mulai'}</span></div>
                <div className="aqd-shift-display"><div className="aqd-shift-time"><ShiftTimer active={Boolean(activeShift)} startTime={activeShift?.start_time} /><p>Durasi shift hari ini</p></div><TruckIllustration /></div>
                <div className="aqd-vehicle"><span className="aqd-vehicle-icon"><Truck /></span><div><span>Kendaraan operasional</span><strong>{vehiclePlate === 'Belum Ada' ? 'Belum ditetapkan' : vehiclePlate}</strong>{vehicleName !== '-' && <small>{vehicleName}</small>}</div></div>
                {activeShift && <div className="aqd-shift-details"><div><span>Waktu mulai</span><strong>{activeShift.start_time ? new Date(activeShift.start_time).toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' }) + ' WIB' : '-'}</strong></div><div><span>Odo awal</span><strong>{activeShift.start_odometer || 0} KM</strong></div><div><span>Kendaraan shift</span><strong>{activeShift.vehicle_plate_number || '-'}</strong></div></div>}
                <button type="button" className={`aqd-primary-button ${activeShift ? 'aqd-end-shift' : ''}`} onClick={() => activeShift ? setClockOutModalVisible(true) : setClockInModalVisible(true)}>{activeShift ? <LogOut /> : <Power />}<span>{activeShift ? 'Clock Out · Akhiri Shift' : 'Clock In · Mulai Shift'}</span><ArrowRight /></button>
                <p className="aqd-shift-hint">{activeShift ? 'Akhiri shift setelah menyelesaikan aktivitas.' : 'Mulai shift dan lakukan pemeriksaan kendaraan.'}</p>
              </section>

              {activeTask && <section className="aqd-panel aqd-active-task">
                <div className="aqd-section-head"><h2>Penugasan aktif</h2><StatusBadge status={activeTask.status} /></div>
                <div className="aqd-task-meta"><span>{activeTask.reference_number || `TRIP-${activeTask.id}`}</span><span className="aqd-badge aqd-tone-violet">{activeTask.task_type === 'pickup' ? 'PICKUP' : 'Distribusi'}</span></div>
                <h3>{activeTask.pickup_name || activeTask.destination || 'Pengiriman Barang Logistik'}</h3>
                <div className="aqd-route"><div className="aqd-route-point"><i /><div><span>Dari</span><strong>{activeTask.pickup_name || 'Lokasi Pickup'}</strong><p>{activeTask.pickup_location || '-'}</p></div></div><div className="aqd-route-point"><MapPin /><div><span>Ke</span><strong>Tujuan</strong><p>{activeTask.destination || '-'}</p></div></div></div>
                <button type="button" className="aqd-primary-button aqd-route-button" onClick={openActiveTask}><Navigation /><span>Lihat Rute &amp; Detail Tugas</span><ArrowRight /></button>
              </section>}

              <section className="aqd-summary"><div className="aqd-section-head"><h2>Ringkasan hari ini</h2><span className="aqd-date"><Calendar />{new Date().toLocaleDateString('id-ID', { day: 'numeric', month: 'short' })}</span></div>
                <div className="aqd-panel aqd-metrics">{metrics.map(({ label, value, Icon, tone }) => <div key={label} className={`aqd-metric aqd-tone-${tone}`}><Icon /><strong>{value}</strong><span>{label}</span></div>)}</div>
              </section>
              <section className="aqd-quick"><div className="aqd-section-head"><h2>Aksi cepat</h2></div><div className="aqd-action-grid">{actions.map(({ label, desc, Icon, tone, action }) => <button type="button" className={`aqd-action aqd-panel aqd-tone-${tone}`} key={label} onClick={action}><span className="aqd-action-top"><span className="aqd-action-icon"><Icon /></span><ArrowUpRight className="aqd-action-arrow" /></span><span className="aqd-action-label">{label}</span><span className="aqd-action-desc">{desc}</span></button>)}</div></section>
            </div>
            <div className="aqd-column aqd-column-secondary">
              <section className="aqd-schedule"><div className="aqd-section-head"><h2>Jadwal perjalanan</h2><button type="button" className="aqd-text-button" onClick={() => navigate('/tasks')}>Lihat semua <ChevronRight /></button></div>
                <div className="aqd-panel aqd-schedule-list">{todayTasks.length > 0 ? todayTasks.map((task, idx) => <button type="button" key={task.id ?? idx} className="aqd-task-row" onClick={() => navigate(`/tasks/${task.id}`)}><span className="aqd-task-date"><strong>{task.dispatch_date ? new Date(task.dispatch_date).getDate() : idx + 1}</strong><small>{task.dispatch_date ? new Date(task.dispatch_date).toLocaleString('id-ID', { month: 'short' }) : 'Hari'}</small></span><span className="aqd-task-info"><strong>{task.pickup_name || task.destination || 'Pengiriman Barang'}</strong><span className="aqd-task-destination">{task.destination || task.pickup_location || '-'}</span><span className="aqd-task-meta"><StatusBadge status={task.status} /><span>{task.reference_number || `TSK-${task.id}`}</span></span></span><ChevronRight className="aqd-task-arrow" /></button>) : <div className="aqd-empty"><span className="aqd-empty-icon"><Calendar /></span><div><strong>Belum ada jadwal tugas</strong><p>Menunggu penugasan dari admin.</p></div></div>}</div>
              </section>
              <section className="aqd-panel aqd-performance"><div className="aqd-section-head aqd-performance-head"><h2><Award />Performa driver</h2></div><div className="aqd-period" role="group" aria-label="Periode performa">{PERIODS.map(p => <button type="button" key={p.value} aria-pressed={period === p.value} disabled={refreshing} onClick={() => setPeriod(p.value)}>{p.label}</button>)}</div>
                <div className="aqd-performance-body"><PerformanceGauge score={score} /><dl className="aqd-performance-details"><div><dt><CheckCircle2 className="aqd-tone-success" />Penyelesaian</dt><dd>{completedTrips} / {totalTrips}</dd></div><div><dt><Clock className="aqd-tone-blue" />Ketepatan waktu</dt><dd>{scoreLabel}</dd></div><div><dt><AlertTriangle className="aqd-tone-warning" />Kendala</dt><dd>{dashboardData?.performance?.kendala_trip || 0}</dd></div><div><dt><Navigation className="aqd-tone-violet" />Jarak tempuh</dt><dd>{distance} km</dd></div></dl></div>
                {score == null && <p className="aqd-performance-note">Belum tersedia data untuk penilaian performa.</p>}
              </section>
            </div>
          </div>
        )}
      </main>

      <div className="aqd-bottom-nav"><BottomNav /></div>
      <ClockInModal visible={isClockInModalVisible} onClose={() => setClockInModalVisible(false)} onSuccess={fetchDashboard} assignedVehicle={`${vehiclePlate} - ${vehicleName}`} />
      <ClockOutModal visible={isClockOutModalVisible} onClose={() => setClockOutModalVisible(false)} onSuccess={fetchDashboard} />
      <ExpenseModal visible={isExpenseModalVisible} onClose={() => setExpenseModalVisible(false)} onSuccess={fetchDashboard} />
      <NotificationModal visible={isNotificationModalVisible} onClose={() => setNotificationModalVisible(false)} tasks={todayTasks} />
    </div>
  );
};
