<?php

namespace App\Actions\Registrations;

use App\Enums\RegistrationType;
use App\Models\Competition;
use App\Models\Registration;
use App\Models\User;
use App\Services\RegistrationAvailability;
use App\Support\RegistrationIdentityRules;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class SaveRegistrationIdentity
{
    public function __construct(private RegistrationAvailability $availability) {}

    /** @param array<string, mixed> $input */
    public function handle(User $actor, Registration $registration, array $input): Registration
    {
        return DB::transaction(function () use ($actor, $registration, $input): Registration {
            $competition = Competition::query()->with('event')->lockForUpdate()->findOrFail($registration->competition_id);
            $locked = Registration::query()->lockForUpdate()->findOrFail($registration->id);
            abort_unless($locked->user_id === $actor->id, 403);
            Gate::forUser($actor)->authorize('update', $locked);

            $result = $this->availability->forCompetition($competition);
            if (! $result['available']) {
                throw ValidationException::withMessages(['registration' => $result['reason']]);
            }

            $locked->setRelation('competition', $competition);
            $data = Validator::make($input, RegistrationIdentityRules::forRegistration($locked))->validate();
            $leader = $locked->members()->where('member_role', 'leader')->lockForUpdate()->firstOrFail();
            $leader->update([
                'full_name' => $data['leader']['fullName'],
                'nisn' => $data['leader']['nisn'],
                'school_name' => $data['leader']['schoolName'],
                'school_level' => $data['leader']['schoolLevel'],
                'game_id' => $data['leader']['gameId'] ?? null,
                'game_server_id' => $data['leader']['gameServerId'] ?? null,
                'instrument_roles' => $data['leader']['instrumentRoles'] ?? null,
            ]);
            $locked->update([
                'team_name' => $competition->registration_type === RegistrationType::Team ? ($data['teamName'] ?? null) : null,
                'contact_email' => $actor->email,
                'contact_phone' => $data['contactPhone'],
                'school_name' => $data['schoolName'],
                'province' => $data['province'],
                'regency_city' => $data['regencyCity'],
            ]);

            return $locked;
        }, attempts: 3);
    }
}
