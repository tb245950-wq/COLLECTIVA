<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import PublicFooter from '@/components/public/PublicFooter.vue';
import PublicNavbar from '@/components/public/PublicNavbar.vue';
import HomeReturnLink from '@/components/HomeReturnLink.vue';
import WelcomeAnnouncement from '@/components/public/WelcomeAnnouncement.vue';

defineProps<{ title?: string }>();

const page = usePage();
const showHomeReturn = computed(() => page.url.split(/[?#]/)[0] !== '/');
</script>

<template>
    <div class="min-h-screen bg-white text-brand-ink">
        <a href="#main-content" class="public-skip-link">
            Lewati ke konten utama
        </a>
        <PublicNavbar />
        <main id="main-content" class="relative" tabindex="-1">
            <div
                v-if="showHomeReturn"
                class="public-return-overlay public-container"
            >
                <HomeReturnLink />
            </div>
            <slot />
        </main>
        <PublicFooter />
        <WelcomeAnnouncement />
    </div>
</template>

<style scoped>
.public-return-overlay {
    position: absolute;
    inset-inline: 0;
    top: 1rem;
    z-index: 20;
    pointer-events: none;
}
.public-return-overlay :deep(a) {
    pointer-events: auto;
}
main :deep(.public-page-hero) {
    padding-top: clamp(6rem, 10vw, 8rem);
}
main :deep(.competition-detail-hero) {
    padding-top: 5.5rem;
}
main :deep(.legal-document-hero > .public-container) {
    padding-top: 6rem;
}
main :deep(h1) {
    text-wrap: balance;
    overflow-wrap: anywhere;
}
@media (prefers-reduced-motion: no-preference) {
    main :deep(.public-page-hero > .public-container),
    main :deep(.competition-detail-hero__grid) {
        animation: page-arrival var(--motion-enter) var(--ease-enter);
    }
    @keyframes page-arrival {
        from {
            opacity: 0.88;
            transform: translateY(5px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }
}
@supports (interpolate-size: allow-keywords) and
    selector(details::details-content) {
    @media (prefers-reduced-motion: no-preference) {
        main :deep(.faq-item) {
            interpolate-size: allow-keywords;
        }
        main :deep(.faq-item::details-content) {
            block-size: 0;
            overflow: clip;
            transition:
                block-size var(--motion-standard) var(--ease-enter),
                content-visibility var(--motion-standard) allow-discrete;
        }
        main :deep(.faq-item[open]::details-content) {
            block-size: auto;
        }
    }
}
</style>
