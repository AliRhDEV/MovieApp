<?php

use Illuminate\Contracts\Console\Kernel;

require dirname(__DIR__).'/vendor/autoload.php';

$root = dirname(__DIR__);
$database = $root.'/database/e2e.sqlite';

foreach ([
    'APP_ENV' => 'e2e',
    'APP_CONFIG_CACHE' => $root.'/bootstrap/cache/config-e2e.php',
    'DB_CONNECTION' => 'sqlite',
    'DB_DATABASE' => $database,
    'DB_URL' => '',
] as $name => $value) {
    putenv("$name=$value");
    $_ENV[$name] = $value;
    $_SERVER[$name] = $value;
}

$app = require $root.'/bootstrap/app.php';
$kernel = $app->make(Kernel::class);
$kernel->bootstrap();

if (
    ! $app->environment('e2e')
    || config('database.default') !== 'sqlite'
    || config('database.connections.sqlite.database') !== $database
    || ! empty(config('database.connections.sqlite.url'))
) {
    throw new RuntimeException('Refusing to reset: unexpected E2E database configuration.');
}

if (! file_exists($database) && ! touch($database)) {
    throw new RuntimeException('Cannot create the E2E SQLite database.');
}

$status = $kernel->call('migrate:fresh', [
    '--database' => 'sqlite',
    '--seed' => true,
    '--force' => true,
]);

echo $kernel->output();

exit($status);
