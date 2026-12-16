<?php

namespace App\Support;

use App\Enums\RegistrationType;
use App\Models\Registration;
use Illuminate\Validation\Rule;

class RegistrationIdentityRules
{
    /** @return array<string, mixed> */
    public static function forRegistration(Registration $registration): array
    {
        $competition = $registration->competition;
        $team = $competition->registration_type === RegistrationType::Team;
        $clash = $competition->event?->year === 2027 && $competition->slug === 'plai-clash';

        return [
            'teamName' => $team ? ['nullable', 'string', 'max:160'] : ['exclude'],
            'contactPhone' => ['required', 'string', 'max:32'],
            'schoolName' => ['required', 'string', 'max:255'],
            'province' => ['required', 'string', 'max:120'],
            'regencyCity' => ['required', 'string', 'max:120'],
            'leader' => ['required', 'array:fullName,nisn,schoolName,schoolLevel,gameId,gameServerId,instrumentRoles'],
            'leader.fullName' => ['required', 'string', 'max:160'],
            'leader.nisn' => ['required', 'string', 'max:64'],
            'leader.schoolName' => ['required', 'string', 'max:255'],
            'leader.schoolLevel' => ['required', Rule::in($competition->eligible_school_levels ?? [])],
            'leader.gameId' => [$clash || $competition->game_id_required ? 'required' : 'nullable', 'string', 'max:100', ...($clash ? ['regex:/^[0-9]+$/D'] : [])],
            'leader.gameServerId' => [$clash || $competition->server_zone_id_required === true ? 'required' : 'nullable', 'string', 'max:100', ...($clash ? ['regex:/^[0-9]+$/D'] : [])],
            'leader.instrumentRoles' => [$competition->instrument_roles_required ? 'required' : 'nullable', 'array'],
            'leader.instrumentRoles.*' => ['required', 'string', 'max:80'],
        ];
    }
}
