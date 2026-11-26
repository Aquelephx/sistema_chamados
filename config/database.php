<?php

return [
    'driver' => 'mysql',
    'host' => $_ENV['DB_HOST'] ?? '192.168.1.107',
    'port' => $_ENV['DB_PORT'] ?? '3306',
    'database' => $_ENV['DB_DATABASE'] ?? $_ENV['DB_NAME'] ?? '',
    'username' => $_ENV['DB_USERNAME'] ?? $_ENV['DB_USER'] ?? '',
    'password' => $_ENV['DB_PASSWORD'] ?? $_ENV['DB_PASS'] ?? '',
    'charset' => $_ENV['DB_CHARSET'] ?? 'utf8mb4',
];