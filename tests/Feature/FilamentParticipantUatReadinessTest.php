<?php

use App\Enums\CompetitionStatus;
use App\Filament\Participant\Pages\ChooseCompetition;
use App\Filament\Participant\Resources\RegistrationResource;
use App\Filament\Participant\Widgets\RegistrationNextStep;
use App\Models\Competition;
use App\Models\Event;
use App\Models\Registration;
use App\Models\User;
use App\Services\RegistrationAvailability;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

it('shows competition cards without exposing availability diagnostics to participants', function (): void {
    $participant = User::factory()->create(['email_verified_at' => now()]);
    $event = Event::factory()->published()->create(['name' => 'PLAI COLLECTIVA 2027', 'year' => 2027]);
    Competition::factory()->create([
        'event_id' => $event->id,
        'name' => 'PLAI FLAGHUNT',
        'slug' => 'plai-flaghunt',
        'status' => CompetitionStatus::Published,
        'short_description' => 'Tantangan keamanan siber.',
        'minimum_members' => 3,
        'maximum_members' => 3,
        'registration_fee_idr' => 0,
    ]);

    $this->actingAs($participant)->get('/participant-v2/choose-competition')
        ->assertOk()
        ->assertSee('PLAI FLAGHUNT')
        ->assertSee('Tantangan keamanan siber.')
        ->assertSee('3 peserta')
        ->assertSee('Gratis')
        ->assertSee('Pendaftaran belum tersedia untuk kompetisi ini')
        ->assertDontSee('Kebijakan privasi, persetujuan peserta/wali, atau retensi data belum disahkan.')
        ->assertDontSee('Mulai Pendaftaran')
        ->assertDontSee('peserta@if')
        ->assertDontSee('cadangan@endif');
});

it('renders approved roster sizes and starts a registration when availability permits', function (): void {
    $participant = User::factory()->create(['email_verified_at' => now()]);
    $event = Event::factory()->published()->create(['name' => 'PLAI COLLECTIVA 2027', 'year' => 2027]);
    $rosters = [
        ['PLAI FLAGHUNT', 'plai-flaghunt', 2, 3, null, '2–3 peserta'],
        ['PLAITHON', 'plaithon', 2, 5, null, '2–5 peserta'],
        ['PLAI CLASH', 'plai-clash', 5, 5, 1, '5 pemain inti + 1 cadangan opsional'],
        ['PLAI SONIC', 'plai-sonic', 3, 8, null, '3–8 peserta'],
    ];
    foreach ($rosters as [$name, $slug, $minimum, $maximum, $substitutes]) {
        Competition::factory()->create([
            'event_id' => $event->id,
            'name' => $name,
            'slug' => $slug,
            'status' => CompetitionStatus::Published,
            'minimum_members' => $minimum,
            'maximum_members' => $maximum,
            'substitute_limit' => $substitutes,
            'substitutes_required' => $substitutes ? false : null,
        ]);
    }

    $this->mock(RegistrationAvailability::class)
        ->shouldReceive('forCompetition')
        ->andReturn(['available' => true, 'status' => 'Pendaftaran dibuka', 'reason' => null]);

    $response = $this->actingAs($participant)->get('/participant-v2/choose-competition')->assertOk();
    foreach ($rosters as [$name, $slug, $minimum, $maximum, $substitutes, $label]) {
        $response->assertSee($label);
    }
    $response->assertSee('Mulai Pendaftaran')
        ->assertDontSee('peserta@if')
        ->assertDontSee('cadangan@endif');

    Filament::setCurrentPanel(Filament::getPanel('participant'));
    $competition = Competition::query()->where('slug', 'plai-flaghunt')->firstOrFail();
    $page = Livewire::actingAs($participant)->test(ChooseCompetition::class)
        ->set('schoolConsentConfirmed', true)
        ->call('startRegistration', $competition->id)
        ->assertHasNoErrors();
    $registration = Registration::query()->where('user_id', $participant->id)->where('competition_id', $competition->id)->firstOrFail();
    $page->assertRedirect(RegistrationResource::getUrl('edit', ['record' => $registration]));
});

it('uses the participant dashboard title and an edition name only once', function (): void {
    $participant = User::factory()->create(['email_verified_at' => now()]);
    Event::factory()->published()->create(['name' => 'PLAI COLLECTIVA 2027', 'year' => 2027]);

    $this->actingAs($participant)->get('/participant-v2')
        ->assertOk()
        ->assertSee('Dashboard Peserta');

    Filament::setCurrentPanel(Filament::getPanel('participant'));
    Livewire::actingAs($participant)->test(RegistrationNextStep::class)
        ->assertSee('PLAI COLLECTIVA 2027')
        ->assertDontSee('PLAI COLLECTIVA 2027 2027');
});
