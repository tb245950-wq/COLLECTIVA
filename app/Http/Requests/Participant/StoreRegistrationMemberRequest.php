<?php

namespace App\Http\Requests\Participant;

use App\Enums\MemberRole;
use App\Models\Registration;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreRegistrationMemberRequest extends FormRequest
{
    public function authorize(): bool
    {
        $registration = $this->route('registration');

        return $registration instanceof Registration && $this->user()->can('createMember', $registration);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $registration = $this->route('registration');
        $competition = $registration instanceof Registration ? $registration->competition : null;
        $role = (string) $this->input('memberRole', MemberRole::Member->value);
        $advisor = $role === MemberRole::Advisor->value;
        $student = in_array($role, [MemberRole::Member->value, MemberRole::Substitute->value], true);
        $clash = $competition?->event?->year === 2027 && $competition->slug === 'plai-clash' && ! $advisor;

        return [
            'memberRole' => ['required', Rule::in([MemberRole::Member->value, MemberRole::Substitute->value, MemberRole::Advisor->value])],
            'fullName' => ['required', 'string', 'max:160'],
            'nisn' => [$student ? 'required' : 'nullable', 'string', 'max:64'],
            'nip' => [$advisor ? 'required' : 'nullable', 'string', 'max:64'],
            'schoolName' => [$student ? 'required' : 'nullable', 'string', 'max:255'],
            'schoolLevel' => [$student ? 'required' : 'nullable', Rule::in($competition->eligible_school_levels ?? [])],
            'gameId' => [$clash || ($competition?->game_id_required && ! $advisor) ? 'required' : 'nullable', 'string', 'max:100', ...($clash ? ['regex:/^[0-9]+$/D'] : [])],
            'gameServerId' => [$clash || ($competition?->server_zone_id_required === true && ! $advisor) ? 'required' : 'nullable', 'string', 'max:100', ...($clash ? ['regex:/^[0-9]+$/D'] : [])],
            'instrumentRoles' => [$competition?->instrument_roles_required && ! $advisor ? 'required' : 'nullable', 'array'],
            'instrumentRoles.*' => ['required', 'string', 'max:80'],
        ];
    }
}
