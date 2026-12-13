<script setup lang="ts">
import { Link } from '@inertiajs/vue3';

defineProps<{
    href: string;
}>();
</script>

<template>
    <Link
        :href="href"
        class="block w-full px-4 py-2.5 text-start text-base leading-5 text-ink transition-colors hover:bg-sun/40 focus:outline-none focus-visible:bg-sun/60"
    >
        <slot />
    </Link>
</template>
