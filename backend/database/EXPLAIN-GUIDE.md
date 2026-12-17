# Index and EXPLAIN rationale

The indexes below are design choices based on the three access patterns in `queries.sql`. The actual plan depends on table size, data distribution, MySQL/MariaDB version and statistics, so capture real output locally rather than copying a fabricated EXPLAIN table.

- `users.email` is unique because login looks up one user by email and duplicate registrations must be rejected.
- `users.role_id` supports the foreign key and role join.
- `tasks(user_id, status, created_at)` supports the common user task filter and newest-first list. The left-most index columns match the equality filters before the sort key.
- `tasks(status, created_at)` supports admin/status-filtered lists that do not constrain one `user_id`.
- `tasks(created_at, id)` supports the unfiltered admin list ordered newest-first.
- `tasks.due_date` supports future due-date filters if that feature is added.
- The primary and foreign keys support task lookup and owner joins.

Run:

```sql
EXPLAIN SELECT id, title, status, created_at
FROM tasks
WHERE user_id = 123 AND status = 'todo'
ORDER BY created_at DESC, id DESC
LIMIT 10;

EXPLAIN SELECT t.id, t.title, u.name
FROM tasks t
JOIN users u ON u.id = t.user_id
ORDER BY t.created_at DESC, t.id DESC
LIMIT 10;

EXPLAIN SELECT u.id, u.name, COUNT(t.id)
FROM users u LEFT JOIN tasks t ON t.user_id = u.id
GROUP BY u.id, u.name;
```

Review `key`, `type`, `rows` and `Extra`. With a small table, MySQL may correctly choose a table scan; do not claim that an index is used unless the real EXPLAIN result shows it.
