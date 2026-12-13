<script setup lang="ts">
import StorefrontLayout from '@/Layouts/StorefrontLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import { ArrowLeft } from 'lucide-vue-next';

/* Honest placeholder for storefront areas that arrive in later roadmap chunks. */
defineProps<{ title: string; message: string }>();
</script>

<template>
    <Head :title="title" />

    <StorefrontLayout>
        <section class="mx-auto max-w-market px-4 py-12 md:px-6 md:py-20">
            <div class="board max-w-2xl p-6 md:p-10">
                <h1 class="sign text-5xl md:text-6xl">{{ title }}</h1>
                <p class="mt-4 text-lg leading-relaxed">{{ message }}</p>
                <Link
                    :href="route('home')"
                    class="sign mt-8 inline-flex h-12 items-center gap-2 border-board border-ink bg-sun px-5 text-xl text-ink transition-colors hover:bg-sun-deep"
                >
                    <ArrowLeft class="h-5 w-5" aria-hidden="true" />
                    Back to the market
                </Link>
            </div>
        </section>
    </StorefrontLayout>
</template>
