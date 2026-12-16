<?php

use App\Enums\CompetitionStatus;
use App\Enums\RegistrationType;
use App\Enums\RequirementScope;
use App\Enums\RequirementType;
use App\Models\Competition;
use App\Models\CompetitionRequirement;
use App\Models\Event;
use App\Models\User;
use App\Services\Documents\DocumentScanner;
use App\Services\RegistrationAvailability;
use App\Support\ApplicableLegalDocuments;
use App\Support\LocalSyntheticRegistration;
use App\Support\RegistrationLaunchGate;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('never enables synthetic registration in production even with an opt in', function (): void {
    app()->detectEnvironment(fn (): string => 'production');
    config(['collectiva.local_synthetic_registration' => true]);

    expect(app(LocalSyntheticRegistration::class)->enabled())->toBeFalse();
});

it('requires acceptance of verified synthetic legal fixtures without institutional approval flags', function (): void {
    $privacy = tempnam(sys_get_temp_dir(), 'collectiva-uat-privacy-');
    $terms = tempnam(sys_get_temp_dir(), 'collectiva-uat-terms-');
    expect($privacy)->toBeString()->and($terms)->toBeString();

    try {
        file_put_contents($privacy, 'Synthetic privacy fixture');
        file_put_contents($terms, 'Synthetic terms fixture');
        config([
            'collectiva.registration_launch.privacy_policy_approved' => false,
            'collectiva.registration_launch.terms_approved' => false,
            'collectiva.registration_launch.privacy_policy_version' => 'uat-fixture',
            'collectiva.registration_launch.terms_version' => 'uat-fixture',
            'collectiva.registration_launch.privacy_policy_effective_date' => now()->toDateString(),
            'collectiva.registration_launch.terms_effective_date' => now()->toDateString(),
            'collectiva.registration_launch.privacy_policy_file' => $privacy,
            'collectiva.registration_launch.terms_file' => $terms,
            'collectiva.registration_launch.privacy_policy_sha256' => hash_file('sha256', $privacy),
            'collectiva.registration_launch.terms_sha256' => hash_file('sha256', $terms),
        ]);
        $synthetic = Mockery::mock(LocalSyntheticRegistration::class);
        $synthetic->shouldReceive('enabled')->andReturn(true);
        app()->instance(LocalSyntheticRegistration::class, $synthetic);
        $participant = User::factory()->create();

        expect(app(ApplicableLegalDocuments::class)->missing($participant))
            ->toBe(['privacy' => true, 'terms' => true]);
    } finally {
        unlink($privacy);
        unlink($terms);
    }
});

it('keeps the 2027 delegation PDF and live scanner mandatory in synthetic mode', function (): void {
    $event = Event::factory()->published()->create(['year' => 2027, 'registration_privacy_approved' => false]);
    $competition = Competition::factory()->create([
        'event_id' => $event->id,
        'status' => CompetitionStatus::Published,
        'registration_type' => RegistrationType::Team,
        'minimum_members' => 3,
        'maximum_members' => 3,
        'team_size_configured' => true,
        'minimum_members_configured' => true,
        'maximum_members_includes_leader' => true,
        'quota_policy' => 'unlimited',
        'quota' => null,
        'eligibility_configured' => true,
        'eligible_school_levels' => ['sma'],
        'duplicate_registration_policy' => 'one_per_account_per_competition',
        'registration_requirements_confirmed' => false,
        'registration_enabled' => false,
        'registration_opens_at' => now()->subDay(),
        'registration_closes_at' => now()->addDay(),
    ]);
    $gate = Mockery::mock(RegistrationLaunchGate::class);
    $gate->shouldReceive('accountCreationAllowed')->andReturn(true);
    $synthetic = Mockery::mock(LocalSyntheticRegistration::class);
    $synthetic->shouldReceive('enabled')->andReturn(true);
    $scanner = Mockery::mock(DocumentScanner::class);
    $scanner->shouldReceive('isAvailable')->andReturn(true, false);
    $availability = new RegistrationAvailability($scanner, $gate, $synthetic);

    expect($availability->forCompetition($competition)['available'])->toBeFalse();

    CompetitionRequirement::query()->create([
        'competition_id' => $competition->id,
        'name' => 'Surat Delegasi Sekolah',
        'type' => RequirementType::Document,
        'applies_to' => RequirementScope::Registration,
        'is_required' => true,
        'allowed_mime_types' => ['application/pdf'],
        'maximum_file_size_kb' => 20480,
    ]);

    expect($availability->forCompetition($competition)['available'])->toBeTrue()
        ->and($availability->forCompetition($competition)['available'])->toBeFalse();
});
