<script setup lang="ts">
import type { PageMeta } from '@/types/storefront';
import { Head, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

/*
 * Title, description, canonical URL and sharing tags for a storefront page,
 * built on the server (App\Support\PageMeta) and rendered into the SSR head.
 * The title gets " · {appName}" from the title template; og:title doesn't.
 */
const props = defineProps<{
    title: string;
    meta: PageMeta;
}>();

const appName = computed(() => usePage().props.appName);
const card = computed(() =>
    props.meta.image ? 'summary_large_image' : 'summary',
);
</script>

<template>
    <Head :title="title">
        <meta
            head-key="description"
            name="description"
            :content="meta.description"
        />
        <link head-key="canonical" rel="canonical" :href="meta.canonical" />
        <meta
            v-if="meta.robots"
            head-key="robots"
            name="robots"
            :content="meta.robots"
        />
        <meta
            head-key="og:site_name"
            property="og:site_name"
            :content="appName"
        />
        <meta head-key="og:title" property="og:title" :content="title" />
        <meta
            head-key="og:description"
            property="og:description"
            :content="meta.description"
        />
        <meta head-key="og:type" property="og:type" :content="meta.type" />
        <meta head-key="og:url" property="og:url" :content="meta.canonical" />
        <meta head-key="og:locale" property="og:locale" content="en_PH" />
        <meta
            v-if="meta.image"
            head-key="og:image"
            property="og:image"
            :content="meta.image"
        />
        <meta
            v-if="meta.image"
            head-key="og:image:alt"
            property="og:image:alt"
            :content="title"
        />
        <meta
            v-for="(content, property) in meta.extra"
            :key="property"
            :head-key="property"
            :property="property"
            :content="content"
        />
        <meta head-key="twitter:card" name="twitter:card" :content="card" />
        <meta
            v-if="meta.image"
            head-key="twitter:image"
            name="twitter:image"
            :content="meta.image"
        />
        <!-- Escaped on the server (StructuredData::encode), so it's safe as raw text. -->
        <component
            :is="'script'"
            v-if="meta.json_ld"
            head-key="ld+json"
            type="application/ld+json"
            >{{ meta.json_ld }}</component
        >
    </Head>
</template>
