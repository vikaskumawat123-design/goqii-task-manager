<?php

namespace App\Controllers\Api;

class AdminController extends ApiController
{
    public function summary()
    {
        $db = db_connect();
        return $this->success([
            'users' => (int) $db->table('users')->countAllResults(),
            'tasks' => (int) $db->table('tasks')->countAllResults(),
            'todo' => (int) $db->table('tasks')->where('status', 'todo')->countAllResults(),
            'in_progress' => (int) $db->table('tasks')->where('status', 'in-progress')->countAllResults(),
            'done' => (int) $db->table('tasks')->where('status', 'done')->countAllResults(),
        ]);
    }

    public function users()
    {
        $rows = db_connect()->table('users u')
            ->select('u.id, u.name, u.email, r.name AS role')
            ->join('roles r', 'r.id = u.role_id')
            ->orderBy('u.name', 'ASC')
            ->orderBy('u.id', 'ASC')
            ->get()->getResultArray();

        return $this->success($rows);
    }

    public function userTaskCounts()
    {
        // This is the grouped LEFT JOIN query documented in database/queries.sql.
        $rows = db_connect()->table('users u')
            ->select('u.id, u.name, u.email, COUNT(t.id) AS task_count')
            ->join('tasks t', 't.user_id = u.id', 'left')
            ->groupBy(['u.id', 'u.name', 'u.email'])
            ->orderBy('task_count', 'DESC')
            ->orderBy('u.id', 'ASC')
            ->get()->getResultArray();

        return $this->success($rows);
    }
}
