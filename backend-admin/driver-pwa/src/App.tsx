import React, { useEffect, useRef, useState } from 'react';
import { BrowserRouter, Routes, Route, Navigate, useLocation } from 'react-router-dom';
import { LoginPage } from './pages/Login';
import { DashboardPage } from './pages/Dashboard';
import { TasksPage } from './pages/Tasks';
import { TaskDetailPage } from './pages/TaskDetail';
import { ReportsPage } from './pages/Reports';
import { ReportDetailPage } from './pages/ReportDetail';
import { ProfilePage } from './pages/Profile';
import api from './services/api';
import { startLiveLocationTracking } from './services/location';
import { showLocalNotification } from './services/notification';

const KNOWN_ASSIGNED_KEY = 'driver_known_assigned_ids';

const GlobalLocationTracker: React.FC = () => {
  const location = useLocation();
  const [activeTaskId, setActiveTaskId] = useState<string | null>(null);
  const knownAssignedIdsRef = useRef<Set<string> | null>(null);

  useEffect(() => {
    let cancelled = false;

    const getStoredAssignedIds = (): Set<string> | null => {
      try {
        const raw = localStorage.getItem(KNOWN_ASSIGNED_KEY);
        if (!raw) return null;
        const parsed = JSON.parse(raw);
        return Array.isArray(parsed) ? new Set(parsed.map(String)) : null;
      } catch {
        return null;
      }
    };

    const saveStoredAssignedIds = (ids: Set<string>) => {
      try {
        localStorage.setItem(KNOWN_ASSIGNED_KEY, JSON.stringify(Array.from(ids)));
      } catch {
        // Ignore storage quota errors
      }
    };

    const checkTasks = async () => {
      const token = localStorage.getItem('driver_token');
      if (!token) {
        if (!cancelled) setActiveTaskId(null);
        knownAssignedIdsRef.current = null;
        return;
      }

      if (knownAssignedIdsRef.current === null) {
        knownAssignedIdsRef.current = getStoredAssignedIds();
      }

      try {
        const res = await api.get('/pickup', { params: { search: '', status: '', type: '' } });
        const list = Array.isArray(res.data?.data)
          ? res.data.data
          : Array.isArray(res.data)
            ? res.data
            : [];

        const onRouteTask = list.find(
          (t: { id?: string | number; status?: string }) =>
            String(t?.status || '').toLowerCase() === 'on_route' && t?.id
        );
        if (!cancelled) {
          setActiveTaskId(onRouteTask ? String(onRouteTask.id) : null);
        }

        const assignedTasks = list.filter(
          (t: { id?: string | number; status?: string }) =>
            String(t?.status || '').toLowerCase() === 'assigned' && t?.id
        );
        const currentAssignedIds = new Set<string>(
          assignedTasks.map((t: { id: string | number }) => String(t.id))
        );

        const nav = navigator as Navigator & {
          setAppBadge?: (count?: number) => Promise<void>;
          clearAppBadge?: () => Promise<void>;
        };
        if (assignedTasks.length > 0) {
          nav.setAppBadge?.(assignedTasks.length).catch(() => {});
        } else {
          nav.clearAppBadge?.().catch(() => {});
        }

        if (knownAssignedIdsRef.current !== null) {
          const newTasks = assignedTasks.filter(
            (t: { id: string | number }) => !knownAssignedIdsRef.current!.has(String(t.id))
          );
          for (const task of newTasks) {
            const title = 'Tugas Baru Masuk';
            const body = task.pickup_name || task.customer_name
              ? `Tugas baru: ${task.pickup_name || task.customer_name}`
              : `Tugas #${task.id} menunggu untuk dijalankan.`;
            showLocalNotification(title, {
              body,
              tag: `task-assigned-${task.id}`,
              data: { url: `/driver-pwa/tasks/${task.id}` },
            });
          }
          const removedAny = Array.from(knownAssignedIdsRef.current).some(
            (id) => !currentAssignedIds.has(id)
          );
          if (newTasks.length > 0 || removedAny) {
            window.dispatchEvent(new Event('driver-tasks-updated'));
          }
        }
        knownAssignedIdsRef.current = currentAssignedIds;
        saveStoredAssignedIds(currentAssignedIds);
      } catch {
        // Ignore transient network errors; keep current tracking state
      }
    };

    checkTasks();

    const handleStatusChange = () => {
      checkTasks();
    };
    window.addEventListener('driver-task-status-changed', handleStatusChange);
    window.addEventListener('focus', handleStatusChange);
    const interval = window.setInterval(checkTasks, 5000);

    return () => {
      cancelled = true;
      window.removeEventListener('driver-task-status-changed', handleStatusChange);
      window.removeEventListener('focus', handleStatusChange);
      window.clearInterval(interval);
    };
  }, [location.pathname]);

  useEffect(() => {
    if (!activeTaskId) return;
    const stop = startLiveLocationTracking(activeTaskId);
    return () => stop();
  }, [activeTaskId]);

  return null;
};

const ProtectedRoute: React.FC<{ children: React.ReactNode }> = ({ children }) => {
  const token = localStorage.getItem('driver_token');
  const [checkingSession, setCheckingSession] = useState(Boolean(token));
  const [sessionValid, setSessionValid] = useState(!token);

  useEffect(() => {
    let active = true;

    if (!token) {
      setCheckingSession(false);
      setSessionValid(false);
      return () => { active = false; };
    }

    // Reuse the existing token. Refresh the cached user profile on startup
    // instead of forcing a new login for every PWA session.
    api.get('/user')
      .then((response) => {
        if (!active) return;
        const user = response.data?.data || response.data?.user || response.data;
        if (user && typeof user === 'object') {
          localStorage.setItem('driver_user', JSON.stringify(user));
        }
        setSessionValid(true);
      })
      .catch((error: any) => {
        if (!active) return;
        if (error.response?.status === 401) {
          localStorage.removeItem('driver_token');
          localStorage.removeItem('driver_user');
          setSessionValid(false);
        } else {
          // Keep the cached token during temporary network/API outages.
          setSessionValid(true);
        }
      })
      .finally(() => {
        if (active) setCheckingSession(false);
      });

    return () => { active = false; };
  }, [token]);

  if (!token || (!checkingSession && !sessionValid)) {
    return <Navigate to="/login" replace />;
  }
  if (checkingSession) {
    return <div style={{ minHeight: '100vh', display: 'grid', placeItems: 'center' }}>Memeriksa sesi...</div>;
  }
  return <>{children}</>;
};

export const App: React.FC = () => {
  return (
    <BrowserRouter basename="/driver-pwa">
      <GlobalLocationTracker />
      <Routes>
        <Route path="/login" element={<LoginPage />} />
        
        {/* Protected Driver Routes */}
        <Route
          path="/"
          element={
            <ProtectedRoute>
              <DashboardPage />
            </ProtectedRoute>
          }
        />
        <Route
          path="/tasks"
          element={
            <ProtectedRoute>
              <TasksPage />
            </ProtectedRoute>
          }
        />
        <Route
          path="/tasks/:id"
          element={
            <ProtectedRoute>
              <TaskDetailPage />
            </ProtectedRoute>
          }
        />
        <Route
          path="/reports"
          element={
            <ProtectedRoute>
              <ReportsPage />
            </ProtectedRoute>
          }
        />
        <Route
          path="/reports/:id"
          element={
            <ProtectedRoute>
              <ReportDetailPage />
            </ProtectedRoute>
          }
        />
        <Route
          path="/profile"
          element={
            <ProtectedRoute>
              <ProfilePage />
            </ProtectedRoute>
          }
        />

        <Route path="*" element={<Navigate to="/" replace />} />
      </Routes>
    </BrowserRouter>
  );
};

export default App;
