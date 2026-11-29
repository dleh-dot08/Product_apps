import React, { useId, useRef, useState } from 'react';
import { Eye, EyeOff, Lock, Mail, Save, ShieldCheck, User, Loader2 } from 'lucide-react';
import { useNavigate } from 'react-router-dom';
import { type DriverProfile, type ProfileUpdate, ProfileShell, readCachedProfile, useProfilePreferences } from './ProfileShared';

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
export default EditProfilePage;
