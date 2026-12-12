<script setup lang="ts">
import { Head } from '@inertiajs/vue3';

defineProps<{ policyText: string | null }>();
</script>

<template>
    <Head title="Kebijakan Privasi" />
    <main class="public-container public-section min-h-[60vh]">
        <h1 class="mb-6 text-4xl font-black text-brand-deep-purple">
            Kebijakan Privasi
        </h1>
        <div
            v-if="policyText"
            class="max-w-3xl leading-relaxed whitespace-pre-wrap"
        >
            {{ policyText }}
        </div>
        <p v-else class="max-w-2xl leading-relaxed">
            Kebijakan privasi peserta masih menunggu persetujuan panitia.
            Pembuatan akun dan pendaftaran peserta belum dibuka.
        </p>
    </main>
</template>
