<?php

namespace App\Http\Requests\Participant;

use App\Enums\MemberRole;
use App\Models\RegistrationMember;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateRegistrationMemberRequest extends FormRequest
{
    public function authorize(): bool
    {
        $member = $this->route('member');

        return $member instanceof RegistrationMember && $this->user()->can('update', $member);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $member = $this->route('member');
        $role = $member instanceof RegistrationMember ? $member->member_role : MemberRole::Member;
        $competition = $member instanceof RegistrationMember ? $member->registration->competition : null;
        $advisor = $role === MemberRole::Advisor;
        $student = in_array($role, [MemberRole::Leader, MemberRole::Member, MemberRole::Substitute], true);
        $clash = $competition?->event?->year === 2027 && $competition->slug === 'plai-clash' && ! $advisor;

        return [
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
