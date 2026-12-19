<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class AccountRegistrationSetting extends Model
{
    public $incrementing = false;

    protected function casts(): array
    {
        return ['is_open' => 'boolean'];
    }

    public static function isOpen(): bool
    {
        return self::query()->find(1)?->is_open === true;
    }

    public static function setOpen(User $actor, bool $open): void
    {
        abort_unless($actor->canAccessAdministration(), 403);
        DB::transaction(function () use ($actor, $open): void {
            $setting = self::query()->lockForUpdate()->findOrFail(1);
            if ($setting->is_open === $open) {
                return;
            }
            $setting->forceFill(['is_open' => $open])->save();
            AdminAudit::create(['user_id' => $actor->id, 'action' => $open ? 'account_registration.opened' : 'account_registration.closed',
                'subject_type' => self::class, 'subject_id' => $setting->id]);
        });
    }
}
