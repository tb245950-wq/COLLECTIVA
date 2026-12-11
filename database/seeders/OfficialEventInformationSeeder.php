<?php

namespace Database\Seeders;

use App\Enums\CompetitionStatus;
use App\Enums\EventStatus;
use App\Models\Event;
use App\Models\Timeline;
use Illuminate\Database\Seeder;

class OfficialEventInformationSeeder extends Seeder
{
    public function run(): void
    {
        $event = Event::query()->firstOrCreate(
            ['year' => 2027],
            [
                'name' => 'PLAI COLLECTIVA 2027',
                'slug' => 'plai-collectiva-2027',
                'organizer' => 'Politeknik Artificial Intelligence Budi Mulia Dua',
                'description' => 'PLAI COLLECTIVA 2027 menghadirkan PLAI FLAGHUNT (Capture The Flag), PLAI CLASH (E-Sport), PLAITHON (Hackathon), dan PLAI SONIC (Band) untuk pelajar SMA, SMK, MA, dan sederajat. Informasi tenggat submission, biaya, persyaratan lengkap, dan aturan setiap kompetisi akan diumumkan setelah dikonfirmasi.',
                'venue' => 'Politeknik Artificial Intelligence Budi Mulia Dua',
                'start_at' => '2027-01-14 00:00:00+07:00',
                'end_at' => '2027-01-17 00:00:00+07:00',
                'status' => EventStatus::Draft,
            ],
        );

        $competitionDefinitions = [
            'plai-flaghunt' => [
                'name' => 'PLAI FLAGHUNT',
                'short_description' => 'Kompetisi Capture The Flag (CTF) di bidang keamanan siber.',
                'description' => "Kategori: Capture The Flag (CTF).\n\nRapat teknis dilaksanakan secara luring pada 13 Januari 2027. Peserta membawa perangkat masing-masing. Kompetisi berlangsung pada 14 Januari 2027.\n\nKetentuan lengkap kompetisi akan diumumkan setelah dikonfirmasi penyelenggara.",
                'competition_starts_at' => '2027-01-14 00:00:00+07:00',
                'competition_ends_at' => '2027-01-14 00:00:00+07:00',
                'sort_order' => 1,
            ],
            'plai-clash' => [
                'name' => 'PLAI CLASH',
                'short_description' => 'Kompetisi E-Sport. Judul permainan dan format belum diumumkan.',
                'description' => "Kategori: E-Sport.\n\nRapat teknis daring dilaksanakan pada 12 Januari 2027 di Room 2. Kompetisi berlangsung pada 15 Januari 2027.\n\nJudul permainan, format, dan ketentuan lengkap belum diumumkan.",
                'competition_starts_at' => '2027-01-15 00:00:00+07:00',
                'competition_ends_at' => '2027-01-15 00:00:00+07:00',
                'sort_order' => 2,
            ],
            'plaithon' => [
                'name' => 'PLAITHON',
                'short_description' => 'Kompetisi Hackathon dengan tahap awal pengumpulan proposal.',
                'description' => "Kategori: Hackathon.\n\nTahap awal: pengumpulan proposal. Sepuluh tim terpilih melanjutkan ke tahap pitching. Pengumuman finalis dijadwalkan pada 11 Januari 2027. Rapat teknis daring dilaksanakan pada 12 Januari 2027 di Room 1. Kompetisi berlangsung pada 16 Januari 2027.\n\nTema, kriteria seleksi, dan ketentuan lengkap akan diumumkan setelah dikonfirmasi.",
                'competition_starts_at' => '2027-01-16 00:00:00+07:00',
                'competition_ends_at' => '2027-01-16 00:00:00+07:00',
                'sort_order' => 3,
            ],
            'plai-sonic' => [
                'name' => 'PLAI SONIC',
                'short_description' => 'Kompetisi band dengan tahap awal pengumpulan video rekaman.',
                'description' => "Kategori: Band.\n\nTahap awal: pengumpulan video rekaman. Rekaman dapat dibuat di BMD Music atau secara mandiri. Sepuluh tim terpilih menjadi finalis dan diumumkan pada 11 Januari 2027. Rapat teknis daring dilaksanakan pada 12 Januari 2027 di Room 3. Kompetisi berlangsung pada 17 Januari 2027.\n\nKetentuan teknis rekaman dan kompetisi akan diumumkan setelah dikonfirmasi.",
                'competition_starts_at' => '2027-01-17 00:00:00+07:00',
                'competition_ends_at' => '2027-01-17 00:00:00+07:00',
                'sort_order' => 4,
            ],
        ];

        $competitions = [];
        foreach ($competitionDefinitions as $slug => $definition) {
            $competitions[$slug] = $event->competitions()->firstOrCreate(
                ['slug' => $slug],
                [
                    ...$definition,
                    'status' => CompetitionStatus::Draft,
                ],
            );
        }

        $schedule = [
            [
                'competition' => null,
                'title' => 'Open Submission dimulai',
                'description' => 'Tanggal mulai pengumpulan awal sesuai timeline penyelenggara. Batas akhir belum dikonfirmasi. Ini bukan aktivasi pendaftaran peserta pada website.',
                'starts_at' => '2026-12-10 00:00:00+07:00',
                'ends_at' => null,
                'location' => 'Daring',
                'sort_order' => 1,
            ],
            [
                'competition' => null,
                'title' => 'Pengumuman finalis dan informasi rapat teknis',
                'description' => 'Pengumuman sepuluh tim finalis PLAITHON dan PLAI SONIC, serta informasi rapat teknis untuk kompetisi terkait.',
                'starts_at' => '2027-01-11 00:00:00+07:00',
                'ends_at' => '2027-01-11 00:00:00+07:00',
                'location' => 'Daring',
                'sort_order' => 2,
            ],
            [
                'competition' => 'plaithon',
                'title' => 'Rapat teknis PLAITHON',
                'description' => 'Rapat teknis daring — Room 1.',
                'starts_at' => '2027-01-12 00:00:00+07:00',
                'ends_at' => '2027-01-12 00:00:00+07:00',
                'location' => 'Daring · Room 1',
                'sort_order' => 3,
            ],
            [
                'competition' => 'plai-clash',
                'title' => 'Rapat teknis PLAI CLASH',
                'description' => 'Rapat teknis daring — Room 2. Tautan rapat belum dipublikasikan.',
                'starts_at' => '2027-01-12 00:00:00+07:00',
                'ends_at' => '2027-01-12 00:00:00+07:00',
                'location' => 'Daring · Room 2',
                'sort_order' => 4,
            ],
            [
                'competition' => 'plai-sonic',
                'title' => 'Rapat teknis PLAI SONIC',
                'description' => 'Rapat teknis daring — Room 3. Tautan rapat belum dipublikasikan.',
                'starts_at' => '2027-01-12 00:00:00+07:00',
                'ends_at' => '2027-01-12 00:00:00+07:00',
                'location' => 'Daring · Room 3',
                'sort_order' => 5,
            ],
            [
                'competition' => 'plai-flaghunt',
                'title' => 'Rapat teknis PLAI FLAGHUNT',
                'description' => 'Rapat teknis secara luring. Peserta membawa perangkat masing-masing.',
                'starts_at' => '2027-01-13 00:00:00+07:00',
                'ends_at' => '2027-01-13 00:00:00+07:00',
                'location' => 'Luring · ruang kelas',
                'sort_order' => 6,
            ],
            [
                'competition' => null,
                'title' => 'Upacara pembukaan',
                'description' => 'Pembukaan resmi PLAI COLLECTIVA 2027. Jadwal pada dokumen proposal: 08.00–10.45 WIB.',
                'starts_at' => '2027-01-14 08:00:00+07:00',
                'ends_at' => '2027-01-14 10:45:00+07:00',
                'location' => 'Auditorium PLAI BMD',
                'sort_order' => 7,
            ],
            [
                'competition' => 'plai-flaghunt',
                'title' => 'Kompetisi PLAI FLAGHUNT',
                'description' => 'Kompetisi Capture The Flag (CTF). Waktu mulai dan selesai belum diumumkan.',
                'starts_at' => '2027-01-14 00:00:00+07:00',
                'ends_at' => '2027-01-14 00:00:00+07:00',
                'location' => 'Auditorium PLAI BMD',
                'sort_order' => 8,
            ],
            [
                'competition' => 'plai-clash',
                'title' => 'Kompetisi PLAI CLASH',
                'description' => 'Kompetisi E-Sport. Waktu mulai dan selesai belum diumumkan.',
                'starts_at' => '2027-01-15 00:00:00+07:00',
                'ends_at' => '2027-01-15 00:00:00+07:00',
                'location' => 'Auditorium PLAI BMD',
                'sort_order' => 9,
            ],
            [
                'competition' => 'plaithon',
                'title' => 'Kompetisi PLAITHON',
                'description' => 'Kompetisi Hackathon. Waktu mulai dan selesai belum diumumkan.',
                'starts_at' => '2027-01-16 00:00:00+07:00',
                'ends_at' => '2027-01-16 00:00:00+07:00',
                'location' => 'Auditorium PLAI BMD',
                'sort_order' => 10,
            ],
            [
                'competition' => 'plai-sonic',
                'title' => 'Kompetisi PLAI SONIC',
                'description' => 'Kompetisi Band. Waktu mulai dan selesai belum diumumkan.',
                'starts_at' => '2027-01-17 00:00:00+07:00',
                'ends_at' => '2027-01-17 00:00:00+07:00',
                'location' => 'Auditorium PLAI BMD',
                'sort_order' => 11,
            ],
            [
                'competition' => null,
                'title' => 'Penghargaan dan penutupan',
                'description' => 'Penghargaan bagi pemenang dan penutupan rangkaian kompetisi. Waktu mulai dan selesai belum diumumkan.',
                'starts_at' => '2027-01-17 00:00:00+07:00',
                'ends_at' => '2027-01-17 00:00:00+07:00',
                'location' => 'Auditorium PLAI BMD',
                'sort_order' => 12,
            ],
        ];

        foreach ($schedule as $item) {
            $competition = $item['competition'] === null ? null : $competitions[$item['competition']];
            unset($item['competition']);

            Timeline::query()->firstOrCreate(
                [
                    'event_id' => $event->id,
                    'competition_id' => $competition?->id,
                    'title' => $item['title'],
                ],
                [
                    ...$item,
                    'event_id' => $event->id,
                    'competition_id' => $competition?->id,
                ],
            );
        }
    }
}
