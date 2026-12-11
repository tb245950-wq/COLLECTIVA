<script setup lang="ts">
import '../../../css/home.css';
import { Head, Link } from '@inertiajs/vue3';
import { computed, useTemplateRef } from 'vue';
import ArenaBadge from '@/components/public/home/ArenaBadge.vue';
import BrutalButton from '@/components/public/BrutalButton.vue';
import { useHomeMotion } from '@/composables/useHomeMotion';
import { OFFICIAL_EVENT_FACTS, resolveArenas } from '@/lib/collectiva2027';
import type { ArenaKey } from '@/lib/collectiva2027';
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

const homeRoot = useTemplateRef<HTMLElement>('homeRoot');
useHomeMotion(homeRoot);

const eventYear = computed(
    () => props.event?.year ?? OFFICIAL_EVENT_FACTS.year,
);

const arenas = computed(() =>
    resolveArenas(props.competitions, props.categoryPreviews),
);

// Registration follows the backend flags only, never an assumed date.
const anyRegistrationOpen = computed(() =>
    props.competitions.some(
        (c) => c.registrationAvailable && Boolean(c.registrationStartUrl),
    ),
);

const primaryCta = computed(() =>
    anyRegistrationOpen.value
        ? { label: 'Daftar Sekarang', href: '/competitions' }
        : { label: 'Pilih Arenamu', href: '#arena' },
);

// Homepage copy stays short on purpose. Full rules live on the detail pages.
const ARENA_COPY: Record<ArenaKey, { line: string; date: string }> = {
    flaghunt: {
        line: 'Bongkar celah, rebut flag. Adu logika dan kerja tim di lomba keamanan siber.',
        date: '14',
    },
    clash: {
        line: 'Lima pemain, satu arena. Bawa strategi Mobile Legends sekolahmu.',
        date: '15',
    },
    plaithon: {
        line: 'Dari masalah nyata jadi solusi teknologi. Pitching idemu di depan juri.',
        date: '16',
    },
    sonic: {
        line: 'Bawa band sekolahmu naik panggung Auditorium PLAI BMD.',
        date: '17',
    },
};

const arenaByKey = (key: ArenaKey) =>
    arenas.value.find((a) => a.key === key) ?? arenas.value[0];

const dateStrip = computed(() =>
    (['flaghunt', 'clash', 'plaithon', 'sonic'] as const).map((key) => ({
        key,
        day: ARENA_COPY[key].date,
        name: arenaByKey(key).name,
    })),
);

const heroObjects: { key: ArenaKey; cls: string; depth: number }[] = [
    { key: 'flaghunt', cls: 'hero-obj--a', depth: 26 },
    { key: 'clash', cls: 'hero-obj--b', depth: 38 },
    { key: 'plaithon', cls: 'hero-obj--c', depth: 18 },
    { key: 'sonic', cls: 'hero-obj--d', depth: 32 },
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

    <div ref="homeRoot" class="hf">
        <!-- 01 HERO -->
        <section class="hf-hero" aria-labelledby="hero-heading" data-hero-root>
            <div class="public-container hf-hero__layout">
                <div class="hf-hero__copy">
                    <p class="hf-hero__label" data-hero="label">
                        PLAI COLLECTIVA {{ eventYear }}
                    </p>

                    <h1 id="hero-heading" class="hf-hero__title">
                        <span class="hf-mask"
                            ><span class="hf-mask__in" data-hero="line"
                                >Empat Arena.</span
                            ></span
                        >
                        <span class="hf-mask"
                            ><span class="hf-mask__in" data-hero="line"
                                >Satu Panggung.</span
                            ></span
                        >
                        <span class="hf-mask"
                            ><span
                                class="hf-mask__in hf-hero__accent"
                                data-hero="line"
                                >Momenmu.</span
                            ></span
                        >
                    </h1>

                    <p class="hf-hero__sub" data-hero="sub">
                        Lomba untuk pelajar SMA, SMK, dan MA. Retas, tanding,
                        bikin, atau manggung. Pilih satu, ajak timmu.
                    </p>

                    <p class="hf-hero__meta" data-hero="sub">
                        <span>14–17 Januari 2027</span>
                        <span>Auditorium PLAI BMD</span>
                        <strong>Gratis semua cabang</strong>
                    </p>

                    <div class="hf-hero__actions">
                        <div data-hero="cta">
                            <BrutalButton
                                :href="primaryCta.href"
                                tone="gold"
                                size="lg"
                            >
                                <span>{{ primaryCta.label }}</span>
                            </BrutalButton>
                        </div>
                        <div data-hero="cta">
                            <BrutalButton
                                href="#jadwal"
                                tone="ghost-light"
                                size="lg"
                            >
                                <span>Lihat Jadwal</span>
                            </BrutalButton>
                        </div>
                    </div>

                    <p
                        v-if="!anyRegistrationOpen"
                        class="hf-hero__status"
                        data-hero="cta"
                        role="status"
                    >
                        Pendaftaran di website belum dibuka.
                        <Link href="/announcements">Pantau pengumuman</Link>
                    </p>
                </div>

                <div class="hf-art" aria-hidden="true">
                    <svg
                        class="hf-art__ring"
                        viewBox="0 0 200 200"
                        fill="none"
                        data-hero="ring"
                    >
                        <circle
                            cx="100"
                            cy="100"
                            r="96"
                            stroke="#b5e8f2"
                            stroke-opacity=".55"
                            stroke-width="1.5"
                            stroke-dasharray="3 9"
                            stroke-linecap="round"
                        />
                    </svg>

                    <div class="hf-art__emblem" data-hero="emblem">
                        <svg viewBox="0 0 200 200" fill="none">
                            <polygon
                                points="100,6 194,100 100,194 6,100"
                                fill="#fbb83b"
                                stroke="#22353b"
                                stroke-width="3"
                            />
                            <polygon
                                points="100,30 170,100 100,170 30,100"
                                fill="none"
                                stroke="#22353b"
                                stroke-width="2"
                                stroke-dasharray="4 6"
                            />
                            <text
                                x="100"
                                y="98"
                                text-anchor="middle"
                                font-family="var(--font-display)"
                                font-size="30"
                                fill="#37265f"
                            >
                                PLAI
                            </text>
                            <text
                                x="100"
                                y="128"
                                text-anchor="middle"
                                font-family="var(--font-display)"
                                font-size="26"
                                fill="#8f1eae"
                            >
                                {{ eventYear }}
                            </text>
                        </svg>
                    </div>

                    <div
                        v-for="obj in heroObjects"
                        :key="obj.key"
                        class="hf-art__layer"
                        :class="obj.cls"
                        :data-depth="obj.depth"
                        data-hero="layer"
                    >
                        <div class="hf-art__obj" data-hero="obj">
                            <ArenaBadge :arena="obj.key" />
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- 02 FOUR ARENAS -->
        <section id="arena" class="hf-arenas">
            <div class="public-container">
                <h2 class="hf-display hf-arenas__title">
                    <span class="hf-mask"
                        ><span class="hf-mask__in" data-reveal="mask"
                            >Pilih</span
                        ></span
                    >
                    <span class="hf-mask"
                        ><span class="hf-mask__in" data-reveal="mask"
                            >arenamu.</span
                        ></span
                    >
                </h2>

                <div class="hf-arena-grid">
                    <!-- FLAGHUNT: terminal -->
                    <Link
                        :href="arenaByKey('flaghunt').detailHref"
                        class="hf-arena hf-arena--flaghunt"
                        data-arena="flaghunt"
                    >
                        <span class="hf-arena__prompt" aria-hidden="true"
                            >$ ./flaghunt --start<i class="hf-cursor"></i
                        ></span>
                        <span class="hf-arena__name"> PLAI<br />FLAGHUNT </span>
                        <span class="hf-arena__line">{{
                            ARENA_COPY.flaghunt.line
                        }}</span>
                        <span class="hf-arena__go">&gt; masuk_arena</span>
                        <svg
                            class="hf-arena__art hf-flag"
                            viewBox="0 0 160 160"
                            fill="none"
                            aria-hidden="true"
                        >
                            <rect
                                x="38"
                                y="16"
                                width="10"
                                height="132"
                                fill="#ffffff"
                            />
                            <g class="hf-flag__cloth" fill="#fbb83b">
                                <rect x="48" y="16" width="70" height="14" />
                                <rect x="48" y="30" width="86" height="14" />
                                <rect x="48" y="44" width="70" height="14" />
                                <rect x="48" y="58" width="86" height="14" />
                                <rect x="48" y="72" width="70" height="14" />
                                <rect
                                    x="76"
                                    y="30"
                                    width="14"
                                    height="14"
                                    fill="#121d21"
                                />
                                <rect
                                    x="104"
                                    y="44"
                                    width="14"
                                    height="14"
                                    fill="#121d21"
                                />
                            </g>
                            <rect
                                x="20"
                                y="146"
                                width="46"
                                height="8"
                                fill="#b5e8f2"
                            />
                        </svg>
                    </Link>

                    <!-- CLASH: versus -->
                    <Link
                        :href="arenaByKey('clash').detailHref"
                        class="hf-arena hf-arena--clash"
                        data-arena="clash"
                    >
                        <span class="hf-arena__versus" aria-hidden="true"
                            >VS</span
                        >
                        <span class="hf-arena__name">PLAI CLASH</span>
                        <span class="hf-arena__line">{{
                            ARENA_COPY.clash.line
                        }}</span>
                        <span class="hf-arena__go">Masuk arena →</span>
                    </Link>

                    <!-- PLAITHON: blocks assemble -->
                    <Link
                        :href="arenaByKey('plaithon').detailHref"
                        class="hf-arena hf-arena--plaithon"
                        data-arena="plaithon"
                    >
                        <svg
                            class="hf-arena__art hf-blocks"
                            viewBox="0 0 160 120"
                            fill="none"
                            aria-hidden="true"
                        >
                            <rect
                                class="hf-blocks__a"
                                x="20"
                                y="64"
                                width="40"
                                height="40"
                                fill="#37265f"
                            />
                            <rect
                                class="hf-blocks__b"
                                x="64"
                                y="64"
                                width="40"
                                height="40"
                                fill="#8f1eae"
                            />
                            <rect
                                class="hf-blocks__c"
                                x="108"
                                y="64"
                                width="40"
                                height="40"
                                fill="#37265f"
                            />
                            <circle
                                class="hf-blocks__d"
                                cx="84"
                                cy="36"
                                r="24"
                                fill="#fbb83b"
                                stroke="#22353b"
                                stroke-width="3"
                            />
                        </svg>
                        <span class="hf-arena__name">PLAITHON</span>
                        <span class="hf-arena__line">{{
                            ARENA_COPY.plaithon.line
                        }}</span>
                        <span class="hf-arena__go">Masuk arena →</span>
                    </Link>

                    <!-- SONIC: stage -->
                    <Link
                        :href="arenaByKey('sonic').detailHref"
                        class="hf-arena hf-arena--sonic"
                        data-arena="sonic"
                    >
                        <span class="hf-arena__name">PLAI SONIC</span>
                        <span class="hf-arena__line">{{
                            ARENA_COPY.sonic.line
                        }}</span>
                        <span class="hf-arena__go">Masuk arena →</span>
                        <span class="hf-eq" aria-hidden="true">
                            <i
                                v-for="n in 22"
                                :key="n"
                                :style="{
                                    '--h': `${30 + ((n * 37) % 62)}%`,
                                    '--d': `${(n % 7) * 90}ms`,
                                }"
                            ></i>
                        </span>
                    </Link>
                </div>
            </div>
        </section>

        <!-- 03 EXPERIENCE -->
        <section class="hf-exp" aria-labelledby="exp-heading">
            <div class="public-container hf-exp__layout">
                <div>
                    <h2 id="exp-heading" class="hf-exp__words">
                        <span data-scrub="-1">Coba.</span>
                        <span data-scrub="1" class="hf-exp__outline"
                            >Tantang.</span
                        >
                        <span data-scrub="-1">Bikin.</span>
                        <span data-scrub="1" class="hf-exp__outline"
                            >Tunjukkan.</span
                        >
                    </h2>
                    <p class="hf-exp__text" data-reveal="rise">
                        Coba hal yang belum pernah kamu coba. Uji batas
                        kemampuanmu, bikin sesuatu bareng teman, lalu tunjukkan
                        ke semua orang.
                    </p>
                </div>

                <div class="hf-stage" aria-hidden="true" data-reveal="stage">
                    <svg viewBox="0 0 360 380" fill="none">
                        <polygon
                            data-stage="beam"
                            points="180,0 300,300 60,300"
                            fill="#ffffff"
                            fill-opacity=".55"
                        />
                        <polygon
                            points="40,300 320,300 350,372 10,372"
                            fill="#37265f"
                        />
                        <rect
                            x="10"
                            y="372"
                            width="340"
                            height="8"
                            fill="#22353b"
                        />
                        <g data-stage="figure">
                            <rect
                                x="62"
                                y="236"
                                width="52"
                                height="64"
                                fill="#121d21"
                            />
                            <rect
                                x="64"
                                y="238"
                                width="48"
                                height="8"
                                fill="#b5e8f2"
                            />
                        </g>
                        <g data-stage="figure">
                            <polygon
                                points="150,300 130,262 150,224 190,224 210,262 190,300"
                                fill="#8f1eae"
                                stroke="#22353b"
                                stroke-width="3"
                            />
                        </g>
                        <g data-stage="figure">
                            <circle
                                cx="236"
                                cy="268"
                                r="32"
                                fill="#fbb83b"
                                stroke="#22353b"
                                stroke-width="3"
                            />
                        </g>
                        <g data-stage="figure">
                            <path
                                d="M282 300V262a18 18 0 0 1 36 0v38z"
                                fill="#ffffff"
                                stroke="#22353b"
                                stroke-width="3"
                            />
                        </g>
                    </svg>
                </div>
            </div>
        </section>

        <!-- 04 EVENT HIGHLIGHTS -->
        <section id="jadwal" class="hf-dates" aria-labelledby="dates-heading">
            <div class="public-container">
                <h2 id="dates-heading" class="hf-dates__title hf-display">
                    <span class="hf-mask"
                        ><span class="hf-mask__in" data-reveal="mask"
                            >Empat hari.</span
                        ></span
                    >
                    <span class="hf-mask"
                        ><span class="hf-mask__in" data-reveal="mask"
                            >Satu panggung.</span
                        ></span
                    >
                </h2>

                <ol class="hf-steps">
                    <li
                        v-for="d in dateStrip"
                        :key="d.key"
                        class="hf-step"
                        :class="`hf-step--${d.key}`"
                        data-step
                    >
                        <span class="hf-step__day">{{ d.day }}</span>
                        <span class="hf-step__body">
                            <span class="hf-step__month">JAN</span>
                            <span class="hf-step__name">{{ d.name }}</span>
                        </span>
                    </li>
                </ol>

                <div class="hf-dates__foot" data-reveal="rise">
                    <p>
                        <span class="hf-pin" aria-hidden="true"></span>
                        {{ OFFICIAL_EVENT_FACTS.venue }}
                    </p>
                    <Link href="/timeline" class="hf-link"
                        >Lihat jadwal lengkap →</Link
                    >
                </div>
            </div>
        </section>

        <!-- 05 FINAL CTA -->
        <section class="hf-cta" aria-labelledby="cta-heading">
            <div class="hf-cta__sun" data-cta="sun" aria-hidden="true"></div>
            <div class="hf-cta__year" aria-hidden="true" data-cta="year">
                {{ eventYear }}
            </div>

            <div class="hf-cta__badges" aria-hidden="true">
                <div
                    v-for="obj in heroObjects"
                    :key="obj.key"
                    class="hf-cta__badge"
                    :class="`hf-cta__badge--${obj.key}`"
                    data-cta="badge"
                >
                    <ArenaBadge :arena="obj.key" />
                </div>
            </div>

            <div class="public-container hf-cta__inner">
                <h2 id="cta-heading" class="hf-cta__title">
                    <span class="hf-mask"
                        ><span class="hf-mask__in" data-cta="line"
                            >Siap rebut</span
                        ></span
                    >
                    <span class="hf-mask"
                        ><span class="hf-mask__in" data-cta="line"
                            >panggungnya?</span
                        ></span
                    >
                </h2>
                <p class="hf-cta__sub" data-cta="fade">
                    Pilih satu arena, ajak timmu, sampai ketemu di Auditorium
                    PLAI BMD.
                </p>
                <div data-cta="fade">
                    <BrutalButton href="/competitions" tone="purple" size="lg">
                        <span>{{
                            anyRegistrationOpen
                                ? 'Daftar Sekarang'
                                : 'Jelajahi Arena'
                        }}</span>
                    </BrutalButton>
                </div>
            </div>
        </section>
    </div>
</template>
