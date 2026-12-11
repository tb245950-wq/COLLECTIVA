<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import {
    ArrowRight,
    Award,
    CalendarDays,
    Check,
    ChevronDown,
    ClipboardCheck,
    Megaphone,
    Trophy,
} from '@lucide/vue';
import { onClickOutside } from '@vueuse/core';
import {
    computed,
    onMounted,
    onUnmounted,
    ref,
    useTemplateRef,
    watch,
} from 'vue';
import {
    Collapsible,
    CollapsibleContent,
    CollapsibleTrigger,
} from '@/components/ui/collapsible';
import { announcementCategories } from '@/lib/announcementCategories';
import { competitionIdentity } from '@/lib/competitionIdentity';
import type { CompetitionNavigation } from '@/types/public';

const props = defineProps<{
    mobile?: boolean;
    active: boolean;
    currentPath: string;
}>();
const emit = defineEmits<{ navigate: [] }>();
const page = usePage<{ competitionNavigation: CompetitionNavigation }>();
const open = ref(false);
const root = useTemplateRef<HTMLElement>('root');
const trigger = useTemplateRef<HTMLButtonElement>('trigger');
const icons = {
    megaphone: Megaphone,
    'clipboard-check': ClipboardCheck,
    'calendar-days': CalendarDays,
    trophy: Trophy,
    award: Award,
};
const entries = computed(() =>
    announcementCategories.map((category) => ({
        ...category,
        href: `/announcements?category=${category.value}`,
    })),
);
const competitionEntries = computed(() =>
    (page.props.competitionNavigation?.items ?? []).map((item) => {
        const identity = competitionIdentity(item);
        return {
            name: item.name,
            description:
                identity?.invitation ??
                item.shortDescription ??
                'Kabar terbaru dari arena ini.',
            href: `/announcements?competition=${encodeURIComponent(item.slug)}`,
            artwork: identity?.artwork ?? null,
        };
    }),
);
function setOpen(value: boolean) {
    open.value = value;
    if (value) {
        window.dispatchEvent(
            new CustomEvent('public-nav-open', { detail: 'announcement' }),
        );
        trigger.value?.focus({ preventScroll: true });
    }
}
function close() {
    open.value = false;
}
function escape(event: KeyboardEvent) {
    if (!open.value) return;
    event.preventDefault();
    event.stopPropagation();
    close();
    trigger.value?.focus();
}
function navigate() {
    close();
    emit('navigate');
}
function onOtherMenu(event: Event) {
    if ((event as CustomEvent).detail !== 'announcement') close();
}
onMounted(() => window.addEventListener('public-nav-open', onOtherMenu));
onUnmounted(() => window.removeEventListener('public-nav-open', onOtherMenu));
watch(() => props.currentPath, close);
onClickOutside(root, () => {
    if (!props.mobile && open.value) {
        close();
        trigger.value?.focus({ preventScroll: true });
    }
});
</script>
<template>
    <div
        ref="root"
        class="announcement-disclosure"
        :class="{ 'is-mobile': mobile }"
        @keydown.esc="escape"
    >
        <Collapsible :open="open" @update:open="setOpen">
            <CollapsibleTrigger as-child>
                <button
                    ref="trigger"
                    type="button"
                    class="competition-trigger announcement-trigger"
                    :class="mobile ? 'public-mobile-link' : 'public-nav-link'"
                    :data-active="active || undefined"
                    :aria-current="active ? 'location' : undefined"
                >
                    Pengumuman <ChevronDown aria-hidden="true" :size="15" />
                </button>
            </CollapsibleTrigger>
            <CollapsibleContent class="announcement-panel">
                <ul class="announcement-choices">
                    <li v-for="entry in entries" :key="entry.value">
                        <Link
                            :href="entry.href"
                            class="announcement-choice"
                            :aria-current="
                                currentPath === '/announcements' && undefined
                            "
                            @click="navigate"
                        >
                            <component
                                :is="icons[entry.icon]"
                                aria-hidden="true"
                                :size="20"
                            />
                            <span
                                ><strong>{{ entry.label }}</strong
                                ><small>{{ entry.description }}</small></span
                            >
                        </Link>
                    </li>
                </ul>
                <template v-if="competitionEntries.length">
                    <p class="announcement-section-label">Kabar per arena</p>
                    <ul class="announcement-competition-choices">
                        <li
                            v-for="entry in competitionEntries"
                            :key="entry.href"
                        >
                            <Link
                                :href="entry.href"
                                class="announcement-competition-choice"
                                @click="navigate"
                            >
                                <span class="announcement-competition-icon">
                                    <img
                                        v-if="entry.artwork"
                                        :src="`/images/collectiva/competitions/${entry.artwork}.svg`"
                                        alt=""
                                        width="34"
                                        height="26"
                                    />
                                    <Trophy
                                        v-else
                                        aria-hidden="true"
                                        :size="17"
                                    />
                                </span>
                                <span
                                    ><strong>{{ entry.name }}</strong
                                    ><small>{{
                                        entry.description
                                    }}</small></span
                                >
                                <ArrowRight aria-hidden="true" :size="16" />
                            </Link>
                        </li>
                    </ul>
                </template>
                <Link
                    href="/announcements"
                    class="competition-directory"
                    :aria-current="
                        currentPath === '/announcements' ? 'page' : undefined
                    "
                    @click="navigate"
                    >Lihat Semua Pengumuman
                    <Check
                        v-if="currentPath === '/announcements'"
                        :size="18" /><ArrowRight v-else :size="18"
                /></Link>
            </CollapsibleContent>
        </Collapsible>
    </div>
</template>
<style scoped>
.announcement-disclosure {
    position: relative;
    min-width: 0;
}
.announcement-trigger {
    display: inline-flex;
    align-items: center;
    gap: 0.35rem;
}
.announcement-panel {
    position: absolute;
    z-index: 20;
    inset-block-start: calc(100% + 0.45rem);
    left: 50%;
    translate: -50% 0;
    width: min(40rem, calc(100vw - 2rem));
    overflow: hidden;
    color: var(--color-brand-deep-purple);
    background: #fffdf8;
    border: 2px solid var(--color-brand-purple);
    border-top: 5px solid var(--color-brand-gold);
    border-radius: 0.85rem;
    box-shadow: 6px 7px 0 var(--color-brand-lavender);
}
.announcement-choices {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 0.25rem;
    padding: 0.7rem;
}
.announcement-choice {
    display: flex;
    align-items: flex-start;
    gap: 0.7rem;
    min-height: 4.8rem;
    padding: 0.8rem 0.7rem;
    border: 1px solid transparent;
    border-radius: 0.55rem;
}
.announcement-choice > svg {
    flex: 0 0 auto;
    margin-top: 0.15rem;
    color: var(--color-brand-purple);
}
.announcement-choice:nth-child(2) > svg {
    color: #b47700;
}
.announcement-choice:nth-child(3) > svg {
    color: #278c9e;
}
.announcement-choice:nth-child(4) > svg {
    color: var(--color-brand-bright-purple);
}
.announcement-choice:nth-child(5) > svg {
    color: #cb7b20;
}
.announcement-choice:hover,
.announcement-choice:focus-visible {
    background: var(--color-brand-lavender);
    border-color: rgb(91 75 154 / 25%);
    outline: none;
}
.announcement-choice span {
    display: grid;
    gap: 0.2rem;
    text-align: left;
}
.announcement-choice small {
    color: var(--color-brand-ink);
    line-height: 1.4;
}
.announcement-panel > .competition-directory {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 1rem;
    min-height: 3.25rem;
    padding: 0.8rem 1rem;
    color: var(--color-brand-deep-purple);
    background: var(--color-brand-gold);
    font-weight: 800;
    border-top: 2px solid var(--color-brand-ink);
}
.announcement-panel > .competition-directory:hover,
.announcement-panel > .competition-directory:focus-visible {
    background: #f7aa25;
    outline: none;
}
.announcement-section-label {
    padding: 0.15rem 0.95rem 0.35rem;
    color: var(--color-brand-purple);
    font-size: 0.68rem;
    font-weight: 900;
    letter-spacing: 0.14em;
    text-transform: uppercase;
}
.announcement-competition-choices {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 0.3rem;
    padding: 0 0.7rem 0.7rem;
}
.announcement-competition-choice {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    min-height: 3.2rem;
    padding: 0.45rem 0.55rem;
    border-radius: 0.45rem;
}
.announcement-competition-choice:hover,
.announcement-competition-choice:focus-visible {
    background: var(--color-brand-blue);
    outline: none;
}
.announcement-competition-choice span:nth-child(2) {
    display: grid;
    min-width: 0;
    gap: 0.1rem;
    text-align: left;
}
.announcement-competition-choice strong {
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
    font-size: 0.82rem;
}
.announcement-competition-choice small {
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
    color: var(--color-brand-ink);
    font-size: 0.7rem;
}
.announcement-competition-choice > svg {
    margin-left: auto;
    flex: 0 0 auto;
}
.announcement-competition-icon {
    display: grid;
    place-items: center;
    width: 2.1rem;
    height: 2.1rem;
    flex: 0 0 auto;
    background: var(--color-brand-lavender);
    border-radius: 0.35rem;
}
.is-mobile .announcement-panel {
    position: static;
    width: auto;
    translate: none;
    border: 0;
    border-top: 1px solid var(--color-brand-lavender);
    border-radius: 0;
    box-shadow: none;
}
.is-mobile .announcement-choices {
    grid-template-columns: 1fr;
}
.is-mobile .announcement-competition-choices {
    grid-template-columns: 1fr;
    padding-inline: 0;
}
@media (max-width: 639px) {
    .announcement-choices {
        grid-template-columns: 1fr;
    }
}
</style>
