const statusLabels = { todo: 'To do', 'in-progress': 'In progress', done: 'Done' };

export default function TaskList({ tasks, user, onEdit, onDelete, onStatusChange, busyId }) {
  if (!tasks.length) return <div className="empty-state"><div className="empty-icon">✓</div><h3>No tasks found</h3><p>Create a task or change the status filter.</p></div>;

  return (
    <div className="task-list">
      {tasks.map((task) => (
        <article className="task-card" key={task.id}>
          <div className="task-main">
            <div className="task-title-row"><h3>{task.title}</h3><span className={`priority priority-${task.priority}`}>{task.priority}</span></div>
            {task.description && <p className="task-description">{task.description}</p>}
            <div className="task-meta">
              <span>{task.due_date ? `Due ${task.due_date}` : 'No due date'}</span>
              {user?.role === 'admin' && <span>Owner: {task.owner_name || task.owner_email}</span>}
            </div>
          </div>
          <div className="task-actions">
            <select aria-label={`Status for ${task.title}`} value={task.status} disabled={busyId === task.id} onChange={(event) => onStatusChange(task.id, event.target.value)}>
              {Object.entries(statusLabels).map(([value, label]) => <option key={value} value={value}>{label}</option>)}
            </select>
            <button className="button button-small button-secondary" onClick={() => onEdit(task)}>Edit</button>
            <button className="button button-small button-danger" disabled={busyId === task.id} onClick={() => onDelete(task)}>Delete</button>
          </div>
        </article>
      ))}
    </div>
  );
}
