import { Link, useNavigate } from 'react-router-dom';
import { useAuth } from '../context/AuthContext';

export default function AppShell({ children }) {
  const { user, logout } = useAuth();
  const navigate = useNavigate();
  async function signOut() {
    await logout();
    navigate('/login', { replace: true });
  }
  return (
    <div className="app-shell">
      <header className="topbar">
        <Link className="brand" to="/dashboard"><span className="brand-mark">T</span><span>Task<span className="brand-light">Manager</span></span></Link>
        <div className="topbar-user"><div className="avatar">{user?.name?.slice(0, 1)?.toUpperCase() || 'U'}</div><div className="user-copy"><strong>{user?.name}</strong><span>{user?.role}</span></div><button className="button button-quiet" onClick={signOut}>Sign out</button></div>
      </header>
      <main className="content-wrap">{children}</main>
      <footer className="footer">Task Manager · PHP / MySQL / React assessment</footer>
    </div>
  );
}
