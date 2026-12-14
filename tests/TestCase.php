<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\DB;
use Laravel\Fortify\Features;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    public function createApplication()
    {
        $application = parent::createApplication();
        config([
            'collectiva.registration_launch.reacceptance_enforced' => false,
            'collectiva.registration_launch.privacy_policy_file' => base_path('tests/Fixtures/synthetic-privacy-policy.txt'),
            'collectiva.registration_launch.privacy_policy_sha256' => hash_file('sha256', base_path('tests/Fixtures/synthetic-privacy-policy.txt')),
            'collectiva.registration_launch.terms_file' => base_path('tests/Fixtures/synthetic-terms.txt'),
            'collectiva.registration_launch.terms_sha256' => hash_file('sha256', base_path('tests/Fixtures/synthetic-terms.txt')),
        ]);
        $connection = DB::connection();
        $identity = $connection->selectOne('select current_database() as database, current_user as role, host(inet_server_addr()) as address, inet_server_port() as port');
        $expectedAddress = '127.0.0.1';
        if (getenv('GITHUB_ACTIONS') === 'true') {
            $expectedAddress = getenv('CI_POSTGRES_SERVER_IP') ?: '';
        }
        if (! $application->environment('testing') || $connection->getDriverName() !== 'pgsql'
            || $identity?->database !== 'plai_collectiva_test' || $identity->role !== 'collectiva'
            || filter_var($expectedAddress, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) === false
            || $identity->address !== $expectedAddress
            || (int) $identity->port !== 5432 || config('cache.default') !== 'array'
            || config('session.driver') !== 'array' || config('queue.default') !== 'sync'
            || config('mail.default') !== 'array') {
            throw new RuntimeException('Unsafe isolated PostgreSQL test target.');
        }

        return $application;
    }

    protected function skipUnlessFortifyHas(string $feature, ?string $message = null): void
    {
        if (! Features::enabled($feature)) {
            $this->markTestSkipped($message ?? "Fortify feature [{$feature}] is not enabled.");
        }
    }
}
