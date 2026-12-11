<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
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
                eyebrow="JADWAL RESMI"
                :title="`Catat tanggal pentingnya!`"
                :description="`Jadwal edisi ${event?.year ?? 2027} ditampilkan menurut waktu Jakarta.`"
            />
        </div>
        <span class="page-hero-shape" aria-hidden="true">✳</span>
    </section>
    <section class="public-section public-container">
        <div v-if="timelines.length" class="timeline-list timeline-list--page">
            <TimelineItem
                v-for="(item, index) in timelines"
                :key="`${item.title}-${index}`"
                :item="item"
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
