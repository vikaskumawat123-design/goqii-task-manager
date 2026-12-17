<?php

namespace Config;

class Modules
{
    public $enabled = true;
    public $paths = [
        APPPATH . 'Modules',
    ];
    public $discoverInComposer = false;
    public $discoverInApp = true;

    public function shouldDiscover(): bool
    {
        return $this->discoverInApp;
    }
}
