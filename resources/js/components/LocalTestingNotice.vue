<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

const page = usePage();
const visible = computed(() => page.props.syntheticRegistration === true);
</script>

<template>
    <div
        v-if="visible"
        role="status"
        class="border-b-2 border-brand-ink bg-brand-gold px-4 py-2 text-center text-sm font-bold text-brand-ink"
    >
        MODE UJI LOKAL · Gunakan data sintetis saja. Kebijakan dan persyaratan
        resmi belum disahkan.
    </div>
</template>
