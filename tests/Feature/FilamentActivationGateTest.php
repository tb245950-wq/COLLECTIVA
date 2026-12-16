<?php

use App\Filament\Admin\Resources\CompetitionResource\Pages\ViewCompetition;
use App\Filament\Admin\Resources\EventResource\Pages\ViewEvent;
use App\Models\AdminAudit;
use App\Models\Competition;
use App\Models\Event;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

it('keeps registration closed when Filament activation encounters an unapproved legal gate', function (): void {
    config(['collectiva.registration_launch.privacy_policy_approved' => false]);
    $admin = User::factory()->admin()->withTwoFactor()->create(['email_verified_at' => now()]);
    $competition = Competition::factory()->create(['registration_enabled' => false]);

    Filament::setCurrentPanel(Filament::getPanel('admin'));
    Livewire::actingAs($admin)
        ->test(ViewCompetition::class, ['record' => $competition->id])
        ->callAction('activateRegistration');

    expect($competition->fresh()->registration_enabled)->toBeFalse();
    expect(AdminAudit::query()->where('action', 'competition.registration_activated')->exists())->toBeFalse();
});

it('does not record event privacy readiness from Filament when institutional legal gates are missing', function (): void {
    config(['collectiva.registration_launch.guardian_consent_procedure_approved' => false]);
    $admin = User::factory()->admin()->withTwoFactor()->create(['email_verified_at' => now()]);
    $event = Event::factory()->published()->create(['year' => 2027, 'registration_privacy_approved' => false]);

    Filament::setCurrentPanel(Filament::getPanel('admin'));
    Livewire::actingAs($admin)
        ->test(ViewEvent::class, ['record' => $event->id])
        ->callAction('approveRegistrationPrivacy');

    expect($event->fresh()->registration_privacy_approved)->toBeFalse();
    expect(AdminAudit::query()->where('action', 'event.registration_privacy_approved')->exists())->toBeFalse();
});
