<?php

namespace Config;

use CodeIgniter\Database\Config;

class Database extends Config
{
    public string $filesPath = APPPATH . 'Database' . DIRECTORY_SEPARATOR;
    public string $defaultGroup = 'default';

    public array $default = [
        'DSN'      => '',
        'hostname' => '127.0.0.1',
        'username' => 'root',
        'password' => '',
        'database' => 'goqii_task_manager',
        'DBDriver' => 'MySQLi',
        'DBPrefix' => '',
        'pConnect' => false,
        'DBDebug'  => true,
        'charset'  => 'utf8mb4',
        'DBCollat' => 'utf8mb4_unicode_ci',
        'swapPre'  => '',
        'encrypt'  => false,
        'compress' => false,
        'strictOn' => true,
        'failover' => [],
        'port'     => 3306,
        'numberNative' => false,
        'foundRows' => false,
        'dateFormat' => [
            'date' => 'Y-m-d',
            'datetime' => 'Y-m-d H:i:s',
            'time' => 'H:i:s',
        ],
    ];

    public function __construct()
    {
        parent::__construct();
        $this->default['hostname'] = (string) env('DB_HOST', env('database.default.hostname', '127.0.0.1'));
        $this->default['username'] = (string) env('DB_USER', env('database.default.username', 'root'));
        $this->default['password'] = (string) env('DB_PASSWORD', env('database.default.password', ''));
        $this->default['database'] = (string) env('DB_NAME', env('database.default.database', 'goqii_task_manager'));
        $this->default['port'] = (int) env('DB_PORT', env('database.default.port', 3306));
        $this->default['DBDebug'] = ENVIRONMENT !== 'production';
    }
}
