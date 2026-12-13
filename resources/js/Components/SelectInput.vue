<script setup lang="ts" generic="T extends string | number">
import { ChevronDown } from 'lucide-vue-next';

/* Native select, restyled. Use inside <Field> and bind its `control`. */
defineOptions({ inheritAttrs: false });

const model = defineModel<T | null>({ required: true });

defineProps<{
    options: { value: T; label: string }[];
    /** Adds a first, unselectable "choose one" option. */
    placeholder?: string;
}>();
</script>

<template>
    <div class="relative">
        <select
            v-bind="$attrs"
            v-model="model"
            class="control h-11 appearance-none bg-none pr-10"
        >
            <option v-if="placeholder" :value="null" disabled>
                {{ placeholder }}
            </option>
            <option
                v-for="option in options"
                :key="option.value"
                :value="option.value"
            >
                {{ option.label }}
            </option>
        </select>
        <ChevronDown
            class="pointer-events-none absolute right-3 top-1/2 h-5 w-5 -translate-y-1/2 text-ink"
            aria-hidden="true"
        />
    </div>
</template>
