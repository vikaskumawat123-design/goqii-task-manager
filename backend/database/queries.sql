-- Query 1: a normal user's tasks filtered by status, newest first.
-- The composite index idx_tasks_user_status_created supports the owner + status access pattern.
SELECT id, title, description, status, priority, due_date, created_at
FROM tasks
WHERE user_id = 123 AND status = 'todo'
ORDER BY created_at DESC, id DESC
LIMIT 10 OFFSET 0;

-- Query 2: admin task listing with owner details.
-- users.id is the users primary key; tasks.user_id has a foreign-key supporting index.
-- idx_tasks_created_id supports the all-task newest-first ordering.
SELECT t.id, t.title, t.status, t.priority, t.due_date,
       u.id AS owner_id, u.name AS owner_name, u.email AS owner_email
FROM tasks AS t
INNER JOIN users AS u ON u.id = t.user_id
ORDER BY t.created_at DESC, t.id DESC
LIMIT 10 OFFSET 0;

-- Query 3: task counts grouped by owner (admin reporting).
SELECT u.id, u.name, u.email, COUNT(t.id) AS task_count
FROM users AS u
LEFT JOIN tasks AS t ON t.user_id = u.id
GROUP BY u.id, u.name, u.email
ORDER BY task_count DESC, u.id ASC;

-- Capture actual plans in your own assessment database:
-- EXPLAIN SELECT ... (run each statement separately after substituting a real user id).
