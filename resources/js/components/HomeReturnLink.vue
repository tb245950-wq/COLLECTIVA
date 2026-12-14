<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { ArrowLeft } from '@lucide/vue';
import { computed } from 'vue';

const page = usePage();
const visible = computed(() => page.url.split(/[?#]/)[0] !== '/');
</script>

<template>
    <Link
        v-if="visible"
        href="/"
        class="inline-flex min-h-11 items-center gap-2 border-2 border-brand-ink bg-white px-4 py-2 text-sm font-bold text-brand-ink shadow-[3px_3px_0_#22353B] transition-transform hover:-translate-y-0.5 focus-visible:outline-3 focus-visible:outline-offset-3 focus-visible:outline-brand-purple active:translate-x-0.5 active:translate-y-0.5 active:shadow-none"
    >
        <ArrowLeft :size="17" aria-hidden="true" /> Kembali ke beranda
    </Link>
</template>
