<?php
var_dump($_SERVER['CI_ENVIRONMENT'] ?? 'not set');
var_dump(getenv('CI_ENVIRONMENT'));
