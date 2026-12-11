import { onBeforeUnmount, onMounted } from 'vue';
import type { Ref } from 'vue';

type MatchMedia = ReturnType<typeof import('gsap').gsap.matchMedia>;
type Tween = ReturnType<typeof import('gsap').gsap.to>;
type TweenVars = Parameters<typeof import('gsap').gsap.from>[1];

type NavigatorWithDeviceHints = Navigator & {
    deviceMemory?: number;
    connection?: { saveData?: boolean; effectiveType?: string };
};

/** Low-tier devices keep reveals and hover feedback but skip infinite/decorative motion. */
function isLowTierEnvironment(): boolean {
    const nav = navigator as NavigatorWithDeviceHints;

    return (
        (typeof nav.hardwareConcurrency === 'number' &&
            nav.hardwareConcurrency <= 2) ||
        (typeof nav.deviceMemory === 'number' && nav.deviceMemory <= 2) ||
        Boolean(nav.connection?.saveData) ||
        ['slow-2g', '2g'].includes(nav.connection?.effectiveType ?? '')
    );
}

const once = (trigger: Element | string, start = 'top 86%') => ({
    trigger,
    start,
    once: true,
});

/**
 * Homepage motion. Three families only:
 *  1. Load: hero timeline + decorative float/parallax.
 *  2. One-shot scroll reveals, each with its own direction/easing.
 *  3. Scrubbed motion: experience words drift, final CTA sun grows.
 *
 * Everything is scoped to `rootRef` and reverted on unmount. Reduced-motion
 * users get opacity-only reveals (an alternative, not nothing).
 */
export function useHomeMotion(rootRef: Ref<HTMLElement | null>): void {
    let mm: MatchMedia | undefined;
    let disposed = false;

    onMounted(async () => {
        const root = rootRef.value;

        if (!root) return;

        // GSAP + ScrollTrigger are ~110 kB. Keep them out of the hydration
        // path so they never block first paint; the SSR markup is already
        // visible while these chunks load.
        const [gsapModule, scrollTriggerModule] = await Promise.all([
            import('gsap'),
            import('gsap/ScrollTrigger'),
        ]);

        if (disposed) return;

        const { gsap } = gsapModule;
        const { ScrollTrigger } = scrollTriggerModule;

        gsap.registerPlugin(ScrollTrigger);

        const lowTier = isLowTierEnvironment();
        const t = lowTier ? 0.75 : 1; // duration scale
        mm = gsap.matchMedia(root);

        // ── Full motion ────────────────────────────────────────────────
        mm.add('(prefers-reduced-motion: no-preference)', () => {
            const hero = root.querySelector<HTMLElement>('[data-hero-root]');

            // 1. HERO ENTRANCE (~1.4s). Content is readable at once; this
            //    only choreographs it into place.
            const floats: Tween[] = [];
            let heroVisible = true;
            let entered = false;
            const syncLoops = () =>
                floats.forEach((tw) =>
                    entered && heroVisible ? tw.play() : tw.pause(),
                );

            const tl = gsap.timeline({
                defaults: { ease: 'power3.out' },
                onComplete: () => {
                    entered = true;
                    syncLoops();
                },
            });

            tl.from(
                '[data-hero=label]',
                { y: 14, opacity: 0, rotate: -7, duration: 0.5 * t },
                0,
            )
                .from(
                    '[data-hero=line]',
                    {
                        yPercent: 115,
                        duration: 0.85 * t,
                        stagger: 0.1,
                        ease: 'power4.out',
                    },
                    0.08,
                )
                .from(
                    '[data-hero=sub]',
                    { y: 18, opacity: 0, duration: 0.55 * t, stagger: 0.08 },
                    0.3,
                )
                .from(
                    '[data-hero=cta]',
                    { y: 16, opacity: 0, duration: 0.5 * t, stagger: 0.08 },
                    0.45,
                )
                .from(
                    '[data-hero=ring]',
                    { opacity: 0, scale: 0.85, duration: 1 * t },
                    0.15,
                )
                .from(
                    '[data-hero=emblem]',
                    {
                        scale: 0.45,
                        rotate: -45,
                        opacity: 0,
                        duration: 0.95 * t,
                        ease: 'back.out(1.6)',
                    },
                    0.1,
                )
                .from(
                    '[data-hero=obj]',
                    {
                        opacity: 0,
                        scale: 0.3,
                        x: (i: number) => [-110, 110, -110, 110][i] ?? 0,
                        y: (i: number) => [-100, -80, 100, 100][i] ?? 0,
                        rotate: (i: number) => [-40, 35, 30, -35][i] ?? 0,
                        duration: 0.9 * t,
                        stagger: 0.09,
                        ease: 'back.out(1.4)',
                    },
                    0.25,
                );

            // Decorative loops: few, slow, paused while the hero is offscreen.
            if (!lowTier && hero) {
                gsap.utils
                    .toArray<HTMLElement>('[data-hero=obj]')
                    .forEach((el, i) => {
                        floats.push(
                            gsap.to(el, {
                                y: i % 2 ? 11 : -11,
                                rotation: i % 2 ? -2.5 : 2.5,
                                duration: 2.4 + i * 0.35,
                                ease: 'sine.inOut',
                                yoyo: true,
                                repeat: -1,
                                paused: true,
                            }),
                        );
                    });
                floats.push(
                    gsap.to('[data-hero=ring]', {
                        rotation: 360,
                        duration: 120,
                        ease: 'none',
                        repeat: -1,
                        paused: true,
                    }),
                );
                ScrollTrigger.create({
                    trigger: hero,
                    start: 'top bottom',
                    end: 'bottom top',
                    onToggle: (self) => {
                        heroVisible = self.isActive;
                        syncLoops();
                    },
                });
            }

            // 2. SECTION REVEALS: each one fits what it reveals.
            gsap.utils
                .toArray<HTMLElement>(
                    '.hf-arenas__title, .hf-dates__title, .hf-cta__title',
                )
                .forEach((h) => {
                    gsap.from(h.querySelectorAll('.hf-mask__in'), {
                        yPercent: 115,
                        duration: 0.9 * t,
                        stagger: 0.1,
                        ease: 'power4.out',
                        scrollTrigger: once(h, 'top 88%'),
                    });
                });

            const panel = (sel: string, vars: TweenVars, start = 'top 88%') => {
                const el = root.querySelector<HTMLElement>(sel);

                if (!el) return;

                gsap.from(el, {
                    opacity: 0,
                    duration: 0.9 * t,
                    clearProps: 'transform,opacity',
                    scrollTrigger: once(el, start),
                    ...vars,
                });
            };

            panel('[data-arena=flaghunt]', { x: -90, ease: 'power4.out' });
            panel('[data-arena=clash]', {
                x: 90,
                rotate: 2,
                ease: 'power4.out',
            });
            panel('[data-arena=plaithon]', {
                y: 60,
                scale: 0.94,
                ease: 'back.out(1.3)',
            });
            panel('[data-arena=sonic]', { y: 90, ease: 'expo.out' });

            const bars = root.querySelectorAll('[data-arena=sonic] .hf-eq i');

            if (bars.length) {
                gsap.from(bars, {
                    scaleY: 0,
                    transformOrigin: 'bottom',
                    duration: 0.7 * t,
                    stagger: { each: 0.03, from: 'center' },
                    ease: 'power3.out',
                    clearProps: 'transform',
                    scrollTrigger: once('[data-arena=sonic]', 'top 80%'),
                });
            }

            gsap.from('.hf-stage [data-stage=beam]', {
                opacity: 0,
                duration: 1.1 * t,
                scrollTrigger: once('.hf-stage', 'top 78%'),
            });
            gsap.from('.hf-stage [data-stage=figure]', {
                y: 70,
                opacity: 0,
                duration: 0.8 * t,
                stagger: 0.12,
                ease: 'back.out(1.5)',
                scrollTrigger: once('.hf-stage', 'top 78%'),
            });

            gsap.from('[data-step]', {
                y: 110,
                opacity: 0,
                duration: 0.9 * t,
                stagger: 0.14,
                ease: 'expo.out',
                clearProps: 'transform,opacity',
                scrollTrigger: once('.hf-steps', 'top 82%'),
            });

            gsap.utils
                .toArray<HTMLElement>('[data-reveal=rise], [data-cta=fade]')
                .forEach((el) => {
                    gsap.from(el, {
                        y: 22,
                        opacity: 0,
                        duration: 0.7 * t,
                        ease: 'power3.out',
                        scrollTrigger: once(el, 'top 90%'),
                    });
                });

            const badges = gsap.utils.toArray<HTMLElement>('[data-cta=badge]');

            if (badges.length) {
                gsap.from(badges, {
                    opacity: 0,
                    scale: 0.6,
                    x: (i: number) => [-120, 140, -100, 120][i] ?? 0,
                    y: (i: number) => [-90, -40, 110, 90][i] ?? 0,
                    rotate: (i: number) => [-40, 35, 30, -30][i] ?? 0,
                    duration: 1 * t,
                    stagger: 0.1,
                    ease: 'back.out(1.3)',
                    scrollTrigger: once('.hf-cta', 'top 45%'),
                });
            }

            gsap.from('[data-cta=year]', {
                yPercent: 35,
                opacity: 0,
                duration: 1.1 * t,
                ease: 'power3.out',
                scrollTrigger: once('.hf-cta', 'top 45%'),
            });

            // 3. SCRUBBED MOTION: one trigger each.
            const words = root.querySelector('.hf-exp__words');

            if (words && !lowTier) {
                const drift = gsap.timeline({
                    defaults: { ease: 'none' },
                    scrollTrigger: {
                        trigger: words,
                        start: 'top bottom',
                        end: 'bottom top',
                        scrub: 0.5,
                    },
                });

                gsap.utils
                    .toArray<HTMLElement>('[data-scrub]')
                    .forEach((el) => {
                        const dir = Number(el.dataset.scrub);

                        drift.fromTo(
                            el,
                            { xPercent: dir * -5 },
                            { xPercent: dir * 5 },
                            0,
                        );
                    });
            }

            gsap.fromTo(
                '[data-cta=sun]',
                { scale: 0.04 },
                {
                    scale: 1,
                    ease: 'none',
                    scrollTrigger: {
                        trigger: '.hf-cta',
                        start: 'top 85%',
                        end: 'top 10%',
                        scrub: 0.5,
                    },
                },
            );
        });

        // Pointer parallax: mouse only, never on touch or reduced motion.
        mm.add(
            '(prefers-reduced-motion: no-preference) and (hover: hover) and (pointer: fine)',
            () => {
                const hero =
                    root.querySelector<HTMLElement>('[data-hero-root]');

                if (!hero || lowTier) return;

                const movers = gsap.utils
                    .toArray<HTMLElement>('[data-hero=layer]')
                    .map((el) => ({
                        depth: Number(el.dataset.depth ?? 20),
                        x: gsap.quickTo(el, 'x', {
                            duration: 0.9,
                            ease: 'power3',
                        }),
                        y: gsap.quickTo(el, 'y', {
                            duration: 0.9,
                            ease: 'power3',
                        }),
                    }));
                const onMove = (e: PointerEvent) => {
                    if (e.pointerType !== 'mouse') return;

                    const r = hero.getBoundingClientRect();
                    const nx = ((e.clientX - r.left) / r.width) * 2 - 1;
                    const ny = ((e.clientY - r.top) / r.height) * 2 - 1;

                    movers.forEach((m) => {
                        m.x(nx * m.depth);
                        m.y(ny * m.depth);
                    });
                };

                hero.addEventListener('pointermove', onMove);

                return () => hero.removeEventListener('pointermove', onMove);
            },
        );

        // ── Reduced motion: same layout, opacity-only reveals ───────────
        mm.add('(prefers-reduced-motion: reduce)', () => {
            gsap.from(
                '[data-hero=label], [data-hero=line], [data-hero=sub], [data-hero=cta], [data-hero=emblem], [data-hero=obj]',
                { opacity: 0, duration: 0.6, stagger: 0.04 },
            );
            gsap.utils
                .toArray<HTMLElement>(
                    '.hf-arenas__title, .hf-dates__title, .hf-cta__title, [data-arena], [data-step], [data-reveal=rise], .hf-stage, .hf-exp__words, [data-cta=fade], [data-cta=badge]',
                )
                .forEach((el) => {
                    gsap.from(el, {
                        opacity: 0,
                        duration: 0.6,
                        clearProps: 'opacity',
                        scrollTrigger: once(el, 'top 90%'),
                    });
                });
        });

        // ── Touch: no hover, so the panel nearest the screen centre "plays" ──
        mm.add('(hover: none)', () => {
            gsap.utils.toArray<HTMLElement>('.hf-arena').forEach((el) => {
                ScrollTrigger.create({
                    trigger: el,
                    start: 'top 62%',
                    end: 'bottom 38%',
                    toggleClass: { targets: el, className: 'is-live' },
                });
            });
        });

        // Fonts change line boxes; measure again once they settle.
        void document.fonts?.ready.then(() => {
            if (!disposed) ScrollTrigger.refresh();
        });
    });

    onBeforeUnmount(() => {
        disposed = true;
        mm?.revert();
        mm = undefined;
    });
}
