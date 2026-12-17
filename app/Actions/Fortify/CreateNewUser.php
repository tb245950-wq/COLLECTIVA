<?php

namespace App\Actions\Fortify;

use App\Concerns\PasswordValidationRules;
use App\Concerns\ProfileValidationRules;
use App\Enums\UserRole;
use App\Models\ParticipantConsent;
use App\Models\TermsAcceptance;
use App\Models\User;
use App\Support\RegistrationLaunchGate;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Laravel\Fortify\Contracts\CreatesNewUsers;

class CreateNewUser implements CreatesNewUsers
{
    use PasswordValidationRules, ProfileValidationRules;

    /**
     * Validate and create a newly registered user.
     *
     * @param  array<string, mixed>  $input
     */
    public function create(array $input): User
    {
        $launchGate = app(RegistrationLaunchGate::class);
        abort_unless($launchGate->accountCreationAllowed(), 404);
        if (isset($input['name']) && is_string($input['name'])) {
            $input['name'] = trim($input['name']);
        }

        if (isset($input['email']) && is_string($input['email'])) {
            $input['email'] = Str::lower(trim($input['email']));
        }

        $policyHash = $launchGate->policyHash();
        $termsHash = $launchGate->termsHash();
        abort_unless($policyHash !== null && $termsHash !== null, 404);

        Validator::make($input, [
            ...$this->profileRules(),
            'password' => $this->passwordRules(),
            'privacy_consent' => ['accepted'],
            'terms_consent' => ['accepted'],
            'privacy_version' => ['required', Rule::in([$launchGate->policyVersion()])],
            'privacy_hash' => ['required', Rule::in([$policyHash])],
            'terms_version' => ['required', Rule::in([$launchGate->termsVersion()])],
            'terms_hash' => ['required', Rule::in([$termsHash])],
        ])->validate();

        return DB::transaction(function () use ($input, $launchGate, $policyHash, $termsHash): User {
            $user = User::create([
                'name' => $input['name'],
                'email' => $input['email'],
                'password' => $input['password'],
            ]);
            $user->role = UserRole::Participant;
            $user->save();
            ParticipantConsent::create([
                'user_id' => $user->id,
                'privacy_policy_version' => $launchGate->policyVersion(),
                'content_sha256' => $policyHash,
                'accepted_at' => now(),
            ]);
            TermsAcceptance::create([
                'user_id' => $user->id,
                'terms_version' => $launchGate->termsVersion(),
                'content_sha256' => $termsHash,
                'accepted_at' => now(),
            ]);

            return $user;
        });
    }
}
