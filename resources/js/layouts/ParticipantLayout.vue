<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import {
    CalendarDays,
    ClipboardList,
    ExternalLink,
    LayoutDashboard,
    LogOut,
    Megaphone,
    Menu,
    ShieldCheck,
    Trophy,
    UserRound,
    X,
} from '@lucide/vue';
import { computed, nextTick, ref, useTemplateRef, watch } from 'vue';
import BrandWordmark from '@/components/public/BrandWordmark.vue';
import HomeReturnLink from '@/components/HomeReturnLink.vue';
import { logout } from '@/routes';

defineProps<{ title?: string }>();

const page = usePage();
const mobileOpen = ref(false);
const mobileMenuButton = useTemplateRef<HTMLButtonElement>('mobileMenuButton');
const user = computed(() => page.props.auth.user);
const flashStatus = computed(() => page.props.flash?.status);
const navigation = [
    {
        label: 'Beranda',
        href: '/dashboard',
        icon: LayoutDashboard,
        group: 'Utama',
    },
    {
        label: 'Pendaftaran Saya',
        href: '/registrations',
        icon: ClipboardList,
        group: 'Utama',
    },
    {
        label: 'Perlombaan',
        href: '/competitions',
        icon: Trophy,
        group: 'Informasi',
    },
    {
        label: 'Jadwal',
        href: '/timeline',
        icon: CalendarDays,
        group: 'Informasi',
    },
    {
        label: 'Pengumuman',
        href: '/announcements',
        icon: Megaphone,
        group: 'Informasi',
    },
    {
        label: 'Profil',
        href: '/settings/profile',
        icon: UserRound,
        group: 'Akun',
    },
    {
        label: 'Keamanan',
        href: '/settings/security',
        icon: ShieldCheck,
        group: 'Akun',
    },
];
const pageTitle = computed(() => {
    const current = navigation.find((item) =>
        item.href === '/dashboard'
            ? page.url === item.href
            : page.url.startsWith(item.href),
    );

    return current?.label ?? 'Area Peserta';
});
const isActive = (href: string) =>
    href === '/dashboard' ? page.url === href : page.url.startsWith(href);
const closeMobileMenu = async (): Promise<void> => {
    mobileOpen.value = false;
    await nextTick();
    mobileMenuButton.value?.focus();
};

watch(
    () => page.url,
    () => {
        mobileOpen.value = false;
    },
);
</script>

<template>
    <div class="participant-workspace min-h-screen text-brand-ink md:flex">
        <a
            href="#main-content"
            class="sr-only focus:not-sr-only focus:fixed focus:top-4 focus:left-4 focus:z-50 focus:border-2 focus:border-brand-ink focus:bg-brand-gold focus:p-3 focus:font-bold"
            >Lewati ke konten utama</a
        >
        <aside class="hidden w-64 shrink-0 bg-white md:flex md:flex-col">
            <Link
                href="/dashboard"
                class="flex min-h-20 items-center border-b border-brand-ink/10 px-5"
            >
                <BrandWordmark />
            </Link>

            <nav
                aria-label="Navigasi peserta"
                class="flex-1 space-y-7 px-3 py-6"
            >
                <section
                    v-for="group in ['Utama', 'Informasi', 'Akun']"
                    :key="group"
                >
                    <h2
                        class="px-3 pb-2 text-xs font-extrabold tracking-[0.12em] text-brand-ink/65 uppercase"
                    >
                        {{ group }}
                    </h2>
                    <ul class="space-y-1">
                        <li
                            v-for="item in navigation.filter(
                                (entry) => entry.group === group,
                            )"
                            :key="item.href"
                        >
                            <Link
                                :href="item.href"
                                :aria-current="
                                    isActive(item.href) ? 'page' : undefined
                                "
                                class="flex min-h-11 items-center gap-3 rounded-xl px-3 py-2 text-sm font-semibold transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-purple"
                                :class="
                                    isActive(item.href)
                                        ? 'bg-brand-lavender text-brand-deep-purple'
                                        : 'hover:bg-white hover:text-brand-purple'
                                "
                            >
                                <component
                                    :is="item.icon"
                                    class="size-4 shrink-0"
                                    aria-hidden="true"
                                />
                                <span>{{ item.label }}</span>
                            </Link>
                        </li>
                    </ul>
                </section>
            </nav>

            <div class="border-t border-brand-ink/10 p-4">
                <p class="truncate text-sm font-bold">{{ user?.name }}</p>
                <p class="mt-1 text-xs text-brand-ink/70">Akun peserta</p>
                <Link
                    href="/"
                    class="mt-4 inline-flex items-center gap-2 text-sm font-semibold underline underline-offset-4"
                >
                    <ExternalLink class="size-4" aria-hidden="true" /> Kembali
                    ke website
                </Link>
                <Link
                    :href="logout()"
                    method="post"
                    as="button"
                    class="mt-3 flex min-h-10 w-full items-center gap-2 text-left text-sm font-bold text-brand-deep-purple underline underline-offset-4"
                >
                    <LogOut class="size-4" aria-hidden="true" /> Keluar
                </Link>
            </div>
        </aside>

        <div class="min-w-0 flex-1">
            <header
                class="sticky top-0 z-30 flex min-h-16 items-center justify-between border-b border-brand-ink/10 bg-white/90 px-4 backdrop-blur sm:px-6"
            >
                <div class="flex items-center gap-3">
                    <button
                        type="button"
                        ref="mobileMenuButton"
                        class="inline-flex size-11 items-center justify-center rounded-full border border-brand-ink/15 bg-white md:hidden"
                        :aria-expanded="mobileOpen"
                        aria-controls="participant-mobile-navigation"
                        :aria-label="
                            mobileOpen ? 'Tutup navigasi' : 'Buka navigasi'
                        "
                        @click="mobileOpen = !mobileOpen"
                        @keydown.esc="closeMobileMenu"
                    >
                        <X
                            v-if="mobileOpen"
                            class="size-5"
                            aria-hidden="true"
                        />
                        <Menu v-else class="size-5" aria-hidden="true" />
                    </button>
                    <span class="md:hidden"><BrandWordmark /></span>
                    <div class="hidden md:block">
                        <p
                            class="text-xs font-bold tracking-wide text-brand-purple uppercase"
                        >
                            PLAI COLLECTIVA · {{ pageTitle }}
                        </p>
                        <p v-if="title" class="text-sm">{{ title }}</p>
                    </div>
                </div>
                <div class="flex items-center gap-3">
                    <Link
                        href="/settings/profile"
                        class="hidden max-w-48 truncate text-sm font-semibold underline underline-offset-4 sm:block"
                        >{{ user?.name }}</Link
                    >
                    <Link
                        :href="logout()"
                        method="post"
                        as="button"
                        aria-label="Keluar"
                        class="inline-flex min-h-11 min-w-11 items-center justify-center gap-2 rounded-full border border-brand-ink/10 bg-white px-3 text-sm font-bold hover:bg-brand-lavender focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-purple md:hidden"
                    >
                        <LogOut class="size-4" aria-hidden="true" /><span
                            class="hidden sm:inline"
                            >Keluar</span
                        >
                    </Link>
                </div>
            </header>

            <nav
                v-if="mobileOpen"
                id="participant-mobile-navigation"
                aria-label="Navigasi peserta seluler"
                class="border-b border-brand-ink/10 bg-white px-4 py-4 md:hidden"
                @keydown.esc="closeMobileMenu"
            >
                <ul class="grid grid-cols-1 gap-1 sm:grid-cols-2">
                    <li v-for="item in navigation" :key="item.href">
                        <Link
                            :href="item.href"
                            :aria-current="
                                isActive(item.href) ? 'page' : undefined
                            "
                            class="flex min-h-11 items-center gap-3 rounded-xl px-3 py-2 text-sm font-semibold"
                            :class="
                                isActive(item.href)
                                    ? 'bg-brand-lavender text-brand-deep-purple'
                                    : 'hover:bg-brand-lavender/50'
                            "
                            @click="mobileOpen = false"
                        >
                            <component
                                :is="item.icon"
                                class="size-4"
                                aria-hidden="true"
                            />{{ item.label }}
                        </Link>
                    </li>
                    <li>
                        <Link
                            href="/"
                            class="flex min-h-11 items-center gap-3 border-2 border-transparent px-3 py-2 text-sm font-semibold"
                            ><ExternalLink
                                class="size-4"
                                aria-hidden="true"
                            />Kembali ke website</Link
                        >
                    </li>
                </ul>
            </nav>

            <main
                id="main-content"
                class="mx-auto w-full max-w-[1440px] p-4 sm:p-6 lg:p-8"
            >
                <div class="mb-5"><HomeReturnLink /></div>
                <div
                    v-if="flashStatus"
                    class="mb-6 border-2 border-brand-ink bg-brand-gold/60 px-4 py-3 font-semibold"
                    role="status"
                    aria-live="polite"
                >
                    {{ flashStatus }}
                </div>
                <slot />
                <nav
                    aria-label="Dokumen layanan"
                    class="mt-10 flex flex-wrap gap-4 border-t border-brand-ink/15 pt-5 text-sm"
                >
                    <Link
                        href="/privacy-policy"
                        class="font-semibold text-brand-purple underline underline-offset-4 focus-visible:outline-2 focus-visible:outline-brand-purple"
                        >Kebijakan Privasi</Link
                    >
                    <Link
                        href="/terms-of-service"
                        class="font-semibold text-brand-purple underline underline-offset-4 focus-visible:outline-2 focus-visible:outline-brand-purple"
                        >Syarat dan Ketentuan</Link
                    >
                </nav>
            </main>
        </div>
    </div>
</template>
