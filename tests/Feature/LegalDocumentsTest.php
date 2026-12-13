<?php

use App\Models\ParticipantConsent;
use App\Models\TermsAcceptance;
use App\Models\User;
use App\Support\LegalDocument;
use App\Support\RegistrationLaunchGate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

it('publishes the complete supplied draft documents without declaring approval', function (): void {
    config([
        'collectiva.registration_launch.privacy_policy_approved' => false,
        'collectiva.registration_launch.terms_approved' => false,
    ]);

    $this->get('/privacy-policy')->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('public/Privacy')
        ->where('document.approved', false)
        ->where('document.version', '1.0')
        ->where('document.effectiveDate', 'Setelah disahkan oleh penyelenggara')
        ->has('document.sections', 19)
        ->where('document.sections.18.title', 'Hubungi Kami')
        ->where('document.sha256', hash_file('sha256', resource_path('legal/privacy-policy-v1.0.md'))));

    $this->get('/terms-of-service')->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('public/Terms')
        ->where('document.approved', false)
        ->where('document.version', '1.0')
        ->has('document.sections', 29)
        ->where('document.sections.28.title', 'Penutup')
        ->where('document.sha256', hash_file('sha256', resource_path('legal/terms-of-service-v1.0.md'))));
});

it('strips raw HTML and unsafe links from approved markdown', function (): void {
    $document = app(LegalDocument::class)->present(
        'privacy',
        "# Uji\n\n### 1. Keamanan\n\n<script>alert('x')</script> [tautan](javascript:alert(1))",
        '2.0',
        '2027-01-01',
        true,
    );

    expect($document['approved'])->toBeTrue()
        ->and($document['sections'][0]['html'])->not->toContain('<script', 'href="javascript:');
});

it('refuses altered private text when version 1.0 is claimed', function (): void {
    config([
        'collectiva.registration_launch.privacy_policy_version' => '1.0',
        'collectiva.registration_launch.privacy_policy_approved' => true,
    ]);

    expect(app(RegistrationLaunchGate::class)->policyText())->toBeNull()
        ->and(app(RegistrationLaunchGate::class)->accountCreationAllowed())->toBeFalse();
});

it('preserves historical acceptance without accepting a new version automatically', function (): void {
    $user = User::factory()->create();
    ParticipantConsent::create(['user_id' => $user->id, 'privacy_policy_version' => 'historical-v0', 'accepted_at' => now()]);
    TermsAcceptance::create(['user_id' => $user->id, 'terms_version' => 'historical-v0', 'accepted_at' => now()]);

    $this->actingAs($user)->get('/privacy-policy')->assertOk();
    $this->get('/terms-of-service')->assertOk();

    $this->assertDatabaseCount('participant_consents', 1);
    $this->assertDatabaseCount('terms_acceptances', 1);
    $this->assertDatabaseHas('participant_consents', ['user_id' => $user->id, 'privacy_policy_version' => 'historical-v0', 'content_sha256' => null]);
    $this->assertDatabaseHas('terms_acceptances', ['user_id' => $user->id, 'terms_version' => 'historical-v0', 'content_sha256' => null]);
});
