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
            && $this->productionMailReady()
            && $this->policyText() !== null
            && $this->termsText() !== null
            && ($policy['privacy_policy_approved'] ?? false) === true
            && ($policy['terms_approved'] ?? false) === true
            && ($policy['participant_consent_approved'] ?? false) === true
            && ($policy['guardian_consent_procedure_approved'] ?? false) === true
            && $this->approvedChildConsentSopPresent()
            && ($policy['retention_policy_approved'] ?? false) === true
            && filled($policy['privacy_policy_effective_date'] ?? null)
            && filled($policy['terms_effective_date'] ?? null)
            && is_string($policy['privacy_policy_version'] ?? null)
            && trim($policy['privacy_policy_version']) !== ''
            && is_string($policy['terms_version'] ?? null)
            && trim($policy['terms_version']) !== '';
    }

    public function policyVersion(): string
    {
        return (string) config('collectiva.registration_launch.privacy_policy_version');
    }

    public function approvedChildConsentSopPresent(): bool
    {
        $expected = config('collectiva.registration_launch.child_consent_sop_sha256');
        $path = base_path('SOP-PERSETUJUAN-DATA-ANAK-DAN-PENGUNDURAN-DIRI.md');
        $actual = is_file($path) ? hash_file('sha256', $path) : false;

        return is_string($expected) && preg_match('/^[a-f0-9]{64}$/', $expected) === 1
            && is_string($actual) && hash_equals($expected, $actual);
    }

    public function termsVersion(): string
    {
        return (string) config('collectiva.registration_launch.terms_version');
    }

    public function policyText(): ?string
    {
        $text = $this->verifiedText(config('collectiva.registration_launch.privacy_policy_file'), config('collectiva.registration_launch.privacy_policy_sha256'));

        return $this->matchesAuthoritativeDraft($text, $this->policyVersion(), 'privacy-policy-v1.0.md');
    }

    public function termsText(): ?string
    {
        $text = $this->verifiedText(config('collectiva.registration_launch.terms_file'), config('collectiva.registration_launch.terms_sha256'));

        return $this->matchesAuthoritativeDraft($text, $this->termsVersion(), 'terms-of-service-v1.0.md');
    }

    public function policyHash(): ?string
    {
        $text = $this->policyText();

        return $text === null ? null : hash('sha256', $text);
    }

    public function termsHash(): ?string
    {
        $text = $this->termsText();

        return $text === null ? null : hash('sha256', $text);
    }

    private function productionMailReady(): bool
    {
        if (! app()->environment('production')) {
            return true;
        }

        $smtp = config('mail.mailers.smtp');

        return config('mail.default') === 'smtp'
            && is_array($smtp)
            && ($smtp['scheme'] ?? null) === 'smtp'
            && ($smtp['host'] ?? null) === 'smtp.gmail.com'
            && (int) ($smtp['port'] ?? 0) === 587
            && ($smtp['require_tls'] ?? false) === true
            && ($smtp['verify_peer'] ?? false) === true
            && blank($smtp['url'] ?? null)
            && filled($smtp['username'] ?? null)
            && filled($smtp['password'] ?? null)
            && filled(config('mail.from.address'));
    }

    private function verifiedText(mixed $path, mixed $expected): ?string
    {
        if (! is_string($path) || ! str_starts_with($path, '/') || is_link($path)
            || ! is_file($path) || ! is_string($expected) || ! preg_match('/^[a-f0-9]{64}$/', $expected)) {
            return null;
        }

        $text = file_get_contents($path);

        return is_string($text) && $text !== '' && hash_equals($expected, hash('sha256', $text)) ? $text : null;
    }

    private function matchesAuthoritativeDraft(?string $text, string $version, string $file): ?string
    {
        if ($text === null) {
            return null;
        }

        $draftHash = hash_file('sha256', resource_path('legal/'.$file));
        if ($version === '1.0' && ($draftHash === false || ! hash_equals($draftHash, hash('sha256', $text)))) {
            return null;
        }

        return $text;
    }
}
