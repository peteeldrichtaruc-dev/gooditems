<script setup lang="ts">
import { computed } from 'vue';

// Money is always integer centavos; display as ₱1,299.00.
const props = defineProps<{ cents: number }>();

const formatter = new Intl.NumberFormat('en-PH', {
    style: 'currency',
    currency: 'PHP',
    minimumFractionDigits: 2,
});

const label = computed(() => formatter.format(props.cents / 100));
</script>

<template>
    <span class="tnum whitespace-nowrap">{{ label }}</span>
</template>
