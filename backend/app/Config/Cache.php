<?php

namespace Config;

class Cache
{
    public $default = 'file';
    public $handler = 'file';
    public $backupHandler = 'file';
    public $prefix = '';
    public $cacheQueryString = false;
    public $reservedCharacters = '+ % { } \\ ^ / ; ,';
    public $validHandlers = [
        'file'      => 'CodeIgniter\Cache\Handlers\FileHandler',
        'dummy'     => 'CodeIgniter\Cache\Handlers\DummyHandler',
        'redis'     => 'CodeIgniter\Cache\Handlers\RedisHandler',
        'memcached' => 'CodeIgniter\Cache\Handlers\MemcachedHandler',
        'predis'    => 'CodeIgniter\Cache\Handlers\PredisHandler',
        'wincache'  => 'CodeIgniter\Cache\Handlers\WincacheHandler',
    ];
    public $file = [
        'storePath' => WRITEPATH . 'cache',
    ];
    public $redis = [
        'host'     => '127.0.0.1',
        'password' => null,
        'port'     => 6379,
        'timeout'  => 0,
    ];
    public $memcached = [
        'host'   => '127.0.0.1',
        'port'   => 11211,
        'weight' => 1,
    ];
    public $predis = [
        'host'     => '127.0.0.1',
        'password' => null,
        'port'     => 6379,
        'timeout'  => 0,
    ];
}
