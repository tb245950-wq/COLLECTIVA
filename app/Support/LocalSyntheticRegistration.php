<?php

namespace App\Support;

use App\Services\Documents\DocumentScanner;
use Illuminate\Support\Facades\DB;
use Laravel\Fortify\Features;
use Throwable;

class LocalSyntheticRegistration
{
    public function enabled(): bool
    {
        if (app()->environment('uat')) {
            return $this->uatRuntimeEligible()
                && request()->getHost() === '172.30.10.10'
                && request()->isSecure()
                && request()->server('REMOTE_ADDR') === '172.30.10.1';
        }

        if (! app()->environment('local') || gethostname() !== 'phantom'
            || config('collectiva.local_synthetic_registration') !== true
            || config('database.default') !== 'pgsql') {
            return false;
        }

        $host = request()->getHost();
        if ($host !== '127.0.0.1'
            || ! in_array(request()->server('REMOTE_ADDR'), ['127.0.0.1', '::1'], true)) {
            return false;
        }

        $connection = DB::connection();
        if ($connection->getDriverName() !== 'pgsql') {
            return false;
        }

        $identity = $connection->selectOne('select current_database() as database, current_user as role, inet_server_addr()::text as address, inet_server_port() as port');

        return $identity->database === 'plai_collectiva'
            && $identity->role === 'collectiva'
            && $identity->address === '127.0.0.1/32'
            && (int) $identity->port === 5432;
    }

    /**
     * The Docker UAT profile uses the existing synthetic launch gate. This
     * check intentionally has no request dependency so the entrypoint can
     * reject a misconfigured runtime before PHP-FPM starts.
     */
    public function uatRuntimeEligible(): bool
    {
        if (! app()->environment('uat')
            || config('collectiva.local_synthetic_registration') !== true
            || config('app.debug') !== false
            || config('app.url') !== 'https://172.30.10.10'
            || config('app.trusted_proxies') !== ['172.30.10.10']
            || config('session.secure') !== true
            || config('mail.default') !== 'log'
            || config('database.default') !== 'pgsql'
            || config('database.connections.pgsql.host') !== 'database'
            || (int) config('database.connections.pgsql.port') !== 5432
            || config('database.connections.pgsql.database') !== 'collectiva_uat'
            || config('database.connections.pgsql.username') !== 'collectiva_uat'
            || config('document_uploads.disk') !== 'participant-private'
            || config('document_uploads.scanner') !== 'clamd'
            || config('document_uploads.clamav_host') !== 'clamav'
            || (int) config('document_uploads.clamav_port') !== 3310
            || ! Features::enabled(Features::registration())) {
            return false;
        }

        foreach (['privacy_policy_approved', 'terms_approved', 'participant_consent_approved', 'guardian_consent_procedure_approved', 'retention_policy_approved'] as $approval) {
            if (config('collectiva.registration_launch.'.$approval) !== false) {
                return false;
            }
        }

        $instanceId = config('collectiva.synthetic_uat_instance_id');
        $marker = '/run/collectiva-uat/identity';
        if (! is_string($instanceId) || preg_match('/^[a-f0-9]{64}$/', $instanceId) !== 1
            || is_link($marker) || ! is_file($marker)
            || ! hash_equals($instanceId, trim((string) file_get_contents($marker)))) {
            return false;
        }

        $privateRoot = storage_path('uat-private/participant-documents');
        if (config('filesystems.disks.participant-private.root') !== $privateRoot
            || is_link($privateRoot) || ! is_dir($privateRoot)
            || realpath($privateRoot) !== $privateRoot
            || str_starts_with($privateRoot, public_path())) {
            return false;
        }

        try {
            $connection = DB::connection();
            if ($connection->getDriverName() !== 'pgsql') {
                return false;
            }

            $identity = $connection->selectOne('select current_database() as database, current_user as role, inet_server_addr()::text as address, inet_server_port() as port');
            $address = explode('/', (string) ($identity->address ?? ''))[0];

            return $identity->database === 'collectiva_uat'
                && $identity->role === 'collectiva_uat'
                && (int) $identity->port === 5432
                && filter_var($address, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) !== false
                && (ip2long($address) & 0xFFFFFF00) === ip2long('172.30.20.0')
                && app(DocumentScanner::class)->isAvailable();
        } catch (Throwable) {
            return false;
        }
    }
}
