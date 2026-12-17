import { useCallback, useEffect, useState } from 'react';
import AppShell from '../components/AppShell';
import TaskForm from '../components/TaskForm';
import TaskList from '../components/TaskList';
import { api } from '../api/client';
import { useAuth } from '../context/AuthContext';

export default function Dashboard() {
  const { user } = useAuth();
  const [tasks, setTasks] = useState([]);
  const [meta, setMeta] = useState({ page: 1, limit: 10, total: 0, total_pages: 0 });
  const [status, setStatus] = useState('');
  const [page, setPage] = useState(1);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState('');
  const [editing, setEditing] = useState(null);
  const [showForm, setShowForm] = useState(false);
  const [busyId, setBusyId] = useState(null);
  const [summary, setSummary] = useState(null);
  const [users, setUsers] = useState([]);
  const [userTaskCounts, setUserTaskCounts] = useState([]);

  const loadTasks = useCallback(async () => {
    setLoading(true); setError('');
    try {
      const query = new URLSearchParams({ page: String(page), limit: '10' });
      if (status) query.set('status', status);
      const response = await api.get(`/tasks?${query.toString()}`);
      setTasks(response.data || []); setMeta(response.meta || { page, limit: 10, total: 0, total_pages: 0 });
    } catch (err) { setError(err.message || 'Could not load tasks.'); }
    finally { setLoading(false); }
  }, [page, status]);

  useEffect(() => { loadTasks(); }, [loadTasks]);
  const loadAdminData = useCallback(async () => {
    if (user?.role !== 'admin') return;
    try {
      const [summaryResponse, usersResponse, countsResponse] = await Promise.all([
        api.get('/admin/summary'), api.get('/admin/users'), api.get('/admin/user-task-counts'),
      ]);
      setSummary(summaryResponse.data);
      setUsers(usersResponse.data || []);
      setUserTaskCounts(countsResponse.data || []);
    } catch {
      setSummary(null); setUsers([]); setUserTaskCounts([]);
    }
  }, [user]);

  useEffect(() => { loadAdminData(); }, [loadAdminData]);

  function startCreate() { setEditing(null); setShowForm(true); }
  function startEdit(task) { setEditing(task); setShowForm(true); }
  async function removeTask(task) {
    if (!window.confirm(`Delete “${task.title}”? This cannot be undone.`)) return;
    setBusyId(task.id); setError('');
    try { await api.delete(`/tasks/${task.id}`); await Promise.all([loadTasks(), loadAdminData()]); }
    catch (err) { setError(err.message || 'Could not delete task.'); }
    finally { setBusyId(null); }
  }
  async function changeStatus(id, nextStatus) {
    setBusyId(id); setError('');
    try { await api.patch(`/tasks/${id}/status`, { status: nextStatus }); await Promise.all([loadTasks(), loadAdminData()]); }
    catch (err) { setError(err.message || 'Could not update status.'); }
    finally { setBusyId(null); }
  }

  return <AppShell><section className="page-heading"><div><p className="eyebrow">YOUR WORKSPACE</p><h1>Good work starts with a clear plan.</h1><p className="muted">Manage your tasks, priorities and deadlines in one place.</p></div><button className="button button-primary" onClick={startCreate}>＋ New task</button></section>
    {summary && <section className="summary-grid"><div className="summary-card"><span>Users</span><strong>{summary.users}</strong></div><div className="summary-card"><span>All tasks</span><strong>{summary.tasks}</strong></div><div className="summary-card"><span>In progress</span><strong>{summary.in_progress}</strong></div><div className="summary-card"><span>Completed</span><strong>{summary.done}</strong></div></section>}
    {user?.role === 'admin' && <section className="tasks-panel admin-users-panel"><div className="panel-heading"><div><h2>Users and task counts</h2><p className="muted">A live per-user count from the database.</p></div></div><div className="admin-user-list"><div className="admin-user-row admin-user-heading"><span>User</span><span>Role</span><span>Tasks</span></div>{userTaskCounts.map((row) => <div className="admin-user-row" key={row.id}><span><strong>{row.name}</strong><small>{row.email}</small></span><span>{users.find((item) => Number(item.id) === Number(row.id))?.role || 'user'}</span><strong>{row.task_count}</strong></div>)}</div></section>}
    <section className="tasks-panel"><div className="panel-heading"><div><h2>{user?.role === 'admin' ? 'All tasks' : 'My tasks'}</h2><p className="muted">{meta.total} task{meta.total === 1 ? '' : 's'} found</p></div><label className="filter-label">Filter by status<select value={status} onChange={(e) => { setStatus(e.target.value); setPage(1); }}><option value="">All statuses</option><option value="todo">To do</option><option value="in-progress">In progress</option><option value="done">Done</option></select></label></div>
      {error && <div className="alert error" role="alert">{error}</div>}
      {loading ? <div className="page-state">Loading tasks…</div> : <TaskList tasks={tasks} user={user} onEdit={startEdit} onDelete={removeTask} onStatusChange={changeStatus} busyId={busyId} />}
      <div className="pagination"><span>Page {meta.page || 1} of {Math.max(meta.total_pages || 0, 1)}</span><div><button className="button button-secondary button-small" disabled={page <= 1 || loading} onClick={() => setPage((p) => p - 1)}>Previous</button><button className="button button-secondary button-small" disabled={page >= (meta.total_pages || 1) || loading} onClick={() => setPage((p) => p + 1)}>Next</button></div></div>
    </section>
    {showForm && <div className="modal-backdrop" role="presentation" onMouseDown={(event) => { if (event.target === event.currentTarget) setShowForm(false); }}><div className="modal-card"><TaskForm task={editing} users={users} user={user} onCancel={() => setShowForm(false)} onSaved={() => { setShowForm(false); loadTasks(); loadAdminData(); }} /></div></div>}
  </AppShell>;
}
