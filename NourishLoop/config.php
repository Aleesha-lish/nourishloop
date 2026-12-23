<?php

declare(strict_types=1);

const APP_NAME = 'NourishLoop';
const APP_VERSION = '1.1.0';
const DB_HOST = '127.0.0.1';
const DB_PORT = 3306;
const DB_NAME = 'nourishloop';
const DB_USER = 'root';
const DB_PASS = '';
const DB_CHARSET = 'utf8mb4';

date_default_timezone_set('Europe/London');

function app_url(string $path = ''): string
{
    $directory = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/index.php'));
    $directory = $directory === '/' ? '' : rtrim($directory, '/');

    return $directory . '/' . ltrim($path, '/');
}
