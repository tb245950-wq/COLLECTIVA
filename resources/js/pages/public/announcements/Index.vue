<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import AnnouncementCard from '@/components/public/AnnouncementCard.vue';
import EmptyState from '@/components/public/EmptyState.vue';
import SectionHeading from '@/components/public/SectionHeading.vue';
import type {
    PublicAnnouncement,
    PublicEvent,
    PublicMeta,
} from '@/types/public';

defineProps<{
    event: PublicEvent | null;
    announcements: PublicAnnouncement[];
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
    <section class="public-page-hero public-page-hero--lavender">
        <div class="public-container">
            <SectionHeading
                eyebrow="KABAR RESMI"
                :title="`Kabar terbaru COLLECTIVA`"
                description="Info resmi dan cerita terbaru dari panitia PLAI COLLECTIVA."
            />
        </div>
        <span class="page-hero-shape" aria-hidden="true">✦</span>
    </section>
    <section class="public-section public-container">
        <div
            v-if="announcements.length"
            class="grid gap-5 md:grid-cols-2 lg:grid-cols-3"
        >
            <AnnouncementCard
                v-for="item in announcements"
                :key="item.slug"
                :announcement="item"
            />
        </div>
        <EmptyState
            v-else
            title="Belum ada kabar baru."
            description="Pengumuman resmi dari panitia akan muncul di sini."
        />
        <Link href="/" class="public-inline-link mt-9 inline-flex"
            >← Kembali ke beranda</Link
        >
    </section>
</template>
