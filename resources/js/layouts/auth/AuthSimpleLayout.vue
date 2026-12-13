<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import BrandWordmark from '@/components/public/BrandWordmark.vue';
import FestivalPrint from '@/components/FestivalPrint.vue';
import { ArrowLeft } from '@lucide/vue';
import '../../../css/auth.css';
import { home } from '@/routes';
import LocalTestingNotice from '@/components/LocalTestingNotice.vue';

defineProps<{
    title?: string;
    description?: string;
}>();
</script>

<template>
    <Head
        ><meta head-key="robots" name="robots" content="noindex,nofollow"
    /></Head>
    <div class="festival-auth">
        <LocalTestingNotice />
        <header class="auth-masthead">
            <Link :href="home()" aria-label="PLAI COLLECTIVA, beranda"
                ><BrandWordmark
            /></Link>
            <Link :href="home()" class="auth-home"
                ><ArrowLeft :size="16" aria-hidden="true" /> Kembali ke
                beranda</Link
            >
        </header>
        <div class="auth-spread">
            <aside class="auth-poster" aria-label="PLAI COLLECTIVA">
                <div class="auth-poster-title">
                    <p>Festival kompetisi pelajar</p>
                    <strong>COLLECTIVA</strong>
                </div>
                <FestivalPrint />
                <p class="auth-credit">
                    Politeknik Artificial Intelligence<br />Budi Mulia Dua
                </p>
            </aside>
            <main class="auth-main">
                <div class="auth-form">
                    <h1 :key="title">{{ title }}</h1>
                    <p class="auth-description">{{ description }}</p>
                    <slot />
                </div>
            </main>
        </div>
    </div>
</template>
