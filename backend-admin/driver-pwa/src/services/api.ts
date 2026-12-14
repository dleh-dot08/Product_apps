import axios from 'axios';

// Build marker: refresh the PWA precache when the API task-assignment flow changes.
const DRIVER_PWA_API_BUILD = '2026-12-14-task-assignment-v2';

// Base URL mengarah ke API Laravel
const API_BASE_URL = import.meta.env.VITE_API_BASE_URL || `${window.location.origin}/api`;
const API_KEY = import.meta.env.VITE_API_KEY || 'cHJvZHVjdF9hcHBzX2FwaV9yb3V0ZXJfMjAyNg==';

const api = axios.create({
  baseURL: API_BASE_URL,
  headers: {
    'Content-Type': 'application/json',
    'Accept': 'application/json',
    'X-Driver-PWA-Build': DRIVER_PWA_API_BUILD,
    'X-API-Key': API_KEY, // Header wajib untuk middleware api.router.key Laravel
  },
});

// Interceptor untuk menyisipkan Bearer token otomatis dari localStorage
api.interceptors.request.use((config) => {
  const token = localStorage.getItem('driver_token');
  if (token) {
    config.headers.Authorization = `Bearer ${token}`;
  }

  // Jika payload adalah FormData (untuk upload foto/dokumen), biarkan browser set boundary
  if (config.data instanceof FormData) {
    delete config.headers['Content-Type'];
  } else {
    config.headers['Content-Type'] = 'application/json';
  }

  return config;
});

// Interceptor response: jangan hapus token otomatis agar driver hanya logout lewat tombol Logout
api.interceptors.response.use(
  (response) => response,
  (error) => {
    return Promise.reject(error);
  }
);

export default api;
