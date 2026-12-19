<script setup lang="ts">
import { CircleAlert } from 'lucide-vue-next';
import { computed, useId } from 'vue';

/*
 * A labelled form control with an optional hint and error. The hint sits under
 * the control, so grid rows keep their inputs aligned. The control goes in
 * the default slot and binds `control` for its id and ARIA wiring:
 *
 *   <Field label="Email" :error="form.errors.email" v-slot="{ control }">
 *       <TextInput v-model="form.email" type="email" v-bind="control" />
 *   </Field>
 *
 * Errors are price red with an icon, so forms sit on a board (red fails
 * contrast on kraft). Labels are Barlow, sentence case (The Painted Sign Rule).
 */
const props = defineProps<{
    label: string;
    hint?: string;
    error?: string;
    /** Shown as "(optional)" after the label; fields are required by default. */
    optional?: boolean;
    id?: string;
}>();

const generatedId = useId();
const id = computed(() => props.id ?? `field-${generatedId}`);
const hintId = computed(() => `${id.value}-hint`);
const errorId = computed(() => `${id.value}-error`);

const control = computed(() => ({
    id: id.value,
    'aria-invalid': props.error ? true : undefined,
    'aria-describedby':
        [props.hint ? hintId.value : '', props.error ? errorId.value : '']
            .filter(Boolean)
            .join(' ') || undefined,
}));
</script>

<template>
    <div class="space-y-1.5">
        <label :for="id" class="block font-semibold text-ink">
            {{ label }}
            <span v-if="optional" class="font-normal text-board-muted"
                >(optional)</span
            >
        </label>
        <slot :control="control" />
        <!-- Below the control, so fields in one row keep their inputs level even when a hint is longer. -->
        <p v-if="hint" :id="hintId" class="text-sm text-board-muted">
            {{ hint }}
        </p>
        <p
            v-if="error"
            :id="errorId"
            class="flex items-start gap-1.5 text-sm font-semibold text-price"
        >
            <CircleAlert class="mt-px h-4 w-4 shrink-0" aria-hidden="true" />
            <span>{{ error }}</span>
        </p>
    </div>
</template>
