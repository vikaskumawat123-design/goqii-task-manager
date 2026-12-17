<?php

namespace App\Controllers\Api;

use App\Models\TaskModel;
use App\Models\UserModel;

class TaskController extends ApiController
{
    private const STATUSES = ['todo', 'in-progress', 'done'];
    private const PRIORITIES = ['low', 'medium', 'high'];

    public function index()
    {
        $user = $this->currentUser();
        $status = $this->request->getGet('status');
        $rawPage = $this->request->getGet('page');
        $rawLimit = $this->request->getGet('limit');

        if (($rawPage !== null && (! is_scalar($rawPage) || filter_var($rawPage, FILTER_VALIDATE_INT) === false))
            || ($rawLimit !== null && (! is_scalar($rawLimit) || filter_var($rawLimit, FILTER_VALIDATE_INT) === false))) {
            return $this->failure('Pagination values must be integers.', 422, [
                'page' => 'Page must be an integer.',
                'limit' => 'Limit must be an integer.',
            ]);
        }

        $page = max(1, (int) ($rawPage ?? 1));
        $limit = min(50, max(1, (int) ($rawLimit ?? 10)));

        if ($status !== null && $status !== '' && ! in_array($status, self::STATUSES, true)) {
            return $this->failure('Invalid status filter.', 422, ['status' => 'Allowed values: todo, in-progress, done.']);
        }

        $db = db_connect();
        $countQuery = $db->table('tasks t');
        $listQuery = $db->table('tasks t')
            ->select('t.id, t.user_id, t.title, t.description, t.status, t.priority, t.due_date, t.created_at, t.updated_at, u.name AS owner_name, u.email AS owner_email')
            ->join('users u', 'u.id = t.user_id');

        if (($user['role'] ?? '') !== 'admin') {
            $countQuery->where('t.user_id', (int) $user['id']);
            $listQuery->where('t.user_id', (int) $user['id']);
        }
        if ($status !== null && $status !== '') {
            $countQuery->where('t.status', $status);
            $listQuery->where('t.status', $status);
        }

        $total = (int) $countQuery->countAllResults();
        $rows = $listQuery->orderBy('t.created_at', 'DESC')->orderBy('t.id', 'DESC')
            ->get($limit, ($page - 1) * $limit)->getResultArray();

        return $this->success($rows, 200, [
            'page' => $page,
            'limit' => $limit,
            'total' => $total,
            'total_pages' => (int) ceil($total / $limit),
        ]);
    }

    public function show($id = null)
    {
        $id = (int) $id;
        $task = $this->taskWithOwner($id);
        if ($task === null) {
            return $this->failure('Task not found.', 404);
        }
        if (! $this->canManage($task)) {
            return $this->failure('You are not allowed to access this task.', 403);
        }
        return $this->success($task);
    }

    public function create()
    {
        $input = $this->input();
        $errors = $this->validateTask($input, false);
        $user = $this->currentUser();
        $ownerId = (int) $user['id'];

        if (($user['role'] ?? '') === 'admin' && array_key_exists('user_id', $input)) {
            if (! is_scalar($input['user_id']) || filter_var($input['user_id'], FILTER_VALIDATE_INT) === false) {
                $errors['user_id'] = 'Selected task owner must be a valid user id.';
            } else {
                $ownerId = (int) $input['user_id'];
                if ($ownerId < 1 || (new UserModel())->find($ownerId) === null) {
                    $errors['user_id'] = 'Selected task owner does not exist.';
                }
            }
        }
        if (($user['role'] ?? '') !== 'admin' && array_key_exists('user_id', $input)) {
            // Never let a normal user choose or spoof the owner.
            unset($input['user_id']);
        }
        if ($errors !== []) {
            return $this->failure('Validation failed.', 422, $errors);
        }

        $model = new TaskModel();
        $id = $model->insert([
            'user_id' => $ownerId,
            'title' => trim((string) $input['title']),
            'description' => trim((string) ($input['description'] ?? '')) ?: null,
            'status' => $input['status'] ?? 'todo',
            'priority' => $input['priority'] ?? 'medium',
            'due_date' => ($input['due_date'] ?? '') !== '' ? $input['due_date'] : null,
        ], true);

        if ($id === false) {
            return $this->failure('Task could not be created.', 500, $model->errors());
        }
        return $this->success($this->taskWithOwner((int) $id), 201, null, 'Task created.');
    }

    public function update($id = null)
    {
        $id = (int) $id;
        $model = new TaskModel();
        $task = $model->find($id);
        if ($task === null) {
            return $this->failure('Task not found.', 404);
        }
        if (! $this->canManage($task)) {
            return $this->failure('You are not allowed to update this task.', 403);
        }

        $input = $this->input();
        $errors = $this->validateTask($input, true);
        if ($errors !== []) {
            return $this->failure('Validation failed.', 422, $errors);
        }
        $user = $this->currentUser();
        if (($user['role'] ?? '') !== 'admin' && array_key_exists('user_id', $input)) {
            return $this->failure('Only an admin can reassign a task.', 403);
        }
        $updates = [];

        foreach (['title', 'description', 'status', 'priority', 'due_date'] as $field) {
            if (array_key_exists($field, $input)) {
                $value = $input[$field];
                if ($field === 'title') {
                    $value = trim((string) $value);
                } elseif ($field === 'description') {
                    $value = trim((string) $value);
                    $value = $value === '' ? null : $value;
                } elseif ($field === 'due_date') {
                    $value = ($value === '' || $value === null) ? null : $value;
                }
                $updates[$field] = $value;
            }
        }

        if (($user['role'] ?? '') === 'admin' && array_key_exists('user_id', $input)) {
            if (! is_scalar($input['user_id']) || filter_var($input['user_id'], FILTER_VALIDATE_INT) === false) {
                $errors['user_id'] = 'Selected task owner must be a valid user id.';
            } else {
                $ownerId = (int) $input['user_id'];
                if ($ownerId < 1 || (new UserModel())->find($ownerId) === null) {
                    $errors['user_id'] = 'Selected task owner does not exist.';
                } else {
                    $updates['user_id'] = $ownerId;
                }
            }
        }
        if ($updates === [] && $errors === []) {
            return $this->failure('Provide at least one field to update.', 422);
        }
        if ($errors !== []) {
            return $this->failure('Validation failed.', 422, $errors);
        }

        if (! $model->update($id, $updates)) {
            return $this->failure('Task could not be updated.', 500, $model->errors());
        }
        return $this->success($this->taskWithOwner($id), 200, null, 'Task updated.');
    }

    public function updateStatus(int $id)
    {
        $model = new TaskModel();
        $task = $model->find($id);
        if ($task === null) {
            return $this->failure('Task not found.', 404);
        }
        if (! $this->canManage($task)) {
            return $this->failure('You are not allowed to update this task.', 403);
        }

        $status = $this->input()['status'] ?? null;
        if (! is_string($status) || ! in_array($status, self::STATUSES, true)) {
            return $this->failure('Invalid task status.', 422, ['status' => 'Allowed values: todo, in-progress, done.']);
        }
        if (! $model->update($id, ['status' => $status])) {
            return $this->failure('Task status could not be updated.', 500, $model->errors());
        }
        return $this->success($this->taskWithOwner($id), 200, null, 'Task status updated.');
    }

    public function delete($id = null)
    {
        $id = (int) $id;
        $model = new TaskModel();
        $task = $model->find($id);
        if ($task === null) {
            return $this->failure('Task not found.', 404);
        }
        if (! $this->canManage($task)) {
            return $this->failure('You are not allowed to delete this task.', 403);
        }
        if (! $model->delete($id)) {
            return $this->failure('Task could not be deleted.', 500, $model->errors());
        }
        return $this->success(null, 200, null, 'Task deleted.');
    }

    private function taskWithOwner(int $id): ?array
    {
        $row = db_connect()->table('tasks t')
            ->select('t.id, t.user_id, t.title, t.description, t.status, t.priority, t.due_date, t.created_at, t.updated_at, u.name AS owner_name, u.email AS owner_email')
            ->join('users u', 'u.id = t.user_id')
            ->where('t.id', $id)->get()->getRowArray();
        return $row ?: null;
    }

    private function canManage(array $task): bool
    {
        $user = $this->currentUser();
        return ($user['role'] ?? '') === 'admin' || (int) $task['user_id'] === (int) ($user['id'] ?? 0);
    }

    private function validateTask(array $input, bool $partial): array
    {
        $errors = [];
        if (! $partial || array_key_exists('title', $input)) {
            $rawTitle = $input['title'] ?? null;
            $title = is_string($rawTitle) ? trim($rawTitle) : '';
            if ($title === '' || mb_strlen($title) > 150) {
                $errors['title'] = 'Title is required and must be 150 characters or fewer.';
            }
        }
        if (array_key_exists('description', $input) && $input['description'] !== null) {
            if (! is_string($input['description']) || mb_strlen($input['description']) > 2000) {
                $errors['description'] = 'Description must be text with 2,000 characters or fewer.';
            }
        }
        if (! $partial || array_key_exists('status', $input)) {
            $status = $input['status'] ?? 'todo';
            if (! is_string($status) || ! in_array($status, self::STATUSES, true)) {
                $errors['status'] = 'Allowed values: todo, in-progress, done.';
            }
        }
        if (! $partial || array_key_exists('priority', $input)) {
            $priority = $input['priority'] ?? 'medium';
            if (! is_string($priority) || ! in_array($priority, self::PRIORITIES, true)) {
                $errors['priority'] = 'Allowed values: low, medium, high.';
            }
        }
        if (array_key_exists('due_date', $input)) {
            $date = $input['due_date'];
            if ($date !== null && ! is_string($date)) {
                $errors['due_date'] = 'Due date must use YYYY-MM-DD format.';
            } elseif (! $this->validDate($date)) {
                $errors['due_date'] = 'Due date must use YYYY-MM-DD format.';
            }
        }
        return $errors;
    }
}
