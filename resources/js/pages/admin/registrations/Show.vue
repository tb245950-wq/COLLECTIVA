<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import AdminLayout from '@/layouts/AdminLayout.vue';
import RegistrationStatusBadge from '@/components/participant/RegistrationStatusBadge.vue';
defineOptions({ layout: AdminLayout });
type Registration = {
    id: number;
    code: string;
    status: string;
    teamName: string | null;
    contactEmail: string | null;
    contactPhone: string | null;
    submittedAt: string | null;
    reviewedAt: string | null;
    reviewNotes: string | null;
    event: { name: string; year: number };
    competition: { id: number; name: string };
    members: {
        id: number;
        name: string;
        school: string | null;
        level: string | null;
        role: string;
    }[];
    documents: {
        id: number;
        requirement: string;
        filename: string;
        size: number;
        mime: string;
        sha256: string | null;
        securityStatus: string;
        uploadStatus: string;
        reviewStatus: string;
        reviewNotes: string | null;
        member: string | null;
        uploadedAt: string | null;
        previewUrl: string | null;
        downloadUrl: string | null;
    }[];
};
const props = defineProps<{
    registration: Registration;
    documentCompleteness: { complete: number; total: number };
    reviewActionsAvailable: boolean;
    revisionActionAvailable: boolean;
    reviewBlockReason: string;
}>();
const revision = useForm({ instructions: '' });
const rejection = useForm({ reason: '' });
function date(value: string | null): string {
    return value
        ? new Intl.DateTimeFormat('id-ID', {
              dateStyle: 'long',
              timeStyle: 'short',
              timeZone: 'Asia/Jakarta',
          }).format(new Date(value))
        : '—';
}
function approve(): void {
    if (
        window.confirm(
            'Setujui pendaftaran ini? Pastikan verifikasi telah selesai.',
        )
    ) {
        useForm({}).post(
            `/admin/registrations/${props.registration.id}/approve`,
        );
    }
}
function reject(): void {
    if (
        window.confirm(
            'Tolak pendaftaran ini? Alasan akan disimpan sebagai catatan internal.',
        )
    ) {
        rejection.post(`/admin/registrations/${props.registration.id}/reject`);
    }
}
function reviewDocument(id: number, status: 'accepted' | 'rejected'): void {
    const notes = window.prompt(
        status === 'accepted'
            ? 'Catatan tinjauan (opsional)'
            : 'Alasan dokumen ditolak (opsional)',
        '',
    );
    if (notes === null) return;
    useForm({ status, notes }).patch(
        `/admin/registrations/${props.registration.id}/documents/${id}/review`,
        { preserveScroll: true },
    );
}
function securityLabel(status: string): string {
    return (
        {
            pending: 'Menunggu pemindaian',
            unavailable: 'Pemindai tidak tersedia',
            failed: 'Pemeriksaan gagal',
            clean: 'Lolos pemindaian',
            quarantined: 'Dikarantina',
        }[status] ?? 'Status tidak diketahui'
    );
}
</script>
<template>
    <Head title="Tinjau Pendaftaran" />
    <section class="space-y-5">
        <header
            class="flex flex-wrap items-start justify-between gap-4 border-2 border-brand-ink bg-white p-5"
        >
            <div>
                <Link href="/admin/registrations" class="underline"
                    >← Kembali ke daftar</Link
                >
                <h1
                    class="mt-2 font-display text-2xl break-all text-brand-deep-purple"
                >
                    Tinjau pendaftaran
                </h1>
                <p class="mt-1 font-mono">{{ registration.code }}</p>
            </div>
            <RegistrationStatusBadge :status="registration.status" />
        </header>
        <div class="grid gap-4 lg:grid-cols-2">
            <section class="border-2 border-brand-ink bg-white p-5">
                <h2 class="font-display text-xl">Informasi pendaftaran</h2>
                <dl class="mt-4 grid gap-3">
                    <div>
                        <dt class="text-sm text-slate-600">Event</dt>
                        <dd class="font-semibold">
                            {{ registration.event.name }} ·
                            {{ registration.event.year }}
                        </dd>
                    </div>
                    <div>
                        <dt class="text-sm text-slate-600">Perlombaan</dt>
                        <dd class="font-semibold">
                            {{ registration.competition.name }}
                        </dd>
                    </div>
                    <div>
                        <dt class="text-sm text-slate-600">Tim</dt>
                        <dd>{{ registration.teamName || 'Individu' }}</dd>
                    </div>
                    <div>
                        <dt class="text-sm text-slate-600">
                            Kontak pendaftaran
                        </dt>
                        <dd>
                            {{ registration.contactEmail || '—' }} ·
                            {{ registration.contactPhone || '—' }}
                        </dd>
                    </div>
                    <div>
                        <dt class="text-sm text-slate-600">Dikirim</dt>
                        <dd>{{ date(registration.submittedAt) }}</dd>
                    </div>
                    <div
                        v-if="
                            registration.reviewNotes &&
                            registration.status === 'revision_required'
                        "
                    >
                        <dt class="text-sm text-slate-600">Instruksi revisi</dt>
                        <dd class="whitespace-pre-wrap">
                            {{ registration.reviewNotes }}
                        </dd>
                    </div>
                </dl>
            </section>
            <section class="border-2 border-brand-ink bg-white p-5">
                <h2 class="font-display text-xl">Peserta/tim</h2>
                <ul class="mt-3 divide-y divide-slate-200">
                    <li
                        v-for="member in registration.members"
                        :key="member.id"
                        class="py-3"
                    >
                        <p class="font-semibold">
                            {{ member.name }}
                            <span class="font-normal"
                                >·
                                {{
                                    member.role === 'leader'
                                        ? 'Ketua'
                                        : 'Anggota'
                                }}</span
                            >
                        </p>
                        <p class="text-sm">
                            {{ member.school || 'Sekolah belum tercatat' }} ·
                            {{
                                member.level?.toUpperCase() ||
                                'Jenjang belum tercatat'
                            }}
                        </p>
                    </li>
                </ul>
            </section>
        </div>
        <section class="border-2 border-brand-ink bg-white p-5">
            <h2 class="font-display text-xl">Dokumen</h2>
            <p class="mt-2 font-semibold" role="status">
                Kelengkapan aman: {{ documentCompleteness.complete }}/{{
                    documentCompleteness.total
                }}
                berkas wajib telah diunggah dan lolos pemeriksaan keamanan.
            </p>
            <p class="mt-1 text-sm text-slate-700">
                Metadata dipisahkan dari hasil tinjauan manual. Berkas tanpa
                hasil pemindaian aman tetap terkunci.
            </p>
            <p v-if="!registration.documents.length" class="mt-3">
                Tidak ada dokumen.
            </p>
            <ul v-else class="mt-3 divide-y divide-slate-200">
                <li
                    v-for="doc in registration.documents"
                    :key="doc.id"
                    class="flex flex-wrap items-center justify-between gap-3 py-3"
                >
                    <div class="min-w-0">
                        <strong>{{ doc.requirement }}</strong>
                        <p class="text-sm break-all">
                            {{ doc.filename }} ·
                            {{ (doc.size / 1024).toFixed(0) }} KB
                        </p>
                        <p v-if="doc.member" class="text-sm">
                            Terkait: {{ doc.member }}
                        </p>
                        <p class="text-sm" role="status">
                            Keamanan: {{ securityLabel(doc.securityStatus) }} ·
                            Tinjauan:
                            {{
                                doc.reviewStatus === 'pending'
                                    ? 'Belum ditinjau'
                                    : doc.reviewStatus === 'accepted'
                                      ? 'Diterima'
                                      : 'Perlu perbaikan'
                            }}
                        </p>
                        <p v-if="doc.sha256" class="font-mono text-xs">
                            SHA-256: {{ doc.sha256 }}
                        </p>
                        <p
                            v-if="doc.reviewNotes"
                            class="text-sm whitespace-pre-wrap"
                        >
                            Catatan: {{ doc.reviewNotes }}
                        </p>
                        <img
                            v-if="
                                doc.previewUrl && doc.mime.startsWith('image/')
                            "
                            :src="doc.previewUrl"
                            :alt="`Pratinjau ${doc.requirement}`"
                            class="mt-3 max-h-80 max-w-full border-2 border-brand-ink object-contain"
                        />
                        <video
                            v-else-if="
                                doc.previewUrl && doc.mime.startsWith('video/')
                            "
                            :src="doc.previewUrl"
                            controls
                            preload="metadata"
                            class="mt-3 max-h-80 max-w-full border-2 border-brand-ink"
                        >
                            Peramban tidak mendukung pemutar video.
                        </video>
                        <a
                            v-if="
                                doc.previewUrl && doc.mime === 'application/pdf'
                            "
                            :href="doc.previewUrl"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="mt-2 inline-flex min-h-10 items-center font-bold underline"
                            >Buka pratinjau PDF</a
                        >
                    </div>
                    <div class="flex flex-wrap gap-2">
                        <a
                            v-if="doc.downloadUrl"
                            :href="doc.downloadUrl"
                            class="min-h-11 border-2 border-brand-ink px-3 py-2 font-bold"
                            >Unduh privat</a
                        >
                        <button
                            v-if="
                                doc.securityStatus === 'clean' &&
                                doc.uploadStatus === 'uploaded'
                            "
                            type="button"
                            class="min-h-11 border-2 border-brand-ink px-3 py-2 font-bold"
                            @click="reviewDocument(doc.id, 'accepted')"
                        >
                            Tandai sesuai
                        </button>
                        <button
                            v-if="
                                doc.securityStatus === 'clean' &&
                                doc.uploadStatus === 'uploaded'
                            "
                            type="button"
                            class="min-h-11 border-2 border-brand-ink px-3 py-2 font-bold"
                            @click="reviewDocument(doc.id, 'rejected')"
                        >
                            Minta perbaikan
                        </button>
                    </div>
                </li>
            </ul>
        </section>
        <section
            v-if="reviewActionsAvailable"
            class="grid gap-4 xl:grid-cols-3"
        >
            <form
                class="border-2 border-brand-ink bg-[#e8f4e9] p-5"
                @submit.prevent="approve"
            >
                <h2 class="font-display text-lg">Setujui</h2>
                <p class="my-3 text-sm">
                    Pastikan kelengkapan data dan dokumen sesuai ketentuan yang
                    disetujui.
                </p>
                <button
                    class="min-h-11 border-2 border-brand-ink bg-white px-3 font-bold"
                >
                    Setujui pendaftaran
                </button>
            </form>
            <form
                v-if="revisionActionAvailable"
                class="border-2 border-brand-ink bg-brand-lavender p-5"
                @submit.prevent="
                    revision.post(
                        `/admin/registrations/${registration.id}/revision`,
                    )
                "
            >
                <h2 class="font-display text-lg">Minta revisi</h2>
                <label class="mt-3 grid gap-1 text-sm font-semibold"
                    >Instruksi untuk peserta<textarea
                        v-model="revision.instructions"
                        class="min-h-28 border-2 border-brand-ink bg-white p-2"
                        minlength="10"
                        maxlength="3000"
                        required
                    />
                </label>
                <p class="text-sm text-red-800">
                    {{ revision.errors.instructions }}
                </p>
                <button
                    class="mt-3 min-h-11 border-2 border-brand-ink bg-white px-3 font-bold"
                >
                    Kirim instruksi revisi
                </button>
            </form>
            <form
                class="border-2 border-brand-ink bg-[#fff0ed] p-5"
                @submit.prevent="reject"
            >
                <h2 class="font-display text-lg">Tolak pendaftaran</h2>
                <label class="mt-3 grid gap-1 text-sm font-semibold"
                    >Alasan (catatan internal)<textarea
                        v-model="rejection.reason"
                        class="min-h-28 border-2 border-brand-ink bg-white p-2"
                        minlength="10"
                        maxlength="3000"
                        required
                    />
                </label>
                <p class="text-sm text-red-800">
                    {{ rejection.errors.reason }}
                </p>
                <button
                    class="mt-3 min-h-11 border-2 border-brand-ink bg-white px-3 font-bold"
                >
                    Tolak pendaftaran
                </button>
            </form>
        </section>
        <p v-else class="border-2 border-brand-ink bg-brand-lavender p-4">
            Tindakan tinjauan saat ini ditahan: {{ reviewBlockReason }}
        </p>
    </section>
</template>
