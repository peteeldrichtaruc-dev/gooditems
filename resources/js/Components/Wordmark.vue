<script setup lang="ts">
/*
 * The Gooditems logo, from the brand artwork (resources/images/brand/gooditems-logo.png),
 * generated into resources/images/brand/generated. WebP with a PNG fallback, 1x and 2x, imported through
 * Vite so the files are hashed. Width and height are set, so nothing shifts while
 * it loads, on the server or in the browser.
 *
 * The logo is the flat mark (bag, tag and word) on a flat board: square, 2px ink
 * border, no rivets. The tagline is left out at these sizes (it would be specks)
 * and the footer blurb says it instead.
 * - header: 44px tall. Loads first: it's the top of every page.
 * - compact: 32px tall, for the dashboards.
 * - sign: 64px tall, for the footer.
 *
 * The surrounding link keeps its own accessible name ("Gooditems home").
 */
import { computed } from 'vue';
import logo32 from '../../images/brand/generated/logo-32.png';
import logo32Webp from '../../images/brand/generated/logo-32.webp';
import logo32x2 from '../../images/brand/generated/logo-32@2x.png';
import logo32x2Webp from '../../images/brand/generated/logo-32@2x.webp';
import logo44 from '../../images/brand/generated/logo-44.png';
import logo44Webp from '../../images/brand/generated/logo-44.webp';
import logo44x2 from '../../images/brand/generated/logo-44@2x.png';
import logo44x2Webp from '../../images/brand/generated/logo-44@2x.webp';
import logo64 from '../../images/brand/generated/logo-64.png';
import logo64Webp from '../../images/brand/generated/logo-64.webp';
import logo64x2 from '../../images/brand/generated/logo-64@2x.png';
import logo64x2Webp from '../../images/brand/generated/logo-64@2x.webp';

const props = withDefaults(
    defineProps<{ variant?: 'header' | 'compact' | 'sign' }>(),
    { variant: 'header' },
);

const variants = {
    header: {
        width: 140,
        height: 44,
        png: [logo44, logo44x2],
        webp: [logo44Webp, logo44x2Webp],
    },
    compact: {
        width: 102,
        height: 32,
        png: [logo32, logo32x2],
        webp: [logo32Webp, logo32x2Webp],
    },
    sign: {
        width: 199,
        height: 64,
        png: [logo64, logo64x2],
        webp: [logo64Webp, logo64x2Webp],
    },
};

const image = computed(() => variants[props.variant]);
const srcset = (files: string[]) => `${files[0]} 1x, ${files[1]} 2x`;
</script>

<template>
    <picture class="block shrink-0">
        <source type="image/webp" :srcset="srcset(image.webp)" />
        <img
            :src="image.png[0]"
            :srcset="srcset(image.png)"
            :width="image.width"
            :height="image.height"
            :alt="$page.props.appName"
            decoding="async"
            :fetchpriority="variant === 'header' ? 'high' : undefined"
            :loading="variant === 'sign' ? 'lazy' : undefined"
            class="block"
        />
    </picture>
</template>
