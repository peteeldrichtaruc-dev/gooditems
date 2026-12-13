<script setup lang="ts">
/* Multi-line text control. Use inside <Field> and bind its `control`. */
const model = defineModel<string>({ required: true });

withDefaults(defineProps<{ rows?: number }>(), { rows: 4 });
</script>

<template>
    <textarea
        v-model="model"
        :rows="rows"
        class="control resize-y py-2.5 leading-relaxed"
    />
</template>
