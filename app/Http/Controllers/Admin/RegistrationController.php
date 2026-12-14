<?php

namespace App\Http\Controllers\Admin;

use App\Enums\DocumentReviewStatus;
use App\Enums\MemberRole;
use App\Enums\RegistrationStatus;
use App\Enums\RequirementScope;
use App\Enums\RequirementType;
use App\Http\Controllers\Controller;
use App\Models\AdminAudit;
use App\Models\Competition;
use App\Models\CompetitionRequirement;
use App\Models\Event;
use App\Models\Registration;
use App\Models\RegistrationDocument;
use App\Models\RegistrationMember;
use App\Models\RegistrationStatusHistory;
use App\Notifications\RegistrationStatusChangedNotification;
use App\Services\Documents\PrivateDocumentStorage;
use App\Services\RegistrationAvailability;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

class RegistrationController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'event' => ['nullable', 'integer', 'exists:events,id'], 'competition' => ['nullable', 'integer', 'exists:competitions,id'],
            'status' => ['nullable', 'string', 'in:draft,submitted,revision_required,approved,rejected,withdrawn'], 'q' => ['nullable', 'string', 'max:100'],
        ]);
        $query = Registration::query()->with(['competition:id,event_id,name', 'competition.event:id,name,year', 'members:id,registration_id,full_name,school_name,member_role'])
            ->when($filters['event'] ?? null, fn ($q, $id) => $q->whereHas('competition', fn ($c) => $c->where('event_id', $id)))
            ->when($filters['competition'] ?? null, fn ($q, $id) => $q->where('competition_id', $id))
            ->when($filters['status'] ?? null, fn ($q, $status) => $q->where('status', $status))
            ->when($filters['q'] ?? null, function ($q, $term): void {
                $q->where(function ($nested) use ($term): void {
                    $nested->where('registration_code', 'ilike', '%'.$term.'%')->orWhere('team_name', 'ilike', '%'.$term.'%')
                        ->orWhereHas('members', fn ($members) => $members->where('full_name', 'ilike', '%'.$term.'%')->orWhere('school_name', 'ilike', '%'.$term.'%'));
                });
            });

        return Inertia::render('admin/registrations/Index', [
            'registrations' => $query->orderByRaw("CASE WHEN status = 'submitted' THEN 0 ELSE 1 END")
                ->orderBy('submitted_at')
                ->paginate(20)
                ->withQueryString()
                ->through(fn (Registration $registration): array => [
                    'id' => $registration->id,
                    'registration_code' => $registration->registration_code,
                    'status' => $registration->status->value,
                    'submitted_at' => $registration->submitted_at?->toISOString(),
                    'team_name' => $registration->team_name,
                    'competition' => [
                        'id' => $registration->competition->id,
                        'name' => $registration->competition->name,
                        'event' => [
                            'name' => $registration->competition->event->name,
                            'year' => $registration->competition->event->year,
                        ],
                    ],
                    'members' => $registration->members
                        ->take(1)
                        ->map(fn ($member): array => [
                            'full_name' => $member->full_name,
                            'school_name' => $member->school_name,
                        ])
                        ->values(),
                ]),
            'events' => Event::query()->orderByDesc('year')->get(['id', 'name', 'year']),
            'competitions' => Competition::query()->orderBy('name')->get(['id', 'event_id', 'name']),
            'filters' => $filters,
        ]);
    }

    public function show(Registration $registration, RegistrationAvailability $availability): Response
    {
        $this->authorize('view', $registration);
        $registration->load(['competition.event', 'competition.requirements', 'members', 'documents.requirement', 'documents.member']);
        $readiness = $availability->forCompetition($registration->competition);

        return Inertia::render('admin/registrations/Show', [
            'registration' => [
                'id' => $registration->id, 'code' => $registration->registration_code, 'status' => $registration->status->value,
                'teamName' => $registration->team_name, 'contactEmail' => $registration->contact_email, 'contactPhone' => $registration->contact_phone,
                'submittedAt' => $registration->submitted_at?->toISOString(), 'reviewedAt' => $registration->reviewed_at?->toISOString(),
                'reviewNotes' => $registration->review_notes, 'event' => ['name' => $registration->competition->event->name, 'year' => $registration->competition->event->year],
                'competition' => ['id' => $registration->competition->id, 'name' => $registration->competition->name],
                'revisionDeadlineAt' => $registration->competition->revision_deadline_at?->format(DATE_ATOM),
                'members' => $registration->members->map(fn ($member) => [
                    'id' => $member->id, 'name' => $member->full_name, 'school' => $member->school_name,
                    'level' => $member->school_level?->value, 'role' => $member->member_role->value,
                    'gameId' => $member->game_id, 'zoneId' => $member->game_server_id,
                    'possibleDuplicate' => filled($member->nisn) && in_array($member->member_role->value, ['leader', 'member', 'substitute'], true) && RegistrationMember::query()
                        ->where('id', '!=', $member->id)
                        ->where('nisn', $member->nisn)
                        ->whereIn('member_role', ['leader', 'member', 'substitute'])
                        ->whereHas('registration', fn ($query) => $query->whereIn('status', ['submitted', 'revision_required', 'approved'])
                            ->whereHas('competition', fn ($competition) => $competition->where('event_id', $registration->competition->event_id)))
                        ->exists(),
                ]),
                'documents' => $registration->documents->map(fn (RegistrationDocument $document): array => [
                    'id' => $document->id, 'requirement' => $document->requirement->name, 'filename' => $document->original_filename,
                    'size' => $document->file_size, 'mime' => $document->mime_type, 'sha256' => $document->sha256,
                    'securityStatus' => $document->security_status, 'uploadStatus' => $document->upload_status,
                    'reviewStatus' => $document->review_status, 'reviewNotes' => $document->review_notes,
                    'member' => $document->member?->full_name, 'uploadedAt' => $document->uploaded_at?->toISOString(),
                    'previewUrl' => $document->security_status === 'clean' && $document->upload_status === 'uploaded' ? route('admin.registrations.documents.preview', [$registration, $document]) : null,
                    'downloadUrl' => $document->security_status === 'clean' && $document->upload_status === 'uploaded' ? route('admin.registrations.documents.download', [$registration, $document]) : null,
                ]),
            ],
            'documentCompleteness' => $this->documentCompleteness($registration),
            'reviewActionsAvailable' => $registration->status === RegistrationStatus::Submitted
                && $registration->competition->quota_policy === 'unlimited'
                && $registration->competition->quota === null,
            'revisionActionAvailable' => $registration->status === RegistrationStatus::Submitted
                && $registration->competition->quota_policy === 'unlimited'
                && $registration->competition->quota === null
                && $registration->competition->revision_deadline_at !== null
                && $registration->competition->revision_deadline_at->isFuture(),
            'reviewBlockReason' => $registration->competition->quota_policy === 'unlimited' && $registration->competition->quota === null
                ? ($registration->status === RegistrationStatus::Submitted ? 'Batas waktu revisi belum dikonfigurasi; persetujuan dan penolakan tetap dapat diproses.' : 'Pendaftaran ini tidak berada dalam antrean verifikasi.')
                : 'Kebijakan kapasitas belum dikonfigurasi sebagai tidak terbatas.',
        ]);
    }

    public function approve(Request $request, Registration $registration, PrivateDocumentStorage $privateStorage): RedirectResponse
    {
        $this->review($request, $registration, RegistrationStatus::Approved, null, $privateStorage);

        return back()->with('status', 'Pendaftaran disetujui.');
    }

    public function requestRevision(Request $request, Registration $registration): RedirectResponse
    {
        $data = $request->validate(['instructions' => ['required', 'string', 'min:10', 'max:3000']]);
        $this->review($request, $registration, RegistrationStatus::RevisionRequired, $data['instructions']);

        return back()->with('status', 'Instruksi revisi dikirim kepada peserta.');
    }

    public function reject(Request $request, Registration $registration): RedirectResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'min:10', 'max:3000']]);
        $this->review($request, $registration, RegistrationStatus::Rejected, $data['reason']);

        return back()->with('status', 'Pendaftaran ditolak. Alasan tersimpan sebagai catatan internal.');
    }

    public function download(Request $request, Registration $registration, RegistrationDocument $document, PrivateDocumentStorage $privateStorage): BinaryFileResponse
    {
        abort_unless($document->registration_id === $registration->id, 404);
        $this->authorize('view', $registration);
        $this->authorize('view', $document);
        abort_unless($document->security_status === 'clean' && $document->upload_status === 'uploaded', 423, 'Berkas belum lolos pemeriksaan keamanan.');
        abort_unless($document->disk === $privateStorage->name() && $privateStorage->disk()->exists($document->file_path), 404);
        AdminAudit::create(['user_id' => $request->user()->id, 'action' => 'registration.document_downloaded', 'subject_type' => RegistrationDocument::class, 'subject_id' => $document->id]);

        return response()->download($privateStorage->disk()->path($document->file_path), $document->original_filename, ['Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
    }

    public function preview(Request $request, Registration $registration, RegistrationDocument $document, PrivateDocumentStorage $privateStorage): BinaryFileResponse|HttpResponse
    {
        abort_unless($document->registration_id === $registration->id, 404);
        $this->authorize('view', $registration);
        $this->authorize('view', $document);
        abort_unless($document->security_status === 'clean' && $document->upload_status === 'uploaded', 423, 'Berkas belum lolos pemeriksaan keamanan.');
        abort_unless($document->disk === $privateStorage->name() && $privateStorage->disk()->exists($document->file_path), 404);
        $storage = $privateStorage->disk();
        $path = $storage->path($document->file_path);
        $size = filesize($path);
        abort_unless(is_int($size) && $size > 0 && $size === $document->file_size, 404);
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($path) ?: 'application/octet-stream';
        abort_unless($mime === $document->mime_type && in_array($mime, array_keys(config('document_uploads.mime_extensions', [])), true), 404);

        AdminAudit::create(['user_id' => $request->user()->id, 'action' => 'registration.document_previewed', 'subject_type' => RegistrationDocument::class, 'subject_id' => $document->id]);
        $headers = [
            'Content-Type' => $mime, 'Accept-Ranges' => 'bytes',
            'Cache-Control' => 'private, no-store, max-age=0', 'Pragma' => 'no-cache',
            'X-Content-Type-Options' => 'nosniff', 'Referrer-Policy' => 'no-referrer',
            'Content-Security-Policy' => "default-src 'none'; img-src 'self'; media-src 'self'; style-src 'unsafe-inline'; sandbox",
        ];
        $response = response()->file($path, $headers);
        $fallbackName = Str::ascii($document->original_filename) ?: 'document';
        $response->setContentDisposition('inline', $document->original_filename, $fallbackName);

        return $response;
    }

    public function reviewDocument(Request $request, Registration $registration, RegistrationDocument $document): RedirectResponse
    {
        abort_unless($document->registration_id === $registration->id, 404);
        $this->authorize('view', $registration);
        $data = $request->validate([
            'status' => ['required', 'string', 'in:accepted,rejected'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);
        abort_unless($document->security_status === 'clean' && $document->upload_status === 'uploaded', 423, 'Berkas harus lolos pemeriksaan keamanan sebelum ditinjau.');
        DB::transaction(function () use ($request, $registration, $document, $data): void {
            $lockedRegistration = Registration::query()->lockForUpdate()->findOrFail($registration->id);
            $lockedDocument = $lockedRegistration->documents()->lockForUpdate()->findOrFail($document->id);
            $lockedDocument->forceFill([
                'review_status' => DocumentReviewStatus::from($data['status']),
                'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(),
                'review_notes' => $data['notes'] ?? null,
            ])->save();
            AdminAudit::create(['user_id' => $request->user()->id, 'action' => 'registration.document_review_'.($data['status'] === 'accepted' ? 'accepted' : 'rejected'), 'subject_type' => RegistrationDocument::class, 'subject_id' => $document->id]);
        }, attempts: 3);

        return back()->with('status', 'Tinjauan dokumen tersimpan.');
    }

    public function activity(): Response
    {
        return Inertia::render('admin/activity/Index', ['activity' => AdminAudit::query()->with('user:id,name')->latest('created_at')->paginate(30)->withQueryString()->through(fn (AdminAudit $item) => [
            'id' => $item->id, 'action' => $item->action, 'actor' => $item->user_id === null ? 'Akun dihapus' : $item->user->name, 'subject' => class_basename($item->subject_type), 'subjectId' => $item->subject_id, 'createdAt' => $item->created_at->toISOString(),
        ])]);
    }

    private function review(Request $request, Registration $registration, RegistrationStatus $status, ?string $note = null, ?PrivateDocumentStorage $privateStorage = null): void
    {
        $this->authorize($status === RegistrationStatus::Approved ? 'approve' : 'reject', $registration);
        DB::transaction(function () use ($registration, $request, $status, $note, $privateStorage): void {
            $competition = Competition::query()->with('event')->lockForUpdate()->findOrFail($registration->competition_id);
            $locked = Registration::query()->lockForUpdate()->findOrFail($registration->id);
            if ($locked->status !== RegistrationStatus::Submitted) {
                throw ValidationException::withMessages(['registration' => 'Pendaftaran ini sudah ditinjau atau tidak berada dalam antrean verifikasi.']);
            }
            if ($competition->quota_policy !== 'unlimited' || $competition->quota !== null) {
                throw ValidationException::withMessages(['registration' => 'Tinjauan memerlukan kebijakan kapasitas tidak terbatas yang telah disetujui.']);
            }
            if ($status === RegistrationStatus::Approved) {
                $documents = $locked->documents()->get(['id', 'disk', 'file_path', 'upload_status', 'security_status']);
                $privateDisk = $privateStorage?->disk();
                if ($documents->isEmpty() || $privateDisk === null || $documents->contains(fn (RegistrationDocument $document): bool => $document->disk !== $privateStorage->name() || $document->upload_status !== 'uploaded' || $document->security_status !== 'clean' || ! $privateDisk->exists($document->file_path))) {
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
                }
            }
            if ($status === RegistrationStatus::RevisionRequired && ($competition->revision_deadline_at === null || $competition->revision_deadline_at->lessThanOrEqualTo(now()))) {
                throw ValidationException::withMessages(['registration' => 'Batas waktu revisi belum dikonfirmasi atau telah lewat.']);
            }

            RegistrationStatusHistory::query()->create([
                'registration_id' => $locked->id,
                'from_status' => $locked->status->value,
                'to_status' => $status->value,
                'actor_user_id' => $request->user()->id,
                'participant_visible_note' => $status === RegistrationStatus::RevisionRequired ? $note : null,
            ]);
            $locked->forceFill([
                'status' => $status,
                'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(),
                'review_notes' => $status === RegistrationStatus::Approved ? null : $note,
            ])->save();
            AdminAudit::create([
                'user_id' => $request->user()->id,
                'action' => 'registration.'.match ($status) {
                    RegistrationStatus::Approved => 'approved',
                    RegistrationStatus::RevisionRequired => 'revision_requested',
                    RegistrationStatus::Rejected => 'rejected',
                    default => 'reviewed',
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

    /** @return array{complete: int, total: int} */
    private function documentCompleteness(Registration $registration): array
    {
        $requirements = $registration->competition->requirements
            ->filter(fn ($requirement): bool => $requirement->type === RequirementType::Document && $requirement->is_required);
        $complete = 0;
        $total = 0;
        foreach ($requirements->whereNull('group_key') as $requirement) {
            [$expected, $uploaded] = $this->requirementCounts($registration, $requirement);
            $total += $expected;
            $complete += min($expected, $uploaded);
        }
        foreach ($requirements->whereNotNull('group_key')->groupBy('group_key') as $group) {
            $optionStats = $group->groupBy('group_option')->map(function ($option) use ($registration): array {
                $expected = 0;
                $uploaded = 0;
                foreach ($option as $requirement) {
                    [$slots, $files] = $this->requirementCounts($registration, $requirement);
                    $expected += $slots;
                    $uploaded += min($slots, $files);
                }

                return ['expected' => $expected, 'uploaded' => $uploaded];
            });
            $groupTotal = (int) $optionStats->max('expected');
            $total += $groupTotal;
            if ($optionStats->contains(fn (array $stats): bool => $stats['expected'] > 0 && $stats['uploaded'] >= $stats['expected'])) {
                $complete += $groupTotal;
            }
        }

        return ['complete' => $complete, 'total' => $total];
    }

    /** @return array{int, int} */
    private function requirementCounts(Registration $registration, CompetitionRequirement $requirement): array
    {
        $members = match ($requirement->applies_to) {
            RequirementScope::Registration => collect([null]),
            RequirementScope::Advisor => $registration->members->where('member_role', MemberRole::Advisor),
            RequirementScope::Substitute => $registration->members->where('member_role', MemberRole::Substitute),
            default => $registration->members->whereIn('member_role', [MemberRole::Leader, MemberRole::Member]),
        };
        $expected = $members->count();
        if ($requirement->applies_to !== RequirementScope::Registration && $expected === 0) {
            return [1, 0];
        }
        $uploaded = $members->filter(fn ($member): bool => $registration->documents->contains(fn (RegistrationDocument $document): bool => $document->competition_requirement_id === $requirement->id
            && $document->registration_member_id === $member?->id
            && $document->upload_status === 'uploaded' && $document->security_status === 'clean'))->count();

        return [$expected, $uploaded];
    }
}
