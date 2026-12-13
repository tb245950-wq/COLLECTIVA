<?php

namespace App\Actions\Registrations;

use App\Enums\MemberRole;
use App\Enums\RegistrationStatus;
use App\Models\Competition;
use App\Models\Registration;
use App\Models\RegistrationStatusHistory;
use App\Models\User;
use App\Services\RegistrationAvailability;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StartRegistration
{
    public function __construct(private readonly RegistrationAvailability $availability) {}

    public function handle(User $user, Competition $competition): Registration
    {
        return DB::transaction(function () use ($user, $competition): Registration {
            User::query()->whereKey($user->id)->lockForUpdate()->firstOrFail();
            $locked = Competition::query()->with('event')->lockForUpdate()->findOrFail($competition->id);
            $this->ensureAvailable($locked);

            $draft = Registration::query()
                ->where('competition_id', $locked->id)
                ->where('user_id', $user->id)
                ->where('status', RegistrationStatus::Draft)
                ->lockForUpdate()
                ->first();

            if ($draft !== null) {
                return $draft;
            }

            if ($locked->duplicate_registration_policy === 'one_per_account_per_competition'
                && Registration::query()->where('user_id', $user->id)
                    ->where('status', '!=', RegistrationStatus::Withdrawn->value)
                    ->whereHas('competition', fn ($query) => $query->where('event_id', $locked->event_id))
                    ->exists()) {
                throw ValidationException::withMessages(['registration' => 'Akun ini sudah memiliki pendaftaran pada edisi event ini.']);
            }

            $registration = new Registration;
            $registration->competition()->associate($locked);
            $registration->user()->associate($user);
            $registration->contact_email = $user->email;
            $registration->save();

            $registration->members()->create([
                'full_name' => $user->name,
                'member_role' => MemberRole::Leader,
                'sort_order' => 0,
            ]);

            RegistrationStatusHistory::query()->create([
                'registration_id' => $registration->id,
                'from_status' => null,
                'to_status' => RegistrationStatus::Draft->value,
                'actor_user_id' => $user->id,
            ]);

            return $registration;
        }, attempts: 3);
    }

    private function ensureAvailable(Competition $competition): void
    {
        $result = $this->availability->forCompetition($competition);

        if (! $result['available']) {
            throw ValidationException::withMessages(['registration' => $result['reason']]);
        }
    }
}
