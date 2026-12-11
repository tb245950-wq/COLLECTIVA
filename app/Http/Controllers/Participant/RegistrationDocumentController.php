<?php

namespace App\Http\Controllers\Participant;

use App\Enums\MemberRole;
use App\Enums\RequirementScope;
use App\Enums\RequirementType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Participant\UploadRegistrationDocumentRequest;
use App\Models\Competition;
use App\Models\CompetitionRequirement;
use App\Models\Registration;
use App\Models\RegistrationDocument;
use App\Services\Documents\PrivateDocumentStorage;
use App\Services\Documents\RegistrationDocumentManager;
use App\Services\RegistrationAvailability;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class RegistrationDocumentController extends Controller
{
    public function store(UploadRegistrationDocumentRequest $request, Registration $registration, RegistrationAvailability $availability, RegistrationDocumentManager $documents): RedirectResponse
    {
        $registration->loadMissing('competition.event');
        $this->authorize('update', $registration);
        $result = $availability->forCompetition($registration->competition);
        if (! $result['available']) {
            throw ValidationException::withMessages(['registration' => $result['reason']]);
        }

        $requirement = CompetitionRequirement::query()
            ->where('competition_id', $registration->competition_id)
            ->whereKey($request->validated('requirementId'))
            ->where('type', RequirementType::Document->value)
            ->firstOrFail();

        $member = null;
        if ($requirement->applies_to !== RequirementScope::Registration) {
            $memberId = $request->validated('memberId');
            if ($memberId === null) {
                throw ValidationException::withMessages(['memberId' => 'Pilih peserta yang terkait dengan dokumen ini.']);
            }
            $member = $registration->members()->whereKey($memberId)->firstOrFail();
            $allowedRoles = [];
            if (in_array($requirement->applies_to, [RequirementScope::Member, RequirementScope::Participant], true)) {
                $allowedRoles = [MemberRole::Leader, MemberRole::Member];
            } elseif ($requirement->applies_to === RequirementScope::Advisor) {
                $allowedRoles = [MemberRole::Advisor];
            } elseif ($requirement->applies_to === RequirementScope::Substitute) {
                $allowedRoles = [MemberRole::Substitute];
            }
            if (! in_array($member->member_role, $allowedRoles, true)) {
                throw ValidationException::withMessages(['memberId' => 'Peserta yang dipilih tidak sesuai cakupan persyaratan.']);
            }
        } elseif ($request->filled('memberId')) {
            throw ValidationException::withMessages(['memberId' => 'Dokumen ini berlaku untuk pendaftaran, bukan peserta tertentu.']);
        }

        $file = $request->file('file');
        $document = $documents->finalize($registration, $requirement, $member, $file->getRealPath() ?: '', $file->getClientOriginalName(), $request->user()->id);
        $message = $document->security_status === 'clean'
            ? 'Berkas berhasil diunggah dan lolos pemeriksaan keamanan.'
            : 'Berkas tersimpan secara privat dan dikarantina. Akses tetap terkunci sampai pemeriksaan keamanan tersedia.';

        return back()->with('status', $message);
    }

    public function download(Registration $registration, RegistrationDocument $document, PrivateDocumentStorage $privateStorage): BinaryFileResponse
    {
        abort_unless($document->registration_id === $registration->id, 404);
        $this->authorize('view', $document);
        abort_unless($document->security_status === 'clean' && $document->upload_status === 'uploaded', 423, 'Berkas menunggu pemeriksaan keamanan.');
        abort_unless($document->disk === $privateStorage->name() && $privateStorage->disk()->exists($document->file_path), 404);

        return response()->download($privateStorage->disk()->path($document->file_path), $document->original_filename, [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function destroy(Registration $registration, RegistrationDocument $document, RegistrationAvailability $availability, PrivateDocumentStorage $privateStorage): RedirectResponse
    {
        abort_unless($document->registration_id === $registration->id, 404);
        $this->authorize('delete', $document);
        $registration->loadMissing('competition.event');
        $result = $availability->forCompetition($registration->competition);
        if (! $result['available']) {
            throw ValidationException::withMessages(['registration' => $result['reason']]);
        }

        $path = $document->file_path;
        DB::transaction(function () use ($registration, $document, $availability): void {
            $competition = Competition::query()->with('event')->lockForUpdate()->findOrFail($registration->competition_id);
            $locked = Registration::query()->lockForUpdate()->findOrFail($registration->id);
            $this->authorize('delete', $document);
            $result = $availability->forCompetition($competition);
            if (! $result['available']) {
                throw ValidationException::withMessages(['registration' => $result['reason']]);
            }
            $lockedDocument = $locked->documents()->whereKey($document->id)->lockForUpdate()->firstOrFail();
            abort_if($lockedDocument->upload_status === 'removed', 404);
            $lockedDocument->forceFill(['upload_status' => 'removed', 'removed_at' => now()])->save();
        }, attempts: 3);
        $privateStorage->disk()->delete($path);

        return back()->with('status', 'Dokumen berhasil dihapus.');
    }
}
