import React from 'react';
import { useNavigate } from 'react-router-dom';
import { Menu, Sun, Moon, Bell, LogOut } from 'lucide-react';
import '../pages/DashboardPage.css';

interface TopBarProps {
  theme: 'light' | 'dark';
  setTheme: (theme: 'light' | 'dark') => void;
  hasUnreadNotifications?: boolean;
  onOpenNotifications?: () => void;
  onLogout?: () => void;
}

export const TopBar: React.FC<TopBarProps> = ({
  theme,
  setTheme,
  hasUnreadNotifications = false,
  onOpenNotifications,
  onLogout,
}) => {
  const navigate = useNavigate();

  const handleLogout = () => {
    if (onLogout) {
      onLogout();
      return;
    }
    try {
      localStorage.removeItem('aqpa_driver_token');
      localStorage.removeItem('aqpa_driver_user');
    } catch {
      /* ignore */
    }
    navigate('/login');
  };

  return (
    <div className="aqd" data-aqd-theme={theme} style={{ minHeight: 'auto', background: 'transparent', padding: 0, margin: 0 }}>
      <header className="aqd-header">
      <div className="aqd-header-inner">
        <button
          type="button"
          className="aqd-icon-button"
          aria-label="Menu operasional"
          onClick={() => navigate('/')}
        >
          <Menu />
        </button>
        <div className="aqd-brand" onClick={() => navigate('/')} style={{ cursor: 'pointer' }}>
          <strong>AQPA<i /></strong>
          <span>MOBILITY SYSTEM</span>
        </div>
        <div className="aqd-header-actions">
          <div className="aqd-theme-switch" role="group" aria-label="Tema dashboard">
            <button
              type="button"
              aria-label="Light Mode"
              title="Light Mode"
              aria-pressed={theme === 'light'}
              onClick={() => setTheme('light')}
            >
              <Sun />
            </button>
            <button
              type="button"
              aria-label="Dark Mode"
              title="Dark Mode"
              aria-pressed={theme === 'dark'}
              onClick={() => setTheme('dark')}
            >
              <Moon />
            </button>
          </div>
          <button
            type="button"
            className="aqd-icon-button"
            aria-label="Notifikasi"
            onClick={onOpenNotifications ?? (() => navigate('/tasks'))}
          >
            <Bell />
            {hasUnreadNotifications && <span className="aqd-notification-dot" />}
          </button>
          <button
            type="button"
            className="aqd-icon-button aqd-logout"
            aria-label="Logout"
            title="Logout"
            onClick={handleLogout}
          >
            <LogOut />
          </button>
        </div>
      </div>
    </header>
    </div>
  );
};
