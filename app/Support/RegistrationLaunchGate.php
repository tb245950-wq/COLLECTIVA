<?php

namespace App\Support;

use Laravel\Fortify\Features;

class RegistrationLaunchGate
{
    public function accountCreationAllowed(): bool
    {
        $policy = config('collectiva.registration_launch');

        if (app(LocalSyntheticRegistration::class)->enabled()) {
            return Features::enabled(Features::registration())
                && $this->policyText() !== null
                && $this->termsText() !== null
                && trim($this->policyVersion()) !== ''
                && trim($this->termsVersion()) !== '';
        }

        return Features::enabled(Features::registration())
            && $this->policyText() !== null
            && $this->termsText() !== null
            && ($policy['privacy_policy_approved'] ?? false) === true
            && ($policy['terms_approved'] ?? false) === true
            && ($policy['participant_consent_approved'] ?? false) === true
            && ($policy['guardian_consent_procedure_approved'] ?? false) === true
            && ($policy['retention_policy_approved'] ?? false) === true
            && is_string($policy['privacy_policy_version'] ?? null)
            && trim($policy['privacy_policy_version']) !== ''
            && is_string($policy['terms_version'] ?? null)
            && trim($policy['terms_version']) !== '';
    }

    public function policyVersion(): string
    {
        return (string) config('collectiva.registration_launch.privacy_policy_version');
    }

    public function termsVersion(): string
    {
        return (string) config('collectiva.registration_launch.terms_version');
    }

    public function policyText(): ?string
    {
        return $this->verifiedText(config('collectiva.registration_launch.privacy_policy_file'), config('collectiva.registration_launch.privacy_policy_sha256'));
    }

    public function termsText(): ?string
    {
        return $this->verifiedText(config('collectiva.registration_launch.terms_file'), config('collectiva.registration_launch.terms_sha256'));
    }

    private function verifiedText(mixed $path, mixed $expected): ?string
    {
        if (! is_string($path) || ! str_starts_with($path, '/') || is_link($path)
            || ! is_file($path) || ! is_string($expected) || ! preg_match('/^[a-f0-9]{64}$/', $expected)
            || ! hash_equals($expected, (string) hash_file('sha256', $path))) {
            return null;
        }

        return file_get_contents($path) ?: null;
    }
}
