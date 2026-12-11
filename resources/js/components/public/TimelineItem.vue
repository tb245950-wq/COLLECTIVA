<script setup lang="ts">
import type { PublicTimelineItem } from '@/types/public';

defineProps<{ item: PublicTimelineItem }>();

const formatDate = (value: string | null, dateOnly: boolean): string => {
    if (!value) return 'Tanggal diumumkan kemudian';

    return (
        new Intl.DateTimeFormat('id-ID', {
            dateStyle: 'long',
            ...(!dateOnly ? { timeStyle: 'short' as const } : {}),
            timeZone: 'Asia/Jakarta',
        }).format(new Date(value)) + (dateOnly ? '' : ' WIB')
    );
};
</script>

<template>
    <article class="timeline-item">
        <span class="timeline-item__marker" aria-hidden="true"></span>
        <div class="flex flex-wrap items-center gap-3">
            <div class="timeline-item__date font-display">
                {{ formatDate(item.startsAt, item.dateOnly) }}
                <template
                    v-if="
                        item.endsAt &&
                        formatDate(item.startsAt, item.dateOnly) !==
                            formatDate(item.endsAt, item.dateOnly)
                    "
                >
                    – {{ formatDate(item.endsAt, item.dateOnly) }}
                </template>
            </div>
            <span
                v-if="item.status"
                class="border border-brand-ink px-2 py-1 text-xs font-bold"
                :class="
                    item.status === 'completed'
                        ? 'bg-brand-lavender'
                        : item.status === 'ongoing'
                          ? 'bg-brand-gold'
                          : 'bg-brand-blue'
                "
            >
                {{
                    item.status === 'completed'
                        ? 'Selesai'
                        : item.status === 'ongoing'
                          ? 'Sedang berlangsung'
                          : 'Akan datang'
                }}
            </span>
        </div>
        <h3 class="mt-2 font-display text-xl text-brand-deep-purple">
            {{ item.title }}
        </h3>
        <p
            v-if="item.description"
            class="mt-2 max-w-2xl leading-7 text-brand-ink/80"
        >
            {{ item.description }}
        </p>
        <p
            v-if="item.competition || item.location"
            class="mt-3 text-sm font-bold text-brand-ink/75"
        >
            <span v-if="item.competition">{{ item.competition.name }}</span>
            <span v-if="item.competition && item.location" aria-hidden="true">
                ·
            </span>
            <span v-if="item.location">{{ item.location }}</span>
        </p>
    </article>
</template>
