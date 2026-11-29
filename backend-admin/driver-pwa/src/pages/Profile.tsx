import React, { useEffect, useId, useRef, useState } from 'react';
import { useNavigate } from 'react-router-dom';
import { AlertCircle, ArrowLeft, Calendar, ChevronRight, ClipboardList, Clock, CloudDownload, Copy, CreditCard, Download, Eye, EyeOff, FileText, Gauge, HelpCircle, History, Loader2, Lock, LogOut, Mail, MapPin, Menu, Minus, Moon, Pencil, Phone, Plus, RotateCcw, Save, Settings, ShieldCheck, Star, Sun, Truck, Type, User, Users, X } from 'lucide-react';
import { BottomNav } from '../components/BottomNav';
import { usePwaInstall } from '../hooks/usePwaInstall';
import './DriverProfile.css';

export type ProfileTheme = 'light' | 'dark';
export const THEME_KEY = 'aqpa_driver_dashboard_theme';
export const TEXT_SIZE_KEY = 'aqpa_driver_profile_text_size';
const SETTINGS_EVENT = 'aqpa-profile-preferences';
export interface DriverProfile {
  id?: string | number | null;
  name?: string | null; email?: string | null; role?: string | null;
  statusLabel?: string | null; active?: boolean | null;
  phone?: string | null; licenseNumber?: string | null; licenseExpiryLabel?: string | null;
  address?: string | null; emergencyContact?: string | null;
  completedTasks?: number | null; onTimePercentage?: number | null;
  rating?: number | null; drivingHours?: number | null;
  vehiclePlate?: string | null; vehicleName?: string | null;
}
export interface ProfileDocument { id: string | number; title: string; subtitle?: string | null; }
export interface ProfileUpdate { name: string; email: string; password?: string; }
export const display = (value: string | number | null | undefined, fallback = 'Belum diisi') => value == null || String(value).trim() === '' ? fallback : String(value);
export const metric = (value: number | null | undefined, suffix = '') => typeof value === 'number' && Number.isFinite(value) ? `${value.toLocaleString('id-ID', {maximumFractionDigits: 2})}${suffix}` : '—';
export function readCachedProfile(): DriverProfile {
  try {
    const raw = JSON.parse(localStorage.getItem('driver_user') || '{}');
    if (!raw || typeof raw !== 'object') return {};
    const text = (...values: unknown[]): string | undefined => {
      const value = values.find(v => typeof v === 'string' && v.trim() !== '');
      return typeof value === 'string' ? value : undefined;
    };
    const number = (...values: unknown[]): number | undefined => {
      for (const value of values) {
        if (typeof value !== 'number' && (typeof value !== 'string' || !value.trim())) continue;
        const parsed = Number(value);
        if (Number.isFinite(parsed) && parsed >= 0) return parsed;
      }
      return undefined;
    };
    return {
      id: typeof raw.id === 'string' || typeof raw.id === 'number' ? raw.id : undefined,
      name: text(raw.name), email: text(raw.email), role: text(raw.role?.name, raw.role),
      phone: text(raw.phone, raw.phone_number),
      licenseNumber: text(raw.licenseNumber, raw.license_number, raw.sim_number),
      licenseExpiryLabel: text(raw.licenseExpiryLabel, raw.license_expiry, raw.sim_expiry),
      address: text(raw.address), emergencyContact: text(raw.emergencyContact, raw.emergency_contact),
      active: typeof raw.active === 'boolean' ? raw.active : typeof raw.is_active === 'boolean' ? raw.is_active : undefined,
      statusLabel: text(raw.statusLabel),
      completedTasks: number(raw.completedTasks, raw.completed_tasks),
      onTimePercentage: number(raw.onTimePercentage, raw.on_time_percentage),
      rating: number(raw.rating), drivingHours: number(raw.drivingHours, raw.driving_hours),
      vehiclePlate: text(raw.vehiclePlate, raw.vehicle_plate_number), vehicleName: text(raw.vehicleName, raw.vehicle_name),
    };
  } catch { return {}; }
}
function readTheme(): ProfileTheme { try { return localStorage.getItem(THEME_KEY) === 'dark' ? 'dark' : 'light'; } catch { return 'light'; } }
function readSize() { try { const value = Number(localStorage.getItem(TEXT_SIZE_KEY) || 100); return [90,100,110,120,130,140,150].includes(value) ? value : 100; } catch { return 100; } }
export function useProfilePreferences() {
  const [theme, setThemeState] = useState(readTheme);
  const [textSize, setSizeState] = useState(readSize);
  useEffect(() => {
    const sync = (event: Event) => {
      if (event instanceof StorageEvent && event.key !== null && event.key !== THEME_KEY && event.key !== TEXT_SIZE_KEY) return;
      setThemeState(readTheme()); setSizeState(readSize());
    };
    window.addEventListener('storage', sync); window.addEventListener(SETTINGS_EVENT, sync);
    return () => { window.removeEventListener('storage', sync); window.removeEventListener(SETTINGS_EVENT, sync); };
  }, []);
  const setTheme = (value: ProfileTheme) => { setThemeState(value); try {localStorage.setItem(THEME_KEY,value); window.dispatchEvent(new Event(SETTINGS_EVENT));} catch { /* session only */ } };
  const setTextSize = (value: number) => { const next = Math.max(90,Math.min(150,Math.round(value/10)*10)); setSizeState(next); try {localStorage.setItem(TEXT_SIZE_KEY,String(next));window.dispatchEvent(new Event(SETTINGS_EVENT));} catch { /* session only */ } };
  return { theme, textSize, setTheme, setTextSize };
}
export type ProfilePreferences = ReturnType<typeof useProfilePreferences>;
export function ProfileShell({ title, preferences, onBack, onMenu, action, children, showBottomNav = true }: { title?: string; preferences: ProfilePreferences; onBack?: () => void; onMenu?: () => void; action?: React.ReactNode; children: React.ReactNode; showBottomNav?: boolean }) {
  const {theme, textSize, setTheme} = preferences;
  return <div className="aqp" data-aqp-theme={theme} style={{'--aqp-text-scale':textSize/100} as React.CSSProperties}>
    <header className="aqp-header"><div className="aqp-header-inner">
      {onBack && <button type="button" className="aqp-icon-button" onClick={onBack} aria-label="Kembali"><ArrowLeft/></button>}
      {!onBack && onMenu && <button type="button" className="aqp-icon-button" onClick={onMenu} aria-label="Menu akun"><Menu/></button>}
      <div className="aqp-brand"><strong>{title || 'AQPA'}</strong><small>{title ? 'AQPA · MOBILITY SYSTEM' : 'MOBILITY SYSTEM'}</small></div>
      <button type="button" className="aqp-icon-button" onClick={()=>setTheme(theme==='dark'?'light':'dark')} aria-label={theme==='dark'?'Aktifkan Light Mode':'Aktifkan Dark Mode'}>{theme==='dark'?<Moon/>:<Sun/>}</button>{action}
    </div></header>
    <main className="aqp-main">{children}</main>
    {showBottomNav && <div className="aqp-bottom-nav"><BottomNav/></div>}
  </div>;
}
export function ProfileModal({title, subtitle, icon, children, onClose, busy=false}: {title:string;subtitle?:string;icon?:React.ReactNode;children:React.ReactNode;onClose:()=>void;busy?:boolean}) {
  const ref = useRef<HTMLDialogElement>(null);
  const titleId = useId();
  useEffect(()=>{const node=ref.current;if(node&&!node.open)node.showModal();return()=>{if(node?.open)node.close();};},[]);
  return <dialog ref={ref} className="aqp-dialog" aria-labelledby={titleId} onCancel={e=>{e.preventDefault();if(!busy)onClose();}}>
    <div className="aqp-dialog-header">{icon&&<span className="aqp-type-icon">{icon}</span>}<div><small>{subtitle||'AQPA · ACCOUNT CENTER'}</small><h2 id={titleId}>{title}</h2></div><button type="button" className="aqp-icon-button" disabled={busy} aria-label="Tutup modal" onClick={onClose}><X/></button></div>
    <div className="aqp-dialog-body">{children}</div>
  </dialog>;
}

export interface EditProfilePageProps {
  profile?: DriverProfile;
  onSave?: (update: ProfileUpdate) => Promise<void> | void;
  onBack?: () => void;
}
export function EditProfileForm({profile,onSave,onDone,onCancel,onBusyChange}: {profile:DriverProfile;onSave?:EditProfilePageProps['onSave'];onDone?:(update:ProfileUpdate)=>void;onCancel?:()=>void;onBusyChange?:(busy:boolean)=>void}) {
  const id = useId();
  const [name,setName]=useState(profile.name??''); const [email,setEmail]=useState(profile.email??'');
  const [password,setPassword]=useState(''); const [confirmation,setConfirmation]=useState('');
  const [visible,setVisible]=useState(false); const [visibleConfirm,setVisibleConfirm]=useState(false);
  const [busy,setBusy]=useState(false); const lock=useRef(false);
  const [error,setError]=useState(''); const [success,setSuccess]=useState(false);
  const submit=async(e:React.FormEvent<HTMLFormElement>)=>{
    e.preventDefault(); if(lock.current||!onSave)return;
    setError('');setSuccess(false);
    if(!name.trim()||!email.trim()){setError('Nama dan email wajib diisi.');return;}
    if(password!==confirmation){setError('Konfirmasi password tidak sama.');return;}
    const update:ProfileUpdate={name:name.trim(),email:email.trim(),...(password?{password}:{})};
    lock.current=true;setBusy(true);onBusyChange?.(true);
    try {await onSave(update);setPassword('');setConfirmation('');setSuccess(true);onDone?.({name:update.name,email:update.email});}
    catch {setError('Perubahan belum dapat disimpan. Silakan periksa kembali atau coba lagi.');}
    finally {lock.current=false;setBusy(false);onBusyChange?.(false);}
  };
  return <form className="aqp-edit-form" onSubmit={submit}>
    <section className="aqp-panel aqp-form-section"><div className="aqp-section-heading"><span className="aqp-type-icon"><User/></span><div><h2>Informasi akun</h2><p>Perbarui nama dan email Anda.</p></div></div>
      <label htmlFor={`${id}-name`}>Nama lengkap</label><div className="aqp-field"><User/><input id={`${id}-name`} autoComplete="name" value={name} onChange={e=>setName(e.target.value)} required disabled={busy}/></div>
      <label htmlFor={`${id}-email`}>Email</label><div className="aqp-field"><Mail/><input id={`${id}-email`} type="email" autoComplete="email" value={email} onChange={e=>setEmail(e.target.value)} required disabled={busy}/></div>
    </section>
    <section className="aqp-panel aqp-form-section"><div className="aqp-section-heading"><span className="aqp-type-icon"><ShieldCheck/></span><div><h2>Ubah password <small>(Opsional)</small></h2><p>Kosongkan kedua kolom jika tidak ingin mengubah password.</p></div></div>
      <label htmlFor={`${id}-password`}>Password baru</label><div className="aqp-field"><Lock/><input id={`${id}-password`} type={visible?'text':'password'} autoComplete="new-password" placeholder="Masukkan password baru" value={password} onChange={e=>setPassword(e.target.value)} disabled={busy} required={!!confirmation}/><button type="button" className="aqp-inline-icon" onClick={()=>setVisible(v=>!v)} aria-label={visible?'Sembunyikan password':'Tampilkan password'}>{visible?<EyeOff/>:<Eye/>}</button></div>
      <label htmlFor={`${id}-confirmation`}>Konfirmasi password baru</label><div className="aqp-field"><Lock/><input id={`${id}-confirmation`} type={visibleConfirm?'text':'password'} autoComplete="new-password" placeholder="Ketik ulang password baru" value={confirmation} onChange={e=>setConfirmation(e.target.value)} disabled={busy} required={!!password}/><button type="button" className="aqp-inline-icon" onClick={()=>setVisibleConfirm(v=>!v)} aria-label={visibleConfirm?'Sembunyikan konfirmasi':'Tampilkan konfirmasi'}>{visibleConfirm?<EyeOff/>:<Eye/>}</button></div>
    </section>
    {!onSave&&<p className="aqp-notice">Penyimpanan belum terhubung ke handler akun existing.</p>}
    {error&&<p className="aqp-notice aqp-error" role="alert">{error}</p>}{success&&<p className="aqp-notice aqp-success" role="status">Perubahan berhasil disimpan.</p>}
    <div className="aqp-form-actions">{onCancel&&<button type="button" className="aqp-button aqp-secondary" disabled={busy} onClick={onCancel}>Batal</button>}<button type="submit" className="aqp-button aqp-primary" disabled={busy||!onSave}>{busy?<Loader2 className="aqp-spin"/>:<Save/>}{busy?'Menyimpan...':'Simpan Perubahan'}</button></div>
  </form>;
}
export const EditProfilePage:React.FC<EditProfilePageProps>=({profile,onSave,onBack})=>{
  const navigate=useNavigate();const preferences=useProfilePreferences();const [cached]=useState(readCachedProfile);const [busy,setBusy]=useState(false);
  const back=()=>{if(!busy){if(onBack)onBack();else navigate(-1);}};
  return <ProfileShell title="Edit Profil" preferences={preferences} onBack={back}><div className="aqp-page-heading"><h1>Edit Profil</h1><p>Kelola identitas akun dan keamanan login.</p></div><div className="aqp-form-width"><EditProfileForm profile={profile??cached} onSave={onSave} onCancel={back} onBusyChange={setBusy}/></div></ProfileShell>;
};

export function AccountSettingsContent({preferences}:{preferences:ProfilePreferences}) {
  const {theme,textSize,setTheme,setTextSize}=preferences;
  return <div className="aqp-settings-content">
    <section className="aqp-panel aqp-form-section"><div className="aqp-section-heading"><span className="aqp-type-icon"><Settings/></span><div><h2>Tampilan aplikasi</h2><p>Sesuaikan tampilan dengan kenyamanan Anda.</p></div></div>
      <div className="aqp-theme-options" role="group" aria-label="Tema aplikasi">{(['light','dark'] as const).map(mode=><button key={mode} type="button" aria-pressed={theme===mode} onClick={()=>setTheme(mode)}><span className={`aqp-theme-preview aqp-preview-${mode}`}><i/><b/><b/></span>{mode==='light'?<Sun/>:<Moon/>}<strong>{mode==='light'?'Light Mode':'Dark Mode'}</strong></button>)}</div>
    </section>
    <section className="aqp-panel aqp-form-section"><div className="aqp-section-heading"><span className="aqp-type-icon"><Type/></span><div><h2>Ukuran teks</h2><p>Atur ukuran tulisan pada halaman profil.</p></div></div>
      <div className="aqp-size-control"><button type="button" className="aqp-icon-button" aria-label="Perkecil ukuran teks" disabled={textSize<=90} onClick={()=>setTextSize(textSize-10)}><Minus/></button><output aria-live="polite">{textSize}%</output><button type="button" className="aqp-icon-button" aria-label="Perbesar ukuran teks" disabled={textSize>=150} onClick={()=>setTextSize(textSize+10)}><Plus/></button></div>
      <div className="aqp-text-preview"><small>PREVIEW TEKS</small><strong>Informasi penugasan driver</strong><p>Contoh tampilan teks pada AQPA Mobility.</p></div><button type="button" className="aqp-button aqp-secondary" onClick={()=>setTextSize(100)}><RotateCcw/> Reset ukuran teks</button>
    </section><p className="aqp-notice" role="status">Preferensi disimpan pada perangkat ini. Tema mengikuti key dashboard; ukuran teks saat ini berlaku pada modul Profil.</p>
  </div>;
}
export const AccountSettingsPage:React.FC<{onBack?:()=>void}>=({onBack})=>{
  const navigate=useNavigate();const preferences=useProfilePreferences();return <ProfileShell title="Pengaturan Akun" preferences={preferences} onBack={onBack??(()=>navigate(-1))}><div className="aqp-page-heading"><h1>Pengaturan Akun</h1><p>Personalisasi pengalaman menggunakan AQPA.</p></div><div className="aqp-form-width"><AccountSettingsContent preferences={preferences}/></div></ProfileShell>;
};

export interface ProfilePageProps {
  profile?: DriverProfile; loading?: boolean; error?: string | null;
  documents?: readonly ProfileDocument[];
  onSave?: (update: ProfileUpdate)=>Promise<void>|void;
  onRefresh?: ()=>void; onOpenEdit?:()=>void; onOpenSettings?:()=>void;
  onOpenDocuments?:()=>void; onOpenDocument?:(id:ProfileDocument['id'])=>void;
  onOpenHistory?:()=>void; onCheckUpdate?:()=>Promise<void>|void;
  onHelp?:()=>void; onLogout?:()=>Promise<void>|void;
  onOpenVehicle?:()=>void; onOpenEmergency?:()=>void;
}
type Modal = 'id'|'edit'|'settings'|'documents'|'vehicle'|'emergency'|'logout'|null;
type Section = 'all'|'personal'|'vehicle'|'account';
export const ProfilePage:React.FC<ProfilePageProps>=(props)=>{
  const navigate=useNavigate();const preferences=useProfilePreferences();const [cached]=useState(readCachedProfile);
  const [localChanges,setLocalChanges]=useState<Partial<DriverProfile>>({});
  const profile={...cached,...props.profile,...localChanges};
  const [section,setSection]=useState<Section>('all');const [modal,setModal]=useState<Modal>(null);
  const [busy,setBusy]=useState(false);const [feedback,setFeedback]=useState('');const [copyStatus,setCopyStatus]=useState('');
  const { isInstalled, promptInstall } = usePwaInstall();
  const close=()=>{if(!busy){setModal(null);setFeedback('');setCopyStatus('');}};
  const open=(value:Modal)=>{setFeedback('');setCopyStatus('');setModal(value);};
  const edit=()=>props.onOpenEdit?props.onOpenEdit():open('edit');
  const settings=()=>props.onOpenSettings?props.onOpenSettings():open('settings');
  const name=display(profile.name,'Driver AQPA');
  const initials=name.trim().split(/\s+/).slice(0,2).map(v=>v[0]).join('').toUpperCase();
  const id=display(profile.id,'—');const shortId=id.length>14?`${id.slice(0,8)}…`:id;
  const info=[{icon:CreditCard,label:'Nomor SIM',value:profile.licenseNumber},{icon:Calendar,label:'Masa berlaku SIM',value:profile.licenseExpiryLabel},{icon:Phone,label:'Nomor HP',value:profile.phone},{icon:Users,label:'Kontak darurat',value:profile.emergencyContact,action:()=>props.onOpenEmergency?props.onOpenEmergency():open('emergency')},{icon:Mail,label:'Email',value:profile.email,wide:true},{icon:MapPin,label:'Alamat',value:profile.address,wide:true}];
  const copyId=async()=>{try{await navigator.clipboard.writeText(id);setCopyStatus('ID berhasil disalin.');}catch{setCopyStatus('Tidak dapat menyalin otomatis. Silakan pilih dan salin teks ID.');}};
  const logout=async()=>{if(busy)return;setBusy(true);setFeedback('');try{if(props.onLogout){await props.onLogout();}else{localStorage.removeItem('driver_token');localStorage.removeItem('driver_user');navigate('/login',{replace:true});}setModal(null);}catch{setFeedback('Tidak dapat keluar. Silakan coba lagi.');}finally{setBusy(false);}};
  const checkUpdate=async()=>{if(busy||!props.onCheckUpdate)return;setBusy(true);setFeedback('');try{await props.onCheckUpdate();}catch{setFeedback('Pemeriksaan pembaruan gagal.');}finally{setBusy(false);}};
  const menus=[{icon:Pencil,label:'Edit Profil',hint:'Perbarui informasi pribadi',action:edit},{icon:FileText,label:'Dokumen Driver',hint:'SIM dan dokumen pendukung',action:()=>props.onOpenDocuments?props.onOpenDocuments():open('documents')},{icon:History,label:'Riwayat Tugas',hint:'Riwayat aktivitas penugasan',action:props.onOpenHistory??(()=>navigate('/tasks'))}];
  const system=[...(!isInstalled?[{icon:Download,label:'Unduh Aplikasi (PWA)',hint:'Install ke layar utama HP',action:promptInstall}]:[]),{icon:Settings,label:'Pengaturan Akun',hint:'Tema dan ukuran teks',action:settings},{icon:CloudDownload,label:'Cek Pembaruan OTA',hint:props.onCheckUpdate?'Periksa versi aplikasi':'Integrasi OTA belum terhubung',action:props.onCheckUpdate?checkUpdate:undefined},{icon:HelpCircle,label:'Bantuan',hint:props.onHelp?'Pusat bantuan':'Handler bantuan belum terhubung',action:props.onHelp}];
  return <ProfileShell preferences={preferences} onMenu={()=>setSection(section==='account'?'all':'account')} action={<button className="aqp-icon-button" type="button" onClick={settings} aria-label="Pengaturan akun"><Settings/></button>}>
    <div className="aqp-page-heading"><h1>Profil Saya</h1><p>Identitas driver dan pengaturan akun.</p></div>
    {props.loading?<section className="aqp-panel aqp-empty" role="status"><Loader2 className="aqp-spin"/><p>Memuat profil...</p></section>:props.error?<section className="aqp-panel aqp-empty" role="alert"><AlertCircle/><h2>Profil tidak dapat dimuat</h2><p>{props.error}</p>{props.onRefresh&&<button type="button" className="aqp-button aqp-secondary" onClick={props.onRefresh}>Coba lagi</button>}</section>:<>
    <section className="aqp-identity"><div className="aqp-identity-head"><span><User/> DRIVER IDENTITY</span><span className="aqp-status" data-active={profile.active===true}><ShieldCheck/>{display(profile.statusLabel,profile.active===true?'Aktif':profile.active===false?'Tidak aktif':'Status belum tersedia')}</span></div>
      <div className="aqp-identity-user"><div className="aqp-avatar">{initials}</div><div><h2>{name}</h2><p>{display(profile.role,'Driver')}</p><small>AQPA INDONESIA</small></div><button type="button" className="aqp-identity-button" onClick={edit} aria-label="Edit profil"><Pencil/></button></div>
      <div className="aqp-identity-meta"><div><small>DRIVER ID</small><span><strong>{shortId}</strong>{id!=='—'&&<button type="button" className="aqp-identity-button" aria-label="Lihat ID lengkap" onClick={()=>open('id')}><Eye/></button>}</span></div><div><small>NO. HANDPHONE</small><strong>{display(profile.phone)}</strong></div></div>
    </section>
    <div className="aqp-section-title"><h2>Performa Driver</h2><small>Ringkasan aktivitas</small></div>
    <section className="aqp-panel aqp-metrics" aria-label="Performa driver">{[{icon:ClipboardList,value:metric(profile.completedTasks),label:'Tugas selesai',tone:'green'},{icon:Clock,value:metric(profile.onTimePercentage,'%'),label:'Tepat waktu',tone:'blue'},{icon:Star,value:metric(profile.rating,'/5'),label:'Rating',tone:'amber'},{icon:Gauge,value:metric(profile.drivingHours),label:'Jam mengemudi',tone:'purple'}].map(m=><div key={m.label} data-tone={m.tone}><m.icon/><strong>{m.value}</strong><small>{m.label}</small></div>)}</section>
    <div className="aqp-tabs" role="group" aria-label="Kategori profil">{([{id:'all',label:'Semua',icon:ClipboardList},{id:'personal',label:'Pribadi',icon:User},{id:'vehicle',label:'Kendaraan',icon:Truck},{id:'account',label:'Akun',icon:Settings}] as const).map(s=><button type="button" key={s.id} aria-pressed={section===s.id} onClick={()=>setSection(s.id)}><s.icon/>{s.label}</button>)}</div>
    <div className="aqp-profile-grid" data-section={section}>
    {(section==='all'||section==='personal')&&<section className="aqp-panel aqp-section"><div className="aqp-section-title"><h2><User/> Informasi Pribadi</h2><button type="button" className="aqp-text-button" onClick={edit}><Pencil/> Edit</button></div><div className="aqp-info-grid">{info.map(item=>{const content=<><item.icon/><span><small>{item.label}</small><strong data-empty={!item.value}>{display(item.value)}</strong></span>{item.action&&<ChevronRight className="aqp-chevron"/>}</>;return item.action?<button type="button" key={item.label} className="aqp-info-item" onClick={item.action}>{content}</button>:<div key={item.label} className={`aqp-info-item${item.wide?' aqp-wide':''}`}>{content}</div>;})}</div></section>}
    {(section==='all'||section==='vehicle')&&<section className="aqp-panel aqp-section"><div className="aqp-section-title"><h2><Truck/> Kendaraan Favorit / Terakhir</h2></div><button type="button" className="aqp-vehicle" onClick={()=>props.onOpenVehicle?props.onOpenVehicle():open('vehicle')}><span className="aqp-type-icon"><Truck/></span><span><strong>{display(profile.vehiclePlate,'Belum ada data kendaraan')}</strong><small>{display(profile.vehicleName,'Riwayat kendaraan belum tersedia.')}</small></span><ChevronRight/></button></section>}
    {(section==='all'||section==='account')&&<div className="aqp-account-group"><div className="aqp-section-title"><h2>Menu Akun</h2></div><section className="aqp-panel aqp-menu">{menus.map(m=><button key={m.label} type="button" onClick={m.action}><span className="aqp-type-icon"><m.icon/></span><span><strong>{m.label}</strong><small>{m.hint}</small></span><ChevronRight/></button>)}</section><div className="aqp-section-title"><h2>Pengaturan & Sistem</h2></div><section className="aqp-panel aqp-menu">{system.map(m=><button key={m.label} type="button" onClick={m.action} disabled={!m.action||busy}><span className="aqp-type-icon"><m.icon/></span><span><strong>{m.label}</strong><small>{m.hint}</small></span><ChevronRight/></button>)}</section>{feedback&&!modal&&<p className="aqp-notice aqp-error" role="alert">{feedback}</p>}<button className="aqp-panel aqp-logout" type="button" onClick={()=>open('logout')}><LogOut/><strong>Keluar dari akun</strong><ChevronRight/></button><div className="aqp-footer-text">AQPA Mobility System <small>Driver Application</small></div></div>}
    </div></>}
    {modal==='edit'&&<ProfileModal title="Edit Profil" icon={<Pencil/>} onClose={close} busy={busy}><EditProfileForm profile={profile} onSave={props.onSave} onBusyChange={setBusy} onCancel={close} onDone={value=>{setLocalChanges({name:value.name,email:value.email});setModal(null);}}/></ProfileModal>}
    {modal==='settings'&&<ProfileModal title="Pengaturan Akun" icon={<Settings/>} onClose={close}><AccountSettingsContent preferences={preferences}/></ProfileModal>}
    {modal==='id'&&<ProfileModal title="Driver ID" icon={<User/>} onClose={close}><p className="aqp-notice">Identifier akun lengkap.</p><div className="aqp-id-full">{id}</div><button type="button" className="aqp-button aqp-primary" onClick={copyId}><Copy/> Salin ID</button>{copyStatus&&<p role="status" className="aqp-notice">{copyStatus}</p>}</ProfileModal>}
    {modal==='documents'&&<ProfileModal title="Dokumen Driver" icon={<FileText/>} onClose={close}>{props.documents?.length?<div className="aqp-menu">{props.documents.map(d=><button type="button" key={d.id} onClick={()=>props.onOpenDocument?.(d.id)} disabled={!props.onOpenDocument}><span className="aqp-type-icon"><FileText/></span><span><strong>{d.title}</strong><small>{display(d.subtitle,'Dokumen driver')}</small></span><ChevronRight/></button>)}</div>:<div className="aqp-empty"><FileText/><p>{props.documents?'Belum ada dokumen driver.':'Data dokumen belum terhubung.'}</p></div>}</ProfileModal>}
    {modal==='vehicle'&&<ProfileModal title="Kendaraan Terakhir" icon={<Truck/>} onClose={close}><div className="aqp-info-item"><Truck/><span><small>Nomor polisi</small><strong>{display(profile.vehiclePlate)}</strong></span></div><div className="aqp-info-item"><Truck/><span><small>Nama kendaraan</small><strong>{display(profile.vehicleName)}</strong></span></div></ProfileModal>}
    {modal==='emergency'&&<ProfileModal title="Kontak Darurat" icon={<Phone/>} onClose={close}><div className="aqp-info-item"><Phone/><span><small>Kontak tercatat</small><strong>{display(profile.emergencyContact)}</strong></span></div></ProfileModal>}
    {modal==='logout'&&<ProfileModal title="Keluar dari akun?" icon={<LogOut/>} onClose={close} busy={busy}><p className="aqp-notice">Pastikan pekerjaan dan perubahan data Anda sudah tersimpan.</p>{feedback&&<p role="alert" className="aqp-notice aqp-error">{feedback}</p>}<div className="aqp-form-actions"><button type="button" className="aqp-button aqp-secondary" onClick={close} disabled={busy}>Batal</button><button type="button" className="aqp-button aqp-danger" disabled={busy} onClick={logout}>{busy?<Loader2 className="aqp-spin"/>:<LogOut/>} Keluar</button></div></ProfileModal>}
  </ProfileShell>;
};

export default ProfilePage;
