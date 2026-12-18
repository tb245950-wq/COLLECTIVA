<?php

declare(strict_types=1);
use App\Support\LocalSyntheticRegistration;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redis;

require '/var/www/html/vendor/autoload.php';

$app = require '/var/www/html/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$trustedProxies = config('app.trusted_proxies');
$expectedProxy = getenv('COLLECTIVA_WEB_IP');
$dedicatedProxy = is_string($expectedProxy)
    && filter_var($expectedProxy, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) !== false
    && filter_var($expectedProxy, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false
    && is_array($trustedProxies)
    && $trustedProxies === [$expectedProxy];
$production = $app->environment('production');
$uat = $app->environment('uat');

$checks = [
    'recognized runtime profile' => $production || $uat,
    'debug disabled' => config('app.debug') === false,
    'HTTPS origin' => str_starts_with((string) config('app.url'), 'https://'),
    'application key' => is_string(config('app.key')) && config('app.key') !== '',
    'PostgreSQL default' => config('database.default') === 'pgsql',
    'PostgreSQL target' => config('database.connections.pgsql.host') === 'database'
        && filled(config('database.connections.pgsql.database'))
        && filled(config('database.connections.pgsql.username')),
    'PostgreSQL extension' => extension_loaded('pdo_pgsql'),
    'dedicated proxy' => $dedicatedProxy,
    'Redis queue' => config('queue.default') === 'redis',
    'production synthetic registration disabled' => ! $production || (
        config('collectiva.local_synthetic_registration') === false
        && config('collectiva.synthetic_uat_instance_id') === null
    ),
    'isolated UAT runtime identity' => ! $uat || app(LocalSyntheticRegistration::class)->uatRuntimeEligible(),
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
