import React, { useState, useEffect } from 'react';
import { useNavigate } from 'react-router-dom';
import {
  User,
  Lock,
  Eye,
  EyeOff,
  ArrowRight,
  Loader2,
  AlertCircle,
  Truck,
  Download
} from 'lucide-react';
import api from '../services/api';
import { requestNotificationPermission } from '../services/notification';
import { usePwaInstall } from '../hooks/usePwaInstall';
import aqpaLogo from '../assets/aqpa-indonesia-logo.png';

export const LoginPage: React.FC = () => {
  const navigate = useNavigate();
  const [email, setEmail] = useState('');
  const [password, setPassword] = useState('');
  const [rememberMe, setRememberMe] = useState(true);
  const [showPassword, setShowPassword] = useState(false);
  const [loading, setLoading] = useState(false);
  const [errorMsg, setErrorMsg] = useState('');
  const { isInstalled, showIosGuide, setShowIosGuide, promptInstall } = usePwaInstall();

  useEffect(() => {
    if (localStorage.getItem('driver_token')) {
      navigate('/', { replace: true });
    }
  }, [navigate]);

  const handleLogin = async (e: React.FormEvent) => {
    e.preventDefault();
    if (!email.trim() || !password) {
      setErrorMsg('Silakan isi email dan password.');
      return;
    }

    setLoading(true);
    setErrorMsg('');

    try {
      const userAgent = navigator.userAgent;
      const deviceName = userAgent.includes('Mobile') ? 'AQPA Driver PWA (Mobile)' : 'AQPA Driver PWA (Web)';

      const response = await api.post('/login', {
        email: email.trim(),
        password: password,
        device_name: deviceName,
      });

      if (response.data && response.data.token) {
        localStorage.setItem('driver_token', response.data.token);
        localStorage.setItem('driver_user', JSON.stringify(response.data.user || {}));

        requestNotificationPermission();
        navigate('/', { replace: true });
      } else {
        setErrorMsg('Respon login tidak valid');
      }
    } catch (err: any) {
      console.error(err);
      const resData = err.response?.data;
      if (resData?.errors) {
        const firstErrorKey = Object.keys(resData.errors)[0];
        setErrorMsg(resData.errors[firstErrorKey][0]);
      } else {
        setErrorMsg(resData?.message || 'Email atau password yang Anda masukkan salah.');
      }
    } finally {
      setLoading(false);
    }
  };

  return (
    <div className="min-h-screen bg-gradient-to-br from-slate-100 via-cyan-50/50 to-slate-100 flex items-center justify-center sm:p-4">
      <div className="w-full max-w-md min-h-screen sm:min-h-[740px] bg-white sm:rounded-[32px] sm:shadow-[0_20px_60px_rgba(15,23,42,0.12)] sm:border sm:border-white flex flex-col justify-between relative overflow-hidden">
        {/* Top-left layered cyan/teal wave accents */}
        <div className="pointer-events-none absolute -top-24 -left-24 w-72 h-72 rounded-full bg-gradient-to-br from-cyan-400/25 via-teal-300/15 to-transparent blur-2xl" />
        <svg
          className="pointer-events-none absolute top-0 left-0 w-56 h-32 text-cyan-500/15"
          viewBox="0 0 220 130"
          fill="none"
          preserveAspectRatio="none"
        >
          <path d="M0 0H210C140 42 75 50 0 125V0Z" fill="currentColor" />
        </svg>
        <svg
          className="pointer-events-none absolute top-0 left-0 w-40 h-24 text-teal-500/15"
          viewBox="0 0 180 100"
          fill="none"
          preserveAspectRatio="none"
        >
          <path d="M0 0H170C110 30 60 36 0 95V0Z" fill="currentColor" />
        </svg>

        {/* Main Content */}
        <div className="relative z-10 flex-1 flex flex-col justify-center px-6 py-10">
          {/* Brand Logo & Subtitle */}
          <div className="text-center mb-7">
            <div className="flex justify-center mb-3.5">
              <img
                src={aqpaLogo}
                alt="AQPA Logo"
                className="h-14 w-auto object-contain"
              />
            </div>
            <p className="text-sm text-slate-600 font-medium tracking-tight">
              Sistem Operasional Perjalanan &amp; Distribusi
            </p>
            <div className="mt-3 inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-cyan-50 border border-cyan-100 text-[#0891b2] text-[11px] font-semibold tracking-wider uppercase">
              <Truck className="w-3.5 h-3.5" />
              <span>Driver Portal</span>
            </div>
          </div>

          {/* Elevated Form Card */}
          <div className="bg-white/90 backdrop-blur-md rounded-3xl p-6 shadow-[0_10px_35px_rgba(8,145,178,0.08)] border border-slate-100">
            <form onSubmit={handleLogin} className="space-y-4">
              {errorMsg && (
                <div className="p-3 bg-rose-50 border border-rose-200 rounded-2xl flex items-center gap-2.5 text-rose-700 text-xs font-medium">
                  <AlertCircle className="w-4 h-4 shrink-0 text-rose-500" />
                  <span>{errorMsg}</span>
                </div>
              )}

              {/* Email / Username Field */}
              <div className="relative flex items-center">
                <div className="absolute left-4 text-slate-400 pointer-events-none">
                  <User className="w-4 h-4" />
                </div>
                <input
                  type="text"
                  value={email}
                  onChange={(e) => setEmail(e.target.value)}
                  placeholder="Email / Username"
                  disabled={loading}
                  className="w-full pl-11 pr-4 py-3.5 bg-slate-50 border border-slate-200 rounded-2xl text-slate-800 text-sm placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-[#0891b2]/20 focus:border-[#0891b2] focus:bg-white transition"
                  required
                />
              </div>

              {/* Password Field */}
              <div className="relative flex items-center">
                <div className="absolute left-4 text-slate-400 pointer-events-none">
                  <Lock className="w-4 h-4" />
                </div>
                <input
                  type={showPassword ? 'text' : 'password'}
                  value={password}
                  onChange={(e) => setPassword(e.target.value)}
                  placeholder="Password"
                  disabled={loading}
                  className="w-full pl-11 pr-11 py-3.5 bg-slate-50 border border-slate-200 rounded-2xl text-slate-800 text-sm placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-[#0891b2]/20 focus:border-[#0891b2] focus:bg-white transition"
                  required
                />
                <button
                  type="button"
                  onClick={() => setShowPassword(!showPassword)}
                  aria-label="Tampilkan password"
                  className="absolute right-4 text-slate-400 hover:text-slate-600 focus:outline-none transition-colors"
                >
                  {showPassword ? <EyeOff className="w-4 h-4" /> : <Eye className="w-4 h-4" />}
                </button>
              </div>

              {/* Remember Me */}
              <div className="flex items-center justify-between pt-1 px-1">
                <label className="inline-flex items-center cursor-pointer select-none">
                  <input
                    type="checkbox"
                    checked={rememberMe}
                    onChange={(e) => setRememberMe(e.target.checked)}
                    className="w-4 h-4 rounded border-slate-300 text-[#0891b2] focus:ring-[#0891b2]/30"
                  />
                  <span className="ml-2 text-xs text-slate-600 font-medium">Ingat saya</span>
                </label>
              </div>

              {/* Submit Button */}
              <button
                type="submit"
                disabled={loading}
                className="w-full mt-2 py-3.5 px-6 rounded-full bg-gradient-to-r from-[#06b6d4] to-[#0891b2] hover:from-[#0891b2] hover:to-[#0e7490] text-white font-semibold text-sm flex items-center justify-center relative shadow-lg shadow-cyan-600/25 active:scale-[0.98] transition-all disabled:opacity-50"
              >
                {loading ? (
                  <>
                    <Loader2 className="w-4 h-4 animate-spin mr-2" />
                    <span>Memproses...</span>
                  </>
                ) : (
                  <>
                    <span>Masuk</span>
                    <ArrowRight className="w-4 h-4 absolute right-6" />
                  </>
                )}
              </button>
            </form>
          </div>

          {!isInstalled && (
            <button
              type="button"
              onClick={promptInstall}
              className="w-full mt-4 py-3 px-5 rounded-2xl bg-white/90 hover:bg-white border border-cyan-200 text-[#0891b2] font-semibold text-xs flex items-center justify-center gap-2 shadow-sm transition-all active:scale-[0.98]"
            >
              <Download className="w-4 h-4" />
              <span>Unduh Aplikasi Driver (PWA)</span>
            </button>
          )}

          {showIosGuide && (
            <div className="mt-3 p-3.5 rounded-2xl bg-cyan-50 border border-cyan-200 text-slate-700 text-xs leading-relaxed">
              <div className="flex items-center justify-between font-bold text-[#0891b2] mb-1">
                <span>Cara Install di iPhone / iPad</span>
                <button type="button" onClick={() => setShowIosGuide(false)} className="text-slate-400 hover:text-slate-600">✕</button>
              </div>
              Tap ikon <strong>Share</strong> (kotak dengan panah ke atas) di Safari, lalu pilih <strong>&ldquo;Add to Home Screen&rdquo;</strong>.
            </div>
          )}
        </div>

        {/* Bottom Footer & Wave Accent */}
        <div className="relative z-10 pb-6 text-center">
          <p className="text-[11px] text-slate-500 font-medium">
            &copy; 2026 AQPA. All rights reserved.
          </p>
        </div>

        <svg
          className="pointer-events-none absolute bottom-0 right-0 w-60 h-28 text-cyan-500/15"
          viewBox="0 0 240 110"
          fill="none"
          preserveAspectRatio="none"
        >
          <path d="M240 110H0C90 95 160 65 240 0V110Z" fill="currentColor" />
        </svg>
        <svg
          className="pointer-events-none absolute bottom-0 right-0 w-44 h-20 text-teal-500/15"
          viewBox="0 0 200 90"
          fill="none"
          preserveAspectRatio="none"
        >
          <path d="M200 90H0C75 78 135 50 200 0V90Z" fill="currentColor" />
        </svg>
      </div>
    </div>
  );
};
