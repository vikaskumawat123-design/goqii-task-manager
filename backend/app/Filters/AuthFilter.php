<?php

namespace App\Filters;

use App\Models\UserModel;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class AuthFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $userId = (int) session()->get('user_id');
        if ($userId < 1) {
            return service('response')->noCache()->setStatusCode(401)->setJSON(['message' => 'Authentication required.']);
        }

        $user = (new UserModel())
            ->select('users.id, users.name, users.email, roles.name AS role')
            ->join('roles', 'roles.id = users.role_id')
            ->where('users.id', $userId)
            ->first();

        if ($user === null) {
            session()->destroy();
            return service('response')->noCache()->setStatusCode(401)->setJSON(['message' => 'Session is no longer valid. Please log in again.']);
        }

        $user['id'] = (int) $user['id'];
        session()->set('auth_user', $user);
        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        return null;
    }
}
