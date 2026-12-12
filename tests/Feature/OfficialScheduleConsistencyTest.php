<?php

namespace Tests\Feature;

use App\Models\Event;
use Database\Seeders\OfficialEventInformationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

class OfficialScheduleConsistencyTest extends TestCase
{
    use RefreshDatabase;

    /** Approved Grand Design PLAI COLLECTIVA 2027 schedule (slides 4 and 6). */
    private const array OFFICIAL_COMPETITION_DAYS = [
        'plai-flaghunt' => '2027-01-14',
        'plaithon' => '2027-01-15',
        'plai-clash' => '2027-01-16',
        'plai-sonic' => '2027-01-17',
    ];

    /** @return array<string, string> */
    private static function timelineKeys(): array
    {
        return [
            'flaghunt_competition' => 'plai-flaghunt',
            'plaithon_final' => 'plaithon',
            'clash_competition' => 'plai-clash',
            'sonic_final' => 'plai-sonic',
        ];
    }

    public function test_seeded_edition_year_and_competition_days_match_the_approved_schedule(): void
    {
        (new OfficialEventInformationSeeder)->run();

        $event = Event::query()->where('year', 2027)->sole();

        $this->assertSame(2027, (int) $event->year);
        $this->assertSame('2027-01-14', $event->start_at?->setTimezone('Asia/Jakarta')->toDateString());
        $this->assertSame('2027-01-17', $event->end_at?->setTimezone('Asia/Jakarta')->toDateString());

        foreach (self::OFFICIAL_COMPETITION_DAYS as $slug => $day) {
            $competition = $event->competitions()->where('slug', $slug)->sole();
            $this->assertSame($day, $competition->competition_starts_at?->setTimezone('Asia/Jakarta')->toDateString(), "Competition {$slug} start day");
            $this->assertSame($day, $competition->competition_ends_at?->setTimezone('Asia/Jakarta')->toDateString(), "Competition {$slug} end day");
        }

        foreach (self::timelineKeys() as $key => $slug) {
            $item = $event->timelines()->where('sync_key', $key)->sole();
            $this->assertSame(self::OFFICIAL_COMPETITION_DAYS[$slug], $item->starts_at?->setTimezone('Asia/Jakarta')->toDateString(), "Timeline {$key}");
        }
    }

    public function test_official_definitions_never_place_a_2027_competition_in_the_2026_calendar(): void
    {
        $event = OfficialEventInformationSeeder::eventDefinition();
        $this->assertStringStartsWith('2027-', (string) $event['start_at']);
        $this->assertStringStartsWith('2027-', (string) $event['end_at']);

        foreach (OfficialEventInformationSeeder::competitionDefinitions() as $slug => $definition) {
            $this->assertStringStartsWith('2027-', (string) $definition['competition_starts_at'], "Competition {$slug} must stay in the 2027 edition");
            $this->assertStringStartsWith('2027-', (string) $definition['competition_ends_at'], "Competition {$slug} must stay in the 2027 edition");
        }
    }

    public function test_reviewed_synchronization_apply_preserves_the_official_competition_days(): void
    {
        $this->seed(OfficialEventInformationSeeder::class);

        Artisan::call('app:sync-event-information', ['--dry-run' => true]);
        preg_match('/Plan identifier: ([a-f0-9]{64})/', Artisan::output(), $matches);
        $this->assertNotEmpty($matches, 'A reviewed plan identifier must be produced before apply');

        $this->artisan('app:sync-event-information', ['--apply' => true, '--plan' => $matches[1]])->assertSuccessful();

        $event = Event::query()->where('year', 2027)->sole();
        foreach (self::OFFICIAL_COMPETITION_DAYS as $slug => $day) {
            $competition = $event->competitions()->where('slug', $slug)->sole();
            $this->assertSame($day, $competition->competition_starts_at?->setTimezone('Asia/Jakarta')->toDateString(), "Synchronization must keep {$slug} on {$day}");
            $this->assertSame(2027, (int) $competition->competition_starts_at?->setTimezone('Asia/Jakarta')->year);
        }

        foreach (self::timelineKeys() as $key => $slug) {
            $item = $event->timelines()->where('sync_key', $key)->sole();
            $this->assertSame(self::OFFICIAL_COMPETITION_DAYS[$slug], $item->starts_at?->setTimezone('Asia/Jakarta')->toDateString(), "Synchronization must keep timeline {$key}");
        }
    }
}
