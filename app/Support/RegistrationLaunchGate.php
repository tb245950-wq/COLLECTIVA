<?php

namespace App\Support;

use Laravel\Fortify\Features;

class RegistrationLaunchGate
{
    public function accountCreationAllowed(): bool
    {
        $policy = config('collectiva.registration_launch');

        return Features::enabled(Features::registration())
            && $this->policyText() !== null
            && ($policy['privacy_policy_approved'] ?? false) === true
            && ($policy['participant_consent_approved'] ?? false) === true
            && ($policy['guardian_consent_procedure_approved'] ?? false) === true
            && is_string($policy['privacy_policy_version'] ?? null)
            && trim($policy['privacy_policy_version']) !== ''
            && filter_var($policy['retention_days'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) !== false;
    }

    public function policyVersion(): string
    {
        return (string) config('collectiva.registration_launch.privacy_policy_version');
    }

    public function policyText(): ?string
    {
        $path = config('collectiva.registration_launch.privacy_policy_file');
        $expected = config('collectiva.registration_launch.privacy_policy_sha256');
        if (! is_string($path) || ! str_starts_with($path, '/') || is_link($path)
            || ! is_file($path) || ! is_string($expected) || ! preg_match('/^[a-f0-9]{64}$/', $expected)
            || ! hash_equals($expected, (string) hash_file('sha256', $path))) {
            return null;
        }

        return file_get_contents($path) ?: null;
    }
}
