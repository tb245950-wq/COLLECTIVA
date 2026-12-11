<?php

namespace Tests\Feature\Auth;

use App\Models\Event;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class RoleAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login_for_both_dashboards(): void
    {
        $this->get(route('dashboard'))->assertRedirect(route('login'));
        $this->get(route('admin.dashboard'))->assertRedirect(route('login'));
    }

    public function test_verified_participant_can_open_only_participant_dashboard(): void
    {
        $participant = User::factory()->create();

        $this->actingAs($participant)->get(route('dashboard'))->assertOk();
        $this->actingAs($participant)->get(route('admin.dashboard'))->assertForbidden();
    }

    public function test_unverified_participant_is_redirected_to_verification(): void
    {
        $participant = User::factory()->unverified()->create();

        $this->actingAs($participant)
            ->get(route('dashboard'))
            ->assertRedirect(route('verification.notice'));
    }

    public function test_admin_cannot_access_participant_dashboard(): void
    {
        $admin = User::factory()->admin()->withTwoFactor()->create();

        $this->actingAs($admin)->get(route('dashboard'))->assertForbidden();
    }

    public function test_unverified_admin_must_verify_before_admin_access(): void
    {
        $admin = User::factory()->admin()->unverified()->withTwoFactor()->create();

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertRedirect(route('verification.notice'));
    }

    public function test_admin_without_confirmed_two_factor_is_redirected_to_security_setup(): void
    {
        $admin = User::factory()->admin()->create([
            'two_factor_secret' => encrypt('secret'),
            'two_factor_confirmed_at' => null,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertRedirect(route('security.edit'));
    }

    public function test_confirmed_admin_can_access_admin_but_not_participant_dashboard(): void
    {
        $admin = User::factory()->admin()->withTwoFactor()->create();

        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk();
        $this->actingAs($admin)->get(route('dashboard'))->assertForbidden();
    }

    public function test_admin_can_open_security_setup_without_confirmed_two_factor(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->get(route('security.edit'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('isAdministrator', true)
                ->where('twoFactorMandatory', true)
                ->where('twoFactorEnabled', false)
                ->missing('auth.user.two_factor_secret')
                ->missing('auth.user.two_factor_recovery_codes'),
            );
    }

    public function test_admin_cannot_disable_two_factor_authentication(): void
    {
        $admin = User::factory()->admin()->withTwoFactor()->create();

        $this->actingAs($admin)
            ->withSession(['auth.password_confirmed_at' => time()])
            ->delete(route('two-factor.disable'))
            ->assertForbidden();
    }

    public function test_participant_cannot_view_another_users_registration(): void
    {
        $owner = User::factory()->create();
        $otherParticipant = User::factory()->create();
        $registration = Registration::factory()->create(['user_id' => $owner->id]);

        $this->assertTrue(Gate::forUser($owner)->allows('view', $registration));
        $this->assertFalse(Gate::forUser($otherParticipant)->allows('view', $registration));
        $this->assertFalse(Gate::forUser($owner)->allows('approve', $registration));
        $this->assertTrue(Gate::forUser($owner)->allows('update', $registration));
        $this->assertFalse(Gate::forUser($otherParticipant)->allows('update', $registration));
    }

    public function test_administrator_cannot_use_management_policies_without_confirmed_two_factor(): void
    {
        $admin = User::factory()->admin()->create();

        $this->assertFalse(Gate::forUser($admin)->allows('create', Event::class));
    }

    public function test_confirmed_admin_can_use_management_policies(): void
    {
        $admin = User::factory()->admin()->withTwoFactor()->create();

        $this->assertTrue(Gate::forUser($admin)->allows('create', Event::class));
        $this->assertTrue(Gate::forUser($admin)->allows('approve', Registration::factory()->create()));
    }

    public function test_shared_auth_props_are_minimal_and_role_is_explicit(): void
    {
        $participant = User::factory()->create();

        $this->actingAs($participant)
            ->get(route('dashboard'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('auth.user.id', $participant->id)
                ->where('auth.user.role', 'participant')
                ->has('auth.user.email_verified_at')
                ->missing('auth.user.password')
                ->missing('auth.user.remember_token')
                ->missing('auth.user.two_factor_secret')
                ->missing('auth.user.two_factor_recovery_codes'),
            );
    }

    public function test_authenticated_user_is_redirected_to_own_role_destination_from_login_page(): void
    {
        $admin = User::factory()->admin()->withTwoFactor()->create();

        $this->actingAs($admin)->get(route('login'))->assertRedirect(route('admin.dashboard'));
    }

    public function test_login_ignores_external_intended_redirects(): void
    {
        $participant = User::factory()->create();

        $this->withSession(['url.intended' => 'https://evil.example/phishing'])
            ->post(route('login.store'), ['email' => $participant->email, 'password' => 'password'])
            ->assertRedirect(route('dashboard', absolute: false));
    }

    public function test_login_ignores_admin_intended_destination_for_participants(): void
    {
        $participant = User::factory()->create();

        $this->withSession(['url.intended' => route('admin.dashboard', absolute: false)])
            ->post(route('login.store'), ['email' => $participant->email, 'password' => 'password'])
            ->assertRedirect(route('dashboard', absolute: false));
    }

    public function test_login_honors_an_authorized_intended_destination(): void
    {
        $participant = User::factory()->create();

        $this->withSession(['url.intended' => route('profile.edit', absolute: false)])
            ->post(route('login.store'), ['email' => $participant->email, 'password' => 'password'])
            ->assertRedirect(route('profile.edit', absolute: false));
    }
}
