<?php

namespace App\Support;

use App\Models\ParticipantConsent;
use App\Models\TermsAcceptance;
use App\Models\User;

class ApplicableLegalDocuments
{
    /** @return array{privacy: array{version: string, hash: string}|null, terms: array{version: string, hash: string}|null} */
    public function current(): array
    {
        $gate = app(RegistrationLaunchGate::class);

        return [
            'privacy' => $this->document('privacy', $gate),
            'terms' => $this->document('terms', $gate),
        ];
    }

    /** @return array{privacy: bool, terms: bool} */
    public function missing(User $user): array
    {
        $documents = $this->current();

        return [
            'privacy' => $documents['privacy'] !== null && ! ParticipantConsent::query()
                ->where('user_id', $user->id)
                ->where('privacy_policy_version', $documents['privacy']['version'])
                ->where('content_sha256', $documents['privacy']['hash'])
                ->exists(),
            'terms' => $documents['terms'] !== null && ! TermsAcceptance::query()
                ->where('user_id', $user->id)
                ->where('terms_version', $documents['terms']['version'])
                ->where('content_sha256', $documents['terms']['hash'])
                ->exists(),
        ];
    }

    /** @return array{version: string, hash: string}|null */
    private function document(string $type, RegistrationLaunchGate $gate): ?array
    {
        $settings = config('collectiva.registration_launch');
        $prefix = $type === 'privacy' ? 'privacy_policy' : 'terms';
        if (($settings[$prefix.'_approved'] ?? false) !== true
            && ! app(LocalSyntheticRegistration::class)->enabled()) {
            return null;
        }

        $version = $type === 'privacy' ? $gate->policyVersion() : $gate->termsVersion();
        $hash = $type === 'privacy' ? $gate->policyHash() : $gate->termsHash();
        abort_unless(trim($version) !== '' && filled($settings[$prefix.'_effective_date'] ?? null) && $hash !== null, 503);

        return ['version' => $version, 'hash' => $hash];
    }
}
