import React from 'react';
import { Moon, Sun, Type, Minus, Plus, RotateCcw, Settings } from 'lucide-react';
import { useNavigate } from 'react-router-dom';
import { type ProfilePreferences, ProfileShell, useProfilePreferences } from './ProfileShared';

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
export default AccountSettingsPage;
