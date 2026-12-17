import test from 'node:test';
import assert from 'node:assert/strict';
import { getTaskStatusLabel, TASK_PRIORITIES, TASK_STATUSES, validateTaskDraft } from '../src/utils/task.js';

test('supports the three assessment statuses', () => assert.deepEqual(TASK_STATUSES, ['todo', 'in-progress', 'done']));
test('supports the three supported priorities', () => assert.deepEqual(TASK_PRIORITIES, ['low', 'medium', 'high']));
test('maps statuses to readable labels and handles unknown values', () => {
  assert.equal(getTaskStatusLabel('in-progress'), 'In progress');
  assert.equal(getTaskStatusLabel('done'), 'Done');
  assert.equal(getTaskStatusLabel('unknown'), 'Unknown');
});
test('accepts a valid task draft', () => {
  assert.deepEqual(validateTaskDraft({ title: 'Prepare report', description: 'First draft', status: 'todo', priority: 'high', due_date: '2026-12-25' }), {});
});
test('rejects invalid title, status, priority and date', () => {
  const errors = validateTaskDraft({ title: '  ', description: '', status: 'blocked', priority: 'urgent', due_date: '2026-02-31' });
  assert.ok(errors.title);
  assert.ok(errors.status);
  assert.ok(errors.priority);
  assert.ok(errors.due_date);
});
test('enforces task text length limits', () => {
  const errors = validateTaskDraft({ title: 'x'.repeat(151), description: 'x'.repeat(2001), status: 'todo', priority: 'medium', due_date: '' });
  assert.ok(errors.title);
  assert.ok(errors.description);
});
