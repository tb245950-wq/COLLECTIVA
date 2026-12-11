<script setup lang="ts">
defineProps<{
    title: string;
    description: string;
}>();
</script>

<template>
    <div
        class="border-2 border-dashed border-brand-ink/50 bg-brand-lavender/40 p-6 sm:p-8"
    >
        <p class="font-display text-lg text-brand-deep-purple">{{ title }}</p>
        <p class="mt-2 max-w-2xl leading-7 text-brand-ink/80">
            {{ description }}
        </p>
    </div>
</template>
