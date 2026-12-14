<script setup lang="ts">
import { useDelayedFlag } from '@/composables/useDelayedFlag';
import { LoaderCircle } from 'lucide-vue-next';
import { nextTick, onBeforeUnmount, onMounted, ref, useId, watch } from 'vue';

/*
 * Full-screen "please wait" for actions that change the whole session
 * (signing out; placing an order later). DESIGN.md › Loading & feedback.
 *
 * - The page behind goes inert the moment `show` turns on, so nothing can be
 *   pressed twice; the overlay itself appears only if the wait passes the
 *   loading delay, then stays at least the minimum time.
 * - It's teleported to <body>, outside the page that goes inert, and has its
 *   own live region (the shared announcer is inside the inert page, and
 *   inert content isn't announced). Focus moves into the card when it shows,
 *   and back to the control that started it if the page stays (a failure).
 * - Client only: nothing renders during SSR.
 */
const props = defineProps<{
    show: boolean;
    message: string;
}>();

const mounted = ref(false);
const root = ref<HTMLElement | null>(null);
const card = ref<HTMLElement | null>(null);
const titleId = useId();
const visible = useDelayedFlag(() => props.show);
const status = ref('');

let madeInert: Element[] = [];
let returnFocus: HTMLElement | null = null;

function setPageInert(on: boolean) {
    if (on) {
        returnFocus =
            document.activeElement instanceof HTMLElement
                ? document.activeElement
                : null;
        madeInert = [...document.body.children].filter(
            (el) => el !== root.value && !el.hasAttribute('inert'),
        );
        madeInert.forEach((el) => el.setAttribute('inert', ''));
    } else {
        madeInert.forEach((el) => el.removeAttribute('inert'));
        madeInert = [];
        // Still on the same page (the action failed): back to where we were.
        if (returnFocus?.isConnected) returnFocus.focus();
        returnFocus = null;
    }
}

onMounted(() => {
    mounted.value = true;
    watch(
        () => props.show,
        async (on) => {
            await nextTick(); // the teleported root exists before we skip it
            setPageInert(on);
        },
        { immediate: true },
    );
    watch(visible, async (shown) => {
        status.value = shown ? props.message : '';
        if (shown) {
            await nextTick();
            card.value?.focus();
        }
    });
});

onBeforeUnmount(() => setPageInert(false));
</script>

<template>
    <Teleport v-if="mounted" to="body">
        <div ref="root">
            <p class="sr-only" role="status" aria-live="polite">
                {{ status }}
            </p>
            <Transition
                enter-active-class="transition-opacity duration-state ease-market"
                enter-from-class="opacity-0"
                leave-active-class="transition-opacity duration-feedback ease-market"
                leave-to-class="opacity-0"
            >
                <div
                    v-if="visible"
                    class="fixed inset-0 z-50 flex items-center justify-center bg-kraft/90 px-4"
                >
                    <div
                        ref="card"
                        role="dialog"
                        aria-modal="true"
                        aria-busy="true"
                        :aria-labelledby="titleId"
                        tabindex="-1"
                        class="board w-full max-w-sm overflow-hidden focus:outline-none"
                    >
                        <div class="h-3 bg-tarp" aria-hidden="true" />
                        <div class="awning-sm" aria-hidden="true" />
                        <div
                            class="flex flex-col items-center gap-4 px-6 pb-8 pt-4"
                        >
                            <LoaderCircle
                                class="h-10 w-10 text-tarp motion-safe:animate-spin"
                                aria-hidden="true"
                            />
                            <p :id="titleId" class="sign text-center text-3xl">
                                {{ message }}
                            </p>
                        </div>
                    </div>
                </div>
            </Transition>
        </div>
    </Teleport>
</template>
