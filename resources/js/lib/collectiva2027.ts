import type {
    CategoryPreview,
    PublicCompetition,
    PublicTimelineItem,
} from '@/types/public';

export type ArenaKey = 'flaghunt' | 'clash' | 'plaithon' | 'sonic';

export type ArenaDisplayItem = {
    key: ArenaKey;
    slug: string;
    code: string;
    name: string;
    category: string;
    worldLabel: string;
    headline: string;
    description: string;
    teamRule: string;
    stageFormat: string;
    scheduleSummary: string;
    specialRequirement: string;
    detailHref: string;
    isPublished: boolean;
    registrationAvailable: boolean;
    registrationStatus: string;
    registrationStartUrl: string | null;
};

export type ParticipationStep = {
    step: string;
    title: string;
    englishLabel: string;
    description: string;
    highlight: string;
};

export type WhyJoinPillar = {
    tag: string;
    title: string;
    body: string;
    context: string;
};

export type JourneyMilestone = {
    id: string;
    dateLabel: string;
    phase: 'preparation' | 'finale';
    title: string;
    description: string;
    location: string;
    badge: string | null;
    isCaution?: boolean;
};

export type FaqEntry = {
    id: string;
    question: string;
    answer: string;
};

export const OFFICIAL_EVENT_FACTS = {
    name: 'PLAI COLLECTIVA 2027',
    year: 2027,
    organizer: 'Politeknik Artificial Intelligence Budi Mulia Dua',
    venue: 'Auditorium PLAI BMD',
    datesLabel: '14–17 Januari 2027',
    eligibility: 'SMA, SMK, MA, dan sederajat',
    feeLabel: 'Gratis (Rp 0) untuk seluruh cabang lomba',
    quotaLabel: 'Kuota pendaftaran tidak terbatas',
    advisorRule: 'Wajib 1 guru pembimbing per tim (terpisah dari kuota siswa)',
} as const;

type ArenaBlueprint = Omit<
    ArenaDisplayItem,
    | 'detailHref'
    | 'isPublished'
    | 'registrationAvailable'
    | 'registrationStatus'
    | 'registrationStartUrl'
> & {
    aliases: string[];
};

const ARENA_BLUEPRINTS: ArenaBlueprint[] = [
    {
        key: 'flaghunt',
        slug: 'plai-flaghunt',
        aliases: ['plai-flaghunt', 'ctf'],
        code: 'ARENA 01 // CYBERSECURITY',
        name: 'PLAI FLAGHUNT',
        category: 'Capture The Flag (CTF)',
        worldLabel: 'Keamanan Siber',
        headline: 'Bongkar celah sistem dan rebut flag secara langsung.',
        description:
            'Uji ketajaman analisis, logika eksploitasi, dan kerja sama tim dalam tantangan keamanan informasi langsung di lokasi kompetisi.',
        teamRule: 'Maksimal 3 peserta + 1 guru pembimbing',
        stageFormat:
            'Langsung bertanding di babak utama (tanpa seleksi berkas awal)',
        scheduleSummary: 'TM Luring 13 Jan 2027 · Kompetisi 14 Jan 2027',
        specialRequirement:
            'Wajib membawa perangkat laptop masing-masing (BYOD)',
    },
    {
        key: 'clash',
        slug: 'plai-clash',
        aliases: ['plai-clash', 'mlbb'],
        code: 'ARENA 02 // ESPORTS 5V5',
        name: 'PLAI CLASH',
        category: 'Esports · Mobile Legends: Bang Bang',
        worldLabel: 'Competitive Gaming',
        headline: 'Adu strategi draft, rotasi, dan kekompakan skuad sekolahmu.',
        description:
            'Pertandingan Mobile Legends: Bang Bang antar tim pelajar. Bawa skuad terbaik sekolahmu dari penyisihan hingga atmosfer panggung Auditorium PLAI BMD.',
        teamRule:
            'Maksimal 5 pemain inti + maks. 1 cadangan + 1 guru pembimbing',
        stageFormat:
            'Langsung bertanding (format bagan menunggu pengumuman resmi)',
        scheduleSummary:
            'TM Daring 12 Jan 2027 (Room 2) · Kompetisi 15 Jan 2027',
        specialRequirement:
            'Wajib mencantumkan Game ID seluruh pemain saat pendaftaran',
    },
    {
        key: 'plaithon',
        slug: 'plaithon',
        aliases: ['plaithon', 'hackathon'],
        code: 'ARENA 03 // TECH & INNOVATION',
        name: 'PLAITHON',
        category: 'Hackathon · Inovasi Teknologi',
        worldLabel: 'Teknologi & Solusi',
        headline:
            'Rancang solusi teknologi nyata dan presentasikan di depan juri.',
        description:
            'Berangkat dari masalah nyata, susun gagasan solusi dalam proposal inovasi, lalu perjuangkan tempat di 10 tim finalis untuk sesi pitching langsung.',
        teamRule: 'Maksimal 5 peserta + 1 guru pembimbing',
        stageFormat: 'Seleksi Proposal Inovasi menuju Top 10 Finalis Pitching',
        scheduleSummary:
            'Finalis 11 Jan · TM Daring 12 Jan · Pitching 16 Jan 2027',
        specialRequirement:
            'Proposal Inovasi (PDF), Pakta Integritas, dan AI Usage Log',
    },
    {
        key: 'sonic',
        slug: 'plai-sonic',
        aliases: ['plai-sonic', 'band'],
        code: 'ARENA 04 // LIVE MUSIC',
        name: 'PLAI SONIC',
        category: 'Band Competition',
        worldLabel: 'Musik & Penampilan',
        headline: 'Dari rekaman audisi sampai gebrakan panggung live final.',
        description:
            'Kirimkan video penampilan band terbaik sekolahmu. Sepuluh band terpilih akan tampil langsung membawakan aransemen mereka di panggung utama.',
        teamRule: 'Formasi anggota fleksibel (1 ketua tim) + 1 guru pembimbing',
        stageFormat: 'Audisi Video Penampilan menuju Top 10 Live Final',
        scheduleSummary:
            'Finalis 11 Jan · TM Daring 12 Jan · Final Panggung 17 Jan 2027',
        specialRequirement:
            'Wajib isi peran instrumen tiap anggota & unggah video (MP4/MOV, mandiri atau BMD Music)',
    },
];

export function resolveArenas(
    competitions: PublicCompetition[],
    _previews: CategoryPreview[],
): ArenaDisplayItem[] {
    if (!competitions.length) {
        return ARENA_BLUEPRINTS.map(({ aliases: _aliases, ...blueprint }) => ({
            ...blueprint,
            detailHref: '/competitions',
            isPublished: false,
            registrationAvailable: false,
            registrationStatus: 'Pendaftaran website belum diaktifkan',
            registrationStartUrl: null,
        }));
    }

    const matchedSlugs = new Set<string>();

    const mapped = ARENA_BLUEPRINTS.map(({ aliases, ...blueprint }) => {
        const match = competitions.find((item) =>
            aliases.includes(item.slug.toLowerCase()),
        );

        if (!match) {
            return {
                ...blueprint,
                detailHref: '/competitions',
                isPublished: false,
                registrationAvailable: false,
                registrationStatus: 'Menunggu publikasi cabang',
                registrationStartUrl: null,
            };
        }

        matchedSlugs.add(match.slug);

        return {
            ...blueprint,
            slug: match.slug,
            name: match.name || blueprint.name,
            description: match.shortDescription || blueprint.description,
            detailHref: `/competitions/${encodeURIComponent(match.slug)}`,
            isPublished: true,
            registrationAvailable: match.registrationAvailable,
            registrationStatus:
                match.registrationStatus || 'Pendaftaran belum diaktifkan',
            registrationStartUrl: match.registrationStartUrl,
        };
    });

    const extras = competitions
        .filter((item) => !matchedSlugs.has(item.slug))
        .map<ArenaDisplayItem>((item, idx) => ({
            key: (['flaghunt', 'clash', 'plaithon', 'sonic'] as const)[idx % 4],
            slug: item.slug,
            code: `ARENA 0${5 + idx} // OFFICIAL`,
            name: item.name,
            category: 'Cabang Kompetisi Resmi',
            worldLabel: 'PLAI COLLECTIVA',
            headline: item.name,
            description:
                item.shortDescription ||
                'Informasi cabang lomba mengikuti ketentuan resmi penyelenggara.',
            teamRule: 'Wajib mencantumkan 1 guru pembimbing',
            stageFormat: 'Mengikuti panduan resmi cabang lomba',
            scheduleSummary: '14–17 Januari 2027 · Auditorium PLAI BMD',
            specialRequirement: 'Dokumen identitas siswa dan guru pembimbing',
            detailHref: `/competitions/${encodeURIComponent(item.slug)}`,
            isPublished: true,
            registrationAvailable: item.registrationAvailable,
            registrationStatus: item.registrationStatus,
            registrationStartUrl: item.registrationStartUrl,
        }));

    return [...mapped, ...extras];
}

export const WHY_JOIN_PILLARS: WhyJoinPillar[] = [
    {
        tag: 'UJI KEMAMPUAN NYATA',
        title: 'Ukur sejauh mana skill yang selama ini kamu kulik sendiri.',
        body: 'Belajar ngoding malam-malam, latihan mekanik bareng skuad, atau ngulik aransemen di studio bakal terasa beda saat diuji langsung di hadapan lawan dari sekolah lain.',
        context:
            'Tantangan dirancang sesuai bidang: keamanan siber, turnamen 5v5, inovasi produk, dan panggung live.',
    },
    {
        tag: 'SOLID BARENG TIM SEKOLAH',
        title: 'Bawa nama sekolah bareng teman satu visi dan guru pembimbing.',
        body: 'Setiap cabang dirancang untuk kolaborasi tim bersama satu guru pembimbing resmi dari sekolahmu. Kamu belajar membagi peran, menyusun taktik, dan mengambil keputusan di bawah tekanan waktu.',
        context:
            'Terbuka bagi pelajar SMA, SMK, MA, dan sederajat tanpa biaya pendaftaran.',
    },
    {
        tag: 'DARI IDE KE KARYA TERUJI',
        title: 'Ubah konsep mentah jadi sesuatu yang benar-benar bisa dipresentasikan.',
        body: 'Mulai dari menyusun proposal inovasi di PLAITHON, merekam karya penampilan di PLAI SONIC, sampai memecahkan kasus keamanan di PLAI FLAGHUNT, kamu pulang membawa pengalaman membangun karya utuh.',
        context:
            'Proses seleksi hingga hari puncak berlangsung terstruktur di satu platform resmi.',
    },
    {
        tag: 'ATMOSFER EMPAT DUNIA',
        title: 'Bertemu pelajar kreatif lintas bidang di satu panggung kampus AI.',
        body: 'Selama empat hari di Auditorium PLAI BMD, penggemar keamanan siber, pemain esports, perancang teknologi, dan musisi pelajar berkumpul dalam satu festival kompetisi.',
        context:
            'Diselenggarakan langsung oleh Politeknik Artificial Intelligence Budi Mulia Dua.',
    },
];

export const PARTICIPATION_STEPS: ParticipationStep[] = [
    {
        step: '01',
        title: 'Buat Akun Peserta',
        englishLabel: 'Create Your Account',
        description:
            'Daftarkan akun menggunakan email aktif melalui portal website resmi PLAI COLLECTIVA, lalu selesaikan verifikasi email.',
        highlight:
            'Satu akun terverifikasi menjadi pusat pengelolaan pendaftaran tim.',
    },
    {
        step: '02',
        title: 'Pilih Cabang Lomba',
        englishLabel: 'Choose Your Competition',
        description:
            'Tentukan arena yang ingin diikuti bersama timmu, kemudian isi profil sekolah, jenjang (SMA/SMK/MA/sederajat), dan kontak WhatsApp aktif.',
        highlight:
            'Biaya pendaftaran Rp 0 untuk seluruh cabang tanpa kuota batas pendaftar.',
    },
    {
        step: '03',
        title: 'Lengkapi Data & Dokumen',
        englishLabel: 'Complete Your Registration',
        description:
            'Masukkan data ketua serta anggota (nama lengkap & NISN), cantumkan 1 guru pembimbing (nama & NIP), lalu unggah berkas wajib sesuai cabang.',
        highlight:
            'Setiap tim dari seluruh cabang lomba wajib mencantumkan satu guru pembimbing.',
    },
    {
        step: '04',
        title: 'Pantau Status Pendaftaran',
        englishLabel: 'Track Your Application',
        description:
            'Cek status pemeriksaan berkas secara berkala di dashboard peserta dan segera perbarui dokumen apabila panitia meminta revisi.',
        highlight:
            'Seluruh progres tercatat rapi tanpa perlu mengisi Google Forms berulang kali.',
    },
];

export const OFFICIAL_JOURNEY_MILESTONES: JourneyMilestone[] = [
    {
        id: 'open-submission',
        dateLabel: '10 Desember 2026',
        phase: 'preparation',
        title: 'Open Submission dimulai (Linimasa Rencana)',
        description:
            'Tanggal awal pengumpulan pada jadwal rencana penyelenggara. Tanggal penutupan belum dikonfirmasi, dan portal pendaftaran peserta di website saat ini belum diaktifkan.',
        location: 'Daring · Menunggu aktivasi pendaftaran resmi',
        badge: 'Status Website: Belum Aktif',
        isCaution: true,
    },
    {
        id: 'finalist-announcement',
        dateLabel: '11 Januari 2027',
        phase: 'preparation',
        title: 'Pengumuman Finalis & Informasi Technical Meeting',
        description:
            'Pengumuman 10 tim finalis PLAITHON dan 10 tim finalis PLAI SONIC, disertai pembagian informasi Technical Meeting seluruh cabang.',
        location: 'Daring · Kanal Resmi Website',
        badge: 'Top 10 PLAITHON & PLAI SONIC',
    },
    {
        id: 'tm-online',
        dateLabel: '12 Januari 2027',
        phase: 'preparation',
        title: 'Technical Meeting Daring',
        description:
            'Penjelasan teknis pelaksanaan kompetisi secara daring: Room 1 untuk PLAITHON, Room 2 untuk PLAI CLASH, dan Room 3 untuk PLAI SONIC.',
        location: 'Daring · Room 1, Room 2 & Room 3',
        badge: '3 Cabang Lomba',
    },
    {
        id: 'tm-flaghunt',
        dateLabel: '13 Januari 2027',
        phase: 'preparation',
        title: 'Technical Meeting PLAI FLAGHUNT Secara Luring',
        description:
            'Sesi pengarahan teknis dan kesiapan perangkat langsung di lokasi. Peserta wajib membawa laptop masing-masing.',
        location: 'Luring · Ruang Kelas PLAI BMD',
        badge: 'Wajib Bawa Perangkat (BYOD)',
    },
    {
        id: 'day-1-flaghunt',
        dateLabel: '14 Januari 2027',
        phase: 'finale',
        title: 'Upacara Pembukaan & Kompetisi PLAI FLAGHUNT',
        description:
            'Upacara pembukaan resmi pukul 08.00–10.45 WIB dilanjutkan pertandingan keamanan siber Capture The Flag.',
        location: 'Auditorium PLAI BMD',
        badge: 'Hari 01 · Pembukaan & CTF',
    },
    {
        id: 'day-2-clash',
        dateLabel: '15 Januari 2027',
        phase: 'finale',
        title: 'Kompetisi PLAI CLASH',
        description:
            'Pertandingan esports Mobile Legends: Bang Bang antar skuad pelajar di arena utama.',
        location: 'Auditorium PLAI BMD',
        badge: 'Hari 02 · Esports MLBB',
    },
    {
        id: 'day-3-plaithon',
        dateLabel: '16 Januari 2027',
        phase: 'finale',
        title: 'Kompetisi PLAITHON (Babak Pitching)',
        description:
            'Sepuluh tim finalis Hackathon mempresentasikan solusi inovasi mereka langsung di hadapan dewan juri.',
        location: 'Auditorium PLAI BMD',
        badge: 'Hari 03 · Hackathon Pitching',
    },
    {
        id: 'day-4-sonic-closing',
        dateLabel: '17 Januari 2027',
        phase: 'finale',
        title: 'Kompetisi PLAI SONIC, Awarding & Closing',
        description:
            'Penampilan panggung 10 band finalis PLAI SONIC yang ditutup dengan sesi penganugerahan penghargaan dan penutupan resmi.',
        location: 'Auditorium PLAI BMD',
        badge: 'Hari 04 · Live Band & Penutupan',
    },
];

export function resolveJourneyMilestones(
    timelines: PublicTimelineItem[],
    hasActiveRegistration: boolean,
): JourneyMilestone[] {
    if (timelines.length >= 6) {
        const formatIdDate = (iso: string | null): string =>
            iso
                ? new Intl.DateTimeFormat('id-ID', {
                      dateStyle: 'long',
                      timeZone: 'Asia/Jakarta',
                  }).format(new Date(iso))
                : 'Menunggu konfirmasi';

        return timelines.map((item, index) => {
            const lowerTitle = item.title.toLowerCase();
            const isOpenSub = lowerTitle.includes('open submission');
            const isFinale =
                (item.location ?? '').toLowerCase().includes('auditorium') ||
                lowerTitle.includes('pembukaan') ||
                lowerTitle.includes('kompetisi') ||
                lowerTitle.includes('penutupan');

            return {
                id: `tl-${index}`,
                dateLabel: formatIdDate(item.startsAt),
                phase: isFinale ? 'finale' : 'preparation',
                title: item.title,
                description:
                    item.description ||
                    'Mengikuti jadwal resmi penyelenggara PLAI COLLECTIVA 2027.',
                location: item.location || 'Lokasi sesuai pengumuman resmi',
                badge:
                    isOpenSub && !hasActiveRegistration
                        ? 'Pendaftaran Website Belum Aktif'
                        : (item.competition?.name ?? null),
                isCaution: isOpenSub && !hasActiveRegistration,
            };
        });
    }

    if (!hasActiveRegistration) {
        return OFFICIAL_JOURNEY_MILESTONES;
    }

    return OFFICIAL_JOURNEY_MILESTONES.map((item) =>
        item.id === 'open-submission'
            ? {
                  ...item,
                  title: 'Open Submission & Pendaftaran Daring',
                  description:
                      'Pendaftaran peserta dilakukan secara terpusat melalui website resmi PLAI COLLECTIVA. Tanggal penutupan pendaftaran mengikuti pengumuman resmi panitia.',
                  location: 'Daring · Portal Resmi PLAI COLLECTIVA',
                  badge: 'Pendaftaran Aktif',
                  isCaution: false,
              }
            : item,
    );
}

export const OFFICIAL_FAQ_ITEMS: FaqEntry[] = [
    {
        id: 'faq-eligibility',
        question: 'Siapa saja yang bisa mengikuti PLAI COLLECTIVA 2027?',
        answer: 'Seluruh cabang lomba terbuka untuk pelajar aktif tingkat SMA, SMK, MA, dan jenjang pendidikan sederajat. Ketentuan teknis jumlah minimal anggota tiap cabang akan diumumkan setelah dikonfirmasi resmi oleh panitia.',
    },
    {
        id: 'faq-fee',
        question: 'Apakah pendaftaran lomba dipungut biaya?',
        answer: 'Gratis (Rp 0) untuk seluruh cabang lomba, baik PLAI FLAGHUNT, PLAI CLASH, PLAITHON, maupun PLAI SONIC. Tidak ada tahap pembayaran atau unggah bukti transfer, dan kapasitas pendaftaran awal tidak dibatasi kuota.',
    },
    {
        id: 'faq-advisor',
        question: 'Apakah setiap tim wajib memiliki guru pembimbing?',
        answer: 'Ya, wajib. Setiap tim di seluruh cabang lomba harus mencantumkan 1 guru pembimbing resmi dari sekolah (lengkap dengan data nama, NIP, dan pas foto). Guru pembimbing tercatat terpisah sehingga tidak mengurangi batas jumlah siswa dalam tim.',
    },
    {
        id: 'faq-choose',
        question: 'Bagaimana cara memilih cabang lomba yang tepat untuk timku?',
        answer: 'Sesuaikan dengan minat dan kekuatan skuadmu: pilih PLAI FLAGHUNT (maks. 3 peserta, bawa laptop sendiri) untuk tantangan keamanan siber CTF, PLAI CLASH (5 inti + maks. 1 cadangan) untuk turnamen Mobile Legends: Bang Bang, PLAITHON (maks. 5 peserta) untuk merancang proposal dan pitching inovasi teknologi, atau PLAI SONIC (formasi fleksibel) untuk kompetisi band dari audisi video hingga panggung live.',
    },
    {
        id: 'faq-process',
        question:
            'Bagaimana proses pendaftarannya dan apakah sudah dibuka sekarang?',
        answer: 'Seluruh pendaftaran dilakukan terpusat di website ini melalui empat tahap: pembuatan akun terverifikasi, pemilihan lomba, pengisian data tim beserta guru pembimbing dan dokumen, lalu pemantauan verifikasi di dashboard. Saat ini portal pendaftaran peserta di website belum diaktifkan karena masih menunggu pengesahan aturan teknis final dari penyelenggara.',
    },
    {
        id: 'faq-documents',
        question: 'Apa saja dokumen yang perlu dipersiapkan sejak awal?',
        answer: 'Untuk seluruh cabang, siapkan Kartu Identitas Siswa (PDF/JPEG/PNG) serta Pas Foto Peserta dan Pas Foto Guru Pembimbing (JPEG/PNG), ditambah NISN peserta dan NIP guru pembimbing. Khusus PLAITHON membutuhkan Proposal Inovasi, Pakta Integritas, dan AI Usage Log (PDF); khusus PLAI SONIC membutuhkan Video Penampilan Band (MP4/MOV) dan daftar peran instrumen; khusus PLAI CLASH membutuhkan Game ID tiap pemain.',
    },
];
