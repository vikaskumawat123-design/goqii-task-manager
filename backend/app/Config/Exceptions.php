<?php

namespace Config;

class Exceptions
{
    public $errorViewPath = APPPATH . 'Views/errors/';
    public $sensitiveDataInTrace = [];
    public $logDeprecations = false;
    public $deprecationLogLevel = 'warning';
    public $log = true;
    public $ignoreCodes = [];
    public $handler = null;
}
