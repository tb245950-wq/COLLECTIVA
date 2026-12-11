<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import SectionHeading from '@/components/public/SectionHeading.vue';
import type { PublicMeta } from '@/types/public';

defineProps<{ meta: PublicMeta }>();

const groups = [
    {
        title: 'Informasi umum',
        items: [
            {
                question: 'Apa itu PLAI COLLECTIVA?',
                answer: 'PLAI COLLECTIVA adalah acara kompetisi tahunan yang diselenggarakan Politeknik Artificial Intelligence Budi Mulia Dua untuk pelajar.',
            },
            {
                question: 'Siapa sasaran pesertanya?',
                answer: 'Acara ini ditujukan bagi pelajar SMA, SMK, MA, dan sederajat. Ketentuan kelayakan untuk setiap kompetisi akan diumumkan penyelenggara.',
            },
            {
                question: 'Apakah pendaftaran berbayar?',
                answer: 'Informasi biaya untuk edisi ini belum dikonfirmasi. Periksa pengumuman resmi sebelum mendaftar.',
            },
        ],
    },
    {
        title: 'Akun peserta',
        items: [
            {
                question: 'Apakah saya perlu membuat akun?',
                answer: 'Akun peserta dan verifikasi email diperlukan untuk menggunakan area pendaftaran ketika pendaftaran kompetisi tersedia.',
            },
            {
                question: 'Bagaimana jika belum dapat masuk?',
                answer: 'Gunakan pemulihan kata sandi atau kirim ulang verifikasi email melalui halaman akun. Jika masih mengalami kendala, pantau kontak resmi yang akan diumumkan.',
            },
        ],
    },
    {
        title: 'Pendaftaran dan perlombaan',
        items: [
            {
                question: 'Kategori apa saja yang diselenggarakan?',
                answer: 'Kategori yang telah diinformasikan adalah PLAI FLAGHUNT (Capture The Flag), PLAITHON (Hackathon), PLAI SONIC (Band), dan PLAI CLASH (Mobile Legends: Bang Bang). Format teknis yang belum dikonfirmasi akan diumumkan panitia.',
            },
            {
                question: 'Kapan pendaftaran dibuka?',
                answer: 'Open Submission direncanakan mulai 10 Desember 2026. Tanggal penutupan masih menunggu konfirmasi dan pengumpulan awal ini tidak berarti pendaftaran melalui website telah dibuka.',
            },
            {
                question: 'Apakah pendaftaran kompetisi sudah dibuka?',
                answer: 'Belum. Pendaftaran tetap ditutup sampai konfigurasi resmi setiap kompetisi diselesaikan dan dipublikasikan.',
            },
            {
                question: 'Apakah lomba individu atau tim?',
                answer: 'Format dan jumlah anggota berbeda sesuai kompetisi dan belum diumumkan untuk semua kategori.',
            },
        ],
    },
    {
        title: 'Dokumen dan verifikasi',
        items: [
            {
                question: 'Dokumen apa yang perlu disiapkan?',
                answer: 'Persyaratan dokumen resmi belum diumumkan. Jangan mengirim dokumen pribadi melalui kanal yang belum dikonfirmasi.',
            },
            {
                question: 'Bagaimana status pendaftaran diverifikasi?',
                answer: 'Jika pendaftaran dibuka, status dan informasi tindak lanjut akan tersedia di akun peserta.',
            },
        ],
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
        <meta head-key="robots" name="robots" :content="meta.robots" />
    </Head>
    <section class="public-page-hero public-page-hero--gold">
        <div class="public-container relative z-10">
            <p class="public-eyebrow">JAWABAN YANG KAMU CARI</p>
            <h1
                class="mt-4 font-display text-5xl text-brand-deep-purple sm:text-7xl"
            >
                Ada yang ingin kamu tanyakan?
            </h1>
            <p class="mt-5 max-w-2xl text-lg leading-8 text-brand-ink/80">
                Kami merangkum informasi yang sudah dikonfirmasi. Hal yang masih
                disiapkan akan diumumkan oleh panitia.
            </p>
        </div>
    </section>
    <div class="public-section public-container space-y-14">
        <section
            v-for="group in groups"
            :key="group.title"
            :aria-label="group.title"
        >
            <SectionHeading
                :eyebrow="group.title.toUpperCase()"
                :title="group.title"
            />
            <div class="faq-list mt-7">
                <details
                    v-for="item in group.items"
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
        </section>
        <p
            class="border-l-4 border-brand-gold bg-brand-lavender/60 p-5 leading-7"
        >
            Informasi resmi akan diterbitkan melalui
            <Link href="/announcements" class="underline underline-offset-4"
                >halaman pengumuman</Link
            >. Untuk pertanyaan yang belum terjawab, silakan kunjungi
            <Link href="/contact" class="underline underline-offset-4"
                >halaman kontak</Link
            >.
        </p>
    </div>
</template>
