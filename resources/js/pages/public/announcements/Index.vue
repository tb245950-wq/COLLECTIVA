<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import AnnouncementCard from '@/components/public/AnnouncementCard.vue';
import EmptyState from '@/components/public/EmptyState.vue';
import type {
    PublicAnnouncement,
    PublicEvent,
    PublicMeta,
} from '@/types/public';

defineProps<{
    event: PublicEvent | null;
    announcements: PublicAnnouncement[];
    meta: PublicMeta;
    pagination?: {
        current_page: number;
        last_page: number;
        links: { url: string | null; label: string; active: boolean }[];
    };
}>();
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
            :content="meta.robots"
    /></Head>
    <section
        class="announcement-center__hero public-page-hero bg-brand-deep-purple text-white"
    >
        <div class="public-container">
            <p class="public-eyebrow text-brand-gold">KABAR TERBARU</p>
            <h1 class="mt-3 max-w-3xl font-display text-5xl sm:text-7xl">
                Kabar terbaru, langsung dari panitia.
            </h1>
            <p class="mt-5 max-w-xl text-lg leading-8 text-white/85">
                Satu tempat untuk semua kabar PLAI COLLECTIVA.
            </p>
        </div>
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
            description="Pantau halaman ini untuk informasi terbaru seputar COLLECTIVA."
        />
        <nav
            v-if="pagination && pagination.last_page > 1"
            class="mt-10 flex flex-wrap gap-2"
            aria-label="Halaman pengumuman"
        >
            <Link
                v-for="link in pagination.links"
                :key="link.label"
                :href="link.url ?? '#'"
                class="border-2 border-brand-ink px-3 py-2 text-sm"
                :class="link.active ? 'bg-brand-gold' : 'bg-white'"
                v-html="link.label"
            />
        </nav>
    </section>
</template>
<style scoped>
.announcement-center__hero {
    position: relative;
    overflow: hidden;
}
.announcement-center__hero::after {
    content: '✦';
    position: absolute;
    right: 8%;
    bottom: -1.5rem;
    color: var(--color-brand-gold);
    font: 8rem/1 var(--font-display);
    opacity: 0.22;
    transform: rotate(14deg);
}
@media (max-width: 639px) {
    .announcement-center__hero::after {
        right: -1rem;
        font-size: 6rem;
    }
}
</style>
