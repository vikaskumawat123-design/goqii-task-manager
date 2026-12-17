<?php

namespace Config;

class Routing
{
    public $routes = [];
    public $defaultNamespace = 'App';
    public $defaultController = 'Home';
    public $defaultMethod = 'index';
    public $translateURIDashes = false;
    public $override404 = false;
    public $autoRoute = true;
    public $routeFiles = [
        APPPATH . 'Config/Routes.php',
    ];
    public $prioritize = [];
}
