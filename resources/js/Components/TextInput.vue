<script setup lang="ts">
import { onMounted, ref } from 'vue';

/* Single-line text control. Use inside <Field> and bind its `control`. */
const model = defineModel<string>({ required: true });

const input = ref<HTMLInputElement | null>(null);

onMounted(() => {
    if (input.value?.hasAttribute('autofocus')) {
        input.value?.focus();
    }
});

defineExpose({ focus: () => input.value?.focus() });
</script>

<template>
    <input ref="input" v-model="model" class="control h-11" />
</template>
