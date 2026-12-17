<?php

namespace App\Controllers\Api;

class HealthController extends ApiController
{
    public function index()
    {
        return $this->success([
            'service' => 'goqii-task-manager-api',
            'framework' => 'CodeIgniter 4',
            'status' => 'ok',
        ]);
    }
}
