import React, { useState } from 'react';
import { useNavigate } from 'react-router-dom';
import { AlertCircle, Calendar, CheckCircle2, ChevronRight, ClipboardList, Clock, FileText, FolderOpen, LayoutDashboard, Loader2, MapPin, Package, Plus, Receipt, Truck, User, Wallet } from 'lucide-react';
import { BottomNav } from '../components/BottomNav';
import { ReportHeader, reportStatus, reportText, useReportTheme } from './Reports';
import type { ReportId, ReportSummary } from './Reports';
import './DriverReports.css';

export interface ReportTask { id: ReportId; reference?: string | null; type?: string | null; destination?: string | null; status?: string | null; }
export interface ReportExpense { id: ReportId; category?: string | null; amount?: number | null; notes?: string | null; }
export interface ReportDocument { id: ReportId; title: string; description?: string | null; }
export interface ReportDetail extends ReportSummary {
  vehicleName?: string | null;
  tasks?: readonly ReportTask[] | null;
  expenses?: readonly ReportExpense[] | null;
  documents?: readonly ReportDocument[] | null;
  totalExpenses?: number | null;
}
export type OperationKind = 'departure' | 'handover' | 'closing';
export interface ReportDetailPageProps {
  report?: ReportDetail | null;
  loading?: boolean;
  error?: string | null;
  onBack?: () => void;
  onRefresh?: () => void;
  onOpenTask?: (id: ReportId) => void;
  onOpenOperation?: (kind: OperationKind) => void;
  onUploadFinance?: () => void;
  onOpenDocument?: (id: ReportId) => void;
  children?: React.ReactNode;
}
const TABS = [{id:'overview',label:'Ringkasan',Icon:LayoutDashboard},{id:'operations',label:'Operasional',Icon:Truck},{id:'finance',label:'Keuangan',Icon:Wallet},{id:'docs',label:'Dokumen',Icon:FolderOpen}] as const;
const OPERATIONS = [{id:'departure',number:'01',title:'Laporan Keberangkatan',description:'Informasi clock-in dan keberangkatan',Icon:Truck,tone:'blue'},{id:'handover',number:'02',title:'Laporan Serah Terima',description:'Pilih tugas untuk serah terima / bukti',Icon:Package,tone:'amber'},{id:'closing',number:'03',title:'Laporan Penutup',description:'Informasi kepulangan dan odometer akhir',Icon:ClipboardList,tone:'green'}] as const;
const rupiah = (v: number | null | undefined) => v == null || !Number.isFinite(v) ? '—' : new Intl.NumberFormat('id-ID',{style:'currency',currency:'IDR',maximumFractionDigits:0}).format(v);

export const ReportDetailPage: React.FC<ReportDetailPageProps> = ({report,loading=false,error,onBack,onRefresh,onOpenTask,onOpenOperation,onUploadFinance,onOpenDocument,children}) => {
  const navigate = useNavigate();
  const {theme,toggleTheme} = useReportTheme();
  const [tab,setTab] = useState<(typeof TABS)[number]['id']>('overview');
  const badge = reportStatus(report?.assignmentStatus);
  const tasks = report?.tasks;
  const expenses = report?.expenses;
  const documents = report?.documents;
  const completed = tasks?.filter(t=>reportStatus(t.status).tone==='green').length;
  const expenseTotal = report?.totalExpenses ?? (expenses && expenses.every(e=>e.amount!=null && Number.isFinite(e.amount)) ? expenses.reduce((sum,e)=>sum+(e.amount as number),0) : null);
  const back = onBack ?? (()=>navigate(-1));
  return <div className="aqr aqr-detail-page" data-aqr-theme={theme}>
    <ReportHeader theme={theme} toggleTheme={toggleTheme} title="Detail Laporan" onBack={back} onRefresh={onRefresh}/>
    <main className="aqr-main">
      {loading?<div className="aqr-panel aqr-empty" role="status"><Loader2 className="aqr-spin"/><p>Memuat detail laporan...</p></div>:error?<div className="aqr-panel aqr-empty" role="alert"><AlertCircle/><h2>Detail tidak dapat dimuat</h2><p>{error}</p>{onRefresh&&<button className="aqr-button aqr-secondary" onClick={onRefresh}>Coba lagi</button>}</div>:!report?<div className="aqr-panel aqr-empty"><FileText/><h2>{report===null?'Laporan tidak ditemukan':'Data detail belum terhubung'}</h2><button className="aqr-button aqr-secondary" onClick={back}>Kembali</button></div>:<>
        <section className="aqr-cockpit aqr-control">
          <div className="aqr-cockpit-head"><span><FileText/> REPORT CONTROL</span><span className="aqr-status" data-tone={badge.tone}>{badge.label}</span></div>
          <div className="aqr-control-ref"><small>NOMOR PENUGASAN</small><h1>{reportText(report.reference)}</h1></div>
          <div className="aqr-crew"><div><span className="aqr-crew-icon"><Truck/></span><span><small>KENDARAAN</small><strong>{reportText(report.vehiclePlate)}</strong>{report.vehicleName&&<small>{report.vehicleName}</small>}</span></div><div><span className="aqr-crew-icon"><User/></span><span><small>DRIVER</small><strong>{reportText(report.driverName)}</strong></span></div></div>
          <div className="aqr-assignment-date"><Calendar/><span><small>Tanggal penugasan</small><strong>{reportText(report.assignmentDateLabel)}</strong></span><span className="aqr-date-time"><Clock/>{reportText(report.assignmentTimeLabel)}</span></div>
        </section>
        <section className="aqr-panel aqr-kpis" aria-label="Ringkasan tugas">{[{label:'Penugasan',value:tasks?.length,Icon:ClipboardList,tone:'blue'},{label:'Titik tujuan',value:report.destinationCount,Icon:MapPin,tone:'purple'},{label:'Tugas selesai',value:completed,Icon:CheckCircle2,tone:'green'}].map(({label,value,Icon,tone})=><div key={label} data-tone={tone}><Icon/><strong>{reportText(value)}</strong><small>{label}</small></div>)}</section>
        <nav className="aqr-tabs" aria-label="Bagian laporan">{TABS.map(({id,label,Icon})=><button key={id} type="button" aria-pressed={tab===id} onClick={()=>setTab(id)}><Icon/>{label}</button>)}</nav>
        <div className="aqr-detail-content" data-tab={tab}>
          {tab==='overview'&&<section className="aqr-section"><div className="aqr-section-head"><h2>Daftar tugas</h2><small>{tasks==null?'—':`${tasks.length} Penugasan`}</small></div>
            {tasks==null?<div className="aqr-panel aqr-inline-empty">Data tugas belum tersedia.</div>:tasks.length===0?<div className="aqr-panel aqr-inline-empty">Tidak ada tugas pada penugasan ini.</div>:tasks.map(task=>{const status=reportStatus(task.status);return <article className="aqr-panel aqr-task" key={task.id}><div className="aqr-task-head"><span className="aqr-status" data-tone="blue">{reportText(task.type)}</span><span className="aqr-status" data-tone={status.tone}>{status.label}</span></div><div><small>{reportText(task.reference)}</small><h3>{reportText(task.destination)}</h3></div>{onOpenTask&&<div className="aqr-task-footer"><button className="aqr-button aqr-soft-button" type="button" onClick={()=>onOpenTask(task.id)}>Detail Tugas <ChevronRight/></button></div>}</article>})}
          </section>}
          {(tab==='overview'||tab==='operations')&&<section className="aqr-section"><div className="aqr-section-head"><h2>Laporan operasional</h2><small>3 Jenis laporan</small></div>{OPERATIONS.map(({id,number,title,description,Icon,tone})=><button className="aqr-panel aqr-operation" type="button" key={id} onClick={()=>onOpenOperation?.(id)} disabled={!onOpenOperation}><span className="aqr-operation-icon" data-tone={tone}><Icon/></span><span className="aqr-operation-text"><small data-tone={tone}>REPORT {number}</small><strong>{title}</strong><span>{description}</span></span><ChevronRight className="aqr-chevron"/></button>)}</section>}
          {(tab==='overview'||tab==='finance')&&<section className="aqr-section"><div className="aqr-section-head"><h2>Laporan keuangan</h2></div><div className="aqr-panel aqr-finance"><div className="aqr-finance-total"><span className="aqr-operation-icon" data-tone="purple"><Wallet/></span><div><small>Total pengeluaran tercatat</small><strong>{rupiah(expenseTotal)}</strong></div></div>
            {expenses==null?<div className="aqr-finance-empty"><Receipt/><strong>Data pengeluaran belum tersedia</strong><p>Informasi biaya belum diterima dari sumber data.</p></div>:expenses.length===0?<div className="aqr-finance-empty"><Receipt/><strong>Belum ada pengeluaran</strong><p>Bukti pengeluaran akan ditampilkan di sini.</p></div>:<div className="aqr-expenses">{expenses.map(e=><div key={e.id}><span><strong>{reportText(e.category)}</strong><small>{reportText(e.notes)}</small></span><strong>{rupiah(e.amount)}</strong></div>)}</div>}
            <button type="button" className="aqr-button aqr-soft-button aqr-full" onClick={onUploadFinance} disabled={!onUploadFinance}><Plus/> Upload Keuangan</button></div></section>}
          {tab==='docs'&&<section className="aqr-section"><div className="aqr-section-head"><h2>Dokumentasi laporan</h2></div><div className="aqr-panel aqr-document-panel">{documents==null||documents.length===0?<div className="aqr-finance-empty"><FolderOpen/><strong>{documents==null?'Data dokumen belum tersedia':'Belum ada dokumen'}</strong><p>Dokumen dan bukti yang diterima akan tampil di sini.</p></div>:documents.map(d=><button className="aqr-document" type="button" key={d.id} disabled={!onOpenDocument} onClick={()=>onOpenDocument?.(d.id)}><span className="aqr-type-icon"><FileText/></span><span><strong>{d.title}</strong><small>{reportText(d.description)}</small></span><ChevronRight/></button>)}</div></section>}
        </div>
      </>}
    </main>
    <div className="aqr-bottom-nav"><BottomNav/></div>
    {children}
  </div>;
};
