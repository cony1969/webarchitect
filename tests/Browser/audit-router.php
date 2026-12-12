<?php

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

// This router is exclusively for `php -S` on loopback, never a production endpoint.
if (PHP_SAPI !== 'cli-server' || ! getenv('AUDIT_RUNTIME_ROOT')) {
    http_response_code(503);
    exit('An isolated audit runtime is required.');
}

$root = realpath(getenv('AUDIT_RUNTIME_ROOT'));
if (! $root || ! str_starts_with($root, '/tmp/webarchitect-audit-') || ! is_file($root.'/database.sqlite')) {
    http_response_code(503);
    exit('The isolated audit database is missing.');
}

$project = dirname(__DIR__, 2);
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$file = realpath($project.'/public'.$path);
if ($path !== '/' && $file && str_starts_with($file, $project.'/public/') && is_file($file) && pathinfo($file, PATHINFO_EXTENSION) !== 'php') {
    return false;
}

// Populate both PHP environment adapters before any service provider can access data.
foreach ([
    'APP_ENV' => 'audit',
    'APP_DEBUG' => 'false',
    'APP_CONFIG_CACHE' => $root.'/config-cache.php',
    'DB_CONNECTION' => 'sqlite',
    'DB_DATABASE' => $root.'/database.sqlite',
    'DB_URL' => '',
    'SESSION_DRIVER' => 'database',
    'SESSION_SECURE_COOKIE' => 'false',
    'LARAVEL_STORAGE_PATH' => $root.'/storage',
    'MAIL_MAILER' => 'array',
    'CACHE_STORE' => 'array',
    'QUEUE_CONNECTION' => 'sync',
] as $key => $value) {
    $_ENV[$key] = $_SERVER[$key] = $value;
}

require $project.'/vendor/autoload.php';
$app = require $project.'/bootstrap/app.php';
$app->useStoragePath($root.'/storage');
$app->make(Kernel::class)->bootstrap();
$app->instance('env', 'audit');
config([
    'app.env' => 'audit',
    'app.debug' => false,
    'database.default' => 'sqlite',
    'database.connections.sqlite.database' => $root.'/database.sqlite',
    'database.connections.sqlite.url' => null,
    'session.driver' => 'database',
    'session.connection' => null,
    'session.secure' => false,
    'session.cookie' => 'webarchitect-audit-session',
    'cache.default' => 'array',
    'mail.default' => 'array',
    'queue.default' => 'sync',
]);
DB::purge();
if (DB::connection()->getDatabaseName() !== $root.'/database.sqlite') {
    throw new RuntimeException('Refusing to run against an unexpected database.');
}
header('X-Webarchitect-Audit-Isolated: sqlite');
$app->handleRequest(Request::capture());
