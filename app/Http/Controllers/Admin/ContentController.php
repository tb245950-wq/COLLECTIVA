<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AnnouncementCategory;
use App\Enums\AnnouncementStatus;
use App\Enums\RequirementScope;
use App\Enums\RequirementType;
use App\Http\Controllers\Controller;
use App\Models\AdminAudit;
use App\Models\Announcement;
use App\Models\Competition;
use App\Models\CompetitionRequirement;
use App\Models\Event;
use App\Models\Timeline;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class ContentController extends Controller
{
    public function requirements(Request $request): Response
    {
        $competitionId = $request->integer('competition') ?: null;

        return Inertia::render('admin/ContentIndex', [
            'kind' => 'requirements', 'title' => 'Persyaratan perlombaan', 'items' => CompetitionRequirement::query()->with('competition:id,name,event_id')->when($competitionId, fn ($q) => $q->where('competition_id', $competitionId))->orderBy('competition_id')->orderBy('sort_order')->paginate(20)->withQueryString(),
            'competitions' => Competition::query()->with('event:id,name,year')->orderBy('name')->get(['id', 'event_id', 'name']),
            'events' => Event::query()->orderByDesc('year')->get(['id', 'name', 'year']), 'filters' => ['competition' => $competitionId],
        ]);
    }

    public function storeRequirement(Request $request): RedirectResponse
    {
        $this->authorize('create', CompetitionRequirement::class);
        $data = $this->requirementData($request);
        $item = DB::transaction(function () use ($data, $request): CompetitionRequirement {
            $item = CompetitionRequirement::create($data);
            $this->audit($request, 'requirement.created', $item);

            return $item;
        });

        return to_route('admin.requirements.index', ['competition' => $item->competition_id])->with('status', 'Persyaratan dibuat. Pastikan kategorinya sudah disetujui penyelenggara.');
    }

    public function updateRequirement(Request $request, Competition $competition, CompetitionRequirement $requirement): RedirectResponse
    {
        abort_unless($requirement->competition_id === $competition->id, 404);
        $this->authorize('update', $competition);
        $this->authorize('update', $requirement);
        $data = $this->requirementData($request, $competition->id);
        DB::transaction(function () use ($requirement, $competition, $data, $request): void {
            $locked = CompetitionRequirement::query()->lockForUpdate()->findOrFail($requirement->id);
            if ($locked->documents()->exists()) {
                abort_if($locked->type->value !== $data['type'] || $locked->applies_to->value !== $data['applies_to'] || $locked->allowed_mime_types !== $data['allowed_mime_types'] || $locked->group_key !== $data['group_key'] || $locked->group_option !== $data['group_option'] || $locked->group_part !== $data['group_part'], 422, 'Tipe, cakupan, format, atau grup tidak dapat diubah setelah dokumen peserta terhubung.');
            }
            $changedGroup = $locked->group_key !== $data['group_key'] || $locked->group_option !== $data['group_option'] || $locked->group_part !== $data['group_part'];
            $affectedGroup = $locked->group_key ?? $data['group_key'];
            if ($changedGroup && $affectedGroup !== null && CompetitionRequirement::query()->where('competition_id', $competition->id)->where('group_key', $affectedGroup)->whereHas('documents')->exists()) {
                abort(422, 'Grup alternatif tidak dapat diubah setelah ada dokumen peserta pada grup tersebut.');
            }
            $locked->fill($data)->save();
            $this->audit($request, 'requirement.updated', $locked);
        });

        return back()->with('status', 'Persyaratan diperbarui.');
    }

    public function timelines(Request $request): Response
    {
        $eventId = $request->integer('event') ?: null;

        return Inertia::render('admin/ContentIndex', ['kind' => 'timelines', 'title' => 'Jadwal kegiatan',
            'items' => Timeline::query()->with(['event:id,name,year', 'competition:id,name'])->when($eventId, fn ($q) => $q->where('event_id', $eventId))->orderBy('starts_at')->paginate(20)->withQueryString(),
            'events' => Event::query()->orderByDesc('year')->get(['id', 'name', 'year']), 'competitions' => Competition::query()->with('event:id,name,year')->orderBy('name')->get(['id', 'event_id', 'name']), 'filters' => ['event' => $eventId]]);
    }

    public function storeTimeline(Request $request): RedirectResponse
    {
        $this->authorize('create', Timeline::class);
        $data = $this->timelineData($request);
        DB::transaction(function () use ($data, $request): void {
            Event::query()->whereKey($data['event_id'])->lockForUpdate()->firstOrFail();
            $item = Timeline::create($data);
            $this->audit($request, 'timeline.created', $item);
        });

        return back()->with('status', 'Jadwal disimpan.');
    }

    public function updateTimeline(Request $request, Timeline $timeline): RedirectResponse
    {
        $this->authorize('update', $timeline);
        $data = $this->timelineData($request);
        DB::transaction(function () use ($data, $timeline, $request): void {
            Event::query()->whereKey([$timeline->event_id, $data['event_id']])->orderBy('id')->lockForUpdate()->get();
            $item = Timeline::query()->lockForUpdate()->findOrFail($timeline->id);
            abort_unless($item->event_id === $timeline->event_id, 409, 'Jadwal telah berubah. Muat ulang halaman dan coba lagi.');
            $item->fill($data)->save();
            $this->audit($request, 'timeline.updated', $item);
        });

        return back()->with('status', 'Jadwal diperbarui.');
    }

    public function announcements(Request $request): Response
    {
        $eventId = $request->integer('event') ?: null;

        return Inertia::render('admin/ContentIndex', ['kind' => 'announcements', 'title' => 'Pengumuman',
            'items' => Announcement::query()->with(['event:id,name,year', 'competition:id,name'])->when($eventId, fn ($q) => $q->where('event_id', $eventId))->orderByDesc('updated_at')->paginate(20)->withQueryString(),
            'events' => Event::query()->orderByDesc('year')->get(['id', 'name', 'year']), 'competitions' => Competition::query()->with('event:id,name,year')->orderBy('name')->get(['id', 'event_id', 'name']), 'filters' => ['event' => $eventId]]);
    }

    public function storeAnnouncement(Request $request): RedirectResponse
    {
        $this->authorize('create', Announcement::class);
        $data = $this->announcementData($request);
        $item = DB::transaction(function () use ($data, $request): Announcement {
            $item = Announcement::create($data);
            $this->audit($request, 'announcement.created', $item);

            return $item;
        });

        return to_route('admin.announcements.index', ['event' => $item->event_id])->with('status', 'Pengumuman disimpan.');
    }

    public function updateAnnouncement(Request $request, Announcement $announcement): RedirectResponse
    {
        $this->authorize('update', $announcement);
        $data = $this->announcementData($request, $announcement);
        DB::transaction(function () use ($data, $announcement, $request): void {
            $item = Announcement::query()->lockForUpdate()->findOrFail($announcement->id);
            $item->fill($data)->save();
            $this->audit($request, 'announcement.updated', $item);
        });

        return back()->with('status', 'Pengumuman diperbarui.');
    }

    /** @return array<string, mixed> */
    private function requirementData(Request $request, ?int $fixedCompetition = null): array
    {
        $data = $request->validate(['competition_id' => [$fixedCompetition ? 'prohibited' : 'required', 'nullable', 'integer', 'exists:competitions,id'], 'name' => ['required', 'string', 'max:160'], 'description' => ['nullable', 'string', 'max:5000'], 'type' => ['required', Rule::enum(RequirementType::class)], 'applies_to' => ['required', Rule::enum(RequirementScope::class)], 'is_required' => ['required', 'boolean'], 'allowed_mime_types' => ['nullable', 'array', 'max:5'], 'allowed_mime_types.*' => ['string', Rule::in(['application/pdf', 'image/jpeg', 'image/png', 'video/mp4', 'video/quicktime'])], 'maximum_file_size_kb' => ['nullable', 'integer', 'min:1', 'max:512000'], 'sort_order' => ['required', 'integer', 'min:0', 'max:32767']]);
        $group = $request->validate([
            'group_key' => ['nullable', 'string', 'max:80', 'alpha_dash'],
            'group_option' => ['nullable', 'string', Rule::in(['combined', 'separate'])],
            'group_part' => ['nullable', 'string', Rule::in(['combined', 'pact', 'ai_usage_log'])],
        ]);
        $data = array_merge($data, $group);
        $data['group_key'] = $data['group_key'] ?? null;
        $data['group_option'] = $data['group_option'] ?? null;
        $data['group_part'] = $data['group_part'] ?? null;
        $presentGroupFields = count(array_filter([$data['group_key'], $data['group_option'], $data['group_part']], fn ($value): bool => $value !== null));
        if ($presentGroupFields !== 0 && $presentGroupFields !== 3) {
            throw ValidationException::withMessages(['group_key' => 'Isi semua kolom grup atau kosongkan semuanya.']);
        }
        if (($data['group_option'] === 'combined' && $data['group_part'] !== 'combined') || ($data['group_option'] === 'separate' && ! in_array($data['group_part'], ['pact', 'ai_usage_log'], true))) {
            throw ValidationException::withMessages(['group_part' => 'Bagian dokumen tidak sesuai dengan opsi gabungan atau terpisah.']);
        }
        $data['competition_id'] = $fixedCompetition ?? $data['competition_id'];
        if ($data['type'] !== RequirementType::Document->value) {
            $data['allowed_mime_types'] = null;
            $data['maximum_file_size_kb'] = null;
            $data['group_key'] = null;
            $data['group_option'] = null;
            $data['group_part'] = null;
        }

        return $data;
    }

    /** @return array<string, mixed> */
    private function timelineData(Request $request): array
    {
        $data = $request->validate(['event_id' => ['required', 'integer', 'exists:events,id'], 'competition_id' => ['nullable', 'integer'], 'title' => ['required', 'string', 'max:200'], 'description' => ['nullable', 'string', 'max:10000'], 'starts_at' => ['nullable', 'date'], 'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'], 'location' => ['nullable', 'string', 'max:255'], 'sort_order' => ['required', 'integer', 'min:0', 'max:32767']]);
        if ($data['competition_id'] !== null) {
            abort_unless(Competition::query()->whereKey($data['competition_id'])->where('event_id', $data['event_id'])->exists(), 422, 'Perlombaan harus berasal dari edisi event yang sama.');
        }

        return $data;
    }

    /** @return array<string, mixed> */
    private function announcementData(Request $request, ?Announcement $announcement = null): array
    {
        $request->merge(['slug' => $request->input('slug') ?: Str::slug((string) $request->input('title'))]);
        $data = $request->validate(['event_id' => ['required', 'integer', 'exists:events,id'], 'competition_id' => ['nullable', 'integer'], 'title' => ['required', 'string', 'max:200'], 'slug' => ['required', 'string', 'max:180', 'alpha_dash', Rule::unique('announcements', 'slug')->where(fn ($query) => $query->where('event_id', $request->input('event_id')))->ignore($announcement?->id)], 'content' => ['required', 'string', 'max:50000'], 'summary' => ['nullable', 'string', 'max:300'], 'category' => ['required', Rule::enum(AnnouncementCategory::class)], 'is_important' => ['boolean'], 'is_pinned' => ['boolean'], 'status' => ['required', Rule::enum(AnnouncementStatus::class)], 'published_at' => ['nullable', 'date']]);
        $data['is_important'] = (bool) ($data['is_important'] ?? false);
        $data['is_pinned'] = (bool) ($data['is_pinned'] ?? false);
        if ($data['competition_id'] !== null) {
            abort_unless(Competition::query()->whereKey($data['competition_id'])->where('event_id', $data['event_id'])->exists(), 422, 'Perlombaan harus berasal dari edisi event yang sama.');
        }
        if ($data['status'] === AnnouncementStatus::Published->value) {
            $data['published_at'] ??= now();
        }
        if ($data['status'] !== AnnouncementStatus::Published->value) {
            $data['published_at'] = null;
        }
        if ($announcement && $announcement->event_id !== (int) $data['event_id']) {
            abort_unless($announcement->competition_id === null, 422, 'Pengumuman kompetisi yang sudah dibuat tidak dapat dipindah edisi.');
        }

        return $data;
    }

    private function audit(Request $request, string $action, Model $subject): void
    {
        AdminAudit::create(['user_id' => $request->user()->id, 'action' => $action, 'subject_type' => $subject::class, 'subject_id' => $subject->getKey()]);
    }
}
