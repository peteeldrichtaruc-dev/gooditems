<script setup lang="ts">
import { ImageUp } from 'lucide-vue-next';
import { computed, onUnmounted, ref } from 'vue';

/*
 * Image upload control. Use inside <Field> and bind its `control`; the model is
 * the chosen File (null until one is picked). Shows the current image or a
 * preview of the new one at the shape it will be shown in.
 */
defineOptions({ inheritAttrs: false });

const file = defineModel<File | null>({ required: true });

const props = withDefaults(
    defineProps<{
        currentUrl?: string | null;
        shape?: 'square' | 'banner';
        alt: string;
    }>(),
    { currentUrl: null, shape: 'square' },
);

const preview = ref<string | null>(null);
const shown = computed(() => preview.value ?? props.currentUrl);

function pick(event: Event) {
    const chosen = (event.target as HTMLInputElement).files?.[0] ?? null;
    if (preview.value) URL.revokeObjectURL(preview.value);
    preview.value = chosen ? URL.createObjectURL(chosen) : null;
    file.value = chosen;
}

onUnmounted(() => {
    if (preview.value) URL.revokeObjectURL(preview.value);
});
</script>

<template>
    <div
        class="flex flex-col gap-3"
        :class="{ 'sm:flex-row sm:items-center': shape === 'square' }"
    >
        <div
            class="flex shrink-0 items-center justify-center overflow-hidden rounded-xl border border-line bg-tile"
            :class="shape === 'square' ? 'h-24 w-24' : 'aspect-[4/1] w-full'"
        >
            <img
                v-if="shown"
                :src="shown"
                :alt="alt"
                class="h-full w-full object-cover"
            />
            <ImageUp
                v-else
                class="h-8 w-8 text-muted"
                :stroke-width="1.5"
                aria-hidden="true"
            />
        </div>
        <input
            v-bind="$attrs"
            type="file"
            accept="image/jpeg,image/png,image/webp"
            class="block w-full text-sm text-muted file:mr-4 file:h-11 file:cursor-pointer file:rounded-full file:border file:border-solid file:border-brand file:bg-surface file:px-4 file:font-sans file:text-base file:font-semibold file:text-brand file:text-ink hover:file:bg-tile"
            @change="pick"
        />
    </div>
</template>
