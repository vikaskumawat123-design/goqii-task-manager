export const TASK_STATUSES = ['todo', 'in-progress', 'done'];
export const TASK_PRIORITIES = ['low', 'medium', 'high'];

export function getTaskStatusLabel(status) {
  return ({ todo: 'To do', 'in-progress': 'In progress', done: 'Done' })[status] || 'Unknown';
}

export function validateTaskDraft(draft) {
  const errors = {};
  const title = typeof draft?.title === 'string' ? draft.title.trim() : '';
  const description = draft?.description ?? '';

  if (!title) errors.title = 'Task title is required.';
  else if (Array.from(title).length > 150) errors.title = 'Task title cannot exceed 150 characters.';

  if (typeof description !== 'string') errors.description = 'Description must be text.';
  else if (Array.from(description).length > 2000) errors.description = 'Description cannot exceed 2,000 characters.';

  if (!TASK_STATUSES.includes(draft?.status)) errors.status = 'Choose a valid task status.';
  if (!TASK_PRIORITIES.includes(draft?.priority)) errors.priority = 'Choose a valid priority.';

  const dueDate = draft?.due_date ?? '';
  if (dueDate !== '' && (typeof dueDate !== 'string' || !/^\d{4}-\d{2}-\d{2}$/.test(dueDate) || Number.isNaN(Date.parse(`${dueDate}T00:00:00Z`)) || new Date(`${dueDate}T00:00:00Z`).toISOString().slice(0, 10) !== dueDate)) {
    errors.due_date = 'Use a valid due date in YYYY-MM-DD format.';
  }

  return errors;
}
