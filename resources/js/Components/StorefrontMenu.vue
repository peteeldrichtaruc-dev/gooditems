<script lang="ts">
/** A main link: a route name, and the route names (wildcards allowed) it's current on. */
export interface MainLink {
    label: string;
    route: string;
    current: string[];
}
</script>

<script setup lang="ts">
import type { StorefrontCategory } from '@/types/storefront';
import { Link, router } from '@inertiajs/vue3';
import { Menu, X } from 'lucide-vue-next';
import { onMounted, onUnmounted, ref } from 'vue';

/*
 * The storefront's menu below 1024px: Shop all, Stalls, Sell, then the aisles.
 * A native <dialog>: it traps focus, closes on Escape, a tap outside or any
 * page change, and gives focus back to the Menu button. It drops in from the
 * top in duration-feedback; with reduced motion it just appears.
 */
defineProps<{
    links: MainLink[];
    aisles: StorefrontCategory[];
}>();

const dialog = ref<HTMLDialogElement | null>(null);
const button = ref<HTMLButtonElement | null>(null);
const open = ref(false);

function show() {
    open.value = true;
    document.body.style.overflow = 'hidden';
    dialog.value?.showModal();
}

function close() {
    if (!open.value) return;
    open.value = false;
    document.body.style.overflow = '';
    dialog.value?.close();
    button.value?.focus();
}

let stopNavigate: (() => void) | undefined;
onMounted(() => {
    stopNavigate = router.on('navigate', close);
});
onUnmounted(() => {
    stopNavigate?.();
    document.body.style.overflow = '';
});

/** A tap on the dimmed area (the dialog itself, outside the panel) closes it. */
function onDialogClick(event: MouseEvent) {
    if (event.target === dialog.value) close();
}
</script>

<template>
    <button
        ref="button"
        type="button"
        class="flex h-11 items-center gap-2 px-2 font-semibold hover:opacity-80 lg:hidden"
        aria-haspopup="dialog"
        :aria-expanded="open"
        aria-controls="storefront-menu"
        @click="show"
    >
        <Menu class="h-6 w-6" aria-hidden="true" />
        <span class="sr-only sm:not-sr-only">Menu</span>
    </button>

    <dialog
        id="storefront-menu"
        ref="dialog"
        aria-label="Menu"
        class="m-0 h-full max-h-none w-full max-w-none bg-transparent p-0 backdrop:bg-ink/60"
        @cancel.prevent="close"
        @click="onDialogClick"
    >
        <div
            class="on-brand menu-drop max-h-full overflow-y-auto bg-brand text-white"
            scroll-region
        >
            <div class="flex items-center justify-between px-4 pb-2 pt-4">
                <p class="heading text-2xl text-white">Menu</p>
                <button
                    type="button"
                    class="-mr-2 flex h-11 w-11 items-center justify-center hover:opacity-80"
                    @click="close"
                >
                    <X class="h-6 w-6" aria-hidden="true" />
                    <span class="sr-only">Close menu</span>
                </button>
            </div>

            <nav aria-label="Main">
                <ul class="px-2">
                    <li v-for="link in links" :key="link.route">
                        <Link
                            :href="route(link.route)"
                            class="heading flex min-h-12 items-center px-2 text-3xl underline-offset-4 hover:opacity-80"
                            :class="{
                                'underline decoration-current decoration-2':
                                    link.current.some((n) =>
                                        route().current(n),
                                    ),
                            }"
                            :aria-current="
                                link.current.some((n) => route().current(n))
                                    ? 'page'
                                    : undefined
                            "
                        >
                            {{ link.label }}
                        </Link>
                    </li>
                </ul>
            </nav>

            <nav
                v-if="aisles.length"
                aria-label="Aisles"
                class="mt-3 border-t border-brand-deep px-4 pb-6 pt-4"
            >
                <p class="heading text-lg text-white">Aisles</p>
                <ul class="mt-1">
                    <li v-for="aisle in aisles" :key="aisle.slug">
                        <Link
                            :href="route('categories.show', aisle.slug)"
                            class="flex min-h-11 items-center font-semibold underline-offset-4 hover:underline"
                        >
                            {{ aisle.name }}
                        </Link>
                    </li>
                </ul>
            </nav>
        </div>
    </dialog>
</template>

<style scoped>
/* Drops in from the header (DESIGN.md › Motion: feedback timing). */
dialog[open] .menu-drop {
    animation: menu-drop theme('transitionDuration.feedback')
        theme('transitionTimingFunction.ui');
}

@keyframes menu-drop {
    from {
        opacity: 0;
        transform: translateY(-0.5rem);
    }
}

@media (prefers-reduced-motion: reduce) {
    dialog[open] .menu-drop {
        animation: none;
    }
}
</style>
