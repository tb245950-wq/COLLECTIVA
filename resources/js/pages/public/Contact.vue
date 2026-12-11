<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import SectionHeading from '@/components/public/SectionHeading.vue';
import type { PublicEvent, PublicMeta } from '@/types/public';

const props = defineProps<{
    event: PublicEvent | null;
    meta: PublicMeta;
    contactPersons: { name: string; phone: string; whatsapp: string }[];
}>();
</script>

<template>
    <Head :title="meta.title">
        <meta
            head-key="description"
            name="description"
            :content="meta.description"
        />
        <link head-key="canonical" rel="canonical" :href="meta.canonical" />
        <meta head-key="robots" name="robots" :content="meta.robots" />
    </Head>
    <section class="public-page-hero public-page-hero--gold">
        <div class="public-container relative z-10">
            <p class="public-eyebrow">HUBUNGI PENYELENGGARA</p>
            <h1
                class="mt-4 font-display text-5xl text-brand-deep-purple sm:text-7xl"
            >
                Ada yang ingin ditanyakan?
            </h1>
            <p class="mt-5 max-w-2xl text-lg leading-8 text-brand-ink/80">
                Kanal resmi akan ditampilkan setelah dikonfirmasi panitia.
            </p>
        </div>
    </section>
    <section
        class="public-section public-container grid gap-8 lg:grid-cols-[1fr_.8fr]"
    >
        <div
            class="border-2 border-brand-ink bg-white p-6 shadow-[6px_6px_0_#22353B] sm:p-8"
        >
            <SectionHeading eyebrow="PENYELENGGARA" title="PLAI COLLECTIVA" />
            <h2 class="mt-6 font-display text-2xl text-brand-deep-purple">
                Politeknik Artificial Intelligence Budi Mulia Dua
            </h2>
            <p class="mt-4 leading-7 text-brand-ink/75">
                Hubungi contact person resmi kami melalui WhatsApp untuk
                pertanyaan seputar perlombaan dan informasi COLLECTIVA.
            </p>
            <div class="mt-7 grid gap-3 sm:grid-cols-2">
                <a
                    v-for="person in props.contactPersons"
                    :key="person.whatsapp"
                    :href="`https://wa.me/${person.whatsapp}`"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="flex items-center justify-between gap-3 border-2 border-brand-ink bg-brand-lavender px-4 py-3 font-bold text-brand-deep-purple transition hover:-translate-y-1 hover:bg-brand-gold focus-visible:outline-2 focus-visible:outline-offset-2"
                >
                    <span
                        ><span class="block text-xs tracking-wider uppercase"
                            >Contact Person</span
                        >{{ person.name
                        }}<span class="block text-sm font-normal">{{
                            person.phone
                        }}</span></span
                    ><span aria-hidden="true" class="text-xl">↗</span>
                </a>
            </div>
            <p
                v-if="event?.venue"
                class="mt-4 border-l-4 border-brand-gold pl-4 leading-7"
            >
                <strong>Lokasi acara:</strong> {{ event.venue }}
            </p>
        </div>
        <aside class="bg-brand-deep-purple p-6 text-white sm:p-8">
            <p class="public-eyebrow text-brand-gold">BUTUH INFORMASI?</p>
            <h2 class="mt-4 font-display text-2xl">Ikuti informasi resmi.</h2>
            <p class="mt-4 leading-7 text-white/80">
                Baca jawaban yang tersedia atau pantau pengumuman untuk kabar
                terbaru.
            </p>
            <div class="mt-7 flex flex-col items-start gap-4">
                <Link href="/faq" class="public-button public-button--gold"
                    >Lihat FAQ <span aria-hidden="true">↗</span></Link
                >
                <Link
                    href="/announcements"
                    class="text-sm font-bold underline decoration-brand-gold underline-offset-4"
                    >Buka pengumuman</Link
                >
            </div>
        </aside>
    </section>
</template>
