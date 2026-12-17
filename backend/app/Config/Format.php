<?php

namespace Config;

class Format
{
    public $parsers = [];
    public $formatters = [
        'application/json' => 'CodeIgniter\Format\JSONFormatter',
        'text/json'        => 'CodeIgniter\Format\JSONFormatter',
    ];
    public $dateFormat = 'Y-m-d H:i:s';
    public $timezone = 'Asia/Kolkata';
    public $locale = 'en';
}
