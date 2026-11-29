import React, { useEffect, useMemo, useState } from 'react';
import { ArrowLeft, Bell, Calendar, ChevronLeft, ChevronRight, Clock, FileText, FolderOpen, Loader2, Moon, RefreshCw, Search, SlidersHorizontal, Sun, Truck, Wallet, X, AlertCircle } from 'lucide-react';
import { BottomNav } from '../components/BottomNav';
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
  const {theme,toggleTheme} = useReportTheme();
  const [search,setSearch] = useState('');
  const [vehicle,setVehicle] = useState('');
  const [showFilter,setShowFilter] = useState(false);
  const [page,setPage] = useState(1);
  const records = reports ?? EMPTY_REPORTS;
  const vehicles = useMemo(()=>Array.from(new Set(records.map(r=>r.vehiclePlate).filter((v):v is string=>!!v))).sort(),[records]);
  const filtered = useMemo(()=>records.filter(r=>(!vehicle||r.vehiclePlate===vehicle)&&[r.reference,r.title,r.vehiclePlate,r.driverName].some(v=>String(v??'').toLowerCase().includes(search.trim().toLowerCase()))),[records,vehicle,search]);
  const pages = Math.max(1,Math.ceil(filtered.length/PAGE_SIZE));
  const safePage = Math.min(page,pages);
  const total = totalReports ?? reports?.length;
  const reset = () => {setSearch('');setVehicle('');setPage(1);};
  return <div className="aqr aqr-list-page" data-aqr-theme={theme}>
    <ReportHeader theme={theme} toggleTheme={toggleTheme} onRefresh={onRefresh} onOpenNotifications={onOpenNotifications} onOpenMenu={onOpenMenu}/>
    <main className="aqr-main">
      <div className="aqr-page-title"><div><h1>Laporan</h1><p>Dokumentasi dan aktivitas operasional driver.</p></div><span className="aqr-title-icon"><FileText/></span></div>
      <section className="aqr-cockpit" aria-label="Ringkasan laporan">
        <div className="aqr-cockpit-head"><span><FileText/> REPORT OVERVIEW</span><small>{totalReports!=null?'Total server':'Data diterima'}</small></div>
        <div className="aqr-overview"><div><strong>{reportText(total)}</strong><p>Total laporan penugasan</p></div><svg aria-hidden="true" viewBox="0 0 100 84"><rect x="14" y="15" width="51" height="61" rx="6" fill="#1b3f68" stroke="#5078a8"/><path d="M28 7H59L80 28V71A5 5 0 0 1 75 76H28A5 5 0 0 1 23 71V12A5 5 0 0 1 28 7Z" fill="#274e7d" stroke="#88b4e9"/><path d="M59 7V28H80M35 37H67M35 45H67M35 53H55" fill="none" stroke="#a9c4e6" strokeWidth="2" strokeLinecap="round"/><circle cx="77" cy="65" r="16" fill="#166654" stroke="#62dab4"/><path d="M69 65L75 71L85 59" stroke="#a2f3d5" strokeWidth="2.5" fill="none" strokeLinecap="round" strokeLinejoin="round"/></svg></div>
        <div className="aqr-overview-types"><span><Truck/>Operasional</span><span><Wallet/>Keuangan</span><span><FolderOpen/>Dokumentasi</span></div>
      </section>
      <div className="aqr-section-head"><h2>Daftar laporan</h2><small>{reports?`${filtered.length} laporan`: '—'}</small></div>
      <div className="aqr-toolbar"><div className="aqr-search"><Search/><input type="search" aria-label="Cari laporan" placeholder="Cari DO atau kendaraan..." value={search} onChange={e=>{setSearch(e.target.value);setPage(1);}}/>{search&&<button type="button" aria-label="Hapus pencarian" onClick={()=>{setSearch('');setPage(1);}}><X/></button>}</div><button type="button" className="aqr-button aqr-secondary" aria-expanded={showFilter} onClick={()=>setShowFilter(v=>!v)}><SlidersHorizontal/> Filter{vehicle?' (1)':''}</button></div>
      {showFilter&&<section className="aqr-panel aqr-filter"><label htmlFor="aqr-vehicle">Kendaraan</label><select id="aqr-vehicle" value={vehicle} onChange={e=>{setVehicle(e.target.value);setPage(1);}}><option value="">Semua kendaraan</option>{vehicles.map(v=><option key={v} value={v}>{v}</option>)}</select><button type="button" className="aqr-text-button" onClick={reset}>Reset filter</button></section>}
      {totalReports!=null&&totalReports>records.length&&<p className="aqr-hint">Pencarian dan filter berlaku pada {records.length} laporan yang telah dimuat.</p>}
      {loading?<div className="aqr-panel aqr-empty" role="status"><Loader2 className="aqr-spin"/><p>Memuat laporan...</p></div>:error?<div className="aqr-panel aqr-empty" role="alert"><AlertCircle/><h2>Laporan tidak dapat dimuat</h2><p>{error}</p>{onRefresh&&<button className="aqr-button aqr-secondary" onClick={onRefresh}>Coba lagi</button>}</div>:!reports?<div className="aqr-panel aqr-empty"><FileText/><h2>Data laporan belum terhubung</h2><p>Hubungkan data dari halaman laporan existing.</p></div>:!filtered.length?<div className="aqr-panel aqr-empty"><FileText/><h2>Tidak ada laporan</h2><p>{search||vehicle?'Tidak ada laporan yang sesuai dengan filter.':'Belum ada laporan yang tersedia.'}</p>{(search||vehicle)&&<button className="aqr-button aqr-secondary" onClick={reset}>Reset filter</button>}</div>:<>
        <div className="aqr-list">{filtered.slice((safePage-1)*PAGE_SIZE,safePage*PAGE_SIZE).map(r=><button type="button" className="aqr-panel aqr-report-card" key={r.id} onClick={()=>onOpenReport?.(r.id)} disabled={!onOpenReport} aria-label={`Lihat laporan ${r.reference}`}>
          <div className="aqr-card-main"><span className="aqr-type-icon"><FileText/></span><span className="aqr-card-ref"><strong>{reportText(r.reference)}</strong><small>{r.title||'Penugasan Driver'}</small><span className="aqr-card-vehicle"><Truck/>{reportText(r.vehiclePlate)}<span className="aqr-dot"/> {r.destinationCount==null?'—':`${r.destinationCount} Titik tujuan`}</span></span><ChevronRight className="aqr-chevron"/></div>
          <div className="aqr-card-meta"><span><Calendar/>{reportText(r.assignmentDateLabel)}</span><span><Clock/>{reportText(r.assignmentTimeLabel)}</span></div>
        </button>)}</div>
        {pages>1&&<nav className="aqr-pagination" aria-label="Halaman laporan"><button className="aqr-icon-button" type="button" disabled={safePage===1} onClick={()=>setPage(safePage-1)} aria-label="Halaman sebelumnya"><ChevronLeft/></button><span>Halaman {safePage} / {pages}</span><button className="aqr-icon-button" type="button" disabled={safePage===pages} onClick={()=>setPage(safePage+1)} aria-label="Halaman berikutnya"><ChevronRight/></button></nav>}
      </>}
    </main>
    <div className="aqr-bottom-nav"><BottomNav/></div>
  </div>;
};
