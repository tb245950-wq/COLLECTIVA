<?php

namespace App\Http\Controllers\Admin;

use App\Enums\EventStatus;
use App\Http\Controllers\Controller;
use App\Models\AdminAudit;
use App\Models\Event;
use App\Support\LocalSyntheticRegistration;
use App\Support\RegistrationLaunchGate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class EventController extends Controller
{
    public function index(Request $request): Response
    {
        $events = Event::query()->withCount('competitions')
            ->orderByDesc('year')->paginate(15)->withQueryString();

        return Inertia::render('admin/events/Index', ['events' => $events]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', Event::class);
        $request->merge(['slug' => $request->input('slug') ?: Str::slug((string) $request->input('name').'-'.$request->input('year'))]);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:160'], 'slug' => ['required', 'string', 'max:180', 'alpha_dash', 'unique:events,slug'],
            'year' => ['required', 'integer', 'min:1', 'max:9999', 'unique:events,year'], 'organizer' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:20000'], 'venue' => ['nullable', 'string', 'max:255'],
            'start_at' => ['nullable', 'date'], 'end_at' => ['nullable', 'date', 'after_or_equal:start_at'],
        ]);
        $event = DB::transaction(function () use ($data, $request): Event {
            $data['slug'] = ($data['slug'] ?? '') ?: Str::slug($data['name'].'-'.$data['year']);
            $event = Event::create($data + ['status' => EventStatus::Draft]);
            $this->audit($request, 'event.created', $event);

            return $event;
        });

        return to_route('admin.events.index')->with('status', 'Edisi event berhasil dibuat sebagai draf.');
    }

    public function update(Request $request, Event $event): RedirectResponse
    {
        $this->authorize('update', $event);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:160'], 'slug' => ['required', 'string', 'max:180', 'alpha_dash', Rule::unique('events', 'slug')->ignore($event->id)],
            'year' => ['required', 'integer', 'min:1', 'max:9999', Rule::unique('events', 'year')->ignore($event->id)],
            'organizer' => ['nullable', 'string', 'max:255'], 'description' => ['nullable', 'string', 'max:20000'], 'venue' => ['nullable', 'string', 'max:255'],
            'start_at' => ['nullable', 'date'], 'end_at' => ['nullable', 'date', 'after_or_equal:start_at'],
        ]);
        DB::transaction(function () use ($data, $event, $request): void {
            $locked = Event::query()->lockForUpdate()->findOrFail($event->id);
            $locked->fill($data)->save();
            $this->audit($request, 'event.updated', $locked);
        });

        return back()->with('status', 'Informasi event diperbarui.');
    }

    public function publish(Request $request, Event $event): RedirectResponse
    {
        $this->authorize('update', $event);
        DB::transaction(function () use ($event, $request): void {
            $locked = Event::query()->lockForUpdate()->findOrFail($event->id);
            abort_unless($locked->status === EventStatus::Draft, 422);
            $locked->forceFill(['status' => EventStatus::Published, 'published_at' => now()])->save();
            $this->audit($request, 'event.published', $locked);
        });

        return back()->with('status', 'Event dipublikasikan. Publikasi tidak membuka pendaftaran otomatis.');
    }

    public function unpublish(Request $request, Event $event): RedirectResponse
    {
        $this->authorize('update', $event);
        DB::transaction(function () use ($event, $request): void {
            $locked = Event::query()->lockForUpdate()->findOrFail($event->id);
            abort_unless($locked->status === EventStatus::Published, 422);
            $locked->forceFill(['status' => EventStatus::Draft, 'published_at' => null])->save();
            $this->audit($request, 'event.unpublished', $locked);
        });

        return back()->with('status', 'Event dikembalikan menjadi draf.');
    }

    public function approveRegistrationPrivacy(Request $request, Event $event, RegistrationLaunchGate $gate, LocalSyntheticRegistration $synthetic): RedirectResponse
    {
        $this->authorize('update', $event);
        abort_if($synthetic->enabled() || ! $gate->accountCreationAllowed(), 422, 'Persetujuan kebijakan dan pemrosesan data peserta belum lengkap.');
        DB::transaction(function () use ($request, $event, $gate): void {
            $locked = Event::query()->lockForUpdate()->findOrFail($event->id);
            abort_unless($locked->year === 2027 && $locked->status === EventStatus::Published && ! $locked->registration_privacy_approved, 422);
            $locked->registration_privacy_approved = true;
            $locked->save();
            AdminAudit::create([
                'user_id' => $request->user()->id,
                'action' => 'event.registration_privacy_approved',
                'subject_type' => Event::class,
                'subject_id' => $locked->id,
                'metadata' => ['privacy_policy_version' => $gate->policyVersion(), 'terms_version' => $gate->termsVersion()],
            ]);
        });

        return back()->with('status', 'Kesiapan kebijakan edisi dicatat. Pendaftaran lomba tetap perlu diaktifkan terpisah.');
    }

    private function audit(Request $request, string $action, Event $event): void
    {
        AdminAudit::create(['user_id' => $request->user()->id, 'action' => $action, 'subject_type' => Event::class, 'subject_id' => $event->id]);
    }
}
