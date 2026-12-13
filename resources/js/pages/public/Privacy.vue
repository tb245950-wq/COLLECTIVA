<script setup lang="ts">
import { Head } from '@inertiajs/vue3';

defineProps<{ policyText: string | null; policyVersion: string | null }>();
</script>

<template>
    <Head title="Kebijakan Privasi" />
    <main class="public-container public-section min-h-[60vh]">
        <h1 class="mb-6 text-4xl font-black text-brand-deep-purple">
            Kebijakan Privasi
        </h1>
        <p v-if="policyVersion" class="mb-4 text-sm">
            Versi {{ policyVersion }}
        </p>
        <div
            v-if="policyText"
            class="max-w-3xl leading-relaxed whitespace-pre-wrap"
        >
            {{ policyText }}
        </div>
        <div v-else class="max-w-3xl space-y-5 leading-relaxed">
            <p class="font-bold">
                Draf untuk peninjauan panitia dan pihak kampus. Belum disahkan;
                pembuatan akun peserta belum dibuka.
            </p>
            <p>
                Penyelenggara PLAI COLLECTIVA 2027 adalah Politeknik Artificial
                Intelligence Budi Mulia Dua. Data diproses untuk membuat akun,
                mengelola tim dan pendaftaran, memeriksa persyaratan,
                menyampaikan keputusan panitia, serta menjalankan kegiatan
                event.
            </p>
            <p>
                Data yang diperlukan dapat mencakup identitas dan kontak
                peserta, anggota tim, sekolah atau instansi, guru pendamping,
                pilihan lomba, serta dokumen persyaratan. Data berasal dari
                formulir peserta dan tidak dipublikasikan secara otomatis.
                Kesesuaian data peserta, tim, sekolah, guru pendamping,
                verifikasi, dan seleksi dikelola melalui basis data event.
                Integrasi dengan sistem akademik eksternal belum ditetapkan.
            </p>
            <p>
                Masuk melalui Google memproses identitas akun dan alamat email
                melalui Google OAuth. Pengiriman email transaksional melibatkan
                penyedia SMTP yang ditetapkan pihak kampus. Jadwal publik dapat
                disajikan sebagai kalender tanpa data pribadi peserta.
            </p>
            <p>
                Akses data dibatasi menurut peran. Dokumen disimpan secara
                privat dan diperiksa sebelum diterima. Peserta dapat melihat dan
                memperbaiki data melalui alur revisi yang berlaku; permintaan
                lain terkait akses, koreksi, atau penghapusan ditangani
                pengelola data melalui kanal resmi yang masih menunggu
                penetapan.
            </p>
            <p>
                Data peserta dipertahankan selama event belum ditutup secara
                resmi. Setelah penutupan resmi, cakupan penghapusan atau
                anonimisasi, pengecualian, log, ekspor, dan masa simpan cadangan
                akan mengikuti prosedur yang disahkan. Penutupan pendaftaran
                tidak memulai penghapusan. Dugaan insiden keamanan akan
                ditangani melalui prosedur penyelenggara yang masih perlu
                disahkan.
            </p>
            <p>
                Pemrosesan data peserta anak memerlukan mekanisme persetujuan
                yang sah. Mekanisme tersebut belum disahkan dan pendaftaran
                peserta tetap tertutup.
            </p>
        </div>
    </main>
</template>
