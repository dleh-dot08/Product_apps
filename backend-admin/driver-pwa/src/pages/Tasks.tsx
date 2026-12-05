import React, { useState, useEffect } from 'react';
import { useNavigate } from 'react-router-dom';
import { Search, Filter, X, Truck, ArrowRight, Loader2, AlertCircle, Package, ClipboardList, Sun, Moon, FileText, RefreshCw, MapPin, List, LayoutGrid, Calendar } from 'lucide-react';
import api from '../services/api';
import { BottomNav } from '../components/BottomNav';
import './DriverTasks.css';

interface DriverTask {
  id: number | string;
  reference_number?: string | null;
  task_type?: string;
  status?: string;
  assigned_at?: string | null;
  pickup_date?: string | null;
  dispatch_date?: string | null;
  pickup_name?: string | null;
  pickup_location?: string | null;
  destination?: string | null;
  vehicle_plate_number?: string | null;
  vehicle_name?: string | null;
  quantity?: number | string | null;
  unit?: string | null;
}
interface TaskSummary {
  total: number;
  running: number;
  waiting: number;
  completed: number;
  pending: number;
  not_delivered: number;
}
interface TaskMeta {
  current_page: number;
  last_page: number;
  total: number;
}
const THEME_KEY = 'aqpa_driver_dashboard_theme';
const TABS = [{id:'all',label:'Semua'}, {id:'assigned',label:'Menunggu'}, {id:'on_route',label:'Berjalan'}, {id:'delivered',label:'Selesai'}, {id:'pending',label:'Tertunda'}];
const TYPES = [{id:'all',label:'Semua Tipe'}, {id:'delivery',label:'Distribusi'}, {id:'pickup',label:'Pickup'}];
const readTheme = () => { try { return localStorage.getItem(THEME_KEY) === 'dark' ? 'dark' : 'light'; } catch { return 'light'; } };
function statusInfo(value?: string) {
  switch (value?.toLowerCase()) {
    case 'assigned': return {label:'Menunggu', tone:'amber', group:'assigned'};
    case 'on_route': return {label:'Berjalan', tone:'blue', group:'on_route'};
    case 'arrived': return {label:'Tiba di lokasi', tone:'teal', group:'on_route'};
    case 'delivered': case 'completed': return {label:'Selesai', tone:'green', group:'delivered'};
    case 'pending': return {label:'Tertunda', tone:'amber', group:'pending'};
    case 'failed': case 'terkendala': return {label:'Terkendala', tone:'red', group:'other'};
    case 'cancelled': return {label:'Dibatalkan', tone:'red', group:'other'};
    default: return {label:value || 'Belum diketahui', tone:'neutral', group:'other'};
  }
}
const shortRef = (value:string) => value.replace(/^(TRP-)?([0-9a-f]{8})-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i, (_, prefix, first) => `${prefix || ''}${first}…`);

export const TasksPage: React.FC = () => {
  const navigate = useNavigate();
  const [theme,setTheme] = useState<'light'|'dark'>(readTheme);
  const [tasks,setTasks] = useState<DriverTask[]>([]);
  const [summary,setSummary] = useState<TaskSummary | null>(null);
  const [meta,setMeta] = useState<TaskMeta | null>(null);
  const [page,setPage] = useState(1);
  const [loading,setLoading] = useState(true);
  const [error,setError] = useState('');
  const [search,setSearch] = useState('');
  const [status,setStatus] = useState('all');
  const [filterType,setFilterType] = useState('all');
  const [isFilterOpen,setIsFilterOpen] = useState(false);
  const [reload,setReload] = useState(0);
  const [view,setView] = useState<'compact'|'card'>(()=>{try{return localStorage.getItem('aqpa_trip_view')==='card'?'card':'compact';}catch{return 'compact';}});
  useEffect(()=>{try{localStorage.setItem('aqpa_trip_view',view);}catch{}},[view]);
  useEffect(() => { try { localStorage.setItem(THEME_KEY,theme); } catch {} },[theme]);
  useEffect(() => {
    const onUpdated = () => setReload(r => r + 1);
    window.addEventListener('driver-tasks-updated', onUpdated);
    return () => window.removeEventListener('driver-tasks-updated', onUpdated);
  }, []);
  const filtered = Boolean(search.trim() || status !== 'all' || filterType !== 'all');
  useEffect(() => {
    setPage(1);
  },[search,status,filterType,reload]);
  useEffect(() => {
    let ignore = false;
    setLoading(true); setError('');
    const timer = window.setTimeout(async () => {
      try {
        const res = await api.get('/pickup',{params:{search,status:status==='all'?'':status,type:filterType==='all'?'':filterType,per_page:50,page}});
        if (res.data?.status !== 'success' || !Array.isArray(res.data?.data)) throw new Error('Respons daftar tugas tidak valid');
        if (!ignore) {
          setTasks(res.data.data);
          setMeta(res.data.meta || null);
          if (res.data.summary) setSummary(res.data.summary);
        }
      } catch (err) { if (!ignore) { console.error('Failed to fetch tasks',err); setError('Daftar tugas tidak dapat dimuat.'); } }
      finally { if (!ignore) setLoading(false); }
    },300);
    return () => { ignore=true; window.clearTimeout(timer); };
  },[search,status,filterType,reload,page]);

  const counts = [{label:'Total',value:summary?.total,tone:'white'},{label:'Menunggu',value:summary?.waiting,tone:'amber'},{label:'Berjalan',value:summary?.running,tone:'blue'},{label:'Selesai',value:summary?.completed,tone:'green'}];
  const completion=summary?.total ? Math.round((summary.completed??0)/summary.total*100) : null;
  const taskDate=(task:DriverTask)=>{const raw=task.dispatch_date||task.pickup_date||task.assigned_at;if(!raw)return '—';const d=new Date(raw);return Number.isNaN(d.getTime())?'—':d.toLocaleDateString('id-ID',{day:'numeric',month:'short',year:'numeric',timeZone:'Asia/Jakarta'});};
  const reset = () => {setSearch('');setStatus('all');setFilterType('all');};
  return <div className="aqt aqt-list-page" data-aqt-theme={theme}>
    <header className="aqt-header"><div className="aqt-header-inner">
      <button type="button" className="aqt-brand" onClick={()=>navigate('/tasks')} aria-label="AQPA daftar tugas"><strong>AQPA<i/></strong><small>MOBILITY SYSTEM</small></button>
      <div className="aqt-header-tools"><button className="aqt-icon-button" type="button" title="Muat ulang" aria-label="Muat ulang" onClick={()=>setReload(v=>v+1)}><RefreshCw/></button><div className="aqt-theme" role="group" aria-label="Tema"><button type="button" aria-label="Light Mode" aria-pressed={theme==='light'} onClick={()=>setTheme('light')}><Sun/></button><button type="button" aria-label="Dark Mode" aria-pressed={theme==='dark'} onClick={()=>setTheme('dark')}><Moon/></button></div></div>
    </div></header>
    <main className="aqt-main">
      <div className="aqt-title"><div><h1>Daftar Tugas</h1><p>Kelola penugasan perjalanan Anda.</p></div><span className="aqt-title-icon"><ClipboardList/></span></div>
      <section className="aqt-cockpit" aria-label="Ringkasan tugas"><div className="aqt-cockpit-head"><span><Truck/> TRIP OVERVIEW</span><small>Data diterima</small></div><div className="aqt-overview">{counts.map(c=><div key={c.label} className={`aqt-overview-${c.tone}`}><strong>{c.value == null?'—':String(c.value).padStart(2,'0')}</strong><span>{c.label}</span></div>)}</div><div className="aqt-progress" aria-hidden="true">{summary && summary.total>0 && [{g:'assigned',v:summary.waiting},{g:'on_route',v:summary.running},{g:'delivered',v:summary.completed},{g:'pending',v:summary.pending},{g:'other',v:summary.not_delivered}].map(x=><span key={x.g} data-group={x.g} style={{flexGrow:x.v||0}}/>)}</div><div className="aqt-completion"><span>Penyelesaian penugasan</span><strong>{completion==null?'—':`${completion}%`}</strong></div></section>
      <div className="aqt-toolbar"><div className="aqt-search"><Search/><input aria-label="Cari tugas" placeholder="Cari tugas, TRP, tujuan..." value={search} onChange={e=>setSearch(e.target.value)}/>{search&&<button type="button" aria-label="Hapus pencarian" onClick={()=>setSearch('')}><X/></button>}</div><button type="button" className={`aqt-button aqt-secondary ${filterType!=='all'?'aqt-selected':''}`} aria-expanded={isFilterOpen} onClick={()=>setIsFilterOpen(v=>!v)}><Filter/> Filter{filterType!=='all'?' (1)':''}</button></div>
      {isFilterOpen&&<section className="aqt-panel aqt-filter"><h2>Tipe Pengiriman</h2><div className="aqt-chips">{TYPES.map(t=><button type="button" key={t.id} aria-pressed={filterType===t.id} onClick={()=>{setFilterType(t.id);setIsFilterOpen(false);}}>{t.label}</button>)}</div></section>}
      <div className="aqt-chips aqt-status-tabs" role="group" aria-label="Status tugas">{TABS.map(t=><button type="button" key={t.id} aria-pressed={status===t.id} onClick={()=>setStatus(t.id)}>{t.label}</button>)}</div>
      <div className="aqt-section-head"><h2>{loading?'Memuat penugasan…':error?'Daftar perjalanan':`${meta?.total ?? tasks.length} Penugasan`}</h2><div className="aqt-list-tools">{filtered&&<button className="aqt-text-button" onClick={reset}>Reset filter</button>}<div className="aqt-view-toggle" role="group" aria-label="Tampilan daftar"><button type="button" aria-label="Compact list" title="Compact list" aria-pressed={view==='compact'} onClick={()=>setView('compact')}><List/></button><button type="button" aria-label="Detail card" title="Detail card" aria-pressed={view==='card'} onClick={()=>setView('card')}><LayoutGrid/></button></div></div></div>
      {loading?<div className="aqt-empty aqt-panel" role="status"><Loader2 className="aqt-spin"/><p>Memuat tugas...</p></div>:error?<div className="aqt-empty aqt-panel" role="alert"><AlertCircle/><h2>{error}</h2><button className="aqt-button aqt-secondary" onClick={()=>setReload(v=>v+1)}>Coba lagi</button></div>:tasks.length===0?<div className="aqt-empty aqt-panel"><Package/><h2>Tidak Ada Tugas</h2><p>Tidak ada tugas dengan filter yang dipilih.</p>{filtered&&<button className="aqt-button aqt-secondary" onClick={reset}>Reset filter</button>}</div>:<div className={`aqt-task-grid aqt-view-${view}`}>{tasks.map(task=>{
        const badge=statusInfo(task.status), pickup=task.task_type==='pickup', ref=task.reference_number||`TRP-${task.id}`, url=`/tasks/${task.id}`;
        return <article className={`aqt-panel aqt-trip aqt-trip-${view}`} data-tone={badge.tone} key={task.id}><div className="aqt-trip-head"><span className={`aqt-type-icon ${pickup?'aqt-violet':'aqt-blue'}`} >{pickup?<Package/>:<Truck/>}</span><div className="aqt-trip-ref"><strong title={ref}>{shortRef(ref)}</strong><small>{pickup?'PICKUP':'Distribusi'}</small></div><span className={`aqt-badge aqt-${badge.tone}`}><i/>{badge.label}</span></div>
          {view==='compact'?<div className="aqt-compact-route"><div><small>DARI</small><strong title={task.pickup_name||task.pickup_location||''}>{task.pickup_name||task.pickup_location||'—'}</strong></div><ArrowRight/><div><small>TUJUAN</small><strong title={task.destination||''}>{task.destination||'—'}</strong></div></div>:<div className="aqt-route"><div className="aqt-stop"><span className="aqt-origin-dot"/><div><small>LOKASI PICKUP</small><strong>{task.pickup_name||'Lokasi Pickup'}</strong>{task.pickup_location&&task.pickup_location!==task.pickup_name&&<p>{task.pickup_location}</p>}</div></div><div className="aqt-stop"><MapPin className="aqt-destination-dot"/><div><small>TUJUAN</small><strong>{task.destination||'Tujuan belum tersedia'}</strong></div></div></div>}
          <div className="aqt-trip-footer"><div className="aqt-trip-meta"><span><Calendar/> {taskDate(task)}</span>{view==='card'&&<div className="aqt-vehicle"><Truck/><div><small>Kendaraan</small><strong>{task.vehicle_plate_number||'Belum ditetapkan'}</strong>{task.vehicle_name&&<small>{task.vehicle_name}</small>}</div></div>}</div><div className="aqt-card-actions"><button type="button" className="aqt-icon-button" title="Lihat report tugas" aria-label={`Lihat report ${ref}`} onClick={()=>navigate(`${url}?tab=report`)}><FileText/></button><button type="button" className="aqt-button aqt-soft-button" onClick={()=>navigate(url)}>Detail <ArrowRight/></button></div></div>
        </article>;
      })}</div>}
      {!loading && !error && meta && meta.last_page > 1 && (
        <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between', gap: '12px', marginTop: '16px', marginBottom: '16px' }}>
          <button type="button" className="aqt-button aqt-secondary" onClick={() => setPage(p => Math.max(1, p - 1))} disabled={meta.current_page <= 1}>
            Sebelumnya
          </button>
          <span style={{ fontSize: '0.875rem', opacity: 0.8 }}>
            Halaman {meta.current_page} dari {meta.last_page}
          </span>
          <button type="button" className="aqt-button aqt-secondary" onClick={() => setPage(p => Math.min(meta.last_page, p + 1))} disabled={meta.current_page >= meta.last_page}>
            Berikutnya
          </button>
        </div>
      )}
    </main><div className="aqt-bottom-nav"><BottomNav/></div>
  </div>;
};
