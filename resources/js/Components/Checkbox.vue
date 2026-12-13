<script setup lang="ts">
/*
 * Square checkbox. With a slot it renders its own label (the usual case):
 *   <Checkbox v-model:checked="form.remember">Remember me</Checkbox>
 */
defineOptions({ inheritAttrs: false });

const checked = defineModel<boolean>('checked', { required: true });

defineProps<{
    value?: string;
}>();
</script>

<template>
    <label
        v-if="$slots.default"
        class="inline-flex min-h-11 cursor-pointer items-center gap-3"
    >
        <input
            v-model="checked"
            type="checkbox"
            :value="value"
            class="checkbox"
            v-bind="$attrs"
        />
        <span><slot /></span>
    </label>
    <input
        v-else
        v-model="checked"
        type="checkbox"
        :value="value"
        class="checkbox"
        v-bind="$attrs"
    />
</template>
