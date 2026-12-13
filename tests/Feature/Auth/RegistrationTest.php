<?php

namespace Tests\Feature\Auth;

use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Laravel\Fortify\Features;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->skipUnlessFortifyHas(Features::registration());
    }

    public function test_registration_screen_can_be_rendered()
    {
        $response = $this->get(route('register'));

        $response->assertOk();
    }

    public function test_new_users_can_register()
    {
        Notification::fake();

        $response = $this->post(route('register.store'), [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            'privacy_consent' => '1',
            'terms_consent' => '1',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('dashboard', absolute: false));
        $this->assertDatabaseHas('users', ['email' => 'test@example.com', 'role' => 'participant', 'email_verified_at' => null]);
        $this->assertDatabaseHas('participant_consents', ['user_id' => auth()->id(), 'privacy_policy_version' => 'synthetic-test-v1', 'content_sha256' => hash_file('sha256', base_path('tests/Fixtures/synthetic-privacy-policy.txt'))]);
        $this->assertDatabaseHas('terms_acceptances', ['user_id' => auth()->id(), 'terms_version' => 'synthetic-terms-v1', 'content_sha256' => hash_file('sha256', base_path('tests/Fixtures/synthetic-terms.txt'))]);
        Notification::assertSentTo(auth()->user(), VerifyEmail::class);
    }

    public function test_registration_normalizes_email_before_validating_and_saving(): void
    {
        $this->post(route('register.store'), [
            'name' => 'Participant Test',
            'email' => ' PARTICIPANT@EXAMPLE.COM ',
            'password' => 'password',
            'password_confirmation' => 'password',
            'privacy_consent' => '1',
            'terms_consent' => '1',
        ])->assertRedirect(route('dashboard', absolute: false));

        $this->assertDatabaseHas('users', ['email' => 'participant@example.com', 'role' => 'participant']);
    }

    public function test_registration_without_privacy_consent_is_rejected(): void
    {
        $this->post(route('register.store'), [
            'name' => 'Consent Missing',
            'email' => 'consent-missing@example.invalid',
            'password' => 'password',
            'password_confirmation' => 'password',
        ])->assertSessionHasErrors('privacy_consent');

        $this->assertDatabaseMissing('users', ['email' => 'consent-missing@example.invalid']);
    }

    public function test_registration_validates_malformed_name_instead_of_throwing(): void
    {
        $this->from(route('register'))
            ->post(route('register.store'), [
                'name' => ['invalid'],
                'email' => 'participant@example.com',
                'password' => 'password',
                'password_confirmation' => 'password',
            ])
            ->assertRedirect(route('register'))
            ->assertSessionHasErrors('name');
    }

    public function test_public_registration_cannot_assign_an_admin_role(): void
    {
        $response = $this->post(route('register.store'), [
            'name' => 'Participant Test',
            'email' => 'participant-role@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            'role' => 'admin',
            'privacy_consent' => '1',
            'terms_consent' => '1',
        ]);

        $response->assertRedirect(route('dashboard', absolute: false));
        $this->assertDatabaseHas('users', [
            'email' => 'participant-role@example.com',
            'role' => 'participant',
        ]);
    }
}
