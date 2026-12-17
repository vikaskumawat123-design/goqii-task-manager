<?php

namespace Config;

class App
{
    public string $baseURL = 'http://localhost:8080/';
    public string $indexPage = '';
    public string $uriProtocol = 'REQUEST_URI';
    public string $defaultLocale = 'en';
    public bool $negotiateLocale = false;
    public array $supportedLocales = ['en'];
    public string $appTimezone = 'Asia/Kolkata';
    public string $charset = 'UTF-8';
    public bool $forceGlobalSecureRequests = false;
    public array $allowedHostnames = [];
    public string $permittedURIChars = 'a-z 0-9~%.:_\\-';
    public array $proxyIPs = [];
    public bool $CSPEnabled = false;
}
