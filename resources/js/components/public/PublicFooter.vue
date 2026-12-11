<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import BrandWordmark from '@/components/public/BrandWordmark.vue';
const page = usePage();
</script>

<template>
    <footer
        class="public-footer border-t-2 border-brand-ink bg-brand-deep-purple text-white"
    >
        <div
            class="public-container grid gap-10 py-12 sm:grid-cols-2 lg:grid-cols-[1.5fr_1fr_1fr] lg:py-16"
        >
            <div>
                <Link href="/" aria-label="PLAI COLLECTIVA, beranda"
                    ><BrandWordmark
                /></Link>
                <p class="mt-5 max-w-sm leading-7 text-white/80">
                    Tempat bertemu ide, tantangan, dan karya para pelajar.
                </p>
                <p class="mt-4 text-sm font-semibold text-white/80">
                    Diselenggarakan oleh Politeknik Artificial Intelligence Budi
                    Mulia Dua.
                </p>
            </div>
            <div>
                <h2
                    class="font-display text-sm tracking-wide text-brand-gold uppercase"
                >
                    Jelajahi
                </h2>
                <ul class="mt-4 space-y-3 text-sm">
                    <li><Link href="/" class="footer-link">Beranda</Link></li>
                    <li>
                        <Link href="/about" class="footer-link"
                            >Tentang COLLECTIVA</Link
                        >
                    </li>
                    <li>
                        <Link href="/competitions" class="footer-link"
                            >Perlombaan</Link
                        >
                    </li>
                    <li>
                        <Link href="/timeline" class="footer-link">Jadwal</Link>
                    </li>
                    <li
                        v-if="
                            Array.isArray(page.props.partnerGroups) &&
                            page.props.partnerGroups.length
                        "
                    >
                        <a href="#partner" class="footer-link"
                            >Sponsor &amp; Partner</a
                        >
                    </li>
                    <li><Link href="/faq" class="footer-link">FAQ</Link></li>
                </ul>
            </div>
            <div>
                <h2
                    class="font-display text-sm tracking-wide text-brand-gold uppercase"
                >
                    Informasi
                </h2>
                <ul class="mt-4 space-y-3 text-sm">
                    <li>
                        <Link href="/announcements" class="footer-link"
                            >Pengumuman</Link
                        >
                    </li>
                    <li>
                        <Link href="/contact" class="footer-link">Kontak</Link>
                    </li>
                </ul>
            </div>
        </div>
        <div class="border-t border-white/25">
            <div
                class="public-container flex flex-col gap-2 py-5 text-xs text-white/75 sm:flex-row sm:items-center sm:justify-between"
            >
                <span>© {{ new Date().getFullYear() }} PLAI COLLECTIVA</span>
                <span>Politeknik Artificial Intelligence Budi Mulia Dua</span>
            </div>
        </div>
    </footer>
</template>
