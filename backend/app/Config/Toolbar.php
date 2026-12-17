<?php

namespace Config;

class Toolbar
{
    public $toolbarEnabled = false;
    public $toolbarHide = [];
    public $collectVar = [];
    public $collectVarData = true;
    public $viewsPath = APPPATH . 'Views/';
    public $maxHistory = 256;
    public $collectors = [];
    public $plugins = [];
}
