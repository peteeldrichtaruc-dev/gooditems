<script setup lang="ts">
import { X } from 'lucide-vue-next';
import { computed, onUnmounted, ref, useId, watch } from 'vue';

/*
 * Dialog on the native <dialog> element: it traps focus, closes on Escape and
 * returns focus to the opener. Use it only when the task needs interruption
 * (confirming something destructive), never as a first thought.
 *
 * Board panel with a 2px ink border on an ink scrim. Opens with a short fade
 * and 8px rise (duration-state); with reduced motion it only fades.
 */
const props = withDefaults(
    defineProps<{
        show?: boolean;
        title?: string;
        maxWidth?: 'sm' | 'md' | 'lg' | 'xl' | '2xl';
        closeable?: boolean;
    }>(),
    {
        show: false,
        title: undefined,
        maxWidth: 'lg',
        closeable: true,
    },
);

const emit = defineEmits<{ close: [] }>();
const dialog = ref<HTMLDialogElement | null>(null);
const showSlot = ref(props.show);
const titleId = `modal-${useId()}`;

watch(
    () => props.show,
    (show) => {
        if (show) {
            document.body.style.overflow = 'hidden';
            showSlot.value = true;
            dialog.value?.showModal();
        } else {
            document.body.style.overflow = '';
            setTimeout(() => {
                dialog.value?.close();
                showSlot.value = false;
            }, 200);
        }
    },
);

function close() {
    if (props.closeable) emit('close');
}

onUnmounted(() => {
    document.body.style.overflow = '';
});

const maxWidthClass = computed(
    () =>
        ({
            sm: 'sm:max-w-sm',
            md: 'sm:max-w-md',
            lg: 'sm:max-w-lg',
            xl: 'sm:max-w-xl',
            '2xl': 'sm:max-w-2xl',
        })[props.maxWidth],
);
</script>

<template>
    <dialog
        ref="dialog"
        class="z-50 m-0 min-h-full min-w-full overflow-y-auto bg-transparent backdrop:bg-transparent"
        :aria-labelledby="title ? titleId : undefined"
        @cancel.prevent="close"
    >
        <div
            class="fixed inset-0 z-50 flex items-end justify-center overflow-y-auto px-4 py-6 sm:items-center"
            scroll-region
        >
            <Transition
                enter-active-class="transition-opacity duration-state ease-market"
                enter-from-class="opacity-0"
                leave-active-class="transition-opacity duration-feedback ease-market"
                leave-to-class="opacity-0"
            >
                <div
                    v-show="show"
                    class="fixed inset-0 bg-ink/60"
                    aria-hidden="true"
                    @click="close"
                />
            </Transition>

            <Transition
                enter-active-class="transition duration-state ease-market"
                enter-from-class="opacity-0 motion-safe:translate-y-2"
                leave-active-class="transition duration-feedback ease-market"
                leave-to-class="opacity-0"
            >
                <div
                    v-show="show"
                    class="relative w-full border-board border-ink bg-board text-ink"
                    :class="maxWidthClass"
                >
                    <div
                        v-if="title || closeable"
                        class="flex items-start gap-4 px-5 pt-5 sm:px-6"
                    >
                        <h2
                            v-if="title"
                            :id="titleId"
                            class="text-xl font-semibold leading-snug"
                        >
                            {{ title }}
                        </h2>
                        <button
                            v-if="closeable"
                            type="button"
                            class="-mr-2 -mt-2 ml-auto flex h-11 w-11 items-center justify-center hover:bg-board-line"
                            @click="close"
                        >
                            <X class="h-5 w-5" aria-hidden="true" />
                            <span class="sr-only">Close</span>
                        </button>
                    </div>
                    <slot v-if="showSlot" />
                </div>
            </Transition>
        </div>
    </dialog>
</template>
