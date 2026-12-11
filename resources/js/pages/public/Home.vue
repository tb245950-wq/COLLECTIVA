<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import AnnouncementCard from '@/components/public/AnnouncementCard.vue';
import BrutalButton from '@/components/public/BrutalButton.vue';
import CompetitionCard from '@/components/public/CompetitionCard.vue';
import EmptyState from '@/components/public/EmptyState.vue';
import SectionHeading from '@/components/public/SectionHeading.vue';
import TimelineItem from '@/components/public/TimelineItem.vue';
import type {
    CategoryPreview,
    PublicAnnouncement,
    PublicCompetition,
    PublicEvent,
    PublicMeta,
    PublicTimelineItem,
} from '@/types/public';

const props = defineProps<{
    event: PublicEvent | null;
    competitions: PublicCompetition[];
    categoryPreviews: CategoryPreview[];
    timelines: PublicTimelineItem[];
    announcements: PublicAnnouncement[];
    meta: PublicMeta;
}>();

const faq = [
    {
        question: 'Apa itu PLAI COLLECTIVA?',
        answer: 'PLAI COLLECTIVA adalah ruang kompetisi dan kolaborasi bagi pelajar yang diselenggarakan oleh Politeknik Artificial Intelligence Budi Mulia Dua.',
    },
    {
        question: 'Apa saja perlombaannya?',
        answer: 'Kategori yang direncanakan meliputi Capture The Flag (CTF), Hackathon, Band, dan E-Sport. Informasi resmi setiap kategori akan ditampilkan setelah dipublikasikan.',
    },
    {
        question: 'Siapa target pesertanya?',
        answer: 'PLAI COLLECTIVA ditujukan bagi pelajar SMA, SMK, MA, dan sederajat. Ketentuan tiap lomba akan diumumkan panitia.',
    },
    {
        question: 'Apakah pendaftaran berbayar?',
        answer: 'Pendaftaran tidak dipungut biaya. Persyaratan setiap lomba akan diumumkan melalui kanal resmi.',
    },
    {
        question: 'Kapan pendaftaran dibuka?',
        answer: 'Open Submission direncanakan mulai 10 Desember 2026. Tanggal penutupan masih menunggu konfirmasi. Pendaftaran melalui website tetap ditutup hingga seluruh aturan resmi disetujui.',
    },
    {
        question: 'Bagaimana cara mengikuti perlombaan?',
        answer: 'Informasi pendaftaran dan panduan tiap perlombaan akan disampaikan setelah persyaratan resminya tersedia.',
    },
];
</script>

<template>
    <Head :title="meta.title">
        <meta
            head-key="description"
            name="description"
            :content="meta.description"
        />
        <link head-key="canonical" rel="canonical" :href="meta.canonical" />
        <meta head-key="og:title" property="og:title" :content="meta.title" />
        <meta
            head-key="og:description"
            property="og:description"
            :content="meta.description"
        />
        <meta head-key="og:type" property="og:type" content="website" />
        <meta head-key="robots" name="robots" :content="meta.robots" />
    </Head>

    <section class="public-hero overflow-hidden">
        <div class="public-container public-hero__grid">
            <div class="relative z-10 py-16 sm:py-20 lg:py-28">
                <p class="public-eyebrow text-brand-gold">
                    PLAI COLLECTIVA · FESTIVAL KOMPETISI PELAJAR ·
                    {{ event?.year ?? 2027 }}
                </p>
                <h1
                    class="mt-5 max-w-4xl font-display text-[clamp(3.1rem,9vw,7.5rem)] leading-[0.94] tracking-[-0.06em] text-white"
                >
                    Ide besar.<br /><span class="text-brand-gold"
                        >Aksi nyata.</span
                    ><span class="hero-year">{{ event?.year ?? 2027 }}</span>
                </h1>
                <p
                    class="mt-7 max-w-xl text-lg leading-8 text-white/85 sm:text-xl"
                >
                    Saatnya tunjukkan kemampuanmu, temukan tantangan baru, dan
                    jadi bagian dari PLAI COLLECTIVA.
                </p>
                <p
                    v-if="!event"
                    class="mt-4 inline-flex border-2 border-white/70 bg-brand-deep-purple/60 px-3 py-2 text-sm font-bold text-white"
                >
                    Informasi edisi 2027 sedang disiapkan.
                </p>
                <div class="mt-8 flex flex-col gap-4 sm:flex-row">
                    <BrutalButton href="/competitions"
                        >Jelajahi lomba
                        <span aria-hidden="true">↗</span></BrutalButton
                    >
                    <BrutalButton href="/about" tone="light"
                        >Kenalan dengan COLLECTIVA</BrutalButton
                    >
                </div>
            </div>
            <div class="public-hero__art" aria-hidden="true">
                <div class="hero-sun"></div>
                <div class="hero-orbit hero-orbit--one"></div>
                <div class="hero-orbit hero-orbit--two"></div>
                <div class="hero-sticker">
                    BERKARYA<br />BERLOMBA<br />BERSAMA
                </div>
                <div class="hero-checker"></div>
                <div class="hero-spark">✳</div>
                <div class="hero-star">✦</div>
                <div class="hero-circle"></div>
            </div>
        </div>
        <div class="hero-bottom-line" aria-hidden="true">
            <span>IDE BERGERAK</span><span>PELAJAR BERKARYA</span
            ><span>{{ event?.year ?? 2027 }}</span>
        </div>
    </section>

    <div
        class="public-marquee"
        aria-label="Berkarya, berkompetisi, berkolaborasi"
    >
        <div class="public-marquee__track" aria-hidden="true">
            BERKARYA <span>✳</span> BERKOMPETISI <span>✳</span> BERKOLABORASI
            <span>✳</span> BERKARYA <span>✳</span> BERTUMBUH
            <span>✳</span> BERSAMA
        </div>
    </div>

    <section id="tentang" class="public-section public-container scroll-mt-24">
        <div class="about-intro">
            <div class="about-label">
                <span class="about-label__mark">01</span
                ><span>TENTANG EVENT</span>
            </div>
            <div>
                <SectionHeading
                    eyebrow="RUANG UNTUK BERKARYA"
                    title="Bakatmu punya panggung."
                />
                <p class="mt-6 max-w-3xl text-lg leading-8 text-brand-ink/80">
                    PLAI COLLECTIVA membuka ruang bagi pelajar untuk menunjukkan
                    kreativitas, mengembangkan kemampuan, mencoba gagasan baru,
                    dan berkolaborasi melalui berbagai kompetisi.
                </p>
                <p
                    v-if="event?.description"
                    class="mt-4 max-w-3xl leading-7 whitespace-pre-line text-brand-ink/80"
                >
                    {{ event.description }}
                </p>
                <Link href="/about" class="public-inline-link mt-6 inline-flex"
                    >Kenali COLLECTIVA <span aria-hidden="true">↗</span></Link
                >
            </div>
        </div>
        <div class="about-stats" aria-label="Informasi acara">
            <div>
                <span class="about-stat__big">04</span
                ><span class="about-stat__label">ARENA KOMPETISI</span>
            </div>
            <div>
                <span class="about-stat__big">SMA</span
                ><span class="about-stat__label">SMK · MA · SEDERAJAT</span>
            </div>
            <div>
                <span class="about-stat__big">GRATIS</span
                ><span class="about-stat__label">BIAYA PENDAFTARAN</span>
            </div>
        </div>
    </section>

    <section
        id="perlombaan"
        class="public-section scroll-mt-20 bg-brand-lavender/55"
    >
        <div class="public-container">
            <div class="section-row">
                <SectionHeading
                    eyebrow="EMPAT PILIHAN, BANYAK CARA BERKARYA"
                    title="Lomba yang bikin penasaran."
                    description="Temukan bidang yang paling kamu suka. Rincian resmi akan hadir setelah tiap lomba dipublikasikan."
                />
                <Link href="/competitions" class="public-inline-link"
                    >Semua perlombaan <span aria-hidden="true">↗</span></Link
                >
            </div>
            <div
                v-if="competitions.length"
                class="mt-10 grid gap-5 md:grid-cols-2 xl:grid-cols-4"
            >
                <CompetitionCard
                    v-for="competition in competitions"
                    :key="competition.slug"
                    :competition="competition"
                />
            </div>
            <div v-else class="mt-10 grid gap-5 md:grid-cols-2 xl:grid-cols-4">
                <CompetitionCard
                    v-for="preview in categoryPreviews"
                    :key="preview.slug"
                    :competition="preview"
                    preview
                />
            </div>
            <p
                v-if="!competitions.length"
                class="mt-5 text-sm font-semibold text-brand-ink/65"
            >
                Pratinjau kategori berdasarkan informasi acara yang telah
                dikonfirmasi. Kartu ini belum menaut ke halaman pendaftaran.
            </p>
        </div>
    </section>

    <section class="public-section public-container">
        <div class="section-row">
            <SectionHeading
                eyebrow="JADWAL RESMI"
                title="Catat tanggal pentingnya."
                description="Ikuti kabar jadwal acara dan momen penting PLAI COLLECTIVA."
            />
            <Link href="/timeline" class="public-inline-link"
                >Lihat timeline <span aria-hidden="true">↗</span></Link
            >
        </div>
        <div v-if="timelines.length" class="timeline-list mt-10">
            <TimelineItem
                v-for="(item, index) in timelines"
                :key="`${item.title}-${index}`"
                :item="item"
            />
        </div>
        <EmptyState
            v-else
            class="mt-10"
            title="Jadwal lengkap akan diumumkan di sini."
            description="Pantau terus, ya. Kami akan menambahkan jadwal setelah panitia membagikan informasi resminya."
        />
    </section>

    <section class="public-section bg-brand-deep-purple text-white">
        <div class="public-container potential-grid">
            <div>
                <SectionHeading
                    eyebrow="COBA HAL BARU"
                    title="Berani mencoba, siap bertumbuh."
                    description="Setiap tantangan memberi ruang untuk belajar, berkarya, dan berkolaborasi."
                    light
                />
            </div>
            <ul class="potential-list">
                <li>
                    <span aria-hidden="true">01</span
                    ><span>Jelajahi minat dan kemampuanmu.</span>
                </li>
                <li>
                    <span aria-hidden="true">02</span
                    ><span>Latih kreativitas lewat tantangan nyata.</span>
                </li>
                <li>
                    <span aria-hidden="true">03</span
                    ><span>Bangun kolaborasi dan pengalaman kompetisi.</span>
                </li>
                <li>
                    <span aria-hidden="true">04</span
                    ><span>Temui pelajar lain dengan semangat yang sama.</span>
                </li>
            </ul>
            <div class="potential-shape" aria-hidden="true">
                <span>COBA<br />BANGUN<br />KARYAMU</span>
            </div>
        </div>
    </section>

    <section class="public-section public-container institution-section">
        <div class="institution-mark" aria-hidden="true">
            <span>PLAI</span><span>COLLECTIVA</span><span>2027</span>
        </div>
        <div>
            <SectionHeading
                eyebrow="PENYELENGGARA"
                title="Kenalan dengan PLAI."
            />
            <h3 class="mt-6 font-display text-2xl text-brand-deep-purple">
                Politeknik Artificial Intelligence Budi Mulia Dua
            </h3>
            <p class="mt-4 max-w-2xl text-base leading-8 text-brand-ink/80">
                Politeknik Artificial Intelligence Budi Mulia Dua
                menyelenggarakan PLAI COLLECTIVA sebagai ruang kompetisi dan
                kolaborasi bagi pelajar.
            </p>
            <p class="mt-4 max-w-2xl text-sm leading-6 text-brand-ink/65">
                Profil institusi lebih lengkap akan ditambahkan setelah materi
                resmi tersedia.
            </p>
        </div>
    </section>

    <section
        v-if="announcements.length"
        class="public-section bg-brand-blue/35"
    >
        <div class="public-container">
            <div class="section-row">
                <SectionHeading
                    eyebrow="KABAR TERBARU"
                    title="Kabar terbaru COLLECTIVA."
                />
                <Link href="/announcements" class="public-inline-link"
                    >Semua pengumuman <span aria-hidden="true">↗</span></Link
                >
            </div>
            <div class="mt-9 grid gap-5 md:grid-cols-2 lg:grid-cols-3">
                <AnnouncementCard
                    v-for="announcement in announcements"
                    :key="announcement.slug"
                    :announcement="announcement"
                />
            </div>
        </div>
    </section>

    <section id="faq" class="public-section public-container scroll-mt-24">
        <div class="faq-grid">
            <SectionHeading
                eyebrow="ADA YANG INGIN DITANYAKAN?"
                title="Ada yang ingin kamu tanyakan?"
                description="Informasi yang belum ditetapkan akan diumumkan secara resmi."
            />
            <div class="faq-list">
                <details
                    v-for="item in faq"
                    :key="item.question"
                    class="faq-item"
                >
                    <summary>
                        {{ item.question
                        }}<span class="faq-plus" aria-hidden="true">+</span>
                    </summary>
                    <p>{{ item.answer }}</p>
                </details>
            </div>
            <Link href="/faq" class="public-inline-link mt-5 inline-flex"
                >Semua pertanyaan <span aria-hidden="true">↗</span></Link
            >
        </div>
    </section>

    <section class="public-final-cta">
        <div class="public-container final-cta-content">
            <div>
                <p class="public-eyebrow">TANTANGAN BARU MENANTIMU</p>
                <h2
                    class="mt-3 max-w-3xl font-display text-4xl leading-tight sm:text-6xl"
                >
                    Siap menemukan tantanganmu?
                </h2>
                <p class="mt-4 max-w-xl text-lg leading-7">
                    Kenali empat arena dan temukan yang paling cocok untukmu.
                </p>
            </div>
            <BrutalButton href="/competitions" tone="light"
                >Lihat Perlombaan
                <span aria-hidden="true">↗</span></BrutalButton
            >
            <div class="final-star" aria-hidden="true">✳</div>
        </div>
    </section>
</template>
