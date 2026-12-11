<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { computed, nextTick, ref, useTemplateRef, watch } from 'vue';
import { dashboard, login, register } from '@/routes';
import { dashboard as adminDashboard } from '@/routes/admin';
import BrandWordmark from '@/components/public/BrandWordmark.vue';

const page = usePage();
const isOpen = ref(false);
const menuButton = useTemplateRef<HTMLButtonElement>('menuButton');
const user = computed(() => page.props.auth.user);
const currentPath = computed(() => page.url.split('?')[0] || '/');
const isActive = (href: string): boolean => {
    const path = href.split('?')[0] || '/';
    if (path === '/') return currentPath.value === '/';
    if (path === '/competitions')
        return (
            currentPath.value === path ||
            currentPath.value.startsWith(`${path}/`)
        );
    if (path === '/announcements')
        return (
            currentPath.value === path ||
            currentPath.value.startsWith(`${path}/`)
        );
    return currentPath.value === path;
};
const dashboardHref = computed(() =>
    user.value?.role === 'admin' ? adminDashboard() : dashboard(),
);

watch(
    () => page.url,
    () => {
        isOpen.value = false;
    },
);

const closeMenu = async (): Promise<void> => {
    isOpen.value = false;
    await nextTick();
    menuButton.value?.focus();
};

const links = [
    { label: 'Beranda', href: '/' },
    { label: 'Tentang', href: '/about' },
    { label: 'Perlombaan', href: '/competitions' },
    { label: 'Jadwal', href: '/timeline' },
    { label: 'Pengumuman', href: '/announcements' },
    { label: 'FAQ', href: '/faq' },
    { label: 'Kontak', href: '/contact' },
];
</script>

<template>
    <header class="public-navbar">
        <div
            class="public-container flex min-h-[76px] items-center justify-between gap-4"
        >
            <Link
                href="/"
                aria-label="PLAI COLLECTIVA, beranda"
                class="shrink-0"
                ><BrandWordmark priority
            /></Link>
            <nav
                aria-label="Navigasi utama"
                class="hidden items-center gap-6 lg:flex"
            >
                <Link
                    v-for="link in links"
                    :key="link.label"
                    :href="link.href"
                    class="public-nav-link"
                    :aria-current="isActive(link.href) ? 'page' : undefined"
                    :data-active="isActive(link.href) || undefined"
                    >{{ link.label }}</Link
                >
            </nav>
            <div class="hidden items-center gap-3 lg:flex">
                <Link
                    v-if="user"
                    :href="dashboardHref"
                    class="public-button public-button--gold"
                    >{{
                        user.role === 'admin' ? 'Area panitia' : 'Area peserta'
                    }}</Link
                >
                <template v-else>
                    <Link :href="login()" class="public-nav-link">Masuk</Link>
                    <Link
                        :href="register()"
                        class="public-button public-button--gold"
                        >Buat akun</Link
                    >
                </template>
            </div>
            <button
                type="button"
                ref="menuButton"
                class="public-menu-toggle lg:hidden"
                :aria-expanded="isOpen"
                aria-controls="public-mobile-nav"
                @click="isOpen = !isOpen"
                @keydown.esc="closeMenu"
            >
                <span class="sr-only"
                    >{{ isOpen ? 'Tutup' : 'Buka' }} menu navigasi</span
                >
                <span aria-hidden="true">{{ isOpen ? '×' : '☰' }}</span>
            </button>
        </div>
        <nav
            v-if="isOpen"
            id="public-mobile-nav"
            aria-label="Navigasi seluler"
            class="border-t-2 border-brand-ink bg-white px-5 py-4 lg:hidden"
            @keydown.esc="closeMenu"
        >
            <div class="public-container flex flex-col items-stretch gap-1">
                <Link
                    v-for="link in links"
                    :key="link.label"
                    :href="link.href"
                    class="public-mobile-link"
                    :aria-current="isActive(link.href) ? 'page' : undefined"
                    :data-active="isActive(link.href) || undefined"
                    >{{ link.label }}</Link
                >
                <Link
                    v-if="user"
                    :href="dashboardHref"
                    class="public-button public-button--gold mt-3 justify-center"
                    >{{
                        user.role === 'admin' ? 'Area panitia' : 'Area peserta'
                    }}</Link
                >
                <template v-else>
                    <Link :href="login()" class="public-mobile-link mt-2"
                        >Masuk</Link
                    >
                    <Link
                        :href="register()"
                        class="public-button public-button--gold mt-2 justify-center"
                        >Buat akun</Link
                    >
                </template>
            </div>
        </nav>
    </header>
</template>
