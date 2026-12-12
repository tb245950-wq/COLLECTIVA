<?php

namespace App\Http\Controllers\Participant;

use App\Enums\MemberRole;
use App\Enums\RegistrationType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Participant\StoreRegistrationMemberRequest;
use App\Http\Requests\Participant\UpdateRegistrationMemberRequest;
use App\Models\Competition;
use App\Models\Registration;
use App\Models\RegistrationMember;
use App\Services\RegistrationAvailability;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RegistrationMemberController extends Controller
{
    public function store(StoreRegistrationMemberRequest $request, Registration $registration, RegistrationAvailability $availability): RedirectResponse
    {
        DB::transaction(function () use ($registration, $request, $availability): void {
            Competition::query()->lockForUpdate()->findOrFail($registration->competition_id);
            $locked = Registration::query()->with('competition.event')->lockForUpdate()->findOrFail($registration->id);
            $this->authorize('update', $locked);
            $this->assertAvailable($locked, $availability);

            if ($locked->competition->registration_type !== RegistrationType::Team) {
                throw ValidationException::withMessages(['member' => 'Penambahan anggota hanya tersedia untuk perlombaan tim.']);
            }

            $role = MemberRole::from($request->validated('memberRole'));
            $competition = $locked->competition;

            if ($role === MemberRole::Advisor) {
                if (! $competition->teacher_advisor_required || $locked->members()->where('member_role', MemberRole::Advisor)->exists()) {
                    throw ValidationException::withMessages(['member' => 'Pembimbing sudah terdaftar atau tidak berlaku untuk perlombaan ini.']);
                }
            } elseif ($role === MemberRole::Substitute) {
                $limit = $competition->substitute_limit;
                if ($limit === null || $locked->members()->where('member_role', MemberRole::Substitute)->count() >= $limit) {
                    throw ValidationException::withMessages(['member' => 'Batas pemain cadangan belum dikonfirmasi atau telah tercapai.']);
                }
            } else {
                $maximum = $competition->maximum_members;
                if ($maximum !== null) {
                    if ($competition->maximum_members_includes_leader === null) {
                        throw ValidationException::withMessages(['member' => 'Ketentuan apakah batas tim mencakup ketua belum dikonfirmasi.']);
                    }

                    $countedRoles = $competition->maximum_members_includes_leader
                        ? [MemberRole::Leader->value, MemberRole::Member->value]
                        : [MemberRole::Member->value];
                    if ($locked->members()->whereIn('member_role', $countedRoles)->count() >= $maximum) {
                        throw ValidationException::withMessages(['member' => 'Jumlah peserta utama telah mencapai batas yang ditetapkan.']);
                    }
                }
            }

            $sortOrder = (int) $locked->members()->max('sort_order') + 1;
            $locked->members()->create([
                'full_name' => $request->validated('fullName'),
                'nisn' => $request->validated('nisn'),
                'nip' => $request->validated('nip'),
                'school_name' => $request->validated('schoolName'),
                'school_level' => $request->validated('schoolLevel'),
                'game_id' => $request->validated('gameId'),
                'game_server_id' => $request->validated('gameServerId'),
                'instrument_roles' => $request->validated('instrumentRoles'),
                'member_role' => $role,
                'sort_order' => $sortOrder,
            ]);
        }, attempts: 3);

        return back()->with('status', 'Anggota berhasil ditambahkan.');
    }

    public function update(UpdateRegistrationMemberRequest $request, Registration $registration, RegistrationMember $member, RegistrationAvailability $availability): RedirectResponse
    {
        $this->assertNestedMember($registration, $member);
        DB::transaction(function () use ($registration, $member, $request, $availability): void {
            Competition::query()->lockForUpdate()->findOrFail($registration->competition_id);
            $locked = Registration::query()->with('competition.event')->lockForUpdate()->findOrFail($registration->id);
            $this->authorize('update', $locked);
            $this->assertAvailable($locked, $availability);
            $target = $locked->members()->lockForUpdate()->whereKey($member->id)->firstOrFail();
            $target->update([
                'full_name' => $request->validated('fullName'),
                'nisn' => $request->validated('nisn'),
                'nip' => $request->validated('nip'),
                'school_name' => $request->validated('schoolName'),
                'school_level' => $request->validated('schoolLevel'),
                'game_id' => $request->validated('gameId'),
                'game_server_id' => $request->validated('gameServerId'),
                'instrument_roles' => $request->validated('instrumentRoles'),
            ]);
        }, attempts: 3);

        return back()->with('status', 'Data anggota berhasil diperbarui.');
    }

    public function destroy(Registration $registration, RegistrationMember $member, RegistrationAvailability $availability): RedirectResponse
    {
        $this->assertNestedMember($registration, $member);
        $this->authorize('delete', $member);
        DB::transaction(function () use ($registration, $member, $availability): void {
            Competition::query()->lockForUpdate()->findOrFail($registration->competition_id);
            $locked = Registration::query()->with('competition.event')->lockForUpdate()->findOrFail($registration->id);
            $this->authorize('update', $locked);
            $this->assertAvailable($locked, $availability);
            $target = $locked->members()->lockForUpdate()->whereKey($member->id)->firstOrFail();
            $this->authorize('delete', $target);

            if ($target->documents()->exists()) {
                throw ValidationException::withMessages(['member' => 'Hapus dokumen anggota terlebih dahulu sebelum menghapus anggota.']);
            }

            $target->delete();
        }, attempts: 3);

        return back()->with('status', 'Anggota berhasil dihapus.');
    }

    private function assertNestedMember(Registration $registration, RegistrationMember $member): void
    {
        abort_unless($member->registration_id === $registration->id, 404);
    }

    private function assertAvailable(Registration $registration, RegistrationAvailability $availability): void
    {
        $result = $availability->forCompetition($registration->competition);
        if (! $result['available']) {
            throw ValidationException::withMessages(['registration' => $result['reason']]);
        }
    }
}
