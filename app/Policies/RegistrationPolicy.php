<?php

namespace App\Policies;

use App\Enums\RegistrationStatus;
use App\Enums\RegistrationType;
use App\Enums\UserRole;
use App\Models\Registration;
use App\Models\User;

class RegistrationPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole(UserRole::Participant) || $user->canAccessAdministration();
    }

    public function view(User $user, Registration $registration): bool
    {
        return $user->canAccessAdministration()
            || ($user->hasRole(UserRole::Participant) && $registration->user_id === $user->id);
    }

    public function create(User $user): bool
    {
        return $user->hasRole(UserRole::Participant);
    }

    public function update(User $user, Registration $registration): bool
    {
        return $user->hasRole(UserRole::Participant)
            && $registration->user_id === $user->id
            && in_array($registration->status, [RegistrationStatus::Draft, RegistrationStatus::RevisionRequired], true);
    }

    public function submit(User $user, Registration $registration): bool
    {
        return $this->update($user, $registration);
    }

    public function createMember(User $user, Registration $registration): bool
    {
        return $this->update($user, $registration)
            && $registration->competition?->registration_type === RegistrationType::Team;
    }

    public function approve(User $user, Registration $registration): bool
    {
        return $user->canAccessAdministration();
    }

    public function reject(User $user, Registration $registration): bool
    {
        return $user->canAccessAdministration();
    }
}
