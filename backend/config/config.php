<?php

// Defaults. Override in config/config.local.php (git-ignored)
return [
    'db' => [
        'host' => '127.0.0.1',
        'name' => 'lankabus',
        'user' => 'root',
        'pass' => '',
        'charset' => 'utf8mb4',
    ],
    'base_url' => '/lankabus',
    'timezone' => 'Asia/Colombo',
    'max_suggestions_per_hour' => 5,
    'max_login_failures' => 5,
    'lockout_minutes' => 5,
];
