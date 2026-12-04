<?php

declare(strict_types=1);

$basePath = dirname(__DIR__);

require_once $basePath . '/vendor/autoload.php';

$dotenv = Dotenv\Dotenv::createImmutable($basePath);
$dotenv->safeLoad();

date_default_timezone_set(
    $_ENV['APP_TIMEZONE'] ?? 'America/Fortaleza'
);

return $basePath;