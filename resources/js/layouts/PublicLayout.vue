<script setup lang="ts">
import PublicFooter from '@/components/public/PublicFooter.vue';
import PublicNavbar from '@/components/public/PublicNavbar.vue';

defineProps<{ title?: string }>();
</script>

<template>
    <div class="min-h-screen bg-white text-brand-ink">
        <a href="#main-content" class="public-skip-link">
            Lewati ke konten utama
        </a>
        <PublicNavbar />
        <main id="main-content" tabindex="-1">
            <slot />
        </main>
        <PublicFooter />
    </div>
</template>
