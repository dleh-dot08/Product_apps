import api from './api';

function urlBase64ToUint8Array(base64String: string): Uint8Array<ArrayBuffer> {
  const padding = '='.repeat((4 - (base64String.length % 4)) % 4);
  const base64 = (base64String + padding).replace(/-/g, '+').replace(/_/g, '/');
  const rawData = window.atob(base64);
  const buffer = new ArrayBuffer(rawData.length);
  const outputArray = new Uint8Array(buffer);
  for (let i = 0; i < rawData.length; ++i) {
    outputArray[i] = rawData.charCodeAt(i);
  }
  return outputArray;
}

export function getNotificationPermissionStatus(): NotificationPermission | 'unsupported' {
  if (!('Notification' in window) || !('serviceWorker' in navigator)) {
    return 'unsupported';
  }
  return Notification.permission;
}

export async function requestNotificationPermission() {
  if (!('Notification' in window) || !('serviceWorker' in navigator)) {
    console.warn('Browser tidak mendukung Web Push Notification');
    return null;
  }

  const permission = await Notification.requestPermission();
  if (permission !== 'granted') {
    console.warn('Izin notifikasi ditolak oleh pengguna');
    return null;
  }

  try {
    const registration = await navigator.serviceWorker.ready;
    let subscription = await registration.pushManager.getSubscription();

    const vapidPublicKey = import.meta.env.VITE_VAPID_PUBLIC_KEY;
    if (!subscription && vapidPublicKey) {
      subscription = await registration.pushManager.subscribe({
        userVisibleOnly: true,
        applicationServerKey: urlBase64ToUint8Array(vapidPublicKey),
      });
    }

    if (subscription) {
      await registerPushTokenToBackend(JSON.stringify(subscription));
    }

    return subscription;
  } catch (err) {
    console.error('Gagal inisialisasi push notification:', err);
    return null;
  }
}

export async function registerPushTokenToBackend(pushToken: string) {
  try {
    await api.post('/driver/push-token', { token: pushToken });
    console.log('Push token berhasil dikirim ke backend Laravel');
  } catch (error) {
    console.error('Gagal mengirim push token ke backend:', error);
  }
}

export async function showLocalNotification(title: string, options?: NotificationOptions) {
  if (!('Notification' in window) || Notification.permission !== 'granted') {
    return;
  }

  const defaultOptions: NotificationOptions = {
    icon: '/driver-pwa/pwa-192x192.png',
    badge: '/driver-pwa/pwa-192x192.png',
    ...options,
  };

  if ('serviceWorker' in navigator) {
    try {
      const registration = await navigator.serviceWorker.ready;
      await registration.showNotification(title, defaultOptions);
      return;
    } catch {
      // Fallback to window Notification if SW registration is unavailable
    }
  }

  new Notification(title, defaultOptions);
}
