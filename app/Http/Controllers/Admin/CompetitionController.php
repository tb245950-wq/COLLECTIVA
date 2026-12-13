<?php

namespace App\Http\Controllers\Admin;

use App\Enums\CompetitionStatus;
use App\Enums\RegistrationStatus;
use App\Enums\RegistrationType;
use App\Http\Controllers\Controller;
use App\Models\AdminAudit;
use App\Models\Competition;
use App\Models\Event;
use App\Services\RegistrationAvailability;
use App\Support\LocalSyntheticRegistration;
use App\Support\RegistrationLaunchGate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class CompetitionController extends Controller
{
    public function index(Request $request): Response
    {
        $events = Event::query()->orderByDesc('year')->get(['id', 'name', 'year']);
        $query = Competition::query()->with('event:id,name,year')->withCount('registrations');
        if ($request->filled('event')) {
            $query->where('event_id', $request->integer('event'));
        }

        return Inertia::render('admin/competitions/Index', ['competitions' => $query->orderBy('event_id')->orderBy('sort_order')->paginate(15)->withQueryString(), 'events' => $events, 'filters' => $request->only('event')]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', Competition::class);
        $request->merge(['slug' => $request->input('slug') ?: Str::slug((string) $request->input('name'))]);
        $data = $this->validated($request);
        $competition = DB::transaction(function () use ($data, $request): Competition {
            $data['slug'] = ($data['slug'] ?? '') ?: Str::slug($data['name']);
            $competition = Competition::create($data + ['status' => CompetitionStatus::Draft]);
            $this->audit($request, 'competition.created', $competition);

            return $competition;
        });

        return to_route('admin.competitions.index', ['event' => $competition->event_id])->with('status', 'Perlombaan dibuat sebagai draf.');
    }

    public function update(Request $request, Competition $competition): RedirectResponse
    {
        $this->authorize('update', $competition);
        $data = $this->validated($request, $competition);
        $data['slug'] = ($data['slug'] ?? '') ?: $competition->slug;
        DB::transaction(function () use ($data, $competition, $request): void {
            $locked = Competition::query()->lockForUpdate()->findOrFail($competition->id);
            if ($locked->registrations()->exists()) {
                foreach (['event_id', 'registration_type', 'minimum_members', 'maximum_members', 'quota', 'quota_policy', 'registration_fee_idr', 'team_size_configured', 'minimum_members_configured', 'eligibility_configured', 'eligible_school_levels', 'duplicate_registration_policy', 'registration_requirements_confirmed', 'maximum_members_includes_leader', 'substitute_limit', 'substitutes_required', 'substitute_documents_required', 'teacher_advisor_required', 'game_id_required', 'server_zone_id_required', 'instrument_roles_required', 'registration_opens_at', 'registration_closes_at'] as $field) {
                    $current = $locked->{$field};
                    if ($current instanceof \BackedEnum) {
                        $current = $current->value;
                    }
                    if (in_array($field, ['registration_opens_at', 'registration_closes_at'], true)) {
                        $newDateValue = $data[$field] ?? null;
                        $newDate = is_string($newDateValue) ? Carbon::parse($newDateValue) : null;
                        $currentDate = $current instanceof Carbon ? $current : (is_string($current) ? Carbon::parse($current) : null);
                        abort_if(($currentDate === null) !== ($newDate === null) || ($currentDate !== null && ! $newDate->equalTo($currentDate)), 422, 'Aturan pendaftaran tidak dapat diubah setelah terdapat pendaftaran.');
                    } else {
                        abort_if(($data[$field] ?? null) != $current, 422, 'Aturan pendaftaran tidak dapat diubah setelah terdapat pendaftaran.');
                    }
                }
            }
            $locked->fill($data)->save();
            $this->audit($request, 'competition.updated', $locked);
        });

        return back()->with('status', 'Informasi perlombaan diperbarui.');
    }

    public function publish(Request $request, Competition $competition): RedirectResponse
    {
        $this->authorize('update', $competition);
        DB::transaction(function () use ($competition, $request): void {
            $locked = Competition::query()->with('event')->lockForUpdate()->findOrFail($competition->id);
            abort_unless($locked->event !== null, 422);
            $locked->status = CompetitionStatus::Published;
            $locked->save();
            $this->audit($request, 'competition.published', $locked);
        });

        return back()->with('status', 'Informasi perlombaan dipublikasikan. Pendaftaran tetap mengikuti pemeriksaan kesiapan.');
    }

    public function unpublish(Request $request, Competition $competition): RedirectResponse
    {
        $this->authorize('update', $competition);
        DB::transaction(function () use ($competition, $request): void {
            $locked = Competition::query()->lockForUpdate()->findOrFail($competition->id);
            abort_if($locked->registrations()->whereNotIn('status', [RegistrationStatus::Draft->value, RegistrationStatus::Withdrawn->value])->exists(), 422, 'Perlombaan dengan riwayat pendaftaran aktif tidak dapat ditarik dari publikasi.');
            $locked->status = CompetitionStatus::Draft;
            $locked->save();
            $this->audit($request, 'competition.unpublished', $locked);
        });

        return back()->with('status', 'Perlombaan dikembalikan menjadi draf.');
    }

    public function activateRegistration(Request $request, Competition $competition, RegistrationAvailability $availability, RegistrationLaunchGate $gate, LocalSyntheticRegistration $synthetic): RedirectResponse
    {
        $this->authorize('update', $competition);
        abort_if($synthetic->enabled() || ! $gate->accountCreationAllowed(), 422, 'Gerbang kebijakan pendaftaran belum lengkap.');
        DB::transaction(function () use ($request, $competition, $availability): void {
            $locked = Competition::query()->with('event')->lockForUpdate()->findOrFail($competition->id);
            abort_unless($locked->event?->year === 2027 && $locked->event->registration_privacy_approved
                && $locked->status === CompetitionStatus::Published && ! $locked->registration_enabled, 422);
            $locked->registration_enabled = true;
            $state = $availability->forCompetition($locked);
            abort_if(! $state['available'] && $state['status'] !== 'Belum dibuka', 422, $state['reason'] ?? 'Pendaftaran belum siap.');
            $locked->save();
            $this->audit($request, 'competition.registration_activated', $locked);
        });

        return back()->with('status', 'Pendaftaran lomba diaktifkan sesuai periode yang disetujui.');
    }

    public function deactivateRegistration(Request $request, Competition $competition): RedirectResponse
    {
        $this->authorize('update', $competition);
        DB::transaction(function () use ($request, $competition): void {
            $locked = Competition::query()->lockForUpdate()->findOrFail($competition->id);
            abort_unless($locked->registration_enabled, 422);
            $locked->registration_enabled = false;
            $locked->save();
            $this->audit($request, 'competition.registration_deactivated', $locked);
        });

        return back()->with('status', 'Pendaftaran lomba ditutup. Riwayat peserta tetap tersimpan.');
    }

    /** @return array<string, mixed> */
    private function validated(Request $request, ?Competition $competition = null): array
    {
        $request->merge(['slug' => $request->input('slug') ?: Str::slug((string) $request->input('name'))]);

        $data = $request->validate([
            'event_id' => ['required', 'integer', 'exists:events,id'], 'name' => ['required', 'string', 'max:160'],
            'slug' => ['required', 'string', 'max:120', 'alpha_dash', Rule::unique('competitions', 'slug')->where(fn ($query) => $query->where('event_id', $request->input('event_id')))->ignore($competition?->id)], 'short_description' => ['nullable', 'string', 'max:1000'],
            'description' => ['nullable', 'string', 'max:20000'], 'registration_type' => ['nullable', Rule::enum(RegistrationType::class)],
            'registration_fee_idr' => ['sometimes', 'integer', 'in:0'],
            'quota_policy' => ['sometimes', 'required', Rule::in(['unconfigured', 'unlimited', 'finite'])],
            'team_size_configured' => ['sometimes', 'boolean'],
            'minimum_members_configured' => ['sometimes', 'boolean'],
            'eligibility_configured' => ['sometimes', 'boolean'],
            'eligible_school_levels' => ['sometimes', 'array', 'min:1', 'max:4'],
            'eligible_school_levels.*' => ['required', Rule::in(['sma', 'smk', 'ma', 'sederajat'])],
            'duplicate_registration_policy' => ['sometimes', Rule::in(['unconfigured', 'one_per_account_per_competition', 'multiple_per_account_per_competition'])],
            'registration_requirements_confirmed' => ['sometimes', 'boolean'],
            'maximum_members_includes_leader' => ['nullable', 'boolean'],
            'substitute_limit' => ['nullable', 'integer', 'min:0', 'max:99'],
            'substitutes_required' => ['nullable', 'boolean'],
            'substitute_documents_required' => ['nullable', 'boolean'],
            'teacher_advisor_required' => ['sometimes', 'boolean'],
            'game_id_required' => ['sometimes', 'boolean'],
            'server_zone_id_required' => ['nullable', 'boolean'],
            'instrument_roles_required' => ['sometimes', 'boolean'],
            'finalist_limit' => ['nullable', 'integer', 'min:1', 'max:10'],
            'minimum_members' => ['nullable', 'integer', 'min:1', 'max:100'], 'maximum_members' => ['nullable', 'integer', 'min:1', 'max:100', 'gte:minimum_members'],
            'quota' => ['nullable', 'integer', 'min:1'], 'registration_opens_at' => ['nullable', 'date'], 'registration_closes_at' => ['nullable', 'date', 'after:registration_opens_at'],
            'competition_starts_at' => ['nullable', 'date'], 'competition_ends_at' => ['nullable', 'date', 'after_or_equal:competition_starts_at'], 'sort_order' => ['nullable', 'integer', 'min:0', 'max:32767'],
        ]);

        if (($data['quota_policy'] ?? $competition->quota_policy ?? 'unconfigured') === 'unlimited' && ($data['quota'] ?? $competition->quota ?? null) !== null) {
            abort(422, 'Kapasitas tidak terbatas harus disimpan tanpa angka kuota.');
        }
        if (($data['quota_policy'] ?? $competition->quota_policy ?? 'unconfigured') === 'finite' && ($data['quota'] ?? $competition->quota ?? null) === null) {
            abort(422, 'Kebijakan kapasitas terbatas memerlukan nilai kuota.');
        }
        $editionYear = (int) Event::query()->whereKey($data['event_id'])->value('year');
        if (in_array($editionYear, (array) config('collectiva.unlimited_capacity_editions', []), true)
            && ($data['quota_policy'] ?? $competition->quota_policy ?? null) === 'finite') {
            abort(422, "Kapasitas edisi {$editionYear} ditetapkan tidak terbatas oleh penyelenggara dan hanya dapat diubah melalui proses yang disetujui.");
        }
        if ($request->boolean('finalist_selection_enabled')) {
            abort(422, 'Pemilihan finalis dinonaktifkan sampai alur penilaian disahkan.');
        }
        if ($request->boolean('registration_enabled')) {
            abort(422, 'Pendaftaran belum dapat diaktifkan sebelum seluruh gerbang privasi dan ketentuan wajib terpenuhi.');
        }

        if ($competition === null) {
            $data += [
                'registration_fee_idr' => 0,
                'quota_policy' => 'unconfigured',
                'team_size_configured' => false,
                'minimum_members_configured' => false,
                'eligibility_configured' => false,
                'eligible_school_levels' => [],
                'duplicate_registration_policy' => 'unconfigured',
                'registration_requirements_confirmed' => false,
                'maximum_members_includes_leader' => null,
                'teacher_advisor_required' => false,
                'game_id_required' => false,
                'instrument_roles_required' => false,
                'finalist_selection_enabled' => false,
                'registration_enabled' => false,
                'quota' => null,
            ];
        }

        return $data;
    }

    private function audit(Request $request, string $action, Competition $competition): void
    {
        AdminAudit::create(['user_id' => $request->user()->id, 'action' => $action, 'subject_type' => Competition::class, 'subject_id' => $competition->id]);
    }
}
