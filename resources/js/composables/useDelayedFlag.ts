import { onScopeDispose, ref, watch, type Ref } from 'vue';

/**
 * Loading timing (DESIGN.md › Loading & feedback): a busy state becomes
 * visible only if the wait passes `delay`, and once visible it stays for at
 * least `minimum`, so quick actions never flicker a spinner or overlay.
 * Disable controls from the raw busy value; show feedback from this flag.
 */
export const LOADING_DELAY = 200;
export const LOADING_MINIMUM = 300;

export function useDelayedFlag(
    source: () => boolean,
    { delay = LOADING_DELAY, minimum = LOADING_MINIMUM } = {},
): Ref<boolean> {
    const visible = ref(false);

    // SSR renders the idle state; timers only run in the browser.
    if (typeof window === 'undefined') return visible;

    let showTimer: number | undefined;
    let hideTimer: number | undefined;
    let shownAt = 0;

    const clear = () => {
        window.clearTimeout(showTimer);
        window.clearTimeout(hideTimer);
    };

    watch(
        source,
        (busy) => {
            clear();
            if (busy) {
                if (visible.value) return; // still showing: keep it up
                showTimer = window.setTimeout(() => {
                    visible.value = true;
                    shownAt = Date.now();
                }, delay);
            } else if (visible.value) {
                const left = minimum - (Date.now() - shownAt);
                hideTimer = window.setTimeout(
                    () => (visible.value = false),
                    Math.max(0, left),
                );
            }
        },
        { immediate: true },
    );

    onScopeDispose(clear);

    return visible;
}
