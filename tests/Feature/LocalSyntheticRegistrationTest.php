<?php

use App\Support\LocalSyntheticRegistration;
use App\Support\RegistrationLaunchGate;

it('keeps synthetic registration closed on the isolated test database even when requested', function (): void {
    config([
        'collectiva.local_synthetic_registration' => true,
        'collectiva.registration_launch.privacy_policy_approved' => false,
        'collectiva.registration_launch.terms_approved' => false,
    ]);
    app()->detectEnvironment(fn (): string => 'local');

    $this->get('http://127.0.0.1/')->assertOk();

    expect(app(LocalSyntheticRegistration::class)->enabled())->toBeFalse()
        ->and(app(RegistrationLaunchGate::class)->accountCreationAllowed())->toBeFalse();
});
