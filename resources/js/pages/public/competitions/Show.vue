<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { ArrowUpRight, CalendarDays, Users } from '@lucide/vue';
import { computed } from 'vue';
import RegistrationStatus from '@/components/public/RegistrationStatus.vue';
import TimelineItem from '@/components/public/TimelineItem.vue';
import CompetitionCard from '@/components/public/CompetitionCard.vue';
import { competitionIdentity } from '@/lib/competitionIdentity';
import type {
    PublicCompetition,
    PublicEvent,
    PublicMeta,
    PublicTimelineItem,
} from '@/types/public';

type Requirement = {
    name: string;
    description: string | null;
    type: 'document' | 'declaration' | 'information';
    scope: 'registration' | 'member' | 'participant' | 'advisor' | 'substitute';
    required: boolean;
    groupKey: string | null;
    groupOption: string | null;
    groupPart: string | null;
};

type Competition = {
    name: string;
    slug: string;
    shortDescription: string | null;
    description: string | null;
    status: string;
    registrationStatus: string;
    registrationFeeIdr: number;
    registrationAvailable: boolean;
    registrationUnavailableReason: string | null;
    registrationStartUrl: string | null;
    registrationOpensAt: string | null;
    registrationClosesAt: string | null;
    registrationType: 'individual' | 'team' | null;
    minimumMembers: number | null;
    maximumMembers: number | null;
    startsAt: string | null;
    endsAt: string | null;
    competitionStartsAt: string | null;
    competitionEndsAt: string | null;
    requirements: Requirement[];
    guidebookUrl: string | null;
    timelines: PublicTimelineItem[];
};

const props = defineProps<{
    event: PublicEvent | null;
    competition: Competition;
    relatedCompetitions: PublicCompetition[];
    preview?: boolean;
    meta: PublicMeta;
}>();

const dateLabel = (value: string | null): string =>
    value
        ? new Intl.DateTimeFormat('id-ID', {
              dateStyle: 'long',
              timeZone: 'Asia/Jakarta',
          }).format(new Date(value))
        : 'Belum diumumkan';

const identity = computed(() => competitionIdentity(props.competition));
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
        <meta head-key="robots" name="robots" :content="meta.robots" />
    </Head>
    <section
        class="competition-detail-hero"
        :class="`competition-detail-hero--${identity?.artwork ?? 'default'}`"
    >
        <div class="public-container relative z-10">
            <Link href="/competitions" class="public-back-link"
                >← Semua perlombaan</Link
            >
            <div class="competition-detail-hero__grid">
                <div>
                    <p class="public-eyebrow mt-8">
                        {{ identity?.category ?? 'ARENA KOMPETISI' }} · EDISI
                        {{ event?.year ?? 2027 }}
                    </p>
                    <h1
                        class="mt-4 max-w-4xl font-display text-4xl leading-tight text-brand-deep-purple sm:text-6xl"
                    >
                        {{ competition.name }}
                    </h1>
                    <p v-if="identity" class="competition-detail-hero__tagline">
                        {{ identity.invitation }}
                    </p>
                </div>
                <img
                    v-if="identity"
                    class="competition-detail-hero__art"
                    :src="`/images/collectiva/competitions/${identity.artwork}.svg`"
                    :alt="`${competition.name}, ilustrasi kategori ${identity.category}`"
                    width="320"
                    height="176"
                />
            </div>
            <p
                v-if="competition.shortDescription"
                class="mt-5 max-w-3xl text-lg leading-8 text-brand-ink/80"
            >
                {{ competition.shortDescription }}
            </p>
            <div class="mt-7">
                <RegistrationStatus :status="competition.registrationStatus" />
            </div>
            <p v-if="preview" class="preview-badge mt-3">
                Pratinjau kategori · detail resmi menyusul
            </p>
            <p class="mt-3 font-bold">
                Biaya ikut:
                {{
                    competition.registrationFeeIdr === 0
                        ? 'Gratis (Rp0)'
                        : `Rp${competition.registrationFeeIdr.toLocaleString('id-ID')}`
                }}
            </p>
            <div class="competition-detail-facts" aria-label="Ringkasan lomba">
                <span v-if="competition.registrationType">
                    <Users aria-hidden="true" :size="17" />
                    {{
                        competition.registrationType === 'team'
                            ? 'Tim'
                            : 'Individu'
                    }}
                </span>
                <span v-if="competition.competitionStartsAt">
                    <CalendarDays aria-hidden="true" :size="17" />
                    {{ dateLabel(competition.competitionStartsAt) }}
                </span>
            </div>
        </div>
    </section>
    <section class="public-section public-container">
        <div class="detail-grid">
            <article class="prose-event">
                <p v-if="identity" class="public-eyebrow text-brand-purple">
                    {{ identity.discipline }}
                </p>
                <h2>Tentang lomba ini</h2>
                <p v-if="competition.description" class="whitespace-pre-line">
                    {{ competition.description }}
                </p>
                <p v-else>Cerita dan detail lomba ini akan dibagikan segera.</p>
                <div class="mt-9 border-t-2 border-brand-ink/20 pt-7">
                    <h2>Siapa yang bisa ikut?</h2>
                    <ul>
                        <li v-if="competition.registrationType">
                            Format:
                            {{
                                competition.registrationType === 'team'
                                    ? 'Tim'
                                    : 'Individu'
                            }}
                        </li>
                        <li
                            v-if="
                                competition.registrationType === 'team' &&
                                competition.minimumMembers !== null &&
                                competition.maximumMembers !== null
                            "
                        >
                            Jumlah anggota: {{ competition.minimumMembers }}–{{
                                competition.maximumMembers
                            }}
                            orang
                        </li>
                        <li v-if="competition.registrationType === null">
                            Format peserta akan diumumkan setelah dikonfirmasi.
                        </li>
                        <li
                            v-if="
                                competition.registrationType === 'team' &&
                                (competition.minimumMembers === null ||
                                    competition.maximumMembers === null)
                            "
                        >
                            Jumlah anggota tim akan diumumkan setelah
                            dikonfirmasi.
                        </li>
                        <li>
                            Syarat peserta akan ditampilkan setelah dikonfirmasi
                            panitia.
                        </li>
                    </ul>
                </div>
                <div class="mt-9 border-t-2 border-brand-ink/20 pt-7">
                    <h2>Catat tanggalnya!</h2>
                    <div
                        v-if="competition.timelines.length"
                        class="timeline-list mt-5"
                    >
                        <TimelineItem
                            v-for="(item, index) in competition.timelines"
                            :key="`${item.title}-${index}`"
                            :item="item"
                        />
                    </div>
                    <p v-else>Jadwal khusus lomba ini akan diumumkan segera.</p>
                </div>
                <div class="mt-9 border-t-2 border-brand-ink/20 pt-7">
                    <h2>Apa yang perlu disiapkan?</h2>
                    <ul v-if="competition.requirements.length">
                        <li
                            v-for="(
                                requirement, index
                            ) in competition.requirements"
                            :key="`${requirement.name}-${index}`"
                        >
                            <strong>{{ requirement.name }}</strong
                            ><span v-if="requirement.required">{{
                                requirement.groupKey
                                    ? ' · Wajib (opsi alternatif)'
                                    : ' · Wajib'
                            }}</span
                            ><span v-else> · Opsional</span>
                            <span v-if="requirement.description">
                                — {{ requirement.description }}</span
                            >
                            <span
                                v-if="requirement.groupKey"
                                class="block text-xs font-semibold text-brand-deep-purple"
                            >
                                {{
                                    requirement.groupOption === 'combined'
                                        ? 'Opsi gabungan'
                                        : `Opsi terpisah · ${requirement.groupPart === 'pact' ? 'Pakta Integritas' : 'AI Usage Log'}`
                                }}
                            </span>
                        </li>
                    </ul>
                    <p v-else>
                        Daftar berkas dan kebutuhan lainnya menyusul, ya.
                    </p>
                </div>
            </article>
            <aside class="detail-aside">
                <div class="detail-aside__block">
                    <p class="public-eyebrow">STATUS PENDAFTARAN</p>
                    <div class="mt-3">
                        <RegistrationStatus
                            :status="competition.registrationStatus"
                        />
                    </div>
                    <p class="mt-4 text-sm leading-6 text-brand-ink/75">
                        {{
                            competition.registrationUnavailableReason ||
                            'Pendaftaran online belum tersedia.'
                        }}
                    </p>
                    <Link
                        v-if="
                            competition.registrationAvailable &&
                            competition.registrationStartUrl
                        "
                        :href="competition.registrationStartUrl"
                        class="public-button public-button--gold mt-5 w-full justify-center"
                        >Mulai pendaftaran</Link
                    >
                    <p
                        v-if="competition.registrationOpensAt"
                        class="mt-3 text-sm font-semibold"
                    >
                        Dibuka: {{ dateLabel(competition.registrationOpensAt) }}
                    </p>
                    <p
                        v-if="competition.registrationClosesAt"
                        class="mt-2 text-sm font-semibold"
                    >
                        Ditutup:
                        {{ dateLabel(competition.registrationClosesAt) }}
                    </p>
                </div>
                <div class="detail-aside__block">
                    <p class="public-eyebrow">JADWAL KOMPETISI</p>
                    <p class="mt-3 font-bold">
                        Mulai: {{ dateLabel(competition.competitionStartsAt) }}
                    </p>
                    <p class="mt-2 font-bold">
                        Selesai: {{ dateLabel(competition.competitionEndsAt) }}
                    </p>
                </div>
                <a
                    v-if="competition.guidebookUrl"
                    :href="competition.guidebookUrl"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="public-button public-button--gold w-full justify-center"
                    >Buka buku panduan ↗</a
                >
                <p v-else class="text-sm text-brand-ink/65">
                    Buku panduan belum tersedia.
                </p>
            </aside>
        </div>
        <Link href="/competitions" class="public-inline-link mt-10 inline-flex"
            >← Kembali ke perlombaan</Link
        >
    </section>
    <section
        v-if="relatedCompetitions.length"
        class="public-section bg-brand-lavender/55"
    >
        <div class="public-container">
            <h2 class="font-display text-3xl text-brand-deep-purple">
                Kompetisi lainnya
            </h2>
            <div class="mt-8 grid gap-5 md:grid-cols-2 xl:grid-cols-3">
                <CompetitionCard
                    v-for="item in relatedCompetitions"
                    :key="item.slug"
                    :competition="item"
                />
            </div>
        </div>
    </section>
</template>
