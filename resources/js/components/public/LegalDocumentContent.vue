<script setup lang="ts">
import { Link } from '@inertiajs/vue3';

export type LegalDocumentView = {
    introHtml: string;
    sections: { id: string; number: string; title: string; html: string }[];
    version: string;
    effectiveDate: string;
    approved: boolean;
    sha256: string;
};

defineProps<{
    document: LegalDocumentView;
    otherHref: string;
    otherLabel: string;
}>();
</script>

<template>
    <article class="public-container public-section min-h-[60vh]">
        <div class="max-w-5xl">
            <p
                class="mb-5 inline-flex rounded-full border-2 border-brand-deep-purple bg-brand-gold px-4 py-2 text-xs font-bold text-brand-deep-purple uppercase"
            >
                {{
                    document.approved
                        ? 'Berlaku'
                        : 'Draf untuk peninjauan — belum disahkan'
                }}
            </p>

            <!-- Markdown is rendered server-side with raw HTML stripped and unsafe links disabled. -->
            <div class="legal-copy legal-intro" v-html="document.introHtml" />

            <p class="mt-5 text-sm font-semibold text-brand-deep-purple">
                Versi {{ document.version }} · Tanggal berlaku:
                {{ document.effectiveDate }}
            </p>

            <nav
                v-if="document.sections.length"
                aria-label="Daftar isi dokumen"
                class="my-10 rounded-2xl border-2 border-brand-deep-purple bg-brand-lavender/60 p-5 sm:p-7"
            >
                <h2 class="font-display text-xl text-brand-deep-purple">
                    Daftar isi
                </h2>
                <ol class="mt-4 grid gap-x-6 gap-y-2 text-sm sm:grid-cols-2">
                    <li v-for="section in document.sections" :key="section.id">
                        <a
                            :href="`#${section.id}`"
                            class="inline-flex rounded text-brand-deep-purple underline-offset-4 hover:underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-purple"
                        >
                            {{ section.number }}. {{ section.title }}
                        </a>
                    </li>
                </ol>
            </nav>

            <div class="space-y-10">
                <section
                    v-for="section in document.sections"
                    :id="section.id"
                    :key="section.id"
                    class="scroll-mt-24 border-b border-brand-lavender pb-9 last:border-b-0"
                    :aria-labelledby="`${section.id}-title`"
                >
                    <h2
                        :id="`${section.id}-title`"
                        class="mb-5 font-display text-2xl leading-tight text-brand-deep-purple sm:text-3xl"
                    >
                        {{ section.number }}. {{ section.title }}
                    </h2>
                    <div
                        class="legal-copy overflow-x-auto"
                        v-html="section.html"
                    />
                </section>
            </div>

            <p class="mt-10 border-t-2 border-brand-deep-purple pt-6 text-sm">
                Baca juga
                <Link
                    :href="otherHref"
                    class="rounded font-bold text-brand-purple underline underline-offset-4 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-purple"
                >
                    {{ otherLabel }} </Link
                >.
            </p>
        </div>
    </article>
</template>

<style scoped>
.legal-copy {
    line-height: 1.8;
    overflow-wrap: anywhere;
}
.legal-copy :deep(p),
.legal-copy :deep(ul),
.legal-copy :deep(ol),
.legal-copy :deep(table) {
    margin-block: 0 1rem;
}
.legal-copy :deep(ul),
.legal-copy :deep(ol) {
    padding-left: 1.5rem;
}
.legal-copy :deep(ul) {
    list-style-type: disc;
}
.legal-copy :deep(ol) {
    list-style-type: decimal;
}
.legal-copy :deep(li) {
    margin-block: 0.3rem;
}
.legal-copy :deep(a) {
    color: #5b4b9a;
    text-decoration: underline;
    text-underline-offset: 3px;
}
.legal-copy :deep(a:focus-visible) {
    outline: 2px solid #5b4b9a;
    outline-offset: 2px;
}
.legal-copy :deep(table) {
    width: 100%;
    border-collapse: collapse;
}
.legal-copy :deep(th),
.legal-copy :deep(td) {
    border: 1px solid #5b4b9a;
    padding: 0.6rem;
    text-align: left;
}
.legal-copy :deep(h4) {
    margin-block: 1.5rem 0.75rem;
    color: #37265f;
    font-weight: 800;
}
.legal-intro :deep(h1) {
    color: #37265f;
    font-family: var(--font-display, inherit);
    font-size: clamp(2.25rem, 5vw, 3.5rem);
    line-height: 1.1;
}
.legal-intro :deep(h2) {
    margin-block: 0.5rem 1rem;
    color: #5b4b9a;
    font-size: 1.25rem;
    font-weight: 800;
}
</style>
