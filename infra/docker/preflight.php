<?php

declare(strict_types=1);
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redis;

require '/var/www/html/vendor/autoload.php';

$app = require '/var/www/html/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$checks = [
    'production environment' => $app->environment('production'),
    'debug disabled' => config('app.debug') === false,
    'HTTPS origin' => str_starts_with((string) config('app.url'), 'https://'),
    'application key' => is_string(config('app.key')) && config('app.key') !== '',
    'PostgreSQL default' => config('database.default') === 'pgsql',
    'PostgreSQL target' => config('database.connections.pgsql.host') === 'database'
        && filled(config('database.connections.pgsql.database'))
        && filled(config('database.connections.pgsql.username')),
    'PostgreSQL extension' => extension_loaded('pdo_pgsql'),
    'dedicated proxy' => config('app.trusted_proxies') === ['172.28.10.10'],
    'Redis queue' => config('queue.default') === 'redis',
    'synthetic registration disabled' => config('collectiva.local_synthetic_registration') === false,
    'secure cookies' => config('session.secure') === true,
];

try {
    $checks['authorized PostgreSQL query'] = (int) DB::selectOne('SELECT 1 AS ready')->ready === 1;
} catch (Throwable) {
    $checks['authorized PostgreSQL query'] = false;
}

try {
    $checks['Redis response'] = Redis::connection()->ping() !== false;
} catch (Throwable) {
    $checks['Redis response'] = false;
}

foreach ($checks as $name => $passed) {
    if (! $passed) {
        fwrite(STDERR, 'Production preflight failed: '.$name."\n");
        exit(1);
    }
}
