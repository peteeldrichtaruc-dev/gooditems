import type { Directive } from 'vue';

/*
 * v-reveal: scroll reveal for storefront content (see DESIGN.md › Motion).
 *
 *   v-reveal          reveals the element itself
 *   v-reveal.stagger  reveals each direct child, staggered as they enter together
 *
 * Progressive enhancement: the SSR HTML and the no-JS page are fully visible.
 * On the client, only elements that start below the fold are hidden and then
 * revealed once. Reduced motion, a missing IntersectionObserver, or anything
 * already on screen at mount is left untouched.
 */

const STAGGER_MS = 60;
const STAGGER_CAP_MS = 240;

let observer: IntersectionObserver | null = null;

const REVEAL_MS = 320; // matches transitionDuration.reveal

const reveal = (el: HTMLElement, delay: number) => {
    // Clean up after this element's own transform transition. Children (e.g. a
    // hovered board's lift) bubble their own transitionend events, so check the target;
    // the timeout covers a cancelled transition.
    const finish = () => {
        window.clearTimeout(fallback);
        el.removeEventListener('transitionend', onEnd);
        el.classList.remove('reveal-in');
        el.style.transitionDelay = '';
    };
    const onEnd = (event: TransitionEvent) => {
        if (event.target === el && event.propertyName === 'transform') finish();
    };
    const fallback = window.setTimeout(finish, delay + REVEAL_MS + 50);

    el.style.transitionDelay = delay ? `${delay}ms` : '';
    el.addEventListener('transitionend', onEnd);
    el.classList.add('reveal-in');
    el.classList.remove('reveal-pending');
};

const getObserver = () => {
    observer ??= new IntersectionObserver(
        (entries) => {
            const entering = entries
                .filter((entry) => entry.isIntersecting)
                .map((entry) => entry.target as HTMLElement)
                .sort((a, b) =>
                    a.compareDocumentPosition(b) &
                    Node.DOCUMENT_POSITION_FOLLOWING
                        ? -1
                        : 1,
                );

            entering.forEach((el, i) => {
                observer?.unobserve(el);
                const delay = el.dataset.revealStagger
                    ? Math.min(i * STAGGER_MS, STAGGER_CAP_MS)
                    : 0;
                reveal(el, delay);
            });
        },
        // Pixel-based trigger: reveal as soon as an item is 48px into view.
        { threshold: 0, rootMargin: '0px 0px -48px 0px' },
    );
    return observer;
};

const canAnimate = () =>
    typeof window !== 'undefined' &&
    'IntersectionObserver' in window &&
    !window.matchMedia('(prefers-reduced-motion: reduce)').matches;

const isBelowFold = (el: HTMLElement) =>
    el.getBoundingClientRect().top > window.innerHeight;

const targetsOf = (el: HTMLElement, stagger: boolean) =>
    stagger ? (Array.from(el.children) as HTMLElement[]) : [el];

export const vReveal: Directive<HTMLElement> = {
    mounted(el, binding) {
        if (!canAnimate()) return;
        const stagger = Boolean(binding.modifiers.stagger);

        targetsOf(el, stagger)
            .filter(isBelowFold)
            .forEach((target) => {
                if (stagger) target.dataset.revealStagger = '1';
                target.classList.add('reveal-pending');
                getObserver().observe(target);
            });
    },
    beforeUnmount(el, binding) {
        if (!observer) return;
        targetsOf(el, Boolean(binding.modifiers.stagger)).forEach((target) =>
            observer?.unobserve(target),
        );
    },
};

/* Server render: the directive adds nothing, so SSR HTML stays fully visible. */
export const vRevealSSR: Directive<HTMLElement> = {
    getSSRProps: () => ({}),
};
