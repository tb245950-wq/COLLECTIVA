<?php

declare(strict_types=1);

require '/var/www/html/vendor/autoload.php';

$app = require '/var/www/html/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$revision = trim((string) file_get_contents('/var/www/html/bootstrap/release-revision'));
$expected = getenv('COLLECTIVA_RELEASE_REVISION');
$nginxIp = getenv('COLLECTIVA_NGINX_IP');
$checks = [
    'release revision' => is_string($expected) && preg_match('/^[0-9a-f]{40}$/D', $expected) && hash_equals($expected, $revision),
    'production environment' => $app->environment('production'),
    'debug disabled' => config('app.debug') === false,
    'HTTPS origin' => config('app.url') === 'https://collectiva.plai.ac.id',
    'application key' => is_string(config('app.key')) && config('app.key') !== '',
    'PostgreSQL default' => config('database.default') === 'pgsql',
    'PostgreSQL target' => filled(config('database.connections.pgsql.host'))
        && filled(config('database.connections.pgsql.database'))
        && filled(config('database.connections.pgsql.username')),
    'PostgreSQL extension' => extension_loaded('pdo_pgsql'),
    'dedicated proxy' => is_string($nginxIp)
        && filter_var($nginxIp, FILTER_VALIDATE_IP)
        && config('app.trusted_proxies') === [$nginxIp],
    'Redis queue' => config('queue.default') === 'redis',
    'synthetic registration disabled' => config('collectiva.local_synthetic_registration') === false,
    'secure cookies' => config('session.secure') === true,
];

foreach ($checks as $name => $passed) {
    if (! $passed) {
        fwrite(STDERR, 'Production preflight failed: '.$name."\n");
        exit(1);
    }
}
