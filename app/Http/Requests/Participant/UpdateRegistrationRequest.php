<?php

namespace App\Http\Requests\Participant;

use App\Enums\RegistrationType;
use App\Models\Registration;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateRegistrationRequest extends FormRequest
{
    public function authorize(): bool
    {
        $registration = $this->route('registration');

        return $registration instanceof Registration && $this->user()->can('update', $registration);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        /** @var Registration $registration */
        $registration = $this->route('registration');
        $competition = $registration->competition;
        $team = $competition->registration_type === RegistrationType::Team;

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
            'leader.schoolLevel' => ['required', Rule::in($registration->competition->eligible_school_levels ?? [])],
            'leader.gameId' => [$competition->game_id_required ? 'required' : 'nullable', 'string', 'max:100'],
            'leader.gameServerId' => [$competition->server_zone_id_required === true ? 'required' : 'nullable', 'string', 'max:100'],
            'leader.instrumentRoles' => [$competition->instrument_roles_required ? 'required' : 'nullable', 'array'],
            'leader.instrumentRoles.*' => ['required', 'string', 'max:80'],
        ];
    }
}
