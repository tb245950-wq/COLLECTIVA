<?php

namespace Tests\Feature;

use App\Enums\CompetitionStatus;
use App\Enums\EventStatus;
use App\Models\Competition;
use App\Models\Event;
use App\Models\Timeline;
use Database\Seeders\OfficialEventInformationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OfficialEventInformationSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_official_event_information_seeder_is_idempotent_and_keeps_registration_closed(): void
    {
        $seeder = new OfficialEventInformationSeeder;
        $seeder->run();
        $seeder->run();

        $event = Event::query()->where('year', 2027)->sole();

        $this->assertSame(EventStatus::Draft, $event->status);
        $this->assertSame(4, $event->competitions()->count());
        $this->assertSame(14, $event->timelines()->count());
        $this->assertSame(4, $event->competitions()->where('status', CompetitionStatus::Draft)->count());
        $this->assertSame(4, $event->competitions()->whereNull('quota')->count());
        $this->assertSame(4, $event->competitions()->whereNull('registration_opens_at')->count());
        $this->assertSame(1, Timeline::query()->where('event_id', $event->id)->where('title', 'Open Submission dimulai')->count());

        $flaghunt = Competition::query()->where('event_id', $event->id)->where('slug', 'plai-flaghunt')->sole();
        $this->assertSame('2027-01-14', $flaghunt->competition_starts_at?->toDateString());
        $this->assertNull($flaghunt->registration_closes_at);
        $this->assertSame('2027-01-15', $event->competitions()->where('slug', 'plaithon')->sole()->competition_starts_at?->toDateString());
        $this->assertSame('2027-01-16', $event->competitions()->where('slug', 'plai-clash')->sole()->competition_starts_at?->toDateString());
        $this->assertTrue($event->timelines()->where('title', 'Webinar PLAITHON')->exists());
        $this->assertTrue($event->timelines()->where('title', 'Pendaftaran ditutup')->exists());
    }
}
