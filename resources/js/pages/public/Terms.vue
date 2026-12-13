<script setup lang="ts">
import { Head } from '@inertiajs/vue3';

defineProps<{ termsText: string | null; termsVersion: string | null }>();
</script>

<template>
    <Head title="Ketentuan Layanan" />
    <main class="public-container public-section min-h-[60vh]">
        <h1 class="mb-6 text-4xl font-black text-brand-deep-purple">
            Ketentuan Layanan
        </h1>
        <p v-if="termsVersion" class="mb-4 text-sm">Versi {{ termsVersion }}</p>
        <div
            v-if="termsText"
            class="max-w-3xl leading-relaxed whitespace-pre-wrap"
        >
            {{ termsText }}
        </div>
        <div v-else class="max-w-3xl space-y-5 leading-relaxed">
            <p class="font-bold">
                Draf untuk peninjauan panitia dan pihak kampus. Belum disahkan;
                pembuatan akun peserta belum dibuka.
            </p>
            <p>
                PLAI COLLECTIVA 2027 ditujukan bagi peserta SMA, SMK, MA, dan
                sederajat. Pendaftaran gratis. Setiap akun peserta mengikuti
                ketentuan satu tim dan satu lomba per edisi event. Pemilik akun
                bertanggung jawab menjaga akses akunnya dan menyampaikan data
                yang benar.
            </p>
            <p>
                Susunan tim, guru pendamping, dan persyaratan mengikuti
                informasi resmi masing-masing lomba. Tim campuran sekolah
                diperbolehkan. Peserta bertanggung jawab atas dokumen dan tautan
                yang dikirim. Penyalahgunaan sistem, akses tanpa izin, serta
                pengiriman materi berbahaya dilarang.
            </p>
            <p>
                Pengiriman pendaftaran menghasilkan nomor registrasi digital,
                bukan persetujuan otomatis. Panitia melakukan verifikasi manual
                dan dapat meminta revisi sesuai tenggat yang ditetapkan.
                Penarikan atau pembatalan mengikuti prosedur yang diumumkan
                panitia.
            </p>
            <p>
                Jadwal, ketentuan lomba, dan informasi publik dapat diperbarui
                melalui kanal resmi event. Perubahan kebijakan akan diberi versi
                baru; persetujuan lama tidak ditimpa. Publikasi data peserta
                memerlukan dasar dan persetujuan yang sesuai.
            </p>
            <p>
                Baca juga
                <a href="/privacy-policy" class="underline">Kebijakan Privasi</a
                >.
            </p>
        </div>
    </main>
</template>
