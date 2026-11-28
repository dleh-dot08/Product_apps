import React, { useState, useEffect } from 'react';
import {
  Camera,
  Plus,
  X,
  Loader2,
  Truck,
  CheckCircle2,
  AlertTriangle,
  Power,
} from 'lucide-react';
import api from '../../services/api';

interface Props {
  visible: boolean;
  onClose: () => void;
  onSuccess: () => void;
  assignedVehicle?: string;
}

export const ClockInModal: React.FC<Props> = ({
  visible,
  onClose,
  onSuccess,
  assignedVehicle,
}) => {
  const [odometer, setOdometer] = useState('');
  const [fuel, setFuel] = useState('');
  const [vehicleCondition, setVehicleCondition] = useState('Baik');
  const [notes, setNotes] = useState('');
  const [photos, setPhotos] = useState<File[]>([]);
  const [photoPreviews, setPhotoPreviews] = useState<string[]>([]);
  const [loading, setLoading] = useState(false);
  const [error, setError] = useState('');

  useEffect(() => {
    if (!visible) {
      setOdometer('');
      setFuel('');
      setVehicleCondition('Baik');
      setNotes('');
      setPhotos([]);
      setPhotoPreviews([]);
      setError('');
    }
  }, [visible]);

  if (!visible) return null;

  const handleFileChange = (e: React.ChangeEvent<HTMLInputElement>) => {
    if (e.target.files && e.target.files.length > 0) {
      const selected = Array.from(e.target.files);
      if (photos.length + selected.length > 10) {
        alert('Anda hanya bisa mengunggah maksimal 10 foto.');
        return;
      }
      setPhotos((prev) => [...prev, ...selected].slice(0, 10));
      const previews = selected.map((f) => URL.createObjectURL(f));
      setPhotoPreviews((prev) => [...prev, ...previews].slice(0, 10));
    }
  };

  const removePhoto = (index: number) => {
    setPhotos((prev) => prev.filter((_, i) => i !== index));
    setPhotoPreviews((prev) => prev.filter((_, i) => i !== index));
  };

  const handleClockIn = async () => {
    if (!odometer) {
      setError('Odometer awal wajib diisi');
      return;
    }
    if (!fuel) {
      setError('Bensin awal wajib diisi');
      return;
    }
    if (vehicleCondition === 'Ada Kendala' && !notes) {
      setError('Catatan kendala wajib diisi');
      return;
    }

    setLoading(true);
    setError('');

    try {
      const formData = new FormData();
      formData.append('start_odometer', odometer);
      formData.append('start_fuel', fuel);
      formData.append('vehicle_condition', vehicleCondition);

      if (notes) {
        formData.append('notes', notes);
      }

      photos.forEach((file) => {
        formData.append('photos[]', file);
      });

      await api.post('/driver/shift/start', formData);
      onSuccess();
      onClose();
    } catch (err: any) {
      setError(
        err.response?.data?.message ||
          'Gagal memulai shift. Pastikan backend siap.'
      );
    } finally {
      setLoading(false);
    }
  };

  const hasVehicle =
    assignedVehicle &&
    assignedVehicle !== 'Belum Ada - -' &&
    assignedVehicle !== 'Belum ditetapkan';

  return (
    <div
      className="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/55 backdrop-blur-xs p-4"
      role="dialog"
      aria-modal="true"
      aria-labelledby="clockin-modal-title"
    >
      <div
        className="w-full max-w-[420px] max-h-[88vh] overflow-y-auto rounded-[20px] p-5 shadow-2xl border transition-colors"
        style={{
          backgroundColor: 'var(--aqd-surface, #ffffff)',
          borderColor: 'var(--aqd-line, #dce4ee)',
          color: 'var(--aqd-ink, #15283e)',
        }}
      >
        {/* Header */}
        <div className="flex items-start justify-between gap-3 mb-4">
          <div className="flex items-center gap-3">
            <div
              className="w-10 h-10 rounded-xl flex items-center justify-center shrink-0"
              style={{
                backgroundColor: 'var(--aqd-blue-soft, #e8f0ff)',
                color: 'var(--aqd-blue, #145bd4)',
              }}
            >
              <Truck className="w-5 h-5" />
            </div>
            <div>
              <h3
                id="clockin-modal-title"
                className="text-[16px] font-bold leading-tight"
              >
                Mulai Shift (Clock In)
              </h3>
              <p
                className="text-[12px] mt-0.5"
                style={{ color: 'var(--aqd-muted, #586e87)' }}
              >
                Pemeriksaan awal sebelum beroperasi
              </p>
            </div>
          </div>

          <button
            type="button"
            onClick={onClose}
            aria-label="Tutup modal"
            className="w-8 h-8 rounded-lg flex items-center justify-center border transition-colors"
            style={{
              borderColor: 'var(--aqd-line, #dce4ee)',
              color: 'var(--aqd-muted, #586e87)',
            }}
          >
            <X className="w-4 h-4" />
          </button>
        </div>

        {/* Assigned Vehicle Banner */}
        {hasVehicle && (
          <div
            className="p-3 rounded-xl mb-4 border flex items-center gap-2.5"
            style={{
              backgroundColor: 'var(--aqd-blue-soft, #e8f0ff)',
              borderColor: 'var(--aqd-line, #dce4ee)',
              color: 'var(--aqd-blue, #145bd4)',
            }}
          >
            <Truck className="w-4 h-4 shrink-0" />
            <div className="min-w-0">
              <p className="text-[11px] font-medium opacity-85">
                Kendaraan ditugaskan
              </p>
              <p className="text-[13px] font-bold truncate">{assignedVehicle}</p>
            </div>
          </div>
        )}

        {/* Error Alert */}
        {error && (
          <div className="mb-4 p-3 rounded-xl bg-rose-500/10 border border-rose-500/25 text-rose-600 text-[12px] font-medium flex items-center gap-2">
            <AlertTriangle className="w-4 h-4 shrink-0" />
            <span>{error}</span>
          </div>
        )}

        <div className="space-y-4">
          {/* Odo & Fuel Inputs with Unit Suffix */}
          <div className="grid grid-cols-2 gap-3">
            <div>
              <label className="text-[12px] font-semibold mb-1.5 block">
                Odo Awal <span className="text-rose-500">*</span>
              </label>
              <div className="relative flex items-center">
                <input
                  type="number"
                  placeholder="12500"
                  value={odometer}
                  onChange={(e) => setOdometer(e.target.value)}
                  className="w-full rounded-xl py-2.5 pl-3 pr-10 text-sm font-medium border focus:outline-none focus:ring-2 focus:ring-blue-500/25"
                  style={{
                    backgroundColor: 'var(--aqd-soft, #f0f5fb)',
                    borderColor: 'var(--aqd-line, #dce4ee)',
                    color: 'var(--aqd-ink, #15283e)',
                  }}
                />
                <span
                  className="absolute right-3 text-[11px] font-bold pointer-events-none"
                  style={{ color: 'var(--aqd-muted, #586e87)' }}
                >
                  KM
                </span>
              </div>
            </div>

            <div>
              <label className="text-[12px] font-semibold mb-1.5 block">
                Bensin Awal <span className="text-rose-500">*</span>
              </label>
              <div className="relative flex items-center">
                <input
                  type="number"
                  placeholder="80"
                  value={fuel}
                  onChange={(e) => setFuel(e.target.value)}
                  className="w-full rounded-xl py-2.5 pl-3 pr-8 text-sm font-medium border focus:outline-none focus:ring-2 focus:ring-blue-500/25"
                  style={{
                    backgroundColor: 'var(--aqd-soft, #f0f5fb)',
                    borderColor: 'var(--aqd-line, #dce4ee)',
                    color: 'var(--aqd-ink, #15283e)',
                  }}
                />
                <span
                  className="absolute right-3 text-[11px] font-bold pointer-events-none"
                  style={{ color: 'var(--aqd-muted, #586e87)' }}
                >
                  %
                </span>
              </div>
            </div>
          </div>

          {/* Vehicle Condition */}
          <div>
            <label className="text-[12px] font-semibold mb-1.5 block">
              Kondisi Kendaraan
            </label>
            <div className="grid grid-cols-2 gap-2.5">
              <button
                type="button"
                onClick={() => setVehicleCondition('Baik')}
                className="py-2.5 px-3 rounded-xl border text-[13px] font-semibold flex items-center justify-center gap-2 transition-all"
                style={
                  vehicleCondition === 'Baik'
                    ? {
                        backgroundColor: 'var(--aqd-success-soft, #e5f5ee)',
                        borderColor: 'var(--aqd-success, #087c5b)',
                        color: 'var(--aqd-success, #087c5b)',
                      }
                    : {
                        backgroundColor: 'var(--aqd-soft, #f0f5fb)',
                        borderColor: 'var(--aqd-line, #dce4ee)',
                        color: 'var(--aqd-muted, #586e87)',
                      }
                }
              >
                <CheckCircle2 className="w-4 h-4" />
                <span>Baik</span>
              </button>

              <button
                type="button"
                onClick={() => setVehicleCondition('Ada Kendala')}
                className="py-2.5 px-3 rounded-xl border text-[13px] font-semibold flex items-center justify-center gap-2 transition-all"
                style={
                  vehicleCondition === 'Ada Kendala'
                    ? {
                        backgroundColor: 'var(--aqd-warning-soft, #fff0e3)',
                        borderColor: 'var(--aqd-warning, #a65314)',
                        color: 'var(--aqd-warning, #a65314)',
                      }
                    : {
                        backgroundColor: 'var(--aqd-soft, #f0f5fb)',
                        borderColor: 'var(--aqd-line, #dce4ee)',
                        color: 'var(--aqd-muted, #586e87)',
                      }
                }
              >
                <AlertTriangle className="w-4 h-4" />
                <span>Ada Kendala</span>
              </button>
            </div>
          </div>

          {/* Notes when Ada Kendala */}
          {vehicleCondition === 'Ada Kendala' && (
            <div>
              <label className="text-[12px] font-semibold mb-1.5 block">
                Catatan Kendala <span className="text-rose-500">*</span>
              </label>
              <textarea
                rows={2}
                placeholder="Jelaskan kendala pada kendaraan..."
                value={notes}
                onChange={(e) => setNotes(e.target.value)}
                className="w-full rounded-xl p-3 text-sm border focus:outline-none focus:ring-2 focus:ring-blue-500/25"
                style={{
                  backgroundColor: 'var(--aqd-soft, #f0f5fb)',
                  borderColor: 'var(--aqd-line, #dce4ee)',
                  color: 'var(--aqd-ink, #15283e)',
                }}
              />
            </div>
          )}

          {/* Photo Upload */}
          <div>
            <label className="text-[12px] font-semibold mb-1.5 block">
              Foto Kondisi Kendaraan
            </label>

            {photoPreviews.length > 0 && (
              <div className="grid grid-cols-4 gap-2 mb-2.5">
                {photoPreviews.map((src, idx) => (
                  <div
                    key={idx}
                    className="relative aspect-square rounded-xl overflow-hidden border"
                    style={{ borderColor: 'var(--aqd-line, #dce4ee)' }}
                  >
                    <img
                      src={src}
                      alt={`Preview ${idx + 1}`}
                      className="w-full h-full object-cover"
                    />
                    <button
                      type="button"
                      onClick={() => removePhoto(idx)}
                      className="absolute top-1 right-1 w-5 h-5 rounded-full bg-slate-900/75 text-white flex items-center justify-center"
                    >
                      <X className="w-3 h-3" />
                    </button>
                  </div>
                ))}
              </div>
            )}

            <label
              className="flex flex-col items-center justify-center gap-1.5 py-4 px-3 rounded-xl border border-dashed cursor-pointer transition-colors"
              style={{
                backgroundColor: 'var(--aqd-soft, #f0f5fb)',
                borderColor: 'var(--aqd-blue, #145bd4)',
                color: 'var(--aqd-blue, #145bd4)',
              }}
            >
              <div className="flex items-center gap-2 text-[13px] font-semibold">
                <Camera className="w-4 h-4" />
                <span>
                  {photos.length > 0 ? 'Tambah Foto Lain' : 'Ambil / Pilih Foto'}
                </span>
                {photos.length > 0 && <Plus className="w-3.5 h-3.5" />}
              </div>
              <span
                className="text-[11px]"
                style={{ color: 'var(--aqd-muted, #586e87)' }}
              >
                Maks. 10 foto · Opsional ({photos.length}/10)
              </span>
              <input
                type="file"
                accept="image/*"
                multiple
                onChange={handleFileChange}
                className="hidden"
              />
            </label>
          </div>
        </div>

        {/* Footer Actions */}
        <div className="grid grid-cols-2 gap-3 mt-6">
          <button
            type="button"
            onClick={onClose}
            disabled={loading}
            className="py-3 px-4 rounded-xl border text-[13px] font-semibold transition-colors"
            style={{
              backgroundColor: 'var(--aqd-soft, #f0f5fb)',
              borderColor: 'var(--aqd-line, #dce4ee)',
              color: 'var(--aqd-ink, #15283e)',
            }}
          >
            Batal
          </button>

          <button
            type="button"
            onClick={handleClockIn}
            disabled={loading}
            className="py-3 px-4 rounded-xl text-white text-[13px] font-bold flex items-center justify-center gap-2 shadow-md active:scale-[0.98] transition-all disabled:opacity-60"
            style={{ backgroundColor: 'var(--aqd-blue, #145bd4)' }}
          >
            {loading ? (
              <>
                <Loader2 className="w-4 h-4 animate-spin" />
                <span>Memproses...</span>
              </>
            ) : (
              <>
                <Power className="w-4 h-4" />
                <span>Clock In</span>
              </>
            )}
          </button>
        </div>
      </div>
    </div>
  );
};
