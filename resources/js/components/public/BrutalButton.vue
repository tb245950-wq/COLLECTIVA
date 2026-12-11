<script setup lang="ts">
import { Link } from '@inertiajs/vue3';

withDefaults(
    defineProps<{
        href: string;
        tone?: 'gold' | 'purple' | 'light';
    }>(),
    { tone: 'gold' },
);
</script>

<template>
    <Link :href="href" class="public-button" :class="`public-button--${tone}`">
        <slot />
    </Link>
</template>
