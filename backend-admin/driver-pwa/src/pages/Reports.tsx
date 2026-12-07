import React, { useCallback, useEffect, useMemo, useState } from 'react';
import { useNavigate } from 'react-router-dom';
import api from '../services/api';
import { ArrowLeft, Bell, Calendar, ChevronLeft, ChevronRight, Clock, FileText, FolderOpen, Loader2, Moon, RefreshCw, Search, SlidersHorizontal, Sun, Truck, Wallet, X, AlertCircle } from 'lucide-react';
import { BottomNav } from '../components/BottomNav';
import { TopBar } from '../components/TopBar';
import './DriverReports.css';

// UI contract only: adapt the real API response in the existing report container.
export type ReportId = string | number;
export interface ReportSummary {
  id: ReportId;
  reference: string;
  title?: string | null;
  assignmentStatus?: string | null;
  vehiclePlate?: string | null;
  driverName?: string | null;
  destinationCount?: number | null;
  assignmentDateLabel?: string | null;
  assignmentTimeLabel?: string | null;
}
export interface ReportsPageProps {
  reports?: readonly ReportSummary[];
  totalReports?: number;
  loading?: boolean;
  error?: string | null;
  onOpenReport?: (id: ReportId) => void;
  onRefresh?: () => void;
  onOpenNotifications?: () => void;
  onOpenMenu?: () => void;
}
const THEME_KEY = 'aqpa_driver_dashboard_theme';
export function useReportTheme() {
  const [theme, setTheme] = useState<'light' | 'dark'>(() => {
    try { return localStorage.getItem(THEME_KEY) === 'dark' ? 'dark' : 'light'; } catch { return 'light'; }
  });
  useEffect(() => { try { localStorage.setItem(THEME_KEY, theme); } catch { /* storage optional */ } }, [theme]);
  return { theme, toggleTheme: () => setTheme(v => v === 'dark' ? 'light' : 'dark') };
}
export function ReportHeader({theme,toggleTheme,title,onBack,onRefresh,onOpenNotifications,onOpenMenu}: {theme:'light'|'dark';toggleTheme:()=>void;title?:string;onBack?:()=>void;onRefresh?:()=>void;onOpenNotifications?:()=>void;onOpenMenu?:()=>void}) {
  return <header className="aqr-header"><div className="aqr-header-inner">
    {onBack && <button className="aqr-icon-button" type="button" onClick={onBack} aria-label="Kembali"><ArrowLeft/></button>}
    {!onBack && onOpenMenu && <button className="aqr-icon-button" type="button" onClick={onOpenMenu} aria-label="Menu"><SlidersHorizontal/></button>}
    <div className="aqr-brand">{title ? <strong className="aqr-header-title">{title}</strong> : <strong>AQPA<i/></strong>}<small>{title ? 'AQPA · MOBILITY SYSTEM' : 'MOBILITY SYSTEM'}</small></div>
    {onRefresh && <button type="button" className="aqr-icon-button" aria-label="Muat ulang" onClick={onRefresh}><RefreshCw/></button>}
    {onOpenNotifications && <button type="button" className="aqr-icon-button" aria-label="Notifikasi" onClick={onOpenNotifications}><Bell/></button>}
    <button type="button" className="aqr-icon-button aqr-theme-button" aria-label={theme==='dark'?'Aktifkan Light Mode':'Aktifkan Dark Mode'} onClick={toggleTheme}>{theme==='dark'?<Moon/>:<Sun/>}</button>
  </div></header>;
}
export const reportText = (value: string | number | null | undefined) => value == null || String(value).trim() === '' ? '—' : String(value);
export function reportStatus(value?: string | null) {
  switch (value?.trim().toLowerCase()) {
    case 'assigned': case 'waiting': case 'menunggu': return {label:'Menunggu',tone:'amber'};
    case 'on_route': case 'in_progress': case 'berjalan': return {label:'Berjalan',tone:'blue'};
    case 'delivered': case 'completed': case 'selesai': return {label:'Selesai',tone:'green'};
    case 'pending': case 'tertunda': return {label:'Tertunda',tone:'amber'};
    case 'failed': case 'cancelled': case 'terkendala': return {label:reportText(value),tone:'red'};
    default: return {label:reportText(value),tone:'neutral'};
  }
}
const PAGE_SIZE = 20;
const EMPTY_REPORTS: readonly ReportSummary[] = [];
export const ReportsPage: React.FC<ReportsPageProps> = ({reports,totalReports,loading=false,error,onOpenReport,onRefresh,onOpenNotifications,onOpenMenu}) => {
  const navigate = useNavigate();
  const [autoReports, setAutoReports] = useState<ReportSummary[] | undefined>(undefined);
  const [autoTotal, setAutoTotal] = useState<number | undefined>(undefined);
  const [autoLoading, setAutoLoading] = useState(false);
  const [autoError, setAutoError] = useState<string | null>(null);
  const [shifts, setShifts] = useState<any[]>([]);
  const [tasksByShift, setTasksByShift] = useState<Record<string, any[]>>({});
  const [selectedShift, setSelectedShift] = useState<any | null>(null);
  const [previewPhoto, setPreviewPhoto] = useState<{ url: string; label: string } | null>(null);

  const fetchAutoReports = useCallback(async () => {
    if (reports !== undefined) return;
    setAutoLoading(true);
    setAutoError(null);
    try {
      const [shiftsRes, tasksRes] = await Promise.all([
        api.get('/driver/recent-shifts', { params: { _t: Date.now() } }),
        api.get('/pickup', { params: { _t: Date.now() } }),
      ]);
      const shiftRows = Array.isArray(shiftsRes.data?.data) ? shiftsRes.data.data : (Array.isArray(shiftsRes.data) ? shiftsRes.data : []);
      const taskRows = Array.isArray(tasksRes.data?.data) ? tasksRes.data.data : [];

      const grouped: Record<string, any[]> = {};
      shiftRows.forEach((s: any) => {
        if (Array.isArray(s.tasks) && s.tasks.length > 0) {
          grouped[String(s.id)] = s.tasks;
        }
      });
      taskRows.forEach((t: any) => {
        const sid = String(t.shift_id || '');
        if (!sid) return;
        if (!grouped[sid]) grouped[sid] = [];
        const idx = grouped[sid].findIndex((existing: any) => String(existing.id) === String(t.id));
        if (idx >= 0) {
          grouped[sid][idx] = { ...grouped[sid][idx], ...t };
        } else {
          grouped[sid].push(t);
        }
      });

      setShifts(shiftRows);
      setTasksByShift(grouped);

      const mapped: ReportSummary[] = shiftRows.map((s: any) => {
        const checkIn = s.check_in_at || s.start_time;
        const checkOut = s.check_out_at || s.end_time;
        const inDate = checkIn ? new Date(checkIn) : null;
        const outDate = checkOut ? new Date(checkOut) : null;
        const inTime = inDate && !isNaN(inDate.getTime()) ? inDate.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' }) : '—';
        const outTime = outDate && !isNaN(outDate.getTime()) ? outDate.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' }) : 'Aktif';
        let durasi = '—';
        if (inDate && outDate && !isNaN(inDate.getTime()) && !isNaN(outDate.getTime())) {
          const mins = Math.max(0, Math.round((outDate.getTime() - inDate.getTime()) / 60000));
          const h = Math.floor(mins / 60);
          const m = mins % 60;
          durasi = `${h}j ${m}m`;
        }
        const odoStart = s.start_odometer != null ? Number(s.start_odometer) : null;
        const odoEnd = s.end_odometer != null ? Number(s.end_odometer) : null;
        const totalKm = odoStart != null && odoEnd != null ? `${Math.max(0, odoEnd - odoStart).toLocaleString('id-ID')} km` : '—';
        const shiftTasks = grouped[String(s.id)] || [];

        return {
          id: s.id,
          reference: `Shift ${inDate && !isNaN(inDate.getTime()) ? inDate.toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric' }) : ''}`,
          title: `Odo: ${odoStart != null ? odoStart.toLocaleString('id-ID') : '—'} → ${odoEnd != null ? odoEnd.toLocaleString('id-ID') : '—'} km (${totalKm})`,
          assignmentStatus: checkOut ? 'completed' : 'on_route',
          vehiclePlate: s.vehicle_plate_number || s.vehicle?.plate_number || null,
          driverName: s.driver?.name || null,
          destinationCount: shiftTasks.length,
          assignmentDateLabel: `${inTime} → ${outTime}`,
          assignmentTimeLabel: `Durasi: ${durasi}`,
        };
      });
      setAutoReports(mapped);
      setAutoTotal(mapped.length);
    } catch (err: any) {
      setAutoError(err?.response?.data?.message || 'Gagal memuat daftar laporan shift.');
    } finally {
      setAutoLoading(false);
    }
  }, [reports]);

  useEffect(() => {
    if (reports === undefined) {
      fetchAutoReports();
    }
  }, [reports, fetchAutoReports]);

  const effectiveReports = reports ?? autoReports;
  const effectiveTotal = totalReports ?? autoTotal;
  const effectiveLoading = reports !== undefined ? loading : autoLoading;
  const effectiveError = reports !== undefined ? error : autoError;
  const effectiveRefresh = onRefresh ?? (reports === undefined ? fetchAutoReports : undefined);
  const effectiveOpenReport = onOpenReport ?? ((id: ReportId) => {
    const found = shifts.find((s: any) => String(s.id) === String(id));
    if (found) {
      setSelectedShift(found);
    }
  });

  const {theme,toggleTheme} = useReportTheme();
  const [search,setSearch] = useState('');
  const [vehicle,setVehicle] = useState('');
  const [showFilter,setShowFilter] = useState(false);
  const [page,setPage] = useState(1);
  const records = effectiveReports ?? EMPTY_REPORTS;
  const vehicles = useMemo(()=>Array.from(new Set(records.map(r=>r.vehiclePlate).filter((v):v is string=>!!v))).sort(),[records]);
  const filtered = useMemo(()=>records.filter(r=>(!vehicle||r.vehiclePlate===vehicle)&&[r.reference,r.title,r.vehiclePlate,r.driverName].some(v=>String(v??'').toLowerCase().includes(search.trim().toLowerCase()))),[records,vehicle,search]);
  const pages = Math.max(1,Math.ceil(filtered.length/PAGE_SIZE));
  const safePage = Math.min(page,pages);
  const total = effectiveTotal ?? effectiveReports?.length;
  const reset = () => {setSearch('');setVehicle('');setPage(1);};

  if (selectedShift) {
    const shiftTasks = tasksByShift[String(selectedShift.id)] || [];
    const checkIn = selectedShift.check_in_at || selectedShift.start_time;
    const checkOut = selectedShift.check_out_at || selectedShift.end_time;
    const inDate = checkIn ? new Date(checkIn) : null;
    const outDate = checkOut ? new Date(checkOut) : null;
    const odoStart = selectedShift.start_odometer != null ? Number(selectedShift.start_odometer) : null;
    const odoEnd = selectedShift.end_odometer != null ? Number(selectedShift.end_odometer) : null;
    const totalKm = odoStart != null && odoEnd != null ? `${Math.max(0, odoEnd - odoStart).toLocaleString('id-ID')} km` : '—';

    const resolvePhotoUrl = (path?: string | null) => {
      if (!path) return null;
      if (path.startsWith('http://') || path.startsWith('https://') || path.startsWith('data:')) return path;
      return path.startsWith('/') ? path : `/storage/${path.replace(/^storage\//, '')}`;
    };

    const shiftPhotos: { url: string; label: string }[] = [];
    const addPhoto = (raw: string | null | undefined, label: string) => {
      const url = resolvePhotoUrl(raw);
      if (url && !shiftPhotos.some((p) => p.url === url)) {
        shiftPhotos.push({ url, label });
      }
    };

    addPhoto(selectedShift.start_evidence_photo || selectedShift.start_odometer_photo || selectedShift.check_in_photo || selectedShift.start_photo, 'Foto Awal Shift');
    addPhoto(selectedShift.vehicle_photo_in, 'Foto Kendaraan (Masuk)');
    if (Array.isArray(selectedShift.attachments)) {
      for (const att of selectedShift.attachments) {
        addPhoto(att.file_url || att.url || att.file_path || att.path, 'Foto Shift');
      }
    }

    for (const t of shiftTasks) {
      const ref = t.reference_number || t.po_number || t.so_number || t.do_number || `Tugas #${String(t.id).slice(0, 6)}`;
      addPhoto(t.proof_photo, `Bukti ${ref}`);
      addPhoto(t.pickup_photo, `Pickup ${ref}`);
      addPhoto(t.delivery_photo, `Delivery ${ref}`);
      if (Array.isArray(t.attachments)) {
        for (const att of t.attachments) {
          addPhoto(att.file_url || att.url || att.file_path || att.path, att.label || `Lampiran ${ref}`);
        }
      }
    }

    addPhoto(selectedShift.end_evidence_photo || selectedShift.end_odometer_photo || selectedShift.check_out_photo || selectedShift.end_photo, 'Foto Clock Out');
    addPhoto(selectedShift.vehicle_photo_out, 'Foto Kendaraan (Keluar)');

    return <div className="aqr aqr-list-page" data-aqr-theme={theme}>
      <ReportHeader theme={theme} toggleTheme={toggleTheme} title="Detail Shift" onBack={() => setSelectedShift(null)} onRefresh={effectiveRefresh}/>
      <main className="aqr-main">
        <section className="aqr-cockpit" aria-label="Ringkasan shift">
          <div className="aqr-cockpit-head"><span><Clock/> RINGKASAN SHIFT</span><small>{inDate && !isNaN(inDate.getTime()) ? inDate.toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric' }) : '—'}</small></div>
          <div className="aqr-overview"><div><strong>{totalKm}</strong><p>Odo: {odoStart != null ? odoStart.toLocaleString('id-ID') : '—'} → {odoEnd != null ? odoEnd.toLocaleString('id-ID') : '—'} km</p></div></div>
          <div className="aqr-overview-types">
            <span><Clock/>{inDate && !isNaN(inDate.getTime()) ? inDate.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' }) : '—'} → {outDate && !isNaN(outDate.getTime()) ? outDate.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' }) : 'Aktif'}</span>
            <span><Truck/>{selectedShift.vehicle_plate_number || selectedShift.vehicle?.plate_number || '—'}</span>
            <span><FileText/>{shiftTasks.length} Tugas</span>
          </div>
        </section>
        <div className="aqr-section-head"><h2>Daftar Tugas di Shift Ini</h2><small>{shiftTasks.length} tugas</small></div>
        {shiftTasks.length === 0 ? (
          <div className="aqr-panel aqr-empty"><FileText/><h2>Belum ada tugas</h2><p>Tidak ada tugas yang tercatat pada shift ini.</p></div>
        ) : (
          <div className="aqr-list">
            {shiftTasks.map((t: any) => {
              const tOdoStart = t.start_odometer != null ? Number(t.start_odometer).toLocaleString('id-ID') : '—';
              const tOdoEnd = (t.completed_odometer ?? t.end_odometer) != null ? Number(t.completed_odometer ?? t.end_odometer).toLocaleString('id-ID') : '—';
              const st = reportStatus(t.status);
              return (
                <button type="button" className="aqr-panel aqr-report-card" key={t.id} onClick={() => navigate(`/tasks/${t.id}?tab=report`)}>
                  <div className="aqr-card-main">
                    <span className="aqr-type-icon"><Truck/></span>
                    <span className="aqr-card-ref">
                      <strong>{t.reference_number || t.po_number || t.so_number || t.sales_order?.so_number || t.reference || t.do_number || `TRP-${String(t.id).slice(0, 8)}`}</strong>
                      <small>{t.pickup_name || 'Asal'} → {t.destination || 'Tujuan'}</small>
                      <span className="aqr-card-vehicle">Odo: {tOdoStart} → {tOdoEnd} km</span>
                    </span>
                    <ChevronRight className="aqr-chevron"/>
                  </div>
                  <div className="aqr-card-meta">
                    <span className={`aqt-badge aqt-${st.tone}`} style={{fontSize:'11px',padding:'2px 8px'}}>{st.label}</span>
                  </div>
                </button>
              );
            })}
          </div>
        )}
        <div className="aqr-section-head"><h2>Dokumentasi Foto Shift</h2><small>{shiftPhotos.length} foto</small></div>
        <div className="aqr-panel" style={{ padding: '12px', marginBottom: '16px' }}>
          {shiftPhotos.length === 0 ? (
            <p style={{ margin: 0, fontSize: '13px', opacity: 0.75, textAlign: 'center', padding: '8px 0' }}>Belum ada foto yang diunggah pada shift ini.</p>
          ) : (
            <div style={{ display: 'grid', gridTemplateColumns: 'repeat(auto-fill, minmax(96px, 1fr))', gap: '10px' }}>
              {shiftPhotos.map((p, idx) => (
                <button
                  key={idx}
                  type="button"
                  onClick={() => setPreviewPhoto(p)}
                  style={{ display: 'flex', flexDirection: 'column', gap: '4px', background: 'transparent', border: 'none', padding: 0, textAlign: 'left', cursor: 'pointer', color: 'inherit' }}
                >
                  <img src={p.url} alt={p.label} loading="lazy" style={{ width: '100%', height: '84px', objectFit: 'cover', borderRadius: '8px', border: '1px solid var(--aqr-line, #e2e8f0)' }} />
                  <span style={{ fontSize: '11px', lineHeight: 1.2, opacity: 0.85, overflow: 'hidden', textOverflow: 'ellipsis', whiteSpace: 'nowrap', width: '100%' }}>{p.label}</span>
                </button>
              ))}
            </div>
          )}
        </div>
      </main>
      <div className="aqr-bottom-nav"><BottomNav/></div>
      {previewPhoto && (
        <div
          role="dialog"
          aria-modal="true"
          aria-label={previewPhoto.label}
          onClick={() => setPreviewPhoto(null)}
          style={{ position: 'fixed', inset: 0, zIndex: 9999, background: 'rgba(15, 23, 42, 0.85)', display: 'flex', flexDirection: 'column', alignItems: 'center', justifyContent: 'center', padding: '16px' }}
        >
          <div onClick={(e) => e.stopPropagation()} style={{ width: '100%', maxWidth: '540px', background: 'var(--aqr-surface, #ffffff)', borderRadius: '14px', overflow: 'hidden', boxShadow: '0 20px 50px rgba(0,0,0,0.35)' }}>
            <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between', padding: '12px 16px', borderBottom: '1px solid var(--aqr-line, #e2e8f0)' }}>
              <strong style={{ fontSize: '14px', overflow: 'hidden', textOverflow: 'ellipsis', whiteSpace: 'nowrap' }}>{previewPhoto.label}</strong>
              <button type="button" aria-label="Tutup foto" onClick={() => setPreviewPhoto(null)} style={{ background: 'transparent', border: 'none', cursor: 'pointer', padding: '4px', display: 'flex', alignItems: 'center', color: 'inherit' }}>
                <X size={20} />
              </button>
            </div>
            <div style={{ padding: '12px', display: 'flex', justifyContent: 'center', background: '#0f172a' }}>
              <img src={previewPhoto.url} alt={previewPhoto.label} style={{ maxWidth: '100%', maxHeight: '70vh', objectFit: 'contain', borderRadius: '8px' }} />
            </div>
            <div style={{ padding: '10px 16px', display: 'flex', justifyContent: 'flex-end', borderTop: '1px solid var(--aqr-line, #e2e8f0)' }}>
              <button type="button" className="aqr-button aqr-secondary" onClick={() => setPreviewPhoto(null)}>Tutup</button>
            </div>
          </div>
        </div>
      )}
    </div>;
  }
  return <div className="aqr aqr-list-page" data-aqr-theme={theme}>
    <TopBar theme={theme} setTheme={v => { if (v !== theme) toggleTheme(); }} onOpenNotifications={onOpenNotifications} />
    <main className="aqr-main">
      <div className="aqr-page-title"><div><h1>Laporan</h1><p>Dokumentasi dan aktivitas operasional driver.</p></div><span className="aqr-title-icon"><FileText/></span></div>
      <section className="aqr-cockpit" aria-label="Ringkasan laporan">
        <div className="aqr-cockpit-head"><span><FileText/> REPORT OVERVIEW</span><small>{effectiveTotal!=null?'Total server':'Data diterima'}</small></div>
        <div className="aqr-overview"><div><strong>{reportText(total)}</strong><p>Total laporan penugasan</p></div><svg aria-hidden="true" viewBox="0 0 100 84"><rect x="14" y="15" width="51" height="61" rx="6" fill="#1b3f68" stroke="#5078a8"/><path d="M28 7H59L80 28V71A5 5 0 0 1 75 76H28A5 5 0 0 1 23 71V12A5 5 0 0 1 28 7Z" fill="#274e7d" stroke="#88b4e9"/><path d="M59 7V28H80M35 37H67M35 45H67M35 53H55" fill="none" stroke="#a9c4e6" strokeWidth="2" strokeLinecap="round"/><circle cx="77" cy="65" r="16" fill="#166654" stroke="#62dab4"/><path d="M69 65L75 71L85 59" stroke="#a2f3d5" strokeWidth="2.5" fill="none" strokeLinecap="round" strokeLinejoin="round"/></svg></div>
        <div className="aqr-overview-types"><span><Truck/>Operasional</span><span><Wallet/>Keuangan</span><span><FolderOpen/>Dokumentasi</span></div>
      </section>
      <div className="aqr-section-head"><h2>Daftar laporan</h2><small>{effectiveReports?`${filtered.length} laporan`: '—'}</small></div>
      <div className="aqr-toolbar"><div className="aqr-search"><Search/><input type="search" aria-label="Cari laporan" placeholder="Cari DO atau kendaraan..." value={search} onChange={e=>{setSearch(e.target.value);setPage(1);}}/>{search&&<button type="button" aria-label="Hapus pencarian" onClick={()=>{setSearch('');setPage(1);}}><X/></button>}</div><button type="button" className="aqr-button aqr-secondary" aria-expanded={showFilter} onClick={()=>setShowFilter(v=>!v)}><SlidersHorizontal/> Filter{vehicle?' (1)':''}</button></div>
      {showFilter&&<section className="aqr-panel aqr-filter"><label htmlFor="aqr-vehicle">Kendaraan</label><select id="aqr-vehicle" value={vehicle} onChange={e=>{setVehicle(e.target.value);setPage(1);}}><option value="">Semua kendaraan</option>{vehicles.map(v=><option key={v} value={v}>{v}</option>)}</select><button type="button" className="aqr-text-button" onClick={reset}>Reset filter</button></section>}
      {effectiveTotal!=null&&effectiveTotal>records.length&&<p className="aqr-hint">Pencarian dan filter berlaku pada {records.length} laporan yang telah dimuat.</p>}
      {effectiveLoading?<div className="aqr-panel aqr-empty" role="status"><Loader2 className="aqr-spin"/><p>Memuat laporan...</p></div>:effectiveError?<div className="aqr-panel aqr-empty" role="alert"><AlertCircle/><h2>Laporan tidak dapat dimuat</h2><p>{effectiveError}</p>{effectiveRefresh&&<button className="aqr-button aqr-secondary" onClick={effectiveRefresh}>Coba lagi</button>}</div>:!effectiveReports?<div className="aqr-panel aqr-empty"><FileText/><h2>Data laporan belum terhubung</h2><p>Hubungkan data dari halaman laporan existing.</p></div>:!filtered.length?<div className="aqr-panel aqr-empty"><FileText/><h2>Tidak ada laporan</h2><p>{search||vehicle?'Tidak ada laporan yang sesuai dengan filter.':'Belum ada laporan yang tersedia.'}</p>{(search||vehicle)&&<button className="aqr-button aqr-secondary" onClick={reset}>Reset filter</button>}</div>:<>
        <div className="aqr-list">{filtered.slice((safePage-1)*PAGE_SIZE,safePage*PAGE_SIZE).map(r=><button type="button" className="aqr-panel aqr-report-card" key={r.id} onClick={()=>effectiveOpenReport(r.id)} aria-label={`Lihat laporan ${r.reference}`}>
          <div className="aqr-card-main"><span className="aqr-type-icon"><FileText/></span><span className="aqr-card-ref"><strong>{reportText(r.reference)}</strong><small>{r.title||'Penugasan Driver'}</small><span className="aqr-card-vehicle"><Truck/>{reportText(r.vehiclePlate)}<span className="aqr-dot"/> {r.destinationCount==null?'—':`${r.destinationCount} Titik tujuan`}</span></span><ChevronRight className="aqr-chevron"/></div>
          <div className="aqr-card-meta"><span><Calendar/>{reportText(r.assignmentDateLabel)}</span><span><Clock/>{reportText(r.assignmentTimeLabel)}</span></div>
        </button>)}</div>
        {pages>1&&<nav className="aqr-pagination" aria-label="Halaman laporan"><button className="aqr-icon-button" type="button" disabled={safePage===1} onClick={()=>setPage(safePage-1)} aria-label="Halaman sebelumnya"><ChevronLeft/></button><span>Halaman {safePage} / {pages}</span><button className="aqr-icon-button" type="button" disabled={safePage===pages} onClick={()=>setPage(safePage+1)} aria-label="Halaman berikutnya"><ChevronRight/></button></nav>}
      </>}
    </main>
    <div className="aqr-bottom-nav"><BottomNav/></div>
  </div>;
};
