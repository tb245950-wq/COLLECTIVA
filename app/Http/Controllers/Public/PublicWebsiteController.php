<?php

namespace App\Http\Controllers\Public;

use App\Models\Announcement;
use App\Models\Competition;
use App\Models\Event;
use App\Models\Timeline;
use App\Services\RegistrationAvailability;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class PublicWebsiteController
{
    public function __construct(private readonly RegistrationAvailability $registrationAvailability) {}

    private const array CATEGORY_PREVIEWS = [
        [
            'slug' => 'ctf',
            'name' => 'Capture The Flag (CTF)',
            'eyebrow' => 'CYBERSECURITY',
            'description' => 'Uji rasa ingin tahu dan kemampuan problem solving lewat tantangan keamanan siber bergaya Jeopardy.',
            'tone' => 'purple',
            'symbol' => '⌘',
        ],
        [
            'slug' => 'hackathon',
            'name' => 'Hackathon',
            'eyebrow' => 'INOVASI TEKNOLOGI',
            'description' => 'Kembangkan gagasan teknologi menjadi solusi kreatif yang menjawab tantangan.',
            'tone' => 'gold',
            'symbol' => '</>',
        ],
        [
            'slug' => 'band',
            'name' => 'Band Competition',
            'eyebrow' => 'MUSIK',
            'description' => 'Bawa energi dan karakter musikmu ke panggung PLAI COLLECTIVA.',
            'tone' => 'lavender',
            'symbol' => '♫',
        ],
        [
            'slug' => 'mlbb',
            'name' => 'E-Sport',
            'eyebrow' => 'ESPORTS',
            'description' => 'Informasi judul permainan dan format kompetisi akan diumumkan setelah dikonfirmasi.',
            'tone' => 'blue',
            'symbol' => '5V5',
        ],
    ];

    public function home(): Response
    {
        $event = $this->activeEvent();
        $competitions = $event ? $this->publicCompetitions($event)->get() : collect();

        return Inertia::render('public/Home', [
            'event' => $this->eventData($event),
            'competitions' => $competitions->map(fn (Competition $competition): array => $this->competitionCard($competition))->values(),
            'categoryPreviews' => $competitions->isEmpty() ? self::CATEGORY_PREVIEWS : [],
            'timelines' => $event ? $this->timelineData($event, 4) : [],
            'announcements' => $event ? $this->announcementData($event, 3) : [],
            'meta' => $this->meta(
                'PLAI COLLECTIVA '.($event->year ?? 2027).' — Kompetisi, Kreativitas, dan Kolaborasi',
                'Temukan ruang untuk berkreasi, berkompetisi, dan berkolaborasi bersama PLAI COLLECTIVA, acara Politeknik Artificial Intelligence Budi Mulia Dua.',
                $event === null ? 'noindex,follow' : 'index,follow',
            ),
        ]);
    }

    public function about(): Response
    {
        $event = $this->activeEvent();
        $competitions = $event
            ? $this->publicCompetitions($event)->get()->map(fn (Competition $competition): array => $this->competitionCard($competition))->values()
            : collect();

        return Inertia::render('public/About', [
            'event' => $this->eventData($event),
            'competitions' => $competitions,
            'categoryPreviews' => self::CATEGORY_PREVIEWS,
            'meta' => $this->meta(
                'Tentang PLAI COLLECTIVA '.($event->year ?? 2027),
                'Kenali PLAI COLLECTIVA, ruang kreativitas dan kolaborasi bagi pelajar yang diselenggarakan Politeknik Artificial Intelligence Budi Mulia Dua.',
                $event === null ? 'noindex,follow' : 'index,follow',
            ),
        ]);
    }

    public function faq(): Response
    {
        $event = $this->activeEvent();

        return Inertia::render('public/Faq', [
            'meta' => $this->meta(
                'FAQ — PLAI COLLECTIVA '.($event->year ?? 2027),
                'Jawaban atas pertanyaan umum tentang PLAI COLLECTIVA, akun peserta, perlombaan, dan informasi pendaftaran.',
                $event === null ? 'noindex,follow' : 'index,follow',
            ),
        ]);
    }

    public function contact(): Response
    {
        $event = $this->activeEvent();

        return Inertia::render('public/Contact', [
            'event' => $this->eventData($event),
            'meta' => $this->meta(
                'Kontak — PLAI COLLECTIVA '.($event->year ?? 2027),
                'Informasi penyelenggara dan kanal komunikasi PLAI COLLECTIVA yang telah diumumkan.',
                $event === null ? 'noindex,follow' : 'index,follow',
            ),
        ]);
    }

    public function competitions(): Response
    {
        $event = $this->activeEvent();

        return Inertia::render('public/competitions/Index', [
            'event' => $this->eventData($event),
            'competitions' => $event
                ? $this->publicCompetitions($event)->get()->map(fn (Competition $competition): array => $this->competitionCard($competition))->values()
                : [],
            'meta' => $this->meta(
                'Perlombaan — PLAI COLLECTIVA '.($event->year ?? 2027),
                'Jelajahi kategori kompetisi PLAI COLLECTIVA. Informasi resmi ditampilkan setelah edisi dan perlombaannya dipublikasikan.',
                $event === null ? 'noindex,follow' : 'index,follow',
            ),
        ]);
    }

    public function competition(string $slug): Response
    {
        $event = $this->activeEvent();

        abort_if($event === null, 404);

        $competition = $this->publicCompetitions($event)
            ->with(['requirements' => fn ($query) => $query
                ->select(['id', 'competition_id', 'name', 'description', 'type', 'applies_to', 'is_required', 'allowed_mime_types', 'maximum_file_size_kb', 'sort_order', 'group_key', 'group_option', 'group_part'])
                ->orderBy('sort_order')
                ->orderBy('name')])
            ->where('slug', $slug)
            ->firstOrFail();

        $data = $this->competitionCard($competition);
        $data['description'] = $competition->description;
        $data['registrationType'] = $competition->registration_type?->value;
        $data['registrationFeeIdr'] = $competition->registration_fee_idr;
        $data['minimumMembers'] = $competition->minimum_members;
        $data['maximumMembers'] = $competition->maximum_members;
        $data['competitionStartsAt'] = $this->isoDate($competition->competition_starts_at);
        $data['competitionEndsAt'] = $this->isoDate($competition->competition_ends_at);
        $data['requirements'] = $competition->requirements->map(fn ($requirement): array => [
            'name' => $requirement->name,
            'description' => $requirement->description,
            'type' => $requirement->type->value,
            'scope' => $requirement->applies_to->value,
            'required' => $requirement->is_required,
            'groupKey' => $requirement->group_key,
            'groupOption' => $requirement->group_option,
            'groupPart' => $requirement->group_part,
        ])->values();
        $data['guidebookUrl'] = $this->publicGuidebookUrl($competition->guidebook_path);

        $data['timelines'] = Timeline::query()
            ->where('event_id', $event->id)
            ->where('competition_id', $competition->id)
            ->with('competition:id,name,slug')
            ->orderByRaw('starts_at ASC NULLS LAST')
            ->orderBy('sort_order')
            ->orderBy('title')
            ->get(['id', 'event_id', 'competition_id', 'title', 'description', 'starts_at', 'ends_at', 'location', 'sort_order'])
            ->map(fn (Timeline $timeline): array => $this->timelineItemData($timeline))
            ->values()
            ->all();
        $relatedCompetitions = $this->publicCompetitions($event)
            ->where('competitions.id', '!=', $competition->id)
            ->limit(3)
            ->get()
            ->map(fn (Competition $related): array => $this->competitionCard($related))
            ->values()
            ->all();

        return Inertia::render('public/competitions/Show', [
            'event' => $this->eventData($event),
            'competition' => $data,
            'relatedCompetitions' => $relatedCompetitions,
            'meta' => $this->meta(
                $competition->name.' — PLAI COLLECTIVA '.$event->year,
                $competition->short_description ?: 'Informasi perlombaan '.$competition->name.' di PLAI COLLECTIVA.',
            ),
        ]);
    }

    public function timeline(): Response
    {
        $event = $this->activeEvent();

        return Inertia::render('public/timeline/Index', [
            'event' => $this->eventData($event),
            'timelines' => $event ? $this->timelineData($event) : [],
            'meta' => $this->meta(
                'Timeline — PLAI COLLECTIVA '.($event->year ?? 2027),
                'Lihat jadwal resmi PLAI COLLECTIVA setelah diumumkan oleh penyelenggara.',
                $event === null ? 'noindex,follow' : 'index,follow',
            ),
        ]);
    }

    public function announcements(): Response
    {
        $event = $this->activeEvent();

        return Inertia::render('public/announcements/Index', [
            'event' => $this->eventData($event),
            'announcements' => $event ? $this->announcementData($event) : [],
            'meta' => $this->meta(
                'Pengumuman — PLAI COLLECTIVA '.($event->year ?? 2027),
                'Informasi dan pengumuman resmi PLAI COLLECTIVA dari penyelenggara.',
                $event === null ? 'noindex,follow' : 'index,follow',
            ),
        ]);
    }

    public function announcement(string $slug): Response
    {
        $event = $this->activeEvent();

        abort_if($event === null, 404);

        $announcement = Announcement::query()
            ->publiclyVisible()
            ->where('event_id', $event->id)
            ->where(function (Builder $query) use ($event): void {
                $query->whereNull('competition_id')
                    ->orWhereHas('competition', fn (Builder $competitionQuery) => $competitionQuery
                        ->publiclyVisible()
                        ->where('event_id', $event->id));
            })
            ->where('slug', $slug)
            ->with(['competition:id,name,slug'])
            ->firstOrFail();

        return Inertia::render('public/announcements/Show', [
            'event' => $this->eventData($event),
            'announcement' => [
                'title' => $announcement->title,
                'slug' => $announcement->slug,
                'content' => $announcement->content,
                'publishedAt' => $this->isoDate($announcement->published_at),
                'competition' => $announcement->competition?->only(['name', 'slug']),
            ],
            'meta' => $this->meta(
                $announcement->title.' — PLAI COLLECTIVA',
                Str::limit(Str::squish($announcement->content), 155),
            ),
        ]);
    }

    private function activeEvent(): ?Event
    {
        return Event::query()
            ->publiclyVisible()
            ->orderByDesc('year')
            ->orderByDesc('id')
            ->first(['id', 'name', 'slug', 'year', 'organizer', 'description', 'venue', 'start_at', 'end_at', 'published_at', 'status']);
    }

    /** @return Builder<Competition> */
    private function publicCompetitions(Event $event): Builder
    {
        return Competition::query()
            ->publiclyVisible()
            ->where('event_id', $event->id)
            ->with(['event:id,year,status,published_at,end_at,registration_privacy_approved', 'requirements:id,competition_id,type,applies_to,is_required,allowed_mime_types,maximum_file_size_kb,group_key,group_option,group_part'])
            ->orderBy('sort_order')
            ->orderBy('name')
            ->select(['id', 'event_id', 'name', 'slug', 'short_description', 'description', 'registration_type', 'registration_fee_idr', 'quota_policy', 'team_size_configured', 'minimum_members_configured', 'eligibility_configured', 'eligible_school_levels', 'duplicate_registration_policy', 'registration_requirements_confirmed', 'maximum_members_includes_leader', 'substitute_limit', 'substitutes_required', 'substitute_documents_required', 'teacher_advisor_required', 'game_id_required', 'server_zone_id_required', 'instrument_roles_required', 'registration_enabled', 'minimum_members', 'maximum_members', 'registration_opens_at', 'registration_closes_at', 'quota', 'competition_starts_at', 'competition_ends_at', 'guidebook_path', 'status', 'sort_order']);
    }

    /** @return array<string, mixed> */
    private function eventData(?Event $event): ?array
    {
        if ($event === null) {
            return null;
        }

        return [
            'name' => $event->name,
            'slug' => $event->slug,
            'year' => $event->year,
            'organizer' => $event->organizer,
            'description' => $event->description,
            'venue' => $event->venue,
            'startsAt' => $this->isoDate($event->start_at),
            'endsAt' => $this->isoDate($event->end_at),
        ];
    }

    /** @return array<string, mixed> */
    private function competitionCard(Competition $competition): array
    {
        $availability = $this->registrationAvailability->forCompetition($competition);

        return [
            'name' => $competition->name,
            'slug' => $competition->slug,
            'shortDescription' => $competition->short_description,
            'status' => $competition->status->value,
            'registrationFeeIdr' => $competition->registration_fee_idr,
            'registrationStatus' => $availability['available'] ? 'Pendaftaran dibuka' : $availability['status'],
            'registrationUnavailableReason' => $availability['reason'],
            'registrationAvailable' => $availability['available'],
            'registrationStartUrl' => $availability['available'] ? route('participant.registrations.start', $competition) : null,
            'registrationOpensAt' => $this->isoDate($competition->registration_opens_at),
            'registrationClosesAt' => $this->isoDate($competition->registration_closes_at),
            'startsAt' => $this->isoDate($competition->competition_starts_at),
            'endsAt' => $this->isoDate($competition->competition_ends_at),
        ];
    }

    /** @return list<array<string, mixed>> */
    private function timelineData(Event $event, ?int $limit = null): array
    {
        $query = Timeline::query()
            ->where('event_id', $event->id)
            ->where(function (Builder $query) use ($event): void {
                $query->whereNull('competition_id')
                    ->orWhereHas('competition', fn (Builder $competitionQuery) => $competitionQuery
                        ->publiclyVisible()
                        ->where('event_id', $event->id));
            })
            ->with('competition:id,name,slug')
            ->orderByRaw('starts_at ASC NULLS LAST')
            ->orderBy('sort_order')
            ->orderBy('title');

        if ($limit !== null) {
            $query->limit($limit);
        }

        return array_values($query->get(['id', 'event_id', 'competition_id', 'title', 'description', 'starts_at', 'ends_at', 'location', 'sort_order'])
            ->map(fn (Timeline $timeline): array => $this->timelineItemData($timeline))
            ->values()
            ->all());
    }

    /** @return array<string, mixed> */
    private function timelineItemData(Timeline $timeline): array
    {
        $startsAt = $timeline->starts_at;
        $endsAt = $timeline->ends_at;
        $jakartaStart = $startsAt?->copy()->setTimezone('Asia/Jakarta');
        $jakartaEnd = $endsAt?->copy()->setTimezone('Asia/Jakarta');
        $dateOnly = $jakartaStart !== null
            && $jakartaStart->format('H:i:s') === '00:00:00'
            && ($jakartaEnd === null || $jakartaEnd->format('H:i:s') === '00:00:00');

        if ($dateOnly) {
            $today = now()->toDateString();
            $startDate = $jakartaStart->toDateString();
            $endDate = $jakartaEnd?->toDateString();
            $status = $startDate > $today
                ? 'upcoming'
                : ($endDate !== null && $endDate < $today
                    ? 'completed'
                    : ($endDate !== null ? 'ongoing' : null));
        } else {
            $now = now()->getTimestamp();
            $startTimestamp = $startsAt?->getTimestamp();
            $endTimestamp = $endsAt?->getTimestamp();
            $status = ($endTimestamp !== null && $endTimestamp < $now)
                ? 'completed'
                : ($startTimestamp !== null && $startTimestamp > $now
                    ? 'upcoming'
                    : ($startTimestamp !== null || $endTimestamp !== null ? 'ongoing' : null));
        }

        return [
            'title' => $timeline->title,
            'description' => $timeline->description,
            'startsAt' => $this->isoDate($timeline->starts_at),
            'endsAt' => $this->isoDate($timeline->ends_at),
            'location' => $timeline->location,
            'status' => $status,
            'dateOnly' => $dateOnly,
            'competition' => $timeline->competition?->only(['name', 'slug']),
        ];
    }

    /** @return list<array<string, mixed>> */
    private function announcementData(Event $event, ?int $limit = null): array
    {
        $query = Announcement::query()
            ->publiclyVisible()
            ->where('event_id', $event->id)
            ->where(function (Builder $query) use ($event): void {
                $query->whereNull('competition_id')
                    ->orWhereHas('competition', fn (Builder $competitionQuery) => $competitionQuery
                        ->publiclyVisible()
                        ->where('event_id', $event->id));
            })
            ->with('competition:id,name,slug')
            ->orderByDesc('published_at')
            ->orderByDesc('id');

        if ($limit !== null) {
            $query->limit($limit);
        }

        return array_values($query->get(['id', 'event_id', 'competition_id', 'title', 'slug', 'content', 'published_at'])
            ->map(fn (Announcement $announcement): array => [
                'title' => $announcement->title,
                'slug' => $announcement->slug,
                'excerpt' => Str::limit(Str::squish($announcement->content), 220),
                'publishedAt' => $this->isoDate($announcement->published_at),
                'competition' => $announcement->competition?->only(['name', 'slug']),
            ])
            ->values()
            ->all());
    }

    private function publicGuidebookUrl(?string $path): ?string
    {
        if ($path === null || $path === '' || str_contains($path, '..') || str_starts_with($path, '/')) {
            return null;
        }

        $disk = Storage::disk('public');

        return $disk->exists($path) ? $disk->url($path) : null;
    }

    private function isoDate(?DateTimeInterface $date): ?string
    {
        return $date?->format(DATE_ATOM);
    }

    /** @return array{title: string, description: string, canonical: string, robots: string} */
    private function meta(string $title, string $description, string $robots = 'index,follow'): array
    {
        return [
            'title' => $title,
            'description' => $description,
            'canonical' => url()->current(),
            'robots' => $robots,
        ];
    }
}
