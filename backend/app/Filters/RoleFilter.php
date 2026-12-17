<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class RoleFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $requiredRole = $arguments[0] ?? 'admin';
        $user = session()->get('auth_user');
        if (! is_array($user) || ($user['role'] ?? null) !== $requiredRole) {
            return service('response')->noCache()->setStatusCode(403)->setJSON(['message' => 'You do not have permission to access this resource.']);
        }
        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        return null;
    }
}
