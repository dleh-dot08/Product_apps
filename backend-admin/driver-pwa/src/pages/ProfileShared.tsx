import React, { useEffect, useId, useRef, useState } from 'react';
import { ArrowLeft, Moon, Sun, X } from 'lucide-react';
import { BottomNav } from '../components/BottomNav';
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
    return { id: typeof raw.id === 'string' || typeof raw.id === 'number' ? raw.id : undefined,
      name: typeof raw.name === 'string' ? raw.name : undefined,
      email: typeof raw.email === 'string' ? raw.email : undefined,
      role: typeof raw.role?.name === 'string' ? raw.role.name : typeof raw.role === 'string' ? raw.role : undefined };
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
export function ProfileShell({ title, preferences, onBack, action, children, showBottomNav = true }: { title?: string; preferences: ProfilePreferences; onBack?: () => void; action?: React.ReactNode; children: React.ReactNode; showBottomNav?: boolean }) {
  const {theme, textSize, setTheme} = preferences;
  return <div className="aqp" data-aqp-theme={theme} style={{'--aqp-text-scale':textSize/100} as React.CSSProperties}>
    <header className="aqp-header"><div className="aqp-header-inner">
      {onBack && <button type="button" className="aqp-icon-button" onClick={onBack} aria-label="Kembali"><ArrowLeft/></button>}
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
