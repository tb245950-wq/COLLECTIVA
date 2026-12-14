<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import { ArrowUpRight } from '@lucide/vue';
import AnnouncementCard from '@/components/public/AnnouncementCard.vue';
import ArenaBadge from '@/components/public/home/ArenaBadge.vue';
import BrutalButton from '@/components/public/BrutalButton.vue';
import EventGallery from '@/components/public/EventGallery.vue';
import PartnerShowcase from '@/components/public/PartnerShowcase.vue';
import PercikPose from '@/components/public/PercikPose.vue';
import SectionHeading from '@/components/public/SectionHeading.vue';
import TimelineItem from '@/components/public/TimelineItem.vue';
import type {
    CategoryPreview,
    GalleryPhoto,
    PartnerGroup,
    PublicAnnouncement,
    PublicCompetition,
    PublicEvent,
    PublicMeta,
    PublicTimelineItem,
} from '@/types/public';
import { resolveArenas } from '@/lib/collectiva2027';
import { useHomeMotion } from '@/composables/useHomeMotion';

const homeRoot = ref<HTMLElement | null>(null);

const props = defineProps<{
    event: PublicEvent | null;
    competitions: PublicCompetition[];
    categoryPreviews: CategoryPreview[];
    timelines: PublicTimelineItem[];
    announcements: PublicAnnouncement[];
    partnerGroups: PartnerGroup[];
    gallery: GalleryPhoto[];
    meta: PublicMeta;
}>();
const openCompetition = computed(() =>
    props.competitions.find(
        (c) => c.registrationAvailable && c.registrationStartUrl,
    ),
);
const allFree = computed(
    () =>
        props.competitions.length > 0 &&
        props.competitions.every((item) => item.registrationFeeIdr === 0),
);
const hasSponsorship = computed(() =>
    props.partnerGroups.some((group) =>
        /sponsor|presented by/i.test(group.name),
    ),
);
const hasMediaPartner = computed(() =>
    props.partnerGroups.some((group) => /media partner/i.test(group.name)),
);
const eligibility = computed(() =>
    props.competitions.filter((c) => c.eligibleLevels.length),
);
const arenas = computed(() =>
    resolveArenas(props.competitions, props.categoryPreviews),
);
useHomeMotion(homeRoot);
const date = (value: string) =>
    new Intl.DateTimeFormat('id-ID', {
        dateStyle: 'long',
        timeZone: 'Asia/Jakarta',
    }).format(new Date(value));
const steps = [
    [
        'Pilih perlombaan',
        'Baca ketentuan peserta, format lomba, dan daftar berkas di halaman lomba pilihanmu.',
    ],
    [
        'Buat akun',
        'Buat akun peserta dan verifikasi alamat email agar kamu bisa masuk ke area peserta.',
    ],
    [
        'Bentuk tim',
        'Lengkapi anggota tim dan informasi guru pembimbing sesuai ketentuan lomba.',
    ],
    [
        'Lengkapi persyaratan',
        'Isi persyaratan lomba dan unggah dokumen yang diminta melalui area peserta.',
    ],
    [
        'Kirim pendaftaran',
        'Tinjau data dan kirim pendaftaran untuk diperiksa panitia.',
    ],
    [
        'Pantau status pendaftaran',
        'Lihat nomor pendaftaran dan hasil pemeriksaan di dasbor peserta.',
    ],
];
const faq = computed(() => [
    [
        'Berapa biaya pendaftarannya?',
        allFree.value
            ? 'Semua lomba yang sudah diumumkan bisa kamu ikuti secara gratis.'
            : 'Lihat informasi biaya pada halaman lomba pilihanmu.',
    ],
    [
        'Apakah saya perlu membentuk tim?',
        'Lihat ketentuan lomba pilihanmu. Jumlah anggota dan peran peserta mengikuti aturan masing-masing lomba.',
    ],
    [
        'Apakah unggahan berkas berarti sudah diterima?',
        'Panitia memeriksa pendaftaran setelah kamu mengirimnya. Kamu bisa melihat hasil pemeriksaan di dasbor peserta.',
    ],
]);
</script>
<template>
    <Head :title="meta.title"
        ><meta
            head-key="description"
            name="description"
            :content="meta.description" /><link
            head-key="canonical"
            rel="canonical"
            :href="meta.canonical" /><meta
            head-key="robots"
            name="robots"
            :content="meta.robots" /><meta
            property="og:title"
            :content="meta.title" /><meta
            property="og:description"
            :content="meta.description" /><meta
            property="og:type"
            content="website"
    /></Head>
    <div ref="homeRoot" class="home-festival">
        <section class="festival-cover">
            <div class="public-container">
                <div class="festival-mast">
                    <span>PLAI COLLECTIVA</span
                    ><span v-if="event">EDISI {{ event.year }}</span>
                </div>
                <div class="festival-spread">
                    <div class="min-w-0">
                        <p class="public-eyebrow text-brand-purple">
                            Festival kompetisi pelajar
                        </p>
                        <h1>
                            <span class="festival-headline-line"
                                >Ide besar.</span
                            ><em class="festival-headline-line">Aksi nyata.</em>
                        </h1>
                        <p class="mt-6 max-w-md text-lg leading-relaxed">
                            Dari teka-teki digital sampai panggung musik,
                            temukan ruang untuk mencoba idemu bersama pelajar
                            lain.
                        </p>
                        <div
                            class="mt-7 flex flex-wrap items-center gap-x-6 gap-y-3"
                        >
                            <BrutalButton href="/competitions"
                                >Jelajahi lomba
                                <ArrowUpRight
                                    aria-hidden="true"
                                    :size="17" /></BrutalButton
                            ><a class="festival-link" href="#tentang"
                                >Kenalan dengan COLLECTIVA</a
                            >
                        </div>
                    </div>
                    <div class="cover-art-wrap">
                        <img
                            class="cover-art"
                            src="/images/collectiva/hero/mascot.webp"
                            alt="Dua maskot robot COLLECTIVA menyambut pengunjung"
                            width="1200"
                            height="600"
                            fetchpriority="high"
                        />
                    </div>
                </div>
                <div class="festival-imprint">
                    <span
                        >Politeknik Artificial Intelligence Budi Mulia Dua</span
                    ><span v-if="event?.startsAt"
                        >{{ date(event.startsAt)
                        }}<template
                            v-if="
                                event.endsAt &&
                                date(event.startsAt) !== date(event.endsAt)
                            "
                        >
                            – {{ date(event.endsAt) }}</template
                        ></span
                    ><span v-else-if="!event"
                        >Informasi edisi sedang disiapkan</span
                    >
                </div>
            </div>
        </section>

        <section
            v-if="arenas.length"
            id="arenas"
            class="hf hf-arenas public-section"
            aria-labelledby="arenas-title"
        >
            <div class="public-container">
                <SectionHeading
                    id="arenas-title"
                    eyebrow="Four Arenas Experience"
                    light
                    :title="
                        arenas.length === 4
                            ? 'Satu festival, empat arena.'
                            : 'Temukan arenamu.'
                    "
                    description="Kenali karakter setiap arena dan pilih tantangan yang paling dekat dengan minatmu."
                />
                <div class="hf-arena-grid mt-8">
                    <Link
                        v-for="arena in arenas"
                        :key="arena.slug"
                        :href="arena.detailHref"
                        class="hf-arena"
                        :class="`hf-arena--${arena.key}`"
                        :id="arena.key ? `arena-${arena.key}` : undefined"
                    >
                        <div v-if="arena.key" class="hf-arena__art">
                            <ArenaBadge :arena="arena.key" />
                        </div>
                        <p class="hf-arena__line">{{ arena.category }}</p>
                        <h3 class="hf-arena__name">{{ arena.name }}</h3>
                        <p class="mt-3 max-w-sm text-sm leading-6">
                            {{ arena.description }}
                        </p>
                        <span class="hf-arena__go" aria-hidden="true">↗</span>
                    </Link>
                </div>
            </div>
        </section>
        <div class="festival-strip" aria-hidden="true">
            <span>Berkarya</span> ✳ <span>Berkompetisi</span> ✳
            <span>Berkolaborasi</span>
        </div>

        <section
            id="tentang"
            class="public-section public-container festival-columns"
        >
            <SectionHeading
                eyebrow="Tentang COLLECTIVA"
                title="Bukan cuma soal menang."
            />
            <div>
                <p class="max-w-2xl text-lg leading-8">
                    Di PLAI COLLECTIVA, pelajar bertemu lewat hal yang mereka
                    sukai. Kamu bisa menguji strategi, memainkan aransemen
                    bersama teman, atau mengubah gagasan menjadi karya yang bisa
                    dicoba orang lain.
                </p>
                <Link class="festival-link mt-4 inline-block" href="/about"
                    >Tentang festival</Link
                >
                <dl
                    class="mt-8 grid grid-cols-2 gap-5 border-t border-brand-purple/25 pt-5"
                >
                    <div v-if="competitions.length">
                        <dt class="text-sm">Lomba diumumkan</dt>
                        <dd class="festival-stat">{{ competitions.length }}</dd>
                    </div>
                    <div v-if="allFree">
                        <dt class="text-sm">Biaya pendaftaran</dt>
                        <dd class="festival-stat">Gratis</dd>
                    </div>
                    <div v-if="event?.venue">
                        <dt class="text-sm">Lokasi acara</dt>
                        <dd class="mt-2 font-bold">{{ event.venue }}</dd>
                    </div>
                </dl>
            </div>
        </section>
        <section id="partner" class="public-section bg-brand-lavender/55">
            <div class="public-container">
                <SectionHeading
                    eyebrow="Sponsor, pendukung &amp; mitra"
                    title="Bersama, perjalanan ini lebih besar."
                    description="Kenali pihak yang mendukung PLAI COLLECTIVA."
                />
                <div
                    class="mt-8 grid gap-5 lg:grid-cols-[minmax(0,1.2fr)_minmax(0,1fr)]"
                >
                    <div
                        class="border-2 border-brand-deep-purple bg-white p-6 shadow-brutal sm:p-8"
                    >
                        <h3 class="font-display text-xl text-brand-deep-purple">
                            Supported by
                        </h3>
                        <div class="mt-5 flex justify-center">
                            <img
                                src="/images/collectiva/partners/smp-budi-mulia-dua.png"
                                alt="Logo SMP Budi Mulia Dua"
                                width="757"
                                height="712"
                                loading="lazy"
                                class="h-auto w-52 object-contain sm:w-64"
                            />
                        </div>
                    </div>
                    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-1">
                        <div
                            v-if="!hasSponsorship"
                            class="border-t-4 border-brand-gold bg-white p-5"
                        >
                            <h3
                                class="font-display text-lg text-brand-deep-purple"
                            >
                                Sponsorship
                            </h3>
                            <p class="mt-2 text-sm text-brand-ink/75">
                                Informasi sponsor menyusul.
                            </p>
                        </div>
                        <div
                            v-if="!hasMediaPartner"
                            class="border-t-4 border-brand-purple bg-white p-5"
                        >
                            <h3
                                class="font-display text-lg text-brand-deep-purple"
                            >
                                Media partner
                            </h3>
                            <p class="mt-2 text-sm text-brand-ink/75">
                                Informasi media partner menyusul.
                            </p>
                        </div>
                    </div>
                </div>
                <PartnerShowcase
                    v-if="partnerGroups.length"
                    class="mt-8"
                    :groups="partnerGroups"
                />
            </div>
        </section>

        <section class="public-section bg-brand-deep-purple text-white">
            <div class="public-container festival-columns">
                <div>
                    <SectionHeading
                        eyebrow="Kenapa ikut?"
                        title="Coba peran baru."
                        light
                    />
                    <p class="mt-5 max-w-lg leading-8">
                        Biasanya kamu yang punya ide? Coba juga jadi orang yang
                        mengujinya. Lewat lomba, kamu bisa berlatih membagi
                        peran, mendengar masukan, dan mengambil keputusan
                        bersama.
                    </p>
                </div>
                <div class="border-t border-white/40 pt-5">
                    <h2 class="font-display text-2xl text-brand-gold">
                        Siapa yang bisa ikut?
                    </h2>
                    <p class="mt-4 leading-7">
                        Periksa ketentuan jenjang dan anggota tim untuk lomba
                        pilihanmu.
                    </p>
                    <ul class="mt-4 space-y-2">
                        <li v-for="c in eligibility" :key="c.slug">
                            <Link
                                :href="`/competitions/${encodeURIComponent(c.slug)}`"
                                class="underline"
                                >{{ c.name }}</Link
                            >
                            ·
                            {{
                                c.eligibleLevels
                                    .map((level) =>
                                        level === 'sederajat'
                                            ? level
                                            : level.toUpperCase(),
                                    )
                                    .join(', ')
                            }}
                        </li>
                    </ul>
                    <Link
                        v-if="!eligibility.length"
                        href="/competitions"
                        class="mt-4 inline-block underline"
                        >Lihat ketentuan lomba</Link
                    >
                </div>
            </div>
        </section>

        <section
            v-if="timelines.length"
            class="public-container public-section festival-columns"
        >
            <div>
                <SectionHeading
                    eyebrow="Jadwal acara"
                    title="THE JOURNEY STARTS HERE."
                    description="Catat tanggalnya, persiapkan timmu, dan jadilah bagian dari perjalanan PLAI COLLECTIVA 2027."
                /><Link href="/timeline" class="festival-link mt-5 inline-block"
                    >Jadwal lengkap ↗</Link
                >
                <PercikPose pose="cheerful" class="mt-8 w-full max-w-96" />
            </div>
            <div class="timeline-list">
                <TimelineItem
                    v-for="(item, i) in timelines"
                    :key="i"
                    :item="item"
                    :event-starts-at="event?.startsAt"
                    :event-ends-at="event?.endsAt"
                />
            </div>
        </section>
        <section
            class="public-container public-section festival-columns festival-guide-columns"
        >
            <div class="md:order-2">
                <SectionHeading
                    eyebrow="Panduan peserta"
                    title="Cara Ikutan COLLECTIVA"
                />
                <PercikPose pose="helpful" class="mt-7 w-full max-w-96" />
            </div>
            <div class="md:order-1">
                <div class="space-y-4">
                    <p v-if="allFree">Pendaftaran gratis.</p>
                    <p v-if="eligibility.length">
                        Untuk pelajar SMA/SMK/MA sesuai ketentuan setiap
                        perlombaan.
                    </p>
                    <Link
                        v-if="openCompetition"
                        :href="openCompetition.registrationStartUrl!"
                        class="festival-link inline-block"
                        >Daftar Sekarang ↗</Link
                    >
                    <p v-else>
                        Pendaftaran belum tersedia. Lihat informasi perlombaan
                        dan jadwal resmi terlebih dahulu.
                    </p>
                </div>
                <ol class="festival-steps mt-8">
                    <li v-for="([title, body], i) in steps" :key="title">
                        <span aria-hidden="true">{{
                            String(i + 1).padStart(2, '0')
                        }}</span>
                        <div>
                            <h3>{{ title }}</h3>
                            <p>{{ body }}</p>
                        </div>
                    </li>
                </ol>
            </div>
        </section>
        <EventGallery :photos="gallery" />
        <section
            v-if="announcements.length"
            class="public-section bg-brand-blue/35"
        >
            <div class="public-container">
                <div class="section-row">
                    <SectionHeading title="Kabar dari panitia." /><Link
                        href="/announcements"
                        class="festival-link"
                        >Semua pengumuman ↗</Link
                    >
                </div>
                <div class="mt-9 grid gap-5 md:grid-cols-2 lg:grid-cols-3">
                    <AnnouncementCard
                        v-for="item in announcements"
                        :key="item.slug"
                        :announcement="item"
                    />
                </div>
            </div>
        </section>
        <section
            class="public-section public-container festival-columns items-center"
        >
            <div class="organizer-print">
                <img
                    src="/images/collectiva/branding/plai-gold.png"
                    width="6000"
                    height="6000"
                    alt="Logo PLAI berwarna emas"
                    loading="lazy"
                />
            </div>
            <div>
                <SectionHeading
                    eyebrow="Penyelenggara"
                    title="Politeknik Artificial Intelligence Budi Mulia Dua"
                />
                <p class="mt-5 max-w-xl leading-8">
                    Melalui COLLECTIVA, Politeknik Artificial Intelligence Budi
                    Mulia Dua mempertemukan pelajar dari berbagai sekolah untuk
                    berkarya dan berkompetisi di bidang teknologi, musik, dan
                    esports.
                </p>
                <Link href="/contact" class="festival-link mt-4 inline-block"
                    >Informasi penyelenggara ↗</Link
                >
            </div>
        </section>
        <section class="public-section bg-brand-lavender/40">
            <div class="public-container festival-columns">
                <div>
                    <SectionHeading title="Pertanyaan peserta" /><Link
                        href="/faq"
                        class="festival-link mt-5 inline-block"
                        >Lihat FAQ lengkap</Link
                    >
                </div>
                <div class="faq-list">
                    <details v-for="[q, a] in faq" :key="q" class="faq-item">
                        <summary>
                            {{ q
                            }}<span class="faq-plus" aria-hidden="true">+</span>
                        </summary>
                        <p>{{ a }}</p>
                    </details>
                </div>
            </div>
        </section>
        <section class="public-final-cta">
            <div class="public-container final-cta-content">
                <h2 class="max-w-3xl font-display text-4xl sm:text-6xl">
                    Siap menunjukkan kemampuanmu?
                </h2>
                <BrutalButton
                    :href="
                        openCompetition
                            ? `/competitions/${encodeURIComponent(openCompetition.slug)}`
                            : '/competitions'
                    "
                    tone="light"
                    >{{
                        openCompetition
                            ? 'Lihat lomba yang dibuka'
                            : 'Jelajahi lomba'
                    }}
                    <ArrowUpRight aria-hidden="true" :size="17"
                /></BrutalButton>
            </div>
        </section>
    </div>
</template>
