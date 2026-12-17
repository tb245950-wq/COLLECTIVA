<?php

use App\Actions\Registrations\ManageRegistrationMember;
use App\Enums\CompetitionStatus;
use App\Enums\RegistrationStatus;
use App\Enums\RegistrationType;
use App\Filament\Participant\Resources\RegistrationResource\Pages\ViewRegistration;
use App\Filament\Participant\Resources\RegistrationResource\RelationManagers\MembersRelationManager;
use App\Models\Competition;
use App\Models\Event;
use App\Models\Registration;
use App\Models\RegistrationMember;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

it('manages team members through Filament using the shared registration action', function (): void {
    $event = Event::factory()->published()->create(['year' => 2026, 'registration_privacy_approved' => true]);
    $competition = Competition::factory()->create([
        'event_id' => $event->id,
        'status' => CompetitionStatus::Published,
        'registration_type' => RegistrationType::Team,
        'team_size_configured' => true,
        'minimum_members_configured' => true,
        'minimum_members' => 3,
        'maximum_members' => 5,
        'maximum_members_includes_leader' => true,
        'registration_fee_idr' => 0,
        'quota_policy' => 'unlimited',
        'quota' => null,
        'eligibility_configured' => true,
        'eligible_school_levels' => ['sma'],
        'duplicate_registration_policy' => 'one_per_account_per_competition',
        'registration_requirements_confirmed' => true,
        'registration_enabled' => true,
        'registration_opens_at' => now()->subHour(),
        'registration_closes_at' => now()->addDay(),
    ]);
    $participant = User::factory()->create(['email_verified_at' => now()]);
    $registration = Registration::factory()->create(['competition_id' => $competition->id, 'user_id' => $participant->id]);
    RegistrationMember::factory()->leader()->create(['registration_id' => $registration->id]);

    Filament::setCurrentPanel(Filament::getPanel('participant'));
    $component = Livewire::actingAs($participant)
        ->test(MembersRelationManager::class, ['ownerRecord' => $registration, 'pageClass' => ViewRegistration::class])
        ->callTableAction('addMember', data: [
            'memberRole' => 'member',
            'fullName' => 'Anggota Baru',
            'nisn' => '1234567890',
            'schoolName' => 'SMA Contoh',
            'schoolLevel' => 'sma',
        ])
        ->assertHasNoTableActionErrors();

    $member = $registration->members()->where('full_name', 'Anggota Baru')->firstOrFail();
    $component->callTableAction('editMember', $member, ['fullName' => 'Anggota Diperbarui', 'nisn' => '1234567890', 'schoolName' => 'SMA Contoh', 'schoolLevel' => 'sma'])
        ->assertHasNoTableActionErrors();
    expect($member->fresh()->full_name)->toBe('Anggota Diperbarui');

    $component->callTableAction('deleteMember', $member);
    expect($registration->members()->whereKey($member->id)->exists())->toBeFalse();
});

it('keeps member changes closed after submission and denies another participant', function (): void {
    $owner = User::factory()->create(['email_verified_at' => now()]);
    $other = User::factory()->create(['email_verified_at' => now()]);
    $registration = Registration::factory()->create(['user_id' => $owner->id, 'status' => RegistrationStatus::Submitted, 'submitted_at' => now()]);
    $member = RegistrationMember::factory()->create(['registration_id' => $registration->id]);

    Filament::setCurrentPanel(Filament::getPanel('participant'));
    Livewire::actingAs($owner)
        ->test(MembersRelationManager::class, ['ownerRecord' => $registration, 'pageClass' => ViewRegistration::class])
        ->assertTableActionHidden('addMember')
        ->assertTableActionHidden('editMember', $member);

    expect(fn () => app(ManageRegistrationMember::class)->delete($owner, $registration, $member))
        ->toThrow(AuthorizationException::class);
    expect(fn () => app(ManageRegistrationMember::class)->delete($other, $registration, $member))
        ->toThrow(AuthorizationException::class);
    expect($member->fresh())->not->toBeNull();
});
