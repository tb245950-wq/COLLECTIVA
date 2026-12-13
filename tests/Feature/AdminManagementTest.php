<?php

namespace Tests\Feature;

use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use App\Models\AdminAudit;
use App\Models\Competition;
use App\Models\CompetitionRequirement;
use App\Models\Event;
use App\Models\Registration;
use App\Models\RegistrationDocument;
use App\Models\User;
use App\Notifications\RegistrationStatusChangedNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AdminManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_routes_require_role_and_confirmed_two_factor(): void
    {
        $participant = User::factory()->create(['email_verified_at' => now()]);
        $unconfirmedAdmin = User::factory()->admin()->create(['email_verified_at' => now()]);
        $confirmedAdmin = User::factory()->admin()->withTwoFactor()->create(['email_verified_at' => now()]);

        $this->get(route('admin.dashboard'))->assertRedirect(route('login'));
        $this->actingAs($participant)->get(route('admin.events.index'))->assertForbidden();
        $this->actingAs($unconfirmedAdmin)->get(route('admin.events.index'))->assertRedirect(route('security.edit'));
        $this->actingAs($confirmedAdmin)->get(route('admin.events.index'))->assertOk();
    }

    public function test_admin_dashboard_metrics_are_scoped_to_selected_event(): void
    {
        $admin = User::factory()->admin()->withTwoFactor()->create(['email_verified_at' => now()]);
        $first = Event::factory()->create(['year' => 2026]);
        $second = Event::factory()->create(['year' => 2027]);
        $firstCompetition = Competition::factory()->create(['event_id' => $first->id]);
        $secondCompetition = Competition::factory()->create(['event_id' => $second->id]);
        Registration::factory()->create(['competition_id' => $firstCompetition->id, 'status' => RegistrationStatus::Submitted, 'submitted_at' => now()]);
        Registration::factory()->create(['competition_id' => $secondCompetition->id, 'status' => RegistrationStatus::Approved, 'submitted_at' => now(), 'reviewed_at' => now(), 'reviewed_by' => $admin->id]);

        $this->actingAs($admin)->get(route('admin.dashboard', ['event' => $first->id]))->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('admin/Dashboard')->where('selectedEventId', $first->id)->where('summary.submitted', 1)->where('summary.approved', 0));
    }

    public function test_event_creation_is_audited_and_starts_as_draft(): void
    {
        $admin = User::factory()->admin()->withTwoFactor()->create(['email_verified_at' => now()]);
        $this->actingAs($admin)->post(route('admin.events.store'), [
            'name' => 'PLAI COLLECTIVA 2028', 'year' => 2028, 'organizer' => 'Politeknik Artificial Intelligence Budi Mulia Dua',
        ])->assertRedirect(route('admin.events.index'));

        $event = Event::query()->where('year', 2028)->firstOrFail();
        $this->assertSame(EventStatus::Draft, $event->status);
        $this->assertDatabaseHas('admin_audits', ['action' => 'event.created', 'subject_type' => Event::class, 'subject_id' => $event->id, 'user_id' => $admin->id]);
    }

    public function test_admin_review_is_blocked_until_quota_status_rules_are_confirmed(): void
    {
        $admin = User::factory()->admin()->withTwoFactor()->create(['email_verified_at' => now()]);
        $registration = Registration::factory()->create(['status' => RegistrationStatus::Submitted, 'submitted_at' => now()]);

        $this->actingAs($admin)->post(route('admin.registrations.revision', $registration), ['instructions' => 'Mohon lengkapi keterangan sekolah peserta.'])
            ->assertSessionHasErrors('registration');

        $this->assertSame(RegistrationStatus::Submitted, $registration->fresh()->status);
        $this->assertDatabaseMissing('admin_audits', ['action' => 'registration.revision_requested', 'subject_id' => $registration->id]);
    }

    public function test_admin_can_approve_submitted_registration_when_capacity_is_explicitly_unlimited(): void
    {
        Notification::fake();
        Storage::fake('participant-private');
        $admin = User::factory()->admin()->withTwoFactor()->create(['email_verified_at' => now()]);
        $competition = Competition::factory()->create(['quota_policy' => 'unlimited', 'quota' => null]);
        $registration = Registration::factory()->create([
            'competition_id' => $competition->id,
            'status' => RegistrationStatus::Submitted,
            'submitted_at' => now(),
        ]);
        RegistrationDocument::factory()->create(['registration_id' => $registration->id, 'competition_id' => $competition->id, 'file_path' => 'registrations/'.$registration->id.'/checked.pdf']);
        Storage::disk('participant-private')->put('registrations/'.$registration->id.'/checked.pdf', "%PDF-1.7\nSynthetic scanner-cleared test file\n%%EOF");

        $this->actingAs($admin)
            ->post(route('admin.registrations.approve', $registration))
            ->assertRedirect();

        $this->assertDatabaseHas('registrations', [
            'id' => $registration->id,
            'status' => 'approved',
            'reviewed_by' => $admin->id,
        ]);
        $this->assertDatabaseHas('registration_status_histories', [
            'registration_id' => $registration->id,
            'from_status' => 'submitted',
            'to_status' => 'approved',
            'actor_user_id' => $admin->id,
        ]);
        $this->assertDatabaseHas('admin_audits', [
            'action' => 'registration.approved',
            'subject_id' => $registration->id,
            'user_id' => $admin->id,
        ]);
        Notification::assertSentTo($registration->user, RegistrationStatusChangedNotification::class);
    }

    public function test_2027_school_delegation_requires_manual_document_acceptance_before_approval(): void
    {
        Notification::fake();
        Storage::fake('participant-private');
        $admin = User::factory()->admin()->withTwoFactor()->create(['email_verified_at' => now()]);
        $event = Event::factory()->create(['year' => 2027]);
        $competition = Competition::factory()->create(['event_id' => $event->id, 'quota_policy' => 'unlimited', 'quota' => null]);
        $requirement = CompetitionRequirement::factory()->create([
            'competition_id' => $competition->id,
            'name' => 'Surat Delegasi Sekolah',
            'type' => 'document',
            'applies_to' => 'registration',
            'is_required' => true,
            'allowed_mime_types' => ['application/pdf'],
            'maximum_file_size_kb' => 10240,
        ]);
        $registration = Registration::factory()->create([
            'competition_id' => $competition->id,
            'status' => RegistrationStatus::Submitted,
            'submitted_at' => now(),
        ]);
        $letter = RegistrationDocument::factory()->create([
            'registration_id' => $registration->id,
            'competition_id' => $competition->id,
            'competition_requirement_id' => $requirement->id,
            'file_path' => 'registrations/'.$registration->id.'/delegation.pdf',
        ]);
        Storage::disk('participant-private')->put($letter->file_path, "%PDF-1.7\nSynthetic delegation test file\n%%EOF");

        $this->actingAs($admin)->post(route('admin.registrations.approve', $registration))
            ->assertSessionHasErrors('registration');
        $this->assertSame(RegistrationStatus::Submitted, $registration->fresh()->status);

        $this->patch(route('admin.registrations.documents.review', [$registration, $letter]), ['status' => 'accepted'])
            ->assertRedirect();
        $this->post(route('admin.registrations.approve', $registration))->assertRedirect();
        $this->assertSame(RegistrationStatus::Approved, $registration->fresh()->status);
        $this->assertDatabaseHas('admin_audits', ['action' => 'registration.document_review_accepted', 'subject_id' => $letter->id]);
    }

    public function test_admin_registration_list_serializes_only_fields_needed_for_the_queue(): void
    {
        $admin = User::factory()->admin()->withTwoFactor()->create(['email_verified_at' => now()]);
        Registration::factory()->create([
            'status' => RegistrationStatus::Submitted,
            'submitted_at' => now(),
            'contact_email' => 'private-participant@example.test',
            'contact_phone' => '+620000000000',
            'review_notes' => 'Internal review content',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.registrations.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('admin/registrations/Index')
                ->has('registrations.data.0.registration_code')
                ->missing('registrations.data.0.contact_email')
                ->missing('registrations.data.0.contact_phone')
                ->missing('registrations.data.0.review_notes')
                ->missing('registrations.data.0.user_id'),
            );
    }

    public function test_admin_cannot_review_non_pending_registration_twice(): void
    {
        $admin = User::factory()->admin()->withTwoFactor()->create(['email_verified_at' => now()]);
        $registration = Registration::factory()->create(['status' => RegistrationStatus::Approved, 'submitted_at' => now(), 'reviewed_at' => now(), 'reviewed_by' => $admin->id]);
        $this->actingAs($admin)->post(route('admin.registrations.approve', $registration))->assertSessionHasErrors('registration');
        $this->assertSame(0, AdminAudit::query()->where('subject_id', $registration->id)->count());
    }
}
