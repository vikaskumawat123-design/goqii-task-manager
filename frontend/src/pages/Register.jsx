import { useState } from 'react';
import { Link, useNavigate } from 'react-router-dom';
import { useAuth } from '../context/AuthContext';

export default function Register() {
  const { register } = useAuth();
  const navigate = useNavigate();
  const [form, setForm] = useState({ name: '', email: '', password: '' });
  const [error, setError] = useState('');
  const [busy, setBusy] = useState(false);
  async function submit(event) {
    event.preventDefault(); setBusy(true); setError('');
    try { await register(form); navigate('/login', { replace: true, state: { registered: true } }); }
    catch (err) { const items = Object.values(err.errors || {}); setError(items.length ? items.join(' ') : err.message || 'Registration failed.'); }
    finally { setBusy(false); }
  }
  return <main className="auth-page"><section className="auth-card"><div className="auth-brand"><span className="brand-mark">T</span><span>TaskManager</span></div><p className="eyebrow">GET STARTED</p><h1>Create your account</h1><p className="muted">Registration creates a standard user account.</p>{error && <div className="alert error" role="alert">{error}</div>}<form onSubmit={submit} className="auth-form"><label>Full name<input required maxLength="100" autoComplete="name" value={form.name} onChange={(e) => setForm({ ...form, name: e.target.value })} /></label><label>Email address<input type="email" required autoComplete="email" value={form.email} onChange={(e) => setForm({ ...form, email: e.target.value })} /></label><label>Password<input type="password" required minLength="8" maxLength="72" autoComplete="new-password" value={form.password} onChange={(e) => setForm({ ...form, password: e.target.value })} /><small>Use at least 8 characters.</small></label><button className="button button-primary button-full" disabled={busy}>{busy ? 'Creating account…' : 'Create account'}</button></form><p className="auth-switch">Already registered? <Link to="/login">Sign in</Link></p></section></main>;
}
