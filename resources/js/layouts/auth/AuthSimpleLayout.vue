<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import BrandWordmark from '@/components/public/BrandWordmark.vue';
import { home } from '@/routes';

defineProps<{
    title?: string;
    description?: string;
}>();
</script>

<template>
    <Head
        ><meta head-key="robots" name="robots" content="noindex,nofollow"
    /></Head>
    <div
        class="relative flex min-h-svh flex-col items-center justify-center overflow-hidden bg-brand-lavender p-5 sm:p-8"
    >
        <div
            aria-hidden="true"
            class="pointer-events-none absolute inset-0 overflow-hidden"
        >
            <div
                class="absolute -top-10 -left-10 size-40 rotate-12 border-2 border-brand-ink bg-brand-gold sm:size-56"
            />
            <div
                class="bg-brand-airy-blue absolute top-1/4 -right-12 size-32 rounded-full border-2 border-brand-ink sm:size-44"
            />
            <div
                class="absolute -bottom-16 left-1/4 size-40 rotate-45 border-2 border-brand-ink bg-brand-purple sm:size-56"
            />
        </div>
        <div
            class="auth-panel relative z-10 w-full max-w-md bg-white p-6 sm:p-9"
        >
            <div class="flex flex-col gap-8">
                <div class="flex flex-col items-center gap-4">
                    <Link
                        :href="home()"
                        class="flex flex-col items-center gap-2 font-medium"
                    >
                        <BrandWordmark />
                        <span class="sr-only">{{ title }}</span>
                    </Link>
                    <div class="space-y-2 text-center">
                        <h1 class="font-display text-xl text-brand-deep-purple">
                            {{ title }}
                        </h1>
                        <p class="text-center text-sm text-brand-ink/80">
                            {{ description }}
                        </p>
                    </div>
                </div>
                <slot />
                <div class="flex justify-center pt-1">
                    <Link
                        :href="home()"
                        class="text-sm font-semibold text-brand-purple underline-offset-4 transition-colors hover:text-brand-deep-purple hover:underline focus-visible:rounded-sm focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-brand-purple"
                    >
                        ← Kembali ke beranda
                    </Link>
                </div>
            </div>
        </div>
    </div>
</template>
