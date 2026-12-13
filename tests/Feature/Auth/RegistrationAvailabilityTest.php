<?php

use Symfony\Component\Process\Process;

it('registers account creation routes only when explicitly enabled', function () {
    foreach ([false, true] as $enabled) {
        $process = new Process([PHP_BINARY, 'artisan', 'route:list', '--path=register', '--json'], base_path(), [
            'APP_ENV' => 'testing',
            'ACCOUNT_REGISTRATION_ENABLED' => $enabled ? 'true' : 'false',
        ]);
        $process->mustRun();
        $routes = json_decode($process->getOutput(), true, flags: JSON_THROW_ON_ERROR);
        $accountRoutes = array_filter($routes, static fn (array $route): bool => $route['uri'] === 'register');
        $methods = array_column($accountRoutes, 'method');
        expect(in_array('POST', $methods, true))->toBe($enabled);
    }
});
