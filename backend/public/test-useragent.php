<?php
require __DIR__ . '/../vendor/autoload.php';

// Test class_exists directly
echo "class_exists(Config\UserAgent, false): ";
var_dump(class_exists('Config\UserAgent', false));

echo "class_exists(Config\UserAgent): ";
var_dump(class_exists('Config\UserAgent'));

// Test Factories directly
require __DIR__ . '/../vendor/codeigniter4/framework/system/Config/Factories.php';
$class = \CodeIgniter\Config\Factories::locateClass(
    ['component' => 'config', 'path' => 'Config', 'preferApp' => true, 'instanceOf' => null, 'getShared' => true],
    'UserAgent'
);
echo "locateClass result: ";
var_dump($class);

if ($class) {
    $instance = new $class();
    echo "Instance platforms: ";
    var_dump($instance->platforms ?? 'NOT SET');
}
