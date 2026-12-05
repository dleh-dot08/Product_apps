import api from './api';

// Layanan untuk mengambil koordinat GPS saat ini (Milestone Checkpoint)
export interface Coordinates {
  latitude: number;
  longitude: number;
  accuracy?: number;
}

export function getCurrentCoordinates(): Promise<Coordinates> {
  return new Promise((resolve, reject) => {
    if (!navigator.geolocation) {
      reject(new Error('Geolocation tidak didukung oleh browser ini'));
      return;
    }

    navigator.geolocation.getCurrentPosition(
      (position) => {
        resolve({
          latitude: position.coords.latitude,
          longitude: position.coords.longitude,
          accuracy: position.coords.accuracy,
        });
      },
      (error) => {
        reject(error);
      },
      {
        enableHighAccuracy: true,
        timeout: 15000,
        maximumAge: 0,
      }
    );
  });
}

// Buka navigasi suara Google Maps langsung di aplikasi HP driver
export function openExternalGoogleMapsNavigation(lat: number, lng: number) {
  const url = `https://www.google.com/maps/dir/?api=1&destination=${lat},${lng}`;
  window.open(url, '_blank');
}

// Fitur Screen Wake Lock agar layar HP tidak mati saat driver meletakkan HP di holder
let wakeLock: any = null;

export async function requestScreenWakeLock() {
  if (document.visibilityState !== 'visible') return;
  try {
    if ('wakeLock' in navigator) {
      wakeLock = await (navigator as any).wakeLock.request('screen');
      console.log('Screen Wake Lock aktif: Layar HP akan tetap menyala');
    }
  } catch (err) {
    console.warn('Wake Lock error:', err);
  }
}

export async function checkLocationPermission(): Promise<'granted' | 'prompt' | 'denied'> {
  if (!('permissions' in navigator)) return 'prompt';
  try {
    const status = await navigator.permissions.query({ name: 'geolocation' });
    return status.state;
  } catch {
    return 'prompt';
  }
}

export function startLiveLocationTracking(taskId: string): () => void {
  if (!('geolocation' in navigator)) return () => {};

  let lastSent = 0;
  const sendLocation = (pos: GeolocationPosition) => {
    const now = Date.now();
    if (now - lastSent < 10000) return; // Throttle: max 1x per 10 detik
    lastSent = now;
    api
      .post('/driver/location', {
        latitude: pos.coords.latitude,
        longitude: pos.coords.longitude,
        heading: pos.coords.heading ?? null,
        task_id: String(taskId),
      })
      .catch((err) => console.warn('Live location update failed:', err));
  };

  const watchId = navigator.geolocation.watchPosition(
    sendLocation,
    (err) => console.warn('Live location watch error:', err.message),
    { enableHighAccuracy: true, maximumAge: 5000, timeout: 15000 }
  );

  return () => {
    navigator.geolocation.clearWatch(watchId);
  };
}

export function releaseScreenWakeLock() {
  if (wakeLock) {
    wakeLock.release();
    wakeLock = null;
    console.log('Screen Wake Lock dilepas');
  }
}
