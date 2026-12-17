<?php

namespace App\Controllers\Api;

class CsrfController extends ApiController
{
    public function show($id = null)
    {
        $token = session()->get('api_csrf_token');
        if (! is_string($token) || strlen($token) < 32) {
            $token = bin2hex(random_bytes(32));
            session()->set('api_csrf_token', $token);
        }

        return $this->success(['token' => $token]);
    }

    public function options($id = null)
    {
        return $this->response->setStatusCode(204);
    }
}
