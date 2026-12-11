<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { ref } from 'vue';
import AnnouncementCard from '@/components/public/AnnouncementCard.vue';
import EmptyState from '@/components/public/EmptyState.vue';
import type {
    PublicAnnouncement,
    PublicEvent,
    PublicMeta,
} from '@/types/public';
const props = defineProps<{
    event: PublicEvent | null;
    announcements: PublicAnnouncement[];
    meta: PublicMeta;
    categories: { value: string; label: string; description: string }[];
    announcementCompetitions: { name: string; slug: string }[];
    filters: { category?: string; competition?: string; search?: string };
    pagination?: {
        current_page: number;
        last_page: number;
        links: { url: string | null; label: string; active: boolean }[];
    };
}>();
const search = ref(props.filters.search ?? '');
function apply() {
    router.get(
        '/announcements',
        {
            search: search.value || undefined,
            category: props.filters.category,
            competition: props.filters.competition,
        },
        { preserveState: true, replace: true },
    );
}
function filter(category?: string) {
    router.get(
        '/announcements',
        {
            category,
            competition: props.filters.competition,
            search: props.filters.search,
        },
        { preserveState: true, replace: true },
    );
}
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
    <section class="announcement-center public-section public-container">
        <div
            class="announcement-center__filters grid gap-3 md:grid-cols-[1fr_auto_auto]"
        >
            <label class="sr-only" for="announcement-search"
                >Cari pengumuman</label
            ><input
                id="announcement-search"
                v-model="search"
                class="min-h-12 border-2 border-brand-ink px-4"
                placeholder="Cari kabar..."
                @keyup.enter="apply"
            /><select
                class="min-h-12 border-2 border-brand-ink px-3"
                :value="filters.competition"
                @change="
                    router.get('/announcements', {
                        competition:
                            ($event.target as HTMLSelectElement).value ||
                            undefined,
                        category: filters.category,
                        search: filters.search,
                    })
                "
            >
                <option value="">Semua perlombaan</option>
                <option
                    v-for="competition in announcementCompetitions"
                    :key="competition.slug"
                    :value="competition.slug"
                >
                    {{ competition.name }}
                </option></select
            ><button
                class="public-button public-button--purple"
                type="button"
                @click="apply"
            >
                Cari
            </button>
        </div>
        <div
            class="announcement-center__categories mt-6 flex flex-wrap gap-2"
            aria-label="Filter kategori"
        >
            <button
                class="rounded-full border-2 border-brand-ink px-4 py-2 text-sm font-bold"
                :class="!filters.category ? 'bg-brand-gold' : 'bg-white'"
                @click="filter()"
            >
                Semua</button
            ><button
                v-for="category in categories"
                :key="category.value"
                class="rounded-full border-2 border-brand-ink px-4 py-2 text-sm font-bold"
                :class="
                    filters.category === category.value
                        ? 'bg-brand-lavender'
                        : 'bg-white'
                "
                @click="filter(category.value)"
            >
                {{ category.label }}
            </button>
        </div>
        <div
            v-if="announcements.length"
            class="mt-10 grid gap-5 md:grid-cols-2 lg:grid-cols-3"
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
.announcement-center__filters {
    padding: 1rem;
    background: #fffdf8;
    border: 2px solid var(--color-brand-ink);
    box-shadow: 5px 5px 0 var(--color-brand-lavender);
}
.announcement-center__filters input:focus,
.announcement-center__filters select:focus {
    outline: 3px solid var(--color-brand-gold);
    outline-offset: 2px;
}
.announcement-center__categories {
    padding-bottom: 1.1rem;
    border-bottom: 2px solid var(--color-brand-lavender);
}
.announcement-center__categories button {
    transition:
        transform 0.16s ease,
        background-color 0.16s ease;
}
.announcement-center__categories button:hover {
    transform: translateY(-2px);
}
@media (max-width: 639px) {
    .announcement-center__filters {
        padding: 0.75rem;
    }
    .announcement-center__hero::after {
        right: -1rem;
        font-size: 6rem;
    }
}
@media (prefers-reduced-motion: reduce) {
    .announcement-center__categories button {
        transition: none;
    }
}
</style>
