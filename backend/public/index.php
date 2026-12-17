<?php

use CodeIgniter\Boot;
use Config\Paths;

$minPhpVersion = '8.1';
if (version_compare(PHP_VERSION, $minPhpVersion, '<')) {
    http_response_code(503);
    echo 'PHP ' . $minPhpVersion . '+ is required. Current version: ' . PHP_VERSION;
    exit(1);
}

define('FCPATH', __DIR__ . DIRECTORY_SEPARATOR);
if (getcwd() . DIRECTORY_SEPARATOR !== FCPATH) {
    chdir(FCPATH);
}
require FCPATH . '../vendor/autoload.php';
// CI4 4.6.5: ensure CI_ENVIRONMENT is a string under Apache/mod_php
if (isset($_SERVER['CI_ENVIRONMENT']) && !is_string($_SERVER['CI_ENVIRONMENT'])) {
    $_SERVER['CI_ENVIRONMENT'] = 'production';
}
if (isset($_ENV['CI_ENVIRONMENT']) && !is_string($_ENV['CI_ENVIRONMENT'])) {
    $_ENV['CI_ENVIRONMENT'] = 'production';
}
require FCPATH . '../app/Config/Paths.php';
$paths = new Paths();
require $paths->systemDirectory . '/Boot.php';
exit(Boot::bootWeb($paths));
