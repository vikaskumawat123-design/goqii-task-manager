import { useEffect, useState } from 'react';
import { api } from '../api/client';
import { validateTaskDraft } from '../utils/task';

const blank = { title: '', description: '', status: 'todo', priority: 'medium', due_date: '', user_id: '' };

export default function TaskForm({ task, users = [], user, onCancel, onSaved }) {
  const [form, setForm] = useState(blank);
  const [saving, setSaving] = useState(false);
  const [suggesting, setSuggesting] = useState(false);
  const [error, setError] = useState('');
  const [notice, setNotice] = useState('');

  useEffect(() => {
    setForm(task
      ? { ...blank, ...task, due_date: task.due_date || '', user_id: String(task.user_id) }
      : { ...blank, user_id: user?.role === 'admin' ? String(user.id) : '' });
    setError('');
    setNotice('');
  }, [task]);

  function update(event) {
    setForm((current) => ({ ...current, [event.target.name]: event.target.value }));
  }

  async function suggestPriority() {
    setSuggesting(true);
    setError('');
    setNotice('');
    try {
      const response = await api.post('/ai/task-suggestion', { title: form.title, description: form.description });
      setForm((current) => ({ ...current, priority: response.data.priority }));
      setNotice(`AI suggested ${response.data.priority}: ${response.data.reason}`);
    } catch (err) {
      setError(err.message || 'AI suggestion is unavailable.');
    } finally {
      setSuggesting(false);
    }
  }

  async function submit(event) {
    event.preventDefault();
    const validationErrors = validateTaskDraft(form);
    if (Object.keys(validationErrors).length) {
      setError(Object.values(validationErrors).join(' '));
      return;
    }
    setSaving(true);
    setError('');
    try {
      const payload = { ...form, due_date: form.due_date || null };
      if (user?.role === 'admin') payload.user_id = Number(form.user_id || user.id);
      else delete payload.user_id;
      if (task?.id) await api.put(`/tasks/${task.id}`, payload);
      else await api.post('/tasks', payload);
      onSaved();
    } catch (err) {
      const messages = Object.values(err.errors || {});
      setError(messages.length ? messages.join(' ') : err.message || 'Could not save this task.');
    } finally {
      setSaving(false);
    }
  }

  return (
    <form className="task-form" onSubmit={submit}>
      <div className="form-heading"><div><p className="eyebrow">TASK DETAILS</p><h2>{task ? 'Edit task' : 'Create a task'}</h2></div><button className="icon-button" type="button" onClick={onCancel} aria-label="Close">×</button></div>
      {error && <div className="alert error" role="alert">{error}</div>}
      {notice && <div className="alert info" role="status">{notice}</div>}
      <label>Title<input name="title" value={form.title} onChange={update} maxLength="150" required placeholder="What needs to be done?" /></label>
      <label>Description<textarea name="description" value={form.description || ''} onChange={update} maxLength="2000" rows="3" placeholder="Add useful details (optional)" /></label>
      <div className="form-grid">
        <label>Status<select name="status" value={form.status} onChange={update}><option value="todo">To do</option><option value="in-progress">In progress</option><option value="done">Done</option></select></label>
        <label>Priority<select name="priority" value={form.priority} onChange={update}><option value="low">Low</option><option value="medium">Medium</option><option value="high">High</option></select></label>
      </div>
      <label>Due date<input type="date" name="due_date" value={form.due_date || ''} onChange={update} /></label>
      {user?.role === 'admin' && <label>Task owner<select name="user_id" value={form.user_id} onChange={update} required>{users.map((item) => <option key={item.id} value={item.id}>{item.name} — {item.email} ({item.role})</option>)}</select></label>}
      <div className="form-actions">
        <button type="button" className="button button-quiet" disabled={suggesting || !form.title.trim()} onClick={suggestPriority}>{suggesting ? 'Thinking…' : 'Suggest priority with AI'}</button>
        <span className="spacer" />
        <button type="button" className="button button-secondary" onClick={onCancel}>Cancel</button>
        <button type="submit" className="button button-primary" disabled={saving}>{saving ? 'Saving…' : task ? 'Save changes' : 'Create task'}</button>
      </div>
    </form>
  );
}
