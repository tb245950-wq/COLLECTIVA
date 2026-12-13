<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

class LocalSyntheticRegistration
{
    public function enabled(): bool
    {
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
}
