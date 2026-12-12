<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { onBeforeUnmount, onMounted, ref } from 'vue';
import { gsap } from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';
import EmptyState from '@/components/public/EmptyState.vue';
import SectionHeading from '@/components/public/SectionHeading.vue';
import TimelineItem from '@/components/public/TimelineItem.vue';
import type {
    PublicEvent,
    PublicMeta,
    PublicTimelineItem,
} from '@/types/public';

defineProps<{
    event: PublicEvent | null;
    timelines: PublicTimelineItem[];
    meta: PublicMeta;
}>();
const timelineRoot = ref<HTMLElement | null>(null);
let motion: gsap.MatchMedia | undefined;
onMounted(() => {
    if (!timelineRoot.value) return;
    gsap.registerPlugin(ScrollTrigger);
    motion = gsap.matchMedia(timelineRoot.value);
    motion.add('(prefers-reduced-motion: no-preference)', () => {
        const items = timelineRoot.value?.querySelectorAll('.timeline-item');
        items?.forEach((item) => {
            gsap.from(item, {
                opacity: 0,
                y: 24,
                duration: 0.45,
                ease: 'power2.out',
                scrollTrigger: { trigger: item, start: 'top 90%', once: true },
            });
        });
    });
});
onBeforeUnmount(() => motion?.revert());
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
    <section class="public-page-hero public-page-hero--blue">
        <div class="public-container">
            <SectionHeading
                as="h1"
                eyebrow="JADWAL RESMI"
                title="Catat tanggalnya!"
                :description="
                    event
                        ? `Jadwal edisi ${event.year} dalam Waktu Indonesia Barat (WIB).`
                        : 'Semua waktu mengikuti Waktu Indonesia Barat (WIB).'
                "
            />
        </div>
        <span class="page-hero-shape" aria-hidden="true">✳</span>
    </section>
    <section ref="timelineRoot" class="public-section public-container">
        <a
            v-if="timelines.length"
            href="/timeline/calendar.ics"
            class="public-inline-link mb-7 inline-flex"
            >Unduh kalender (.ics) ↗</a
        >
        <div v-if="timelines.length" class="timeline-list timeline-list--page">
            <TimelineItem
                v-for="(item, index) in timelines"
                :key="`${item.title}-${index}`"
                :item="item"
                :event-starts-at="event?.startsAt"
                :event-ends-at="event?.endsAt"
            />
        </div>
        <EmptyState
            v-else
            title="Jadwal lengkap akan diumumkan di sini."
            description="Pantau terus, ya. Kami akan menambahkan jadwal setelah panitia mengumumkan informasi resminya."
        />
        <Link href="/" class="public-inline-link mt-9 inline-flex"
            >← Kembali ke beranda</Link
        >
    </section>
</template>

<style scoped>
.timeline-list--page {
    position: relative;
    display: grid;
    gap: 1.25rem;
    margin: 0;
    border: 0;
    padding: 0 0 0 2rem;
}
.timeline-list--page::before {
    content: '';
    position: absolute;
    inset: 0 auto 0 0.5rem;
    width: 3px;
    background: var(--color-brand-purple);
}
.timeline-list--page :deep(.timeline-item) {
    border: 2px solid var(--color-brand-ink);
    background: white;
    padding: 1.25rem;
    box-shadow: 4px 4px 0 var(--color-brand-deep-purple);
}
.timeline-list--page :deep(.timeline-item__marker) {
    top: 1.4rem;
    left: -2.15rem;
}
.timeline-list--page :deep(.timeline-item:nth-child(4n + 2)) {
    box-shadow: 4px 4px 0 var(--color-brand-bright-purple);
}
.timeline-list--page :deep(.timeline-item:nth-child(4n + 3)) {
    box-shadow: 4px 4px 0 var(--color-brand-gold);
}
.timeline-list--page :deep(.timeline-item:nth-child(4n + 4)) {
    box-shadow: 4px 4px 0 var(--color-brand-blue);
}
.timeline-list--page :deep(.timeline-item--registration) {
    background: var(--color-brand-lavender);
}
@media (min-width: 768px) {
    .timeline-list--page {
        padding: 0;
    }
    .timeline-list--page::before {
        left: 50%;
    }
    .timeline-list--page :deep(.timeline-item) {
        width: calc(50% - 2rem);
    }
    .timeline-list--page :deep(.timeline-item:nth-child(odd)) {
        justify-self: start;
    }
    .timeline-list--page :deep(.timeline-item:nth-child(even)) {
        justify-self: end;
    }
    .timeline-list--page
        :deep(.timeline-item:nth-child(odd) .timeline-item__marker) {
        right: -2.7rem;
        left: auto;
    }
    .timeline-list--page
        :deep(.timeline-item:nth-child(even) .timeline-item__marker) {
        left: -2.35rem;
    }
}
</style>
