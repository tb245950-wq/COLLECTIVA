<?php

namespace App\Actions;

use App\Actions\Registrations\VerifySchoolConsent;
use App\Enums\DocumentReviewStatus;
use App\Enums\MemberRole;
use App\Enums\RegistrationStatus;
use App\Enums\RequirementScope;
use App\Models\AdminAudit;
use App\Models\Competition;
use App\Models\Registration;
use App\Models\RegistrationDocument;
use App\Models\RegistrationStatusHistory;
use App\Models\User;
use App\Notifications\RegistrationStatusChangedNotification;
use App\Services\Documents\PrivateDocumentStorage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class ReviewRegistration
{
    public function __construct(private PrivateDocumentStorage $privateStorage, private VerifySchoolConsent $schoolConsent) {}

    public function execute(User $actor, Registration $registration, RegistrationStatus $status, ?string $note = null): void
    {
        abort_unless(in_array($status, [RegistrationStatus::Approved, RegistrationStatus::Rejected, RegistrationStatus::RevisionRequired], true), 422);
        Gate::forUser($actor)->authorize($status === RegistrationStatus::Approved ? 'approve' : 'reject', $registration);

        if ($status !== RegistrationStatus::Approved) {
            Validator::make(['note' => $note], ['note' => ['required', 'string', 'min:10', 'max:3000']])->validate();
        }

        DB::transaction(function () use ($actor, $registration, $status, $note): void {
            $competition = Competition::query()->with('event')->lockForUpdate()->findOrFail($registration->competition_id);
            $locked = Registration::query()->lockForUpdate()->findOrFail($registration->id);
            if ($locked->status !== RegistrationStatus::Submitted) {
                throw ValidationException::withMessages(['registration' => 'Pendaftaran ini sudah ditinjau atau tidak berada dalam antrean verifikasi.']);
            }
            if ($competition->quota_policy !== 'unlimited' || $competition->quota !== null) {
                throw ValidationException::withMessages(['registration' => 'Tinjauan memerlukan kebijakan kapasitas tidak terbatas yang telah disetujui.']);
            }
            if ($status === RegistrationStatus::Approved) {
                if ($competition->event?->year === 2027 && ! $this->schoolConsent->isCurrentVerified($locked)) {
                    throw ValidationException::withMessages(['registration' => 'Verifikasi persetujuan melalui sekolah belum lengkap atau perlu diperbarui.']);
                }
                $documents = $locked->documents()->get(['id', 'disk', 'file_path', 'upload_status', 'security_status']);
                $privateDisk = $this->privateStorage->disk();
                if ($documents->isEmpty() || $documents->contains(fn (RegistrationDocument $document): bool => $document->disk !== $this->privateStorage->name() || $document->upload_status !== 'uploaded' || $document->security_status !== 'clean' || ! $privateDisk->exists($document->file_path))) {
                    throw ValidationException::withMessages(['registration' => 'Persetujuan ditahan sampai dokumen yang dikirim memiliki status pemeriksaan keamanan aman.']);
                }
                if ($competition->event?->year === 2027) {
                    $delegation = $competition->requirements()->where('name', 'Surat Delegasi Sekolah')->first();
                    $letter = $delegation === null ? null : $locked->documents()
                        ->where('competition_requirement_id', $delegation->id)
                        ->whereNull('registration_member_id')
                        ->first();
                    if ($letter?->review_status !== DocumentReviewStatus::Accepted->value) {
                        throw ValidationException::withMessages(['registration' => 'Surat Delegasi Sekolah harus diverifikasi dan diterima panitia sebelum pendaftaran disetujui.']);
                    }
                    if ($competition->event->slug === 'plai-collectiva-2027') {
                        $scopes = ['Pas Foto Peserta' => RequirementScope::Participant, 'Kartu Pelajar Peserta' => RequirementScope::Participant];
                        if ($competition->slug === 'plai-clash') {
                            $scopes['Pas Foto Cadangan'] = RequirementScope::Substitute;
                            $scopes['Kartu Pelajar Cadangan'] = RequirementScope::Substitute;
                        }
                        $requirements = $competition->requirements()->whereIn('name', array_keys($scopes))->get();
                        if ($requirements->count() !== count($scopes)
                            || $requirements->contains(fn ($requirement): bool => ! $requirement->is_required || $requirement->applies_to !== $scopes[$requirement->name])) {
                            throw ValidationException::withMessages(['registration' => 'Persyaratan identitas per peserta belum lengkap.']);
                        }
                        $memberDocuments = $locked->documents()->whereIn('competition_requirement_id', $requirements->pluck('id'))->get();
                        foreach ($requirements as $requirement) {
                            $roles = $scopes[$requirement->name] === RequirementScope::Substitute
                                ? [MemberRole::Substitute] : [MemberRole::Leader, MemberRole::Member];
                            foreach ($locked->members()->whereIn('member_role', array_map(fn (MemberRole $role): string => $role->value, $roles))->get() as $member) {
                                if (! $memberDocuments->contains(fn (RegistrationDocument $document): bool => $document->competition_requirement_id === $requirement->id
                                    && $document->registration_member_id === $member->id
                                    && $document->upload_status === 'uploaded' && $document->security_status === 'clean'
                                    && $document->review_status === DocumentReviewStatus::Accepted->value)) {
                                    throw ValidationException::withMessages(['registration' => 'Pas foto dan kartu pelajar setiap peserta wajib ditinjau dan diterima sebelum pendaftaran disetujui.']);
                                }
                            }
                        }
                    }
                }
            }
            if ($status === RegistrationStatus::RevisionRequired && ($competition->revision_deadline_at === null || $competition->revision_deadline_at->lessThanOrEqualTo(now()))) {
                throw ValidationException::withMessages(['registration' => 'Batas waktu revisi belum dikonfirmasi atau telah lewat.']);
            }

            RegistrationStatusHistory::query()->create([
                'registration_id' => $locked->id,
                'from_status' => $locked->status->value,
                'to_status' => $status->value,
                'actor_user_id' => $actor->id,
                'participant_visible_note' => $status === RegistrationStatus::RevisionRequired ? $note : null,
            ]);
            $locked->forceFill([
                'status' => $status,
                'reviewed_by' => $actor->id,
                'reviewed_at' => now(),
                'review_notes' => $status === RegistrationStatus::Approved ? null : $note,
            ])->save();
            AdminAudit::create([
                'user_id' => $actor->id,
                'action' => 'registration.'.match ($status) {
                    RegistrationStatus::Approved => 'approved',
                    RegistrationStatus::RevisionRequired => 'revision_requested',
                    RegistrationStatus::Rejected => 'rejected',
                },
                'subject_type' => Registration::class,
                'subject_id' => $locked->id,
            ]);
            DB::afterCommit(function () use ($locked, $status): void {
                try {
                    $locked->user->notify(new RegistrationStatusChangedNotification($locked->id, $status));
                } catch (\Throwable) {
                    Log::warning('Registration status notification could not be queued.');
                }
            });
        }, attempts: 3);
    }
}
