import React, { useState, useEffect, useRef, useCallback } from 'react';
import { useParams, useNavigate, useSearchParams } from 'react-router-dom';
import { ArrowLeft, ArrowRight, MapPin, Navigation, Phone, CheckCircle2, AlertCircle, Loader2, FileText, Plus, X, Truck, Package, Sun, Moon, Printer, Wallet, User, Copy, RefreshCw, Camera, Clock, ChevronRight, Calendar, FolderOpen, ClipboardList, Eye, ExternalLink } from 'lucide-react';
import SignatureCanvas from 'react-signature-canvas';
import api from '../services/api';
import { openExternalGoogleMapsNavigation, getCurrentCoordinates, checkLocationPermission } from '../services/location';
import './DriverTasks.css';

const THEME_KEY = 'aqpa_driver_dashboard_theme';
const readTheme = () => { try { return localStorage.getItem(THEME_KEY)==='dark'?'dark':'light'; } catch { return 'light'; } };
type ActionModal = 'keberangkatan'|'tiba'|'serah_terima'|'expense';
type ModalType = ActionModal|'workflow';
const money = (value:unknown) => value==null || value==='' || !Number.isFinite(Number(value)) ? '—' : new Intl.NumberFormat('id-ID',{style:'currency',currency:'IDR',maximumFractionDigits:0}).format(Number(value));
const text = (value:unknown) => value==null || value==='' ? '—' : String(value);
const date = (value:unknown) => { if (!value) return '—'; const d=new Date(String(value)); return Number.isNaN(d.getTime())?'—':d.toLocaleDateString('id-ID',{day:'numeric',month:'short',year:'numeric'}); };
const statusInfo = (s:string) => {
  switch(s){case 'assigned':return {label:'Menunggu',tone:'amber',step:0};case 'on_route':return {label:'Berjalan',tone:'blue',step:1};case 'arrived':return {label:'Tiba di lokasi',tone:'teal',step:2};case 'delivered':case 'completed':return {label:'Selesai',tone:'green',step:3};case 'pending':return {label:'Tertunda',tone:'amber',step:-1};case 'failed':case 'terkendala':return {label:'Terkendala',tone:'red',step:-1};case 'cancelled':return {label:'Dibatalkan',tone:'red',step:-1};default:return {label:s||'Belum diketahui',tone:'neutral',step:-1};}
};
const parseCoord = (v:unknown) => v==null || v==='' || (typeof v!=='number' && typeof v!=='string') ? NaN : Number(v);

export const TaskDetailPage: React.FC = () => {
  const {id} = useParams<{id:string}>();
  const navigate=useNavigate();
  const [params,setParams]=useSearchParams();
  type DetailTab='detail'|'goods'|'docs'|'report';
  const rawTab=params.get('tab');
  const tab:DetailTab=rawTab==='goods'||rawTab==='docs'||rawTab==='report'?rawTab:'detail';
  const report=tab==='report';
  const setTab=(value:DetailTab)=>{const next=new URLSearchParams(params);if(value==='detail')next.delete('tab');else next.set('tab',value);setParams(next,{replace:true});};
  const [theme,setTheme]=useState<'light'|'dark'>(readTheme);
  const [task,setTask]=useState<any>(null);
  const [loading,setLoading]=useState(true);
  const [error,setError]=useState('');
  const [actionLoading,setActionLoading]=useState(false);
  const [modalType,setModalType]=useState<ModalType|null>(null);
  const [selectedStep,setSelectedStep]=useState(0);
  const [receiptPreview,setReceiptPreview]=useState('');
  const [hasArrivalIssue,setHasArrivalIssue]=useState(false);
  const [odometer,setOdometer]=useState('');
  const [receiverName,setReceiverName]=useState('');
  const [notes,setNotes]=useState('');
  const [photos,setPhotos]=useState<File[]>([]);
  const [photoPreviews,setPhotoPreviews]=useState<string[]>([]);
  const [expenseCategory,setExpenseCategory]=useState('BBM');
  const [expenseAmount,setExpenseAmount]=useState('');
  const [expenseNotes,setExpenseNotes]=useState('');
  const [expenseReceipt,setExpenseReceipt]=useState<File|null>(null);
  const [formError,setFormError]=useState('');
  const [notice,setNotice]=useState('');
  const [previewDoc,setPreviewDoc]=useState<{title:string;url:string;isImage:boolean;isPdf:boolean}|null>(null);
  const [locationModal,setLocationModal]=useState(false);
  const [locationError,setLocationError]=useState('');
  const [locationChecking,setLocationChecking]=useState(false);
  const [showHistory,setShowHistory]=useState(false);
  const sigCanvas=useRef<SignatureCanvas|null>(null);
  const actionLock=useRef(false);
  const requestSeq=useRef(0);
  const closeRef=useRef<HTMLButtonElement|null>(null);
  useEffect(()=>{try{localStorage.setItem(THEME_KEY,theme);}catch{}},[theme]);
  const fetchTaskDetail=useCallback(async()=>{
    const seq=++requestSeq.current;
    setLoading(true);setError('');
    try{
      const res=await api.get(`/pickup/${id}`,{params:{_t:Date.now()}});
      if(seq!==requestSeq.current)return;
      if(res.data?.status==='success'||res.data?.data){setTask(res.data.data||res.data);}
      else {setTask(null);setError('Detail tugas tidak tersedia.');}
    }catch(err){if(seq===requestSeq.current){console.error('Failed to fetch task detail',err);setError('Detail tugas tidak dapat dimuat.');setTask(null);}}
    finally{if(seq===requestSeq.current)setLoading(false);}
  },[id]);
  useEffect(()=>{setTask(null);setNotice('');setModalType(null);fetchTaskDetail();return()=>{requestSeq.current++;};},[fetchTaskDetail]);
  useEffect(()=>{
    const onRefresh=()=>{fetchTaskDetail();};
    window.addEventListener('driver-tasks-updated',onRefresh);
    window.addEventListener('focus',onRefresh);
    return()=>{window.removeEventListener('driver-tasks-updated',onRefresh);window.removeEventListener('focus',onRefresh);};
  },[fetchTaskDetail]);
  useEffect(()=>{const urls=photos.map(f=>URL.createObjectURL(f));setPhotoPreviews(urls);return()=>urls.forEach(url=>URL.revokeObjectURL(url));},[photos]);
  useEffect(()=>{if(!modalType)return;const previous=document.activeElement as HTMLElement|null;closeRef.current?.focus();const old=document.body.style.overflow;document.body.style.overflow='hidden';return()=>{document.body.style.overflow=old;previous?.focus();};},[modalType]);
  useEffect(()=>{if(!expenseReceipt){setReceiptPreview('');return;}const url=URL.createObjectURL(expenseReceipt);setReceiptPreview(url);return()=>URL.revokeObjectURL(url);},[expenseReceipt]);
  const resetForms=()=>{setOdometer('');setReceiverName('');setNotes('');setPhotos([]);setExpenseCategory('BBM');setExpenseAmount('');setExpenseNotes('');setExpenseReceipt(null);setHasArrivalIssue(false);setFormError('');sigCanvas.current?.clear();};
  const openModal=async(type:ActionModal)=>{
    if(actionLock.current)return;
    if(type==='keberangkatan'){
      const perm=await checkLocationPermission();
      if(perm!=='granted'){
        setLocationError(perm==='denied'?'Izin lokasi ditolak oleh browser. Aktifkan izin lokasi di pengaturan browser Anda lalu coba lagi.':'');
        setLocationModal(true);
        return;
      }
      await handleUpdateStatus('on_route');
      return;
    }
    resetForms();setModalType(type);
  };
  const handleAllowLocation=async()=>{
    setLocationChecking(true);setLocationError('');
    try{
      await getCurrentCoordinates();
      setLocationModal(false);
      await handleUpdateStatus('on_route');
    }catch(err:any){
      setLocationError(err?.message||'Gagal mendapatkan izin lokasi. Pastikan GPS aktif dan pilih "Allow / Izinkan" pada browser.');
    }finally{
      setLocationChecking(false);
    }
  };
  const closeModal=()=>{if(actionLock.current)return;resetForms();setModalType(null);};
  const openWorkflow=(step:number)=>{if(actionLock.current)return;resetForms();setSelectedStep(step);setModalType('workflow');};
  const handleFileChange=(e:React.ChangeEvent<HTMLInputElement>)=>{const files=Array.from(e.target.files||[]);setPhotos(prev=>[...prev,...files].slice(0,20));e.target.value='';};
  const handleUpdateStatus=async(newStatus:string)=>{
    if(actionLock.current)return;
    const allowedNext:Record<string,string>={assigned:'on_route',on_route:'arrived',arrived:'delivered'};
    if(allowedNext[String(task?.status||'').toLowerCase()]!==newStatus){setFormError('Tahapan ini belum dapat diproses. Muat ulang detail tugas.');return;}
    if(newStatus==='delivered'&&!receiverName.trim()){setFormError('Isi nama penerima barang terlebih dahulu.');return;}
    if(odometer!==''&&(!Number.isFinite(Number(odometer))||Number(odometer)<0)){setFormError('Odometer harus berupa angka non-negatif.');return;}
    actionLock.current=true;setActionLoading(true);setFormError('');
    try{
      const formData=new FormData();formData.append('status',newStatus);
      try{const coords=await getCurrentCoordinates();formData.append('latitude',String(coords.latitude));formData.append('longitude',String(coords.longitude));}catch(e){console.warn('GPS not available:',e);}
      if(odometer){
        formData.append('odometer',odometer);
        if(newStatus==='delivered')formData.append('completed_odometer',odometer);
      }
      if(receiverName){
        formData.append('recipient_name',receiverName.trim());
        formData.append('receiver_name',receiverName.trim());
      }
      if(newStatus==='arrived'){
        formData.append('has_issue',hasArrivalIssue?'1':'0');
        if(notes){
          formData.append('arrival_notes',notes);
          if(hasArrivalIssue)formData.append('failure_reason',notes);
        }
      }else if(newStatus==='delivered'){
        formData.append('has_issue',hasArrivalIssue?'1':'0');
        if(notes){
          formData.append('notes',notes);
          if(hasArrivalIssue)formData.append('failure_reason',notes);
        }
      }else if(notes){
        formData.append('notes',notes);
      }
      if(sigCanvas.current&&!sigCanvas.current.isEmpty())formData.append('signature_image',sigCanvas.current.getTrimmedCanvas().toDataURL('image/png'));
      photos.forEach(f=>{formData.append('photos[]',f);formData.append('attachments[]',f);});
      const res=await api.post(`/pickup/${id}/status`,formData);
      if(res.data?.status==='error'||res.data?.success===false)throw new Error(res.data?.message||'Gagal memperbarui status');
      const updatedTask=res.data?.data&&typeof res.data.data==='object'?res.data.data:null;
      setTask((prev:any)=>prev?{...prev,...(updatedTask||{}),status:updatedTask?.status||newStatus}:prev);
      setModalType(null);resetForms();setNotice('Status tugas berhasil diperbarui.');window.dispatchEvent(new Event('driver-task-status-changed'));await fetchTaskDetail();
    }catch(err:any){setFormError(err.response?.data?.message||err.message||'Gagal memperbarui status');}
    finally{actionLock.current=false;setActionLoading(false);}
  };
  const handleAddExpense=async()=>{
    if(actionLock.current)return;
    if(!expenseAmount.trim()||!Number.isFinite(Number(expenseAmount))||Number(expenseAmount)<=0){setFormError('Isi nominal biaya lebih dari Rp 0.');return;}
    actionLock.current=true;setActionLoading(true);setFormError('');
    try{
      const formData=new FormData();formData.append('category',expenseCategory);formData.append('amount',expenseAmount);if(expenseNotes)formData.append('notes',expenseNotes);if(expenseReceipt)formData.append('receipt',expenseReceipt);
      const res=await api.post(`/pickup/${id}/expenses`,formData);
      if(res.data?.status==='error'||res.data?.success===false)throw new Error(res.data?.message||'Gagal mencatat pengeluaran');
      setModalType(null);resetForms();setNotice('Pengeluaran berhasil dicatat.');await fetchTaskDetail();
    }catch(err:any){setFormError(err.response?.data?.message||err.message||'Gagal mencatat pengeluaran');}
    finally{actionLock.current=false;setActionLoading(false);}
  };
  const currentStatus=String(task?.status||'').toLowerCase();
  const badge=statusInfo(currentStatus);
  const ref=task?.reference_number||`TRP-${task?.id??id??''}`;
  // Do not route drivers to invented fallback coordinates. Both values must come from the same pair.
  const lat=parseCoord(task?.destination_latitude),lng=parseCoord(task?.destination_longitude);
  const hasCoords=Number.isFinite(lat)&&Number.isFinite(lng)&&Math.abs(lat)<=90&&Math.abs(lng)<=180&&!(lat===0&&lng===0);
  const rawExpenses=Array.isArray(task?.expenses)?task.expenses:Array.isArray(task?.shift?.expenses)?task.shift.expenses:null;
  const expenses:any[]=rawExpenses??[];
  const expensesKnown=rawExpenses!==null;
  const totalExpense=expenses.reduce((sum,exp)=>sum+(Number.isFinite(Number(exp.amount))?Number(exp.amount):0),0);
  const expenseTotal=expensesKnown&&expenses.every(exp=>exp.amount!=null&&exp.amount!==''&&Number.isFinite(Number(exp.amount)))?money(totalExpense):'—';
  const isPickup=task?.task_type==='pickup';
  const formatQty=(v:unknown)=>{if(v==null||v==='')return null;const n=Number(v);return Number.isFinite(n)?String(n):String(v);};
  const uom=task?.unit||task?.unit_measure||task?.uom;
  const qtyNum=formatQty(task?.quantity);
  const qty=qtyNum==null?'—':`${qtyNum}${uom?' '+uom:''}`;
  const receiver=task?.receiver_name||task?.recipient_name||task?.customer_name;
  const steps=['Penugasan','Berangkat','Tiba di lokasi','Serah terima'];
  const details=[['Kategori barang',task?.item_category||task?.category],['Kuantitas',qty],['Kendaraan',task?.vehicle_plate_number||task?.vehicle?.plate_number],['Nama kendaraan',task?.vehicle_name||task?.vehicle?.name],['Tanggal pickup (jadwal)',date(task?.pickup_date)],['Tanggal dispatch (jadwal)',date(task?.dispatch_date)]];
  const fields=(items:Array<[string,unknown] | string[]>)=><dl className="aqt-fields">{items.map(([label,value])=><div key={label}><dt>{label}</dt><dd>{text(value)}</dd></div>)}</dl>;

  const expenseRows=()=>expenses.length?<div className="aqt-expense-list">{expenses.map((exp,i)=><div className="aqt-expense-row" key={exp.id??i}><span className="aqt-type-icon aqt-blue"><Wallet/></span><div><strong>{text(exp.category)}</strong>{exp.notes&&<p>{exp.notes}</p>}</div><strong>{money(exp.amount)}</strong></div>)}</div>:<p className="aqt-muted">{expensesKnown?'Belum ada pengeluaran yang dicatat.':'Data pengeluaran belum tersedia dari API.'}</p>;
  // Optional read-only mappings: verify these names against the current API schema.
  const driverName=task?.driver_name||task?.driver?.name||task?.driver?.full_name;
  const coDriverName=task?.co_driver_name||task?.co_driver?.name||task?.co_driver?.full_name;
  const creatorName=task?.created_by_name||task?.creator?.full_name||task?.creator?.name;
  const adminName=task?.assigned_by_name||task?.assigned_by?.full_name||task?.assigned_by?.name;
  const documentNumber=task?.document_number||task?.reference_number;
  const doEasy=task?.do_easy_number||task?.no_do_easy||task?.do_number||task?.do_easy||task?.easy_do_number;
  const vehiclePlate=task?.vehicle_plate_number||task?.vehicle?.plate_number;
  const vehicleName=task?.vehicle_name||task?.vehicle?.name;
  const parsedItemDesc=(()=>{if(typeof task?.item_description!=='string')return null;const s=task.item_description.trim();if(!s.startsWith('{'))return null;try{return JSON.parse(s);}catch{return null;}})();
  const itemSummaryText=parsedItemDesc?.summary??(parsedItemDesc?null:task?.item_description);
  const goodsSource=Array.isArray(task?.items)?task.items:Array.isArray(task?.goods)?task.goods:Array.isArray(parsedItemDesc?.items)?parsedItemDesc.items:null;
  const goods:any[]=goodsSource?.filter((item:any)=>item&&typeof item==='object')??(itemSummaryText||task?.item_category||task?.quantity!=null?[{description:itemSummaryText||task?.item_category,quantity:task?.quantity,unit:task?.unit}]:[]);
  const docsSource=Array.isArray(task?.documents)?task.documents:Array.isArray(task?.additional_documents)?task.additional_documents:Array.isArray(task?.attachments)?task.attachments:Array.isArray(task?.files)?task.files:Array.isArray(task?.document_urls)?task.document_urls:(task?.document_url||task?.document_path?[task.document_url||task.document_path]:null);
  const docs:any[]=docsSource?.filter((doc:any)=>doc!=null)??[];
  const safeDocumentUrl=(value:unknown)=>{if(typeof value!=='string'||!value.trim())return null;try{const u=new URL(value,window.location.origin);return ['https:','http:'].includes(u.protocol)?u.href:null;}catch{return null;}};
  const openDocPreview=(title:string,url:string)=>{
    const clean=url.split('?')[0].toLowerCase();
    const isImage=/\.(png|jpe?g|gif|webp|bmp|svg)$/.test(clean);
    const isPdf=/\.pdf$/.test(clean);
    setPreviewDoc({title,url,isImage,isPdf});
  };
  const assignmentFields=[['Dokumen',documentNumber],['No. DO Easy',doEasy],['Muatan',qty],['Driver',driverName],['Co-Driver',coDriverName],['Kendaraan',vehiclePlate],['Nama kendaraan',vehicleName],['Tugas dibuat oleh',creatorName],['Penugasan oleh',adminName]];
  const routeDetail=()=> <div className="aqt-route"><div className="aqt-stop"><span className="aqt-origin-dot"/><div><small>01 · LOKASI AWAL</small><strong>{task.pickup_name||'Lokasi asal belum tersedia'}</strong>{task.pickup_pic&&<p>PIC: {text(task.pickup_pic)}</p>}<p>{task.pickup_location||task.pickup_address||'Alamat lengkap belum tersedia'}</p></div></div><div className="aqt-stop"><MapPin className="aqt-destination-dot"/><div><small>02 · LOKASI DROPOFF</small><strong>{task.destination||'Tujuan belum tersedia'}</strong>{(task.destination_pic||task.recipient_name)&&<p>PIC / penerima: {text(task.destination_pic||task.recipient_name)}</p>}<p>{task.destination_address||task.recipient_address||task.dropoff_address||task.address||'Alamat lengkap belum tersedia'}</p></div></div></div>;
  const goodsView=()=>goods.length?<div className="aqt-goods-list"><div className="aqt-goods-head"><span>No</span><span>Deskripsi Barang</span><span>Qty</span></div>{goods.map((item,i)=><div className="aqt-goods-row" key={item.id??i}><span>{i+1}</span><div><strong style={{whiteSpace:'pre-line'}}>{text(item.description||item.item_description||item.item_name||item.name)}</strong>{item.item_number&&<p>{text(item.item_number)}</p>}{item.notes&&<p>{text(item.notes)}</p>}</div><strong>{text(item.quantity??item.qty)}{item.unit?' '+text(item.unit):''}</strong></div>)}</div>:<p className="aqt-muted">{goodsSource?'Tidak ada barang bawaan tercatat.':'Data daftar barang belum tersedia dari API.'}</p>;
  const documentsView=()=>docs.length?<div className="aqt-document-list">{docs.map((doc,i)=>{const rawUrl=typeof doc==='string'?doc:(doc?.url||doc?.file_url||doc?.document_url||doc?.path||doc?.file_path);const normalizedUrl=typeof rawUrl==='string'&&rawUrl.trim()&&!rawUrl.startsWith('http')&&!rawUrl.startsWith('/')?`/storage/${rawUrl.replace(/^\/+/,'')}`:rawUrl;const url=safeDocumentUrl(normalizedUrl);const title=text(typeof doc==='string'?(doc.split('/').pop()||`Dokumen ${i+1}`):(doc?.name||doc?.file_name||doc?.title||`Dokumen ${i+1}`));return <div className="aqt-document-row" key={doc?.id??i} role={url?'button':undefined} tabIndex={url?0:undefined} style={url?{cursor:'pointer'}:undefined} onClick={()=>{if(url)openDocPreview(title,url);}} onKeyDown={e=>{if(url&&(e.key==='Enter'||e.key===' ')){e.preventDefault();openDocPreview(title,url);}}}><FileText/><div><strong>{title}</strong></div>{url&&<div style={{display:'flex',gap:'6px',flex:'none'}} onClick={e=>e.stopPropagation()}><button type="button" className="aqt-button aqt-soft-button" onClick={()=>openDocPreview(title,url)}><Eye/> Lihat</button><a className="aqt-icon-button" href={url} target="_blank" rel="noopener noreferrer" aria-label={`Buka ${title} di tab baru`} title="Buka di tab baru"><ExternalLink/></a></div>}</div>;})}</div>:<div className="aqt-doc-empty"><FolderOpen/><p>{docsSource?'Tidak ada dokumen tambahan dari admin.':'Data dokumen tambahan belum tersedia dari API.'}</p></div>;
  const workflow=[
    {title:'Penugasan',icon:Package,description:'Informasi tugas yang diberikan kepada driver.',modal:null},
    {title:'Keberangkatan',icon:Truck,description:'Pencatatan odometer awal dan foto kendaraan sebelum perjalanan.',modal:'keberangkatan' as const},
    {title:'Kedatangan',icon:MapPin,description:'Konfirmasi tiba di tujuan dan foto bukti kedatangan.',modal:'tiba' as const},
    {title:'Serah Terima',icon:CheckCircle2,description:'Konfirmasi penerima, foto barang dan tanda tangan digital.',modal:'serah_terima' as const},
  ];
  const stepState=(i:number)=>badge.step<0?'unknown':badge.step>=i?'done':badge.step+1===i?'next':'waiting';
  const stepLabel=(i:number)=>({unknown:'Tidak dapat dipastikan',done:'Tercapai',next:'Tahap berikutnya',waiting:'Belum tercapai'}[stepState(i)]);
  const canOpenStep=(i:number)=>badge.step>=0&&badge.step<3&&i===badge.step+1;
  const odoStart=task?.start_odometer??task?.odo_start??task?.odometer_start??task?.initial_odometer;
  const odoEnd=task?.completed_odometer??task?.end_odometer??task?.odo_end??task?.odometer_end??task?.final_odometer;
  const formatOdo=(v:unknown)=>v!=null&&v!==''&&Number.isFinite(Number(v))?`${Number(v).toLocaleString('id-ID')} km`:'Belum tersedia';
  const workflowFields=(i:number):Array<[string,unknown]>=>i===0?[
    ['Nomor referensi',ref],['Jenis tugas',isPickup?'Pickup':'Distribusi'],['Tanggal penugasan',date(task?.assigned_at)],['Kendaraan',vehiclePlate],['Kategori barang',task?.item_category||task?.category],['Kuantitas',qty],['Dokumen tersedia',docs.length?`${docs.length} file`:'Tidak ada']
  ]:i===1?[
    ['Kendaraan',vehiclePlate],['Lokasi asal',task?.pickup_name],['Alamat asal',task?.pickup_location||task?.pickup_address||task?.pickup_name],['Jadwal dispatch',date(task?.dispatch_date)],['Waktu berangkat aktual',task?.departed_at||task?.started_at||task?.departure_time?date(task?.departed_at||task?.started_at||task?.departure_time):'Belum tersedia'],['Odometer awal',formatOdo(odoStart)]
  ]:i===2?[
    ['Tujuan',task?.destination],['Alamat tujuan',task?.destination_address||task?.recipient_address||task?.dropoff_address||task?.address],['Waktu tiba aktual',task?.arrived_at||task?.arrival_time?date(task?.arrived_at||task?.arrival_time):'Belum tersedia'],['Odometer akhir',formatOdo(odoEnd)],['Catatan',task?.arrival_notes||task?.failure_reason||task?.notes]
  ]:[['Nama penerima / pelanggan',receiver],['Kontak',task?.recipient_phone],['Alamat penerima',task?.destination_address||task?.recipient_address||task?.address],['Kuantitas penugasan',qty],['Odometer awal',formatOdo(odoStart)],['Odometer akhir',formatOdo(odoEnd)],['Waktu serah terima aktual',task?.delivered_at||task?.completed_at||task?.handover_at?date(task?.delivered_at||task?.completed_at||task?.handover_at):'Belum tersedia']];
  const stepPhotos=(i:number):string[]=>{
    const raw=i===1?(task?.departure_photos||task?.start_photos):i===2?(task?.arrival_photos||task?.arrived_photos):i===3?(task?.delivery_photos||task?.handover_photos||task?.pod_photos):null;
    const list=Array.isArray(raw)?raw:Array.isArray(task?.photos)?task.photos:Array.isArray(task?.attachments)?task.attachments:[];
    return list.map((p:any)=>safeDocumentUrl(typeof p==='string'?p:(p?.url||p?.file_url||p?.file_path||p?.path))).filter((u:string|null):u is string=>Boolean(u));
  };
  const stepSignatureUrl=(i:number)=>i===3?safeDocumentUrl(task?.signature_url||task?.recipient_signature||task?.signature):null;
  const progress=()=> <div className="aqt-steps" aria-label="Detail setiap tahapan workflow">{steps.map((s,i)=><button type="button" key={s} data-state={stepState(i)} aria-label={`${workflow[i].title}: ${stepLabel(i)}. Lihat detail`} onClick={()=>openWorkflow(i)}><span>{stepState(i)==='done'?<CheckCircle2/>:i+1}</span><small>{s}</small></button>)}</div>;
  const workflowList=()=> <div className="aqt-workflow-list">{workflow.map((item,i)=><button type="button" key={item.title} onClick={()=>openWorkflow(i)}><span className={`aqt-type-icon aqt-${stepState(i)==='done'?'green':stepState(i)==='next'?'blue':'neutral'}`}><item.icon/></span><span><strong>{item.title}</strong><small>{stepLabel(i)}</small></span><ChevronRight/></button>)}</div>;
  const action=currentStatus==='assigned'?{modal:'keberangkatan' as const,label:'Mulai Perjalanan',icon:Truck}:currentStatus==='on_route'?{modal:'tiba' as const,label:'Konfirmasi Tiba di Lokasi',icon:MapPin}:currentStatus==='arrived'?{modal:'serah_terima' as const,label:'Selesaikan & Serah Terima',icon:CheckCircle2}:null;
  const photoLabel=modalType==='keberangkatan'?'Foto odometer / kendaraan':modalType==='tiba'?'Foto bukti kendala':'Foto barang & penerima';
  const PhotoField=()=> <div className="aqt-form-field"><div className="aqt-section-head"><label htmlFor="aqt-photos">{photoLabel}</label><small className="aqt-muted">{photos.length}/10</small></div><label className="aqt-upload" htmlFor="aqt-photos"><Camera/><span><strong>{photos.length>=10?'Batas foto tercapai':'Ambil / pilih foto'}</strong><small>Maksimal 10 foto per tahap</small></span><Plus/><input id="aqt-photos" type="file" accept="image/*" multiple onChange={handleFileChange} disabled={actionLoading||photos.length>=10}/></label>{photos.length>0&&<div className="aqt-photo-grid">{photos.map((f,i)=><div key={`${f.name}-${i}`}>{photoPreviews[i]&&<img src={photoPreviews[i]} alt={`Bukti ${i+1}`}/>}<button type="button" aria-label={`Hapus foto ${i+1}`} disabled={actionLoading} onClick={()=>setPhotos(prev=>prev.filter((_,j)=>i!==j))}><X/></button></div>)}</div>}</div>;
  const modalMeta=modalType==='workflow'?{title:workflow[selectedStep].title,icon:workflow[selectedStep].icon,eyebrow:`WORKFLOW · ${String(selectedStep+1).padStart(2,'0')} / 04`,description:workflow[selectedStep].description}:modalType==='keberangkatan'?{title:'Mulai Perjalanan',icon:Truck,eyebrow:'CHECKPOINT 02 / 04',description:'Catat kondisi awal sebelum menjalankan tugas.'}:modalType==='tiba'?{title:'Konfirmasi Tiba',icon:MapPin,eyebrow:'CHECKPOINT 03 / 04',description:'Konfirmasi bahwa Anda telah tiba di lokasi tujuan.'}:modalType==='serah_terima'?{title:'Bukti Serah Terima',icon:CheckCircle2,eyebrow:'CHECKPOINT 04 / 04',description:'Lengkapi bukti penerimaan sebelum menyelesaikan tugas.'}:{title:'Tambah Pengeluaran',icon:Wallet,eyebrow:'TRIP EXPENSE',description:'Catat pengeluaran untuk penugasan ini.'};
  const selectedAction=workflow[selectedStep].modal;
  return <div className="aqt aqt-detail-page" data-aqt-theme={theme}>
    <header className="aqt-header"><div className="aqt-header-inner"><button className="aqt-icon-button" aria-label="Kembali ke daftar tugas" onClick={()=>navigate('/tasks')}><ArrowLeft/></button><div className="aqt-brand aqt-detail-brand"><strong>AQPA<i/></strong><small>MOBILITY SYSTEM</small></div><div className="aqt-header-tools"><div className="aqt-theme" role="group" aria-label="Tema"><button type="button" aria-label="Light Mode" aria-pressed={theme==='light'} onClick={()=>setTheme('light')}><Sun/></button><button type="button" aria-label="Dark Mode" aria-pressed={theme==='dark'} onClick={()=>setTheme('dark')}><Moon/></button></div></div></div></header>
    <main className="aqt-main">
      {loading?<div className="aqt-empty aqt-panel" role="status"><Loader2 className="aqt-spin"/><p>Memuat detail tugas...</p></div>:!task||error?<div className="aqt-empty aqt-panel" role="alert"><AlertCircle/><h2>{error||'Tugas Tidak Ditemukan'}</h2><button className="aqt-button aqt-secondary" onClick={fetchTaskDetail}><RefreshCw/> Coba lagi</button><button className="aqt-text-button" onClick={()=>navigate('/tasks')}>Kembali ke daftar tugas</button></div>:<>
        <div className="aqt-title"><div><h1>Detail Penugasan</h1><p>Informasi dan progres perjalanan.</p></div><span className="aqt-title-icon"><Truck/></span></div>
        {notice&&<div className="aqt-notice" role="status"><CheckCircle2/>{notice}<button aria-label="Tutup pemberitahuan" onClick={()=>setNotice('')}><X/></button></div>}
        <section className="aqt-cockpit aqt-trip-control"><div className="aqt-cockpit-head"><span><Navigation/> TRIP CONTROL</span><span className={`aqt-badge aqt-${badge.tone}`}><i/>{badge.label}</span></div><div className="aqt-ref-full"><small>{isPickup?'PICKUP':'DISTRIBUSI'} · NOMOR REFERENSI</small><strong>{ref}</strong><button type="button" className="aqt-copy" aria-label="Salin nomor referensi" onClick={async()=>{try{await navigator.clipboard.writeText(ref);setNotice('Nomor referensi disalin.');}catch{setNotice('Tidak dapat menyalin nomor referensi.');}}}><Copy/></button></div><p className="aqt-control-route">{text(task.pickup_name)} → {text(task.destination)}</p><div className="aqt-control-date"><Calendar/> {date(task.dispatch_date||task.pickup_date||task.assigned_at)}</div><div className="aqt-control-crew"><div><Truck/><span><small>KENDARAAN</small><strong>{text(vehiclePlate)}</strong><small>{text(vehicleName)}</small></span></div><div><User/><span><small>DRIVER</small><strong>{text(driverName)}</strong></span></div></div></section>
        <section className="aqt-panel aqt-detail-panel aqt-progress-panel"><div className="aqt-section-head"><h2><Clock/> Progress Perjalanan</h2><span className="aqt-progress-count">{badge.step<0?'—':`${badge.step+1}/4 Tahap`}</span></div><div className="aqt-stage-track"><span style={{width:`${badge.step<0?0:(badge.step+1)*25}%`}}/></div>{progress()}<p className="aqt-muted aqt-progress-caption">Ketuk tahapan untuk melihat detail workflow.</p></section>
        <div className="aqt-detail-tabs aqt-four-tabs" role="group" aria-label="Tampilan tugas">{([{id:'detail',label:'Detail',icon:ClipboardList},{id:'goods',label:'Barang',icon:Package},{id:'docs',label:'Dokumen',icon:FolderOpen},{id:'report',label:'Report',icon:FileText}] as const).map(t=><button type="button" key={t.id} aria-pressed={tab===t.id} onClick={()=>setTab(t.id)}><t.icon/> {t.label}</button>)}</div>
        {tab==='detail'?<div className="aqt-detail-grid">
          <section className="aqt-panel aqt-detail-panel aqt-route-panel"><h2><MapPin/> Rute &amp; Estimasi</h2>{routeDetail()}{fields([['Jadwal dispatch',date(task.dispatch_date)],['Estimasi tiba',task.estimated_arrival]])}<button className="aqt-button aqt-soft-button aqt-wide" disabled={!hasCoords && !(task.destination_address || task.destination)} onClick={()=>{if(hasCoords){openExternalGoogleMapsNavigation(lat,lng);}else{const q=encodeURIComponent(String(task.destination_address||task.destination));window.open(`https://www.google.com/maps/dir/?api=1&destination=${q}`,'_blank');}}}><Navigation/> Buka Google Maps <ArrowRight/></button>{!hasCoords&&<p className="aqt-muted">Koordinat tujuan belum tersedia; navigasi menggunakan nama/alamat tujuan.</p>}</section>
          <section className="aqt-panel aqt-detail-panel"><h2><ClipboardList/> Informasi Penugasan</h2>{fields(assignmentFields)}<div className="aqt-note"><small>Catatan</small><p>{text(task.notes)}</p></div><div className="aqt-note"><small>Penugasan oleh</small><p>{text(adminName)}</p>{task.assigned_by_phone&&<a className="aqt-button aqt-soft-button" href={`tel:${task.assigned_by_phone}`}><Phone/> Hubungi admin</a>}</div></section>
          <section className="aqt-panel aqt-detail-panel"><h2><User/> Penerima Barang</h2>{fields([['Nama penerima / pelanggan',receiver]])}{task.recipient_phone&&<a className="aqt-button aqt-soft-button" href={`tel:${task.recipient_phone}`}><Phone/> {task.recipient_phone}</a>}</section>
          <section className="aqt-panel aqt-detail-panel"><div className="aqt-section-head"><h2><Wallet/> Pengeluaran Tugas</h2><button className="aqt-button aqt-soft-button" onClick={()=>openModal('expense')}><Plus/> Tambah</button></div><div className="aqt-expense-total"><small>Total pengeluaran tercatat</small><strong>{expenseTotal}</strong></div>{expenseRows()}</section>
        </div>:tab==='goods'?<section className="aqt-panel aqt-detail-panel"><h2><Package/> Daftar Barang Bawaan</h2>{goodsView()}</section>:tab==='docs'?<div className="aqt-detail-grid"><section className="aqt-panel aqt-detail-panel"><h2><FolderOpen/> Dokumen Penugasan</h2>{fields([['Nomor dokumen',documentNumber],['No. DO Easy',doEasy]])}<h2>Dokumen Tambahan</h2>{documentsView()}</section><section className="aqt-panel aqt-detail-panel"><h2><Camera/> Dokumen / Bukti Upload Driver</h2>{(()=>{const rawDriverPhotos=[...stepPhotos(1).map((u,i)=>({title:`Bukti Keberangkatan ${i+1}`,url:u})),...stepPhotos(2).map((u,i)=>({title:`Bukti Kedatangan ${i+1}`,url:u})),...stepPhotos(3).map((u,i)=>({title:`Bukti Serah Terima ${i+1}`,url:u}))];const sig=stepSignatureUrl(3);if(sig)rawDriverPhotos.push({title:'Tanda Tangan Penerima',url:sig});const seen=new Set<string>();const driverPhotos=rawDriverPhotos.filter(item=>{if(seen.has(item.url))return false;seen.add(item.url);return true;});return driverPhotos.length?<div className="aqt-photo-grid">{driverPhotos.map((item,idx)=><div key={idx} style={{cursor:'pointer'}} onClick={()=>openDocPreview(item.title,item.url)}><img src={item.url} alt={item.title}/></div>)}</div>:<div className="aqt-doc-empty"><Camera/><p>Belum ada foto atau bukti yang diunggah driver pada tugas ini.</p></div>;})()}</section></div>:<section className="aqt-panel aqt-report" aria-label="Report penugasan"><div className="aqt-section-head aqt-no-print"><div><h2><FileText/> Report Perjalanan</h2><p className="aqt-muted">Ringkasan data penugasan tersimpan.</p></div><button className="aqt-button aqt-soft-button" onClick={()=>window.print()}><Printer/> Cetak / PDF</button></div><div className="aqt-report-heading"><small>AQPA · MOBILITY SYSTEM</small><h2>REPORT PENUGASAN</h2><strong>{ref}</strong></div><div className="aqt-report-summary"><div><small>Status saat ini</small><span className={`aqt-badge aqt-${badge.tone}`}>{badge.label}</span></div><div><small>Total pengeluaran</small><strong>{expenseTotal}</strong></div></div><h3>01 / Informasi Penugasan</h3>{fields([['Nomor referensi',ref],['Jenis tugas',isPickup?'Pickup':'Distribusi'],['Tanggal penugasan',date(task.assigned_at)],...details,...assignmentFields.filter(([label])=>!['Kendaraan','Nama kendaraan'].includes(label))])}<h3>02 / Rute Perjalanan</h3>{routeDetail()}<h3>03 / Progres &amp; Penerima</h3><div className="aqt-no-print">{workflowList()}</div>{fields([['Status tersimpan',badge.label],['Nama penerima / pelanggan',receiver],['Kontak',task.recipient_phone],['Catatan tugas',task.notes]])}{Array.isArray(task?.histories)&&task.histories.length>0&&<div style={{marginTop:'14px'}}><button type="button" className="aqt-no-print" onClick={()=>setShowHistory(v=>!v)} style={{width:'100%',display:'flex',alignItems:'center',justifyContent:'space-between',padding:'10px 12px',borderRadius:'10px',border:'1px solid var(--line, #dce4ee)',background:'var(--surface-soft, #f8fafc)',cursor:'pointer',fontSize:'13px',fontWeight:600,color:'var(--ink, #15283e)'}}><span>Log Activity ({task.histories.length})</span><ChevronRight style={{width:'16px',height:'16px',transform:showHistory?'rotate(90deg)':'none',transition:'transform 0.2s'}}/></button>{showHistory&&<div style={{marginTop:'10px',display:'flex',flexDirection:'column',gap:'10px',paddingLeft:'12px',borderLeft:'2px solid var(--line, #dce4ee)'}}>{task.histories.map((h:any,i:number)=>{const st=statusInfo(String(h.status||''));const dotColor=st.tone==='green'?'#16a34a':st.tone==='amber'||st.tone==='red'?'#dc2626':st.tone==='blue'?'#145bd4':'#94a3b8';const timeStr=h.created_at?new Date(h.created_at).toLocaleString('id-ID',{day:'numeric',month:'short',hour:'2-digit',minute:'2-digit'}):'—';return <div key={h.id??i} style={{position:'relative',padding:'8px 12px',borderRadius:'10px',background:'var(--surface-soft, #f8fafc)',border:'1px solid var(--line, #e2e8f0)'}}><span style={{position:'absolute',left:'-19px',top:'13px',width:'10px',height:'10px',borderRadius:'50%',background:dotColor,border:'2px solid #fff',boxShadow:'0 0 0 1px '+dotColor}}/><div style={{display:'flex',justifyContent:'space-between',alignItems:'center',gap:'8px',marginBottom:h.notes?'4px':'0'}}><span className={`aqt-badge aqt-${st.tone}`} style={{fontSize:'11px',padding:'2px 8px'}}><i/>{st.label}</span><small className="aqt-muted" style={{fontSize:'11px'}}>{timeStr}</small></div>{h.notes&&<p style={{margin:0,fontSize:'12.5px',lineHeight:1.4,color:'var(--ink, #1e293b)'}}>{h.notes}</p>}</div>;})}</div>}</div>}<p className="aqt-muted">Waktu aktual dan bukti checkpoint belum terverifikasi dari API.</p><h3>04 / Daftar Barang</h3>{goodsView()}<h3>05 / Rincian Pengeluaran</h3>{expenseRows()}<div className="aqt-report-total"><span>Total tercatat</span><strong>{expenseTotal}</strong></div><h3>06 / Dokumen Tambahan</h3>{documentsView()}<p className="aqt-muted">Report ini merupakan ringkasan data API tugas, bukan dokumen serah terima resmi.</p></section>}
      </>}
    </main>
    {!loading&&task&&!error&&!report&&<div className="aqt-action-bar"><div>{action?<button className="aqt-button aqt-primary aqt-wide" onClick={()=>openModal(action.modal)}><action.icon/> {action.label}<ArrowRight/></button>:<button className="aqt-button aqt-soft-button aqt-wide" onClick={()=>setTab('report')}><FileText/> Lihat Report <ArrowRight/></button>}</div></div>}
    {modalType&&<div className="aqt-modal-backdrop" onKeyDown={e=>{if(e.key==='Escape')closeModal();if(e.key==='Tab'){const els=e.currentTarget.querySelectorAll<HTMLElement>('button:not([disabled]),input:not([disabled]),select:not([disabled]),textarea:not([disabled]),[tabindex="0"]');const first=els[0],last=els[els.length-1];if(e.shiftKey&&document.activeElement===first){e.preventDefault();last?.focus();}else if(!e.shiftKey&&document.activeElement===last){e.preventDefault();first?.focus();}}}}><section className="aqt-modal" role="dialog" aria-modal="true" aria-labelledby="aqt-modal-title"><div className="aqt-modal-head"><span className="aqt-modal-icon"><modalMeta.icon/></span><div className="aqt-modal-title"><small>{modalMeta.eyebrow}</small><h2 id="aqt-modal-title">{modalMeta.title}</h2></div><button ref={closeRef} type="button" className="aqt-icon-button" aria-label="Tutup" disabled={actionLoading} onClick={closeModal}><X/></button></div>
      <fieldset className="aqt-modal-body" disabled={actionLoading} style={{paddingBottom:'20px',overflowY:'auto',maxHeight:'calc(88vh - 150px)'}}>
        <div className="aqt-modal-context"><div><small>NOMOR REFERENSI</small><strong>{ref}</strong></div><span className={`aqt-badge aqt-${badge.tone}`}>{badge.label}</span></div>
        <p className="aqt-muted">{modalMeta.description}</p>
        {modalType==='workflow'&&<><div className="aqt-workflow-state"><Clock/><span>{stepLabel(selectedStep)}</span></div>{fields(workflowFields(selectedStep))}{Array.isArray(task?.histories)&&task.histories.length>0&&<div style={{marginTop:'14px'}}><button type="button" onClick={()=>setShowHistory(v=>!v)} style={{width:'100%',display:'flex',alignItems:'center',justifyContent:'space-between',padding:'10px 12px',borderRadius:'10px',border:'1px solid var(--line, #dce4ee)',background:'var(--surface-soft, #f8fafc)',cursor:'pointer',fontSize:'13px',fontWeight:600,color:'var(--ink, #15283e)'}}><span>Log Activity ({task.histories.length})</span><ChevronRight style={{width:'16px',height:'16px',transform:showHistory?'rotate(90deg)':'none',transition:'transform 0.2s'}}/></button>{showHistory&&<div style={{marginTop:'10px',maxHeight:'220px',overflowY:'auto',paddingLeft:'10px',paddingRight:'4px'}}><div style={{display:'flex',flexDirection:'column',gap:'10px',paddingLeft:'12px',borderLeft:'2px solid var(--line, #dce4ee)'}}>{task.histories.map((h:any,i:number)=>{const st=statusInfo(String(h.status||''));const dotColor=st.tone==='green'?'#16a34a':st.tone==='amber'||st.tone==='red'?'#dc2626':st.tone==='blue'?'#145bd4':'#94a3b8';const timeStr=h.created_at?new Date(h.created_at).toLocaleString('id-ID',{day:'numeric',month:'short',hour:'2-digit',minute:'2-digit'}):'—';return <div key={h.id??i} style={{position:'relative',padding:'8px 12px',borderRadius:'10px',background:'var(--surface-soft, #f8fafc)',border:'1px solid var(--line, #e2e8f0)'}}><span style={{position:'absolute',left:'-19px',top:'13px',width:'10px',height:'10px',borderRadius:'50%',background:dotColor,border:'2px solid #fff',boxShadow:'0 0 0 1px '+dotColor}}/><div style={{display:'flex',justifyContent:'space-between',alignItems:'center',gap:'8px',marginBottom:h.notes?'4px':'0'}}><span className={`aqt-badge aqt-${st.tone}`} style={{fontSize:'11px',padding:'2px 8px'}}><i/>{st.label}</span><small className="aqt-muted" style={{fontSize:'11px'}}>{timeStr}</small></div>{h.notes&&<p style={{margin:0,fontSize:'12.5px',lineHeight:1.4,color:'var(--ink, #1e293b)'}}>{h.notes}</p>}</div>;})}</div></div>}</div>}{docs.length>0&&<div style={{marginTop:'12px'}}><strong style={{display:'block',marginBottom:'6px',fontSize:'13px'}}>Dokumen Penugasan</strong>{documentsView()}</div>}{selectedStep>1&&(()=>{const photosList=stepPhotos(selectedStep);const sigUrl=stepSignatureUrl(selectedStep);return (photosList.length>0||sigUrl)?<div className="aqt-workflow-evidence" style={{flexDirection:'column',alignItems:'stretch',gap:'10px'}}><div style={{display:'flex',alignItems:'center',gap:'8px'}}><Camera/><strong>Bukti &amp; Upload Checkpoint</strong></div>{photosList.length>0&&<div className="aqt-photo-grid">{photosList.map((pUrl,idx)=><div key={idx} style={{cursor:'pointer'}} onClick={()=>openDocPreview(`Bukti ${workflow[selectedStep].title} ${idx+1}`,pUrl)}><img src={pUrl} alt={`Bukti ${idx+1}`}/></div>)}</div>}{sigUrl&&<div><small className="aqt-muted" style={{display:'block',marginBottom:'4px'}}>Tanda tangan penerima</small><img src={sigUrl} alt="Tanda tangan penerima" style={{maxHeight:'120px',borderRadius:'8px',border:'1px solid var(--line)',background:'#fff',cursor:'pointer'}} onClick={()=>openDocPreview('Tanda Tangan Penerima',sigUrl)}/></div>}</div>:<div className="aqt-workflow-evidence"><Camera/><div><strong>Bukti checkpoint</strong><p>Belum ada foto atau tanda tangan yang tercatat pada tahap ini.</p></div></div>;})()}{badge.step<0&&<p className="aqt-muted">Status tugas tidak menunjukkan tahapan terakhir yang tercapai. Riwayat checkpoint diperlukan untuk memastikannya.</p>}</>}
        {modalType==='keberangkatan'&&fields([['Kendaraan',task.vehicle_plate_number],['Lokasi asal',task.pickup_name]])}
        {modalType==='tiba'&&fields([['Tujuan',task.destination],['Alamat',task.destination_address||task.recipient_address]])}
        {modalType==='serah_terima'&&fields([['Pelanggan',receiver],['Kuantitas penugasan',qty]])}
        {modalType==='keberangkatan'&&<div className="aqt-form-field"><label htmlFor="aqt-odo">Odometer awal (km)</label><input id="aqt-odo" type="number" min="0" inputMode="decimal" placeholder="Contoh: 15400" value={odometer} onChange={e=>setOdometer(e.target.value)}/></div>}
        {modalType==='tiba'&&<div className="aqt-form-field"><label>Apakah ada kendala di lokasi?</label><div style={{display:'grid',gridTemplateColumns:'1fr 1fr',gap:'8px'}}><button type="button" className={`aqt-button ${!hasArrivalIssue?'aqt-primary':'aqt-secondary'}`} onClick={()=>{setHasArrivalIssue(false);setPhotos([]);}}>Tidak ada kendala</button><button type="button" className={`aqt-button ${hasArrivalIssue?'aqt-primary':'aqt-secondary'}`} onClick={()=>setHasArrivalIssue(true)}>Ada kendala</button></div></div>}
        {modalType==='serah_terima'&&<><div className="aqt-form-field"><label htmlFor="aqt-recipient">Nama penerima barang *</label><input id="aqt-recipient" value={receiverName} onChange={e=>setReceiverName(e.target.value)} placeholder="Nama jelas penerima" required/></div><div className="aqt-form-field"><label htmlFor="aqt-odo-end">Odometer akhir (km)</label><input id="aqt-odo-end" type="number" min="0" inputMode="decimal" placeholder="Contoh: 15450" value={odometer} onChange={e=>setOdometer(e.target.value)}/></div><div className="aqt-form-field"><label>Apakah ada kendala pengiriman?</label><div style={{display:'grid',gridTemplateColumns:'1fr 1fr',gap:'8px'}}><button type="button" className={`aqt-button ${!hasArrivalIssue?'aqt-primary':'aqt-secondary'}`} onClick={()=>setHasArrivalIssue(false)}>Tidak ada kendala</button><button type="button" className={`aqt-button ${hasArrivalIssue?'aqt-primary':'aqt-secondary'}`} onClick={()=>setHasArrivalIssue(true)}>Ada kendala</button></div></div></>}
        {modalType!=='expense'&&modalType!=='workflow'&&<>{(modalType!=='tiba'||hasArrivalIssue)&&PhotoField()}<div className="aqt-form-field"><label htmlFor="aqt-notes">Catatan (opsional)</label><textarea id="aqt-notes" rows={2} value={notes} onChange={e=>setNotes(e.target.value)} placeholder="Catatan perjalanan..."/></div></>}
        {modalType==='expense'&&<><div className="aqt-form-field"><label htmlFor="aqt-category">Kategori biaya</label><select id="aqt-category" value={expenseCategory} onChange={e=>setExpenseCategory(e.target.value)}>{['BBM','Tol','Parkir','Lainnya'].map(c=><option key={c} value={c}>{c}</option>)}</select></div><div className="aqt-form-field"><label htmlFor="aqt-amount">Nominal (Rp) *</label><input id="aqt-amount" type="number" min="1" inputMode="numeric" placeholder="50000" value={expenseAmount} onChange={e=>setExpenseAmount(e.target.value)}/></div><div className="aqt-form-field"><label htmlFor="aqt-receipt">Foto struk / bukti</label><input id="aqt-receipt" type="file" accept="image/*" onChange={e=>setExpenseReceipt(e.target.files?.[0]||null)}/>{expenseReceipt&&<div className="aqt-receipt-preview">{receiptPreview&&<img src={receiptPreview} alt="Preview bukti pengeluaran"/>}<button type="button" className="aqt-text-button" onClick={()=>setExpenseReceipt(null)}>Hapus bukti</button></div>}</div><div className="aqt-form-field"><label htmlFor="aqt-expense-notes">Catatan biaya (opsional)</label><textarea id="aqt-expense-notes" rows={2} value={expenseNotes} onChange={e=>setExpenseNotes(e.target.value)}/></div></>}
        {formError&&<p className="aqt-form-error" role="alert">{formError}</p>}
      </fieldset>{modalType==='workflow'?<div className="aqt-modal-footer"><button type="button" className="aqt-button aqt-secondary" onClick={closeModal}>Tutup</button>{canOpenStep(selectedStep)&&selectedAction?<button type="button" className="aqt-button aqt-primary" onClick={()=>openModal(selectedAction)}>Proses tahap ini <ArrowRight/></button>:<button type="button" className="aqt-button aqt-soft-button" onClick={()=>{closeModal();setTab('report');}}><FileText/> Lihat Report</button>}</div>:<div className="aqt-modal-footer"><button type="button" className="aqt-button aqt-secondary" disabled={actionLoading} onClick={closeModal}>Batal</button><button type="button" className="aqt-button aqt-primary" disabled={actionLoading} onClick={()=>modalType==='expense'?handleAddExpense():handleUpdateStatus(modalType==='keberangkatan'?'on_route':modalType==='tiba'?'arrived':'delivered')}>{actionLoading?<Loader2 className="aqt-spin"/>:modalType==='expense'?<Wallet/>:<CheckCircle2/>}{actionLoading?'Menyimpan...':modalType==='expense'?'Simpan Biaya':modalType==='keberangkatan'?'Mulai Jalan':modalType==='tiba'?'Konfirmasi Tiba':'Kirim Bukti'}</button></div>}
    </section></div>}
    {previewDoc&&<div className="aqt-modal-backdrop aqt-modal-backdrop-fullscreen" onClick={()=>setPreviewDoc(null)}><section className="aqt-modal aqt-modal-fullscreen" role="dialog" aria-modal="true" aria-labelledby="aqt-doc-preview-title" onClick={e=>e.stopPropagation()}><div className="aqt-modal-head"><span className="aqt-modal-icon"><FileText/></span><div className="aqt-modal-title"><small>PREVIEW DOKUMEN</small><h2 id="aqt-doc-preview-title">{previewDoc.title}</h2></div><button type="button" className="aqt-icon-button" aria-label="Tutup preview" onClick={()=>setPreviewDoc(null)}><X/></button></div><div className="aqt-modal-body aqt-modal-body-fullscreen">{previewDoc.isImage?<img src={previewDoc.url} alt={previewDoc.title} style={{width:'100%',height:'100%',objectFit:'contain',borderRadius:'10px',background:'var(--soft)'}}/>:<iframe src={previewDoc.url} title={previewDoc.title} style={{width:'100%',height:'100%',minHeight:'60vh',border:'1px solid var(--line)',borderRadius:'10px',background:'#fff'}}/>}</div><div className="aqt-modal-footer"><button type="button" className="aqt-button aqt-secondary" onClick={()=>setPreviewDoc(null)}>Tutup</button><a className="aqt-button aqt-primary" href={previewDoc.url} target="_blank" rel="noopener noreferrer"><ExternalLink/> Buka di Tab Baru</a></div></section></div>}
    {locationModal&&<div className="aqt-modal-backdrop"><section className="aqt-modal" role="dialog" aria-modal="true" aria-labelledby="aqt-loc-title"><div className="aqt-modal-head"><span className="aqt-modal-icon"><MapPin/></span><div className="aqt-modal-title"><small>IZIN LOKASI GPS</small><h2 id="aqt-loc-title">Aktifkan Live Location</h2></div><button type="button" className="aqt-icon-button" aria-label="Tutup" disabled={locationChecking} onClick={()=>setLocationModal(false)}><X/></button></div><div className="aqt-modal-body"><p className="aqt-muted">Sebelum memulai perjalanan, izinkan akses lokasi (GPS) agar posisi Anda dapat terpantau secara langsung oleh admin selama tugas berjalan.</p>{locationError&&<p className="aqt-form-error" role="alert">{locationError}</p>}</div><div className="aqt-modal-footer"><button type="button" className="aqt-button aqt-secondary" disabled={locationChecking} onClick={()=>{setLocationModal(false);handleUpdateStatus('on_route');}}>Lewati</button><button type="button" className="aqt-button aqt-primary" disabled={locationChecking} onClick={handleAllowLocation}>{locationChecking?<Loader2 className="aqt-spin"/>:<Navigation/>}{locationChecking?'Memeriksa GPS...':'Izinkan Lokasi (Allow)'}</button></div></section></div>}
  </div>;
};
