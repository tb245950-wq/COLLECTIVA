<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\URL;
use Inertia\Inertia;
use PragmaRX\Google2FA\Google2FA;

uses(RefreshDatabase::class);

function inertiaHeaders(): array
{
    return [
        'X-Inertia' => 'true',
        'X-Requested-With' => 'XMLHttpRequest',
        'X-Inertia-Version' => Inertia::getVersion(),
        'Accept' => 'text/html, application/xhtml+xml',
    ];
}

it('returns a full-page Inertia location after participant login', function (): void {
    $participant = User::factory()->create();

    $this->withHeaders(inertiaHeaders())->post(route('login.store'), [
        'email' => $participant->email,
        'password' => 'password',
    ])->assertStatus(409)->assertHeader('X-Inertia-Location', '/participant-v2');

    $this->assertAuthenticatedAs($participant);
});

it('returns a full-page Inertia location after admin two-factor completion', function (): void {
    $secret = 'JBSWY3DPEHPK3PXP';
    $admin = User::factory()->admin()->withTwoFactor()->create(['two_factor_secret' => encrypt($secret)]);

    $this->withHeaders(inertiaHeaders())->post(route('login.store'), [
        'email' => $admin->email,
        'password' => 'password',
    ])->assertRedirect(route('two-factor.login'));

    $this->withHeaders(inertiaHeaders())->post(route('two-factor.login.store'), [
        'code' => app(Google2FA::class)->getCurrentOtp($secret),
    ])->assertStatus(409)->assertHeader('X-Inertia-Location', '/admin-v2');

    $this->assertAuthenticatedAs($admin);
});

it('keeps normal browser authentication on standard redirects', function (): void {
    $participant = User::factory()->create();

    $response = $this->post(route('login.store'), [
        'email' => $participant->email,
        'password' => 'password',
    ])->assertRedirect('/participant-v2');

    expect($response->headers->has('X-Inertia-Location'))->toBeFalse();
});

it('keeps a safe intended Filament URL and rejects cross-panel or external intent', function (): void {
    $participant = User::factory()->create();
    $credentials = ['email' => $participant->email, 'password' => 'password'];

    $this->withSession(['url.intended' => '/participant-v2/choose-competition?competition=7'])
        ->withHeaders(inertiaHeaders())->post(route('login.store'), $credentials)
        ->assertStatus(409)
        ->assertHeader('X-Inertia-Location', '/participant-v2/choose-competition?competition=7');

    auth()->logout();
    $this->withSession(['url.intended' => '/admin-v2'])
        ->withHeaders(inertiaHeaders())->post(route('login.store'), $credentials)
        ->assertStatus(409)->assertHeader('X-Inertia-Location', '/participant-v2');

    auth()->logout();
    $this->withSession(['url.intended' => 'https://attacker.example.invalid/admin-v2'])
        ->withHeaders(inertiaHeaders())->post(route('login.store'), $credentials)
        ->assertStatus(409)->assertHeader('X-Inertia-Location', '/participant-v2');
});

it('keeps production legacy destinations as ordinary Inertia page redirects', function (): void {
    config(['app.env' => 'production']);
    $participant = User::factory()->create();

    $response = $this->withHeaders(inertiaHeaders())->post(route('login.store'), [
        'email' => $participant->email,
        'password' => 'password',
    ])->assertRedirect('/dashboard');

    expect($response->headers->has('X-Inertia-Location'))->toBeFalse();
});

it('returns a full-page location for an authenticated Inertia guest-page request', function (): void {
    $admin = User::factory()->admin()->withTwoFactor()->create();

    $this->actingAs($admin)->get(route('home'))->assertOk();
    $this->actingAs($admin)->withHeaders(inertiaHeaders())->get(route('login'))
        ->assertStatus(409)->assertHeader('X-Inertia-Location', '/admin-v2');
});

it('returns a full-page location after Inertia account registration', function (): void {
    $this->withHeaders(inertiaHeaders())->post(route('register.store'), [
        'name' => 'Synthetic Participant',
        'email' => 'synthetic-nav@example.invalid',
        'password' => 'password',
        'password_confirmation' => 'password',
        'privacy_consent' => '1',
        'terms_consent' => '1',
        'privacy_version' => 'synthetic-test-v1',
        'privacy_hash' => hash_file('sha256', base_path('tests/Fixtures/synthetic-privacy-policy.txt')),
        'terms_version' => 'synthetic-terms-v1',
        'terms_hash' => hash_file('sha256', base_path('tests/Fixtures/synthetic-terms.txt')),
    ])->assertStatus(409)->assertHeader('X-Inertia-Location', '/participant-v2');

    $this->assertAuthenticated();
});

it('returns a full-page location after Inertia legal acceptance', function (): void {
    config(['collectiva.registration_launch.reacceptance_enforced' => true]);
    $participant = User::factory()->create();

    $this->actingAs($participant)->withHeaders(inertiaHeaders())->post(route('legal.acceptance.store'), [
        'privacy_acknowledged' => '1',
        'privacy_version' => 'synthetic-test-v1',
        'privacy_hash' => hash_file('sha256', base_path('tests/Fixtures/synthetic-privacy-policy.txt')),
        'terms_accepted' => '1',
        'terms_version' => 'synthetic-terms-v1',
        'terms_hash' => hash_file('sha256', base_path('tests/Fixtures/synthetic-terms.txt')),
    ])->assertStatus(409)->assertHeader('X-Inertia-Location', '/participant-v2');
});

it('returns a full-page location after Inertia email verification', function (): void {
    $participant = User::factory()->unverified()->create();
    $url = URL::temporarySignedRoute('verification.verify', now()->addHour(), [
        'id' => $participant->id,
        'hash' => sha1($participant->email),
    ]);

    $this->actingAs($participant)->get(route('verification.notice'))->assertOk();
    $this->actingAs($participant)->withHeaders(inertiaHeaders())->get($url)
        ->assertStatus(409)->assertHeader('X-Inertia-Location', '/participant-v2?verified=1');
});

it('keeps logout directed to the Inertia homepage and invalidates the session', function (): void {
    $participant = User::factory()->create();

    $response = $this->actingAs($participant)->withHeaders(inertiaHeaders())->post(route('logout'))
        ->assertRedirect(route('home'));

    expect($response->headers->has('X-Inertia-Location'))->toBeFalse();
    $this->assertGuest();
});
