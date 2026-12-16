<?php

use App\Models\OauthIdentity;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialiteUser;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    config(['services.google' => [
        'client_id' => 'synthetic-id',
        'client_secret' => 'synthetic-secret',
        'redirect' => route('oauth.callback', ['provider' => 'google']),
    ]]);
});

function oauthSession(string $provider, string $intent = 'register'): array
{
    return [
        'oauth_intent' => $intent,
        'oauth_provider' => $provider,
        'oauth_user_id' => null,
        'oauth_consent_version' => 'synthetic-test-v1',
        'oauth_consent_hash' => hash_file('sha256', base_path('tests/Fixtures/synthetic-privacy-policy.txt')),
        'oauth_terms_version' => 'synthetic-terms-v1',
        'oauth_terms_hash' => hash_file('sha256', base_path('tests/Fixtures/synthetic-terms.txt')),
    ];
}

function oauthConsentFields(): array
{
    return [
        'privacy_consent' => '1',
        'terms_consent' => '1',
        'privacy_version' => 'synthetic-test-v1',
        'privacy_hash' => hash_file('sha256', base_path('tests/Fixtures/synthetic-privacy-policy.txt')),
        'terms_version' => 'synthetic-terms-v1',
        'terms_hash' => hash_file('sha256', base_path('tests/Fixtures/synthetic-terms.txt')),
    ];
}

it('creates only a participant and consent from a verified Google account', function (): void {
    Socialite::fake('google', SocialiteUser::fake([
        'id' => 'google-123', 'email' => 'google@example.invalid', 'email_verified' => true,
    ]));

    $this->withSession(oauthSession('google'))
        ->get(route('oauth.callback', ['provider' => 'google']))
        ->assertRedirect(route('filament.participant.pages.participant-dashboard', absolute: false));

    $this->assertAuthenticated();
    $this->assertDatabaseHas('users', ['email' => 'google@example.invalid', 'role' => 'participant']);
    $this->assertDatabaseHas('users', ['email' => 'google@example.invalid', 'school_prerequisite_confirmed_at' => null, 'school_prerequisite_sop_sha256' => null]);
    $this->assertDatabaseHas('oauth_identities', ['provider' => 'google', 'provider_user_id' => 'google-123']);
    $this->assertDatabaseHas('participant_consents', ['privacy_policy_version' => 'synthetic-test-v1', 'content_sha256' => hash_file('sha256', base_path('tests/Fixtures/synthetic-privacy-policy.txt'))]);
    $this->assertDatabaseHas('terms_acceptances', ['terms_version' => 'synthetic-terms-v1', 'content_sha256' => hash_file('sha256', base_path('tests/Fixtures/synthetic-terms.txt'))]);
});

it('starts Google sign-up with the same two legal consents as email registration', function (): void {
    $this->post(route('oauth.register', ['provider' => 'google']), oauthConsentFields())
        ->assertRedirect();
    $this->assertDatabaseCount('users', 0);
});

it('disables GitHub initiation and callback', function (): void {
    $this->get('/auth/github/redirect')->assertNotFound();
    $this->get('/auth/github/callback')->assertNotFound();
    $this->post('/auth/github/register')->assertNotFound();
});

it('shows review drafts publicly while keeping account creation closed without approval', function (): void {
    config(['collectiva.registration_launch.terms_approved' => false]);
    $this->get('/privacy-policy')->assertOk();
    $this->get('/terms-of-service')->assertOk();
    $this->get('/register')->assertNotFound();
});

it('requires the current terms acceptance at OAuth registration and callback', function (): void {
    $this->post(route('oauth.register', ['provider' => 'google']), ['privacy_consent' => '1'])
        ->assertSessionHasErrors('terms_consent');
    Socialite::fake('google', SocialiteUser::fake([
        'id' => 'wrong-terms', 'email' => 'wrong-terms@example.invalid', 'email_verified' => true,
    ]));
    $this->withSession([...oauthSession('google'), 'oauth_terms_version' => 'old-version'])
        ->get(route('oauth.callback', ['provider' => 'google']))->assertSessionHasErrors('oauth');
    $this->assertDatabaseCount('users', 0);
});

it('rejects missing and unverified provider email', function (): void {
    Socialite::fake('google', SocialiteUser::fake(['id' => 'google-unverified', 'email_verified' => false]));
    $this->withSession(oauthSession('google'))->get(route('oauth.callback', ['provider' => 'google']))->assertSessionHasErrors('oauth');
    $this->assertDatabaseCount('users', 0);

    Socialite::fake('google', SocialiteUser::fake(['id' => 'google-missing', 'email' => null]));
    $this->withSession(oauthSession('google'))->get(route('oauth.callback', ['provider' => 'google']))->assertSessionHasErrors('oauth');
    $this->assertDatabaseCount('users', 0);
});

it('does not link a provider identity to an existing matching email', function (): void {
    User::factory()->create(['email' => 'existing@example.invalid']);
    Socialite::fake('google', SocialiteUser::fake(['id' => 'new-google-id', 'email' => 'existing@example.invalid', 'email_verified' => true]));
    $this->withSession(oauthSession('google'))->get(route('oauth.callback', ['provider' => 'google']))->assertSessionHasErrors('oauth');
    $this->assertDatabaseCount('oauth_identities', 0);
});

it('permits explicit linking only for the signed-in verified participant', function (): void {
    $user = User::factory()->create();
    Socialite::fake('google', SocialiteUser::fake(['id' => 'linked-id', 'email' => 'other@example.invalid', 'email_verified' => true]));
    $this->actingAs($user)->withSession([
        ...oauthSession('google', 'link'), 'oauth_user_id' => $user->id,
    ])->get(route('oauth.callback', ['provider' => 'google']))->assertRedirect(route('filament.participant.pages.account-settings'));
    $this->assertDatabaseHas('oauth_identities', ['user_id' => $user->id, 'provider_user_id' => 'linked-id']);
});

it('requires a verified participant and password confirmation to begin linking', function (): void {
    $this->get(route('oauth.link', ['provider' => 'google']))->assertRedirect(route('login'));
    $admin = User::factory()->admin()->create();
    $this->actingAs($admin)->get(route('oauth.link', ['provider' => 'google']))->assertForbidden();
    $this->actingAs(User::factory()->create())->get(route('oauth.link', ['provider' => 'google']))
        ->assertRedirect(route('password.confirm'));
});

it('denies new OAuth accounts when registration or policy approval is disabled', function (): void {
    config(['collectiva.registration_launch.privacy_policy_approved' => false]);
    Socialite::fake('google', SocialiteUser::fake(['id' => 'blocked-id', 'email_verified' => true]));
    $this->withSession(oauthSession('google'))->get(route('oauth.callback', ['provider' => 'google']))->assertSessionHasErrors('oauth');
    $this->assertDatabaseCount('users', 0);
});

it('rejects a mismatched state before calling the real Google provider', function (): void {
    $this->withSession([...oauthSession('google', 'login'), 'state' => 'expected-state'])
        ->get(route('oauth.callback', ['provider' => 'google', 'state' => 'wrong-state', 'code' => 'synthetic']))
        ->assertSessionHasErrors('oauth');
});

it('logs in an already linked participant while registration is disabled', function (): void {
    $user = User::factory()->create();
    OauthIdentity::create(['user_id' => $user->id, 'provider' => 'google', 'provider_user_id' => 'existing-id']);
    config(['collectiva.registration_launch.privacy_policy_approved' => false]);
    Socialite::fake('google', SocialiteUser::fake(['id' => 'existing-id', 'email_verified' => true]));
    $this->withSession(oauthSession('google', 'login'))->get(route('oauth.callback', ['provider' => 'google']))
        ->assertRedirect(route('filament.participant.pages.participant-dashboard', absolute: false));
    $this->assertAuthenticatedAs($user);
});

it('requires explicit consent before starting OAuth account creation', function (): void {
    $this->post(route('oauth.register', ['provider' => 'google']), [])
        ->assertSessionHasErrors('privacy_consent');
    $response = $this->post(route('oauth.register', ['provider' => 'google']), oauthConsentFields());
    $response->assertRedirect();
    expect(session('oauth_intent'))->toBe('register');
    expect(session('oauth_consent_version'))->toBe('synthetic-test-v1');
    expect(session('oauth_consent_hash'))->toBe(oauthConsentFields()['privacy_hash']);
    expect(session('oauth_terms_version'))->toBe('synthetic-terms-v1');
    expect(session('oauth_terms_hash'))->toBe(oauthConsentFields()['terms_hash']);
});

it('rejects stale legal text at OAuth initiation and callback', function (): void {
    $fields = oauthConsentFields();
    $fields['privacy_hash'] = str_repeat('0', 64);
    $this->post(route('oauth.register', ['provider' => 'google']), $fields)
        ->assertSessionHasErrors('privacy_hash');

    Socialite::fake('google', SocialiteUser::fake([
        'id' => 'stale-legal', 'email' => 'stale-legal@example.invalid', 'email_verified' => true,
    ]));
    $this->withSession([...oauthSession('google'), 'oauth_terms_hash' => str_repeat('0', 64)])
        ->get(route('oauth.callback', ['provider' => 'google']))->assertSessionHasErrors('oauth');
    $this->assertDatabaseCount('users', 0);
});

it('keeps account creation closed when organizer policy approval is absent', function (): void {
    config(['collectiva.registration_launch.privacy_policy_approved' => false]);
    $this->get('/register')->assertNotFound();
    $this->post('/register', ['privacy_consent' => '1'])->assertNotFound();
    $this->post(route('oauth.register', ['provider' => 'google']), ['privacy_consent' => '1', 'terms_consent' => '1'])->assertNotFound();
});

it('rate limits OAuth initiation and account registration', function (): void {
    Socialite::fake('google', SocialiteUser::fake());
    for ($attempt = 0; $attempt < 10; $attempt++) {
        $this->get(route('oauth.redirect', ['provider' => 'google']))->assertRedirect();
    }
    $this->get(route('oauth.redirect', ['provider' => 'google']))->assertTooManyRequests();

    for ($attempt = 0; $attempt < 5; $attempt++) {
        $this->post('/register', [])->assertSessionHasErrors();
    }
    $this->post('/register', [])->assertTooManyRequests()->assertHeader('Retry-After');
});
