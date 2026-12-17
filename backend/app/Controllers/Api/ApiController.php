<?php

namespace App\Controllers\Api;

use CodeIgniter\RESTful\ResourceController;

abstract class ApiController extends ResourceController
{
    protected $format = 'json';

    protected function input(): array
    {
        $data = $this->request->getJSON(true);
        return is_array($data) ? $data : [];
    }

    protected function currentUser(): array
    {
        $user = session()->get('auth_user');
        return is_array($user) ? $user : [];
    }

    protected function success($data = null, int $status = 200, ?array $meta = null, string $message = 'Success')
    {
        $body = ['message' => $message, 'data' => $data];
        if ($meta !== null) {
            $body['meta'] = $meta;
        }

        return $this->response->noCache()->setStatusCode($status)->setJSON($body);
    }

    protected function failure(string $message, int $status, array $errors = [])
    {
        $body = ['message' => $message];
        if ($errors !== []) {
            $body['errors'] = $errors;
        }

        return $this->response->noCache()->setStatusCode($status)->setJSON($body);
    }

    protected function validDate(?string $date): bool
    {
        if ($date === null || $date === '') {
            return true;
        }

        $parsed = \DateTimeImmutable::createFromFormat('!Y-m-d', $date);
        return $parsed !== false && $parsed->format('Y-m-d') === $date;
    }
}
