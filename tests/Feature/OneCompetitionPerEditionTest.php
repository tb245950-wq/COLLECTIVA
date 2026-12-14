<?php

use App\Actions\Registrations\StartRegistration;
use App\Models\Competition;
use App\Models\Event;
use App\Models\User;
use App\Services\RegistrationAvailability;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;

uses(RefreshDatabase::class);

it('allows one registration per edition and keeps the same draft accessible', function (): void {
    $availability = Mockery::mock(RegistrationAvailability::class);
    $availability->shouldReceive('forCompetition')->andReturn([
        'available' => true,
        'status' => 'Pendaftaran dibuka',
        'reason' => null,
    ]);
    $start = new StartRegistration($availability);
    $user = User::factory()->create();
    $event = Event::factory()->create();
    $firstCompetition = Competition::factory()->create([
        'event_id' => $event->id,
        'duplicate_registration_policy' => 'multiple_per_account_per_competition',
    ]);
    $secondCompetition = Competition::factory()->create([
        'event_id' => $event->id,
        'duplicate_registration_policy' => 'multiple_per_account_per_competition',
    ]);

    $registration = $start->handle($user, $firstCompetition);
    expect($start->handle($user, $firstCompetition)->id)->toBe($registration->id);

    expect(fn () => $start->handle($user, $secondCompetition))
        ->toThrow(ValidationException::class);

    $nextEdition = Event::factory()->create();
    $nextCompetition = Competition::factory()->create(['event_id' => $nextEdition->id]);
    expect($start->handle($user, $nextCompetition)->id)->not->toBe($registration->id);
});
