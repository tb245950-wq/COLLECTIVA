<?php

namespace App\Support;

use App\Enums\MemberRole;
use App\Enums\RequirementScope;
use App\Enums\RequirementType;
use App\Models\Registration;

class RegistrationChecklist
{
    /** @return list<array{label: string, complete: bool}> */
    public function items(Registration $registration): array
    {
        $registration->loadMissing(['competition.requirements', 'members', 'documents']);
        $mainMembers = $registration->members->filter(fn ($member): bool => in_array($member->member_role, [MemberRole::Leader, MemberRole::Member], true));
        $students = $registration->members->filter(fn ($member): bool => $member->member_role !== MemberRole::Advisor);
        $advisors = $registration->members->filter(fn ($member): bool => $member->member_role === MemberRole::Advisor);

        $items = [
            ['label' => 'Identitas tim dan kontak', 'complete' => filled($registration->school_name) && filled($registration->contact_phone) && filled($registration->province) && filled($registration->regency_city)],
            ['label' => 'Susunan peserta', 'complete' => $mainMembers->count() >= ($registration->competition->minimum_members ?? 1)
                && $mainMembers->where('member_role', MemberRole::Leader)->count() === 1
                && $students->every(fn ($member): bool => filled($member->full_name) && filled($member->school_name) && filled($member->nisn))],
            ['label' => 'Guru pendamping', 'complete' => ! $registration->competition->teacher_advisor_required
                || ($advisors->count() === 1 && $advisors->every(fn ($member): bool => filled($member->full_name) && filled($member->school_name) && filled($member->nip)))],
        ];

        foreach ($registration->competition->requirements as $requirement) {
            if (! $requirement->is_required || $requirement->type !== RequirementType::Document || $requirement->group_key !== null) {
                continue;
            }
            if ($requirement->applies_to === RequirementScope::Registration) {
                $items[] = ['label' => $requirement->name, 'complete' => $this->hasCleanDocument($registration, $requirement->id, null)];

                continue;
            }
            $roles = match ($requirement->applies_to) {
                RequirementScope::Advisor => [MemberRole::Advisor],
                RequirementScope::Substitute => [MemberRole::Substitute],
                default => [MemberRole::Leader, MemberRole::Member],
            };
            foreach ($registration->members->filter(fn ($member): bool => in_array($member->member_role, $roles, true)) as $member) {
                $items[] = ['label' => $requirement->name.' · '.$member->full_name,
                    'complete' => $this->hasCleanDocument($registration, $requirement->id, $member->id)];
            }
        }

        return $items;
    }

    private function hasCleanDocument(Registration $registration, int $requirementId, ?int $memberId): bool
    {
        return $registration->documents->contains(fn ($document): bool => $document->competition_requirement_id === $requirementId
            && $document->registration_member_id === $memberId
            && $document->upload_status === 'uploaded' && $document->security_status === 'clean');
    }
}
