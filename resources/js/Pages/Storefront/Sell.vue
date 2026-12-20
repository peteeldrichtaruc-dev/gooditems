<script setup lang="ts">
import Badge from '@/Components/Badge.vue';
import Button from '@/Components/Button.vue';
import StoreStall from '@/Components/StoreStall.vue';
import StorefrontLayout from '@/Layouts/StorefrontLayout.vue';
import { statusTone, type SellPageProps } from '@/types/sell';
import { Head, Link } from '@inertiajs/vue3';
import { ArrowRight } from 'lucide-vue-next';

defineProps<SellPageProps>();

const steps = [
    {
        title: 'Apply',
        body: 'Tell us your store name, what you sell and where you ship from. You can change your application while it’s in review.',
    },
    {
        title: 'We check your store',
        body: 'Someone on our team reads every application. We email you the decision, and if something’s missing we say what, so you can fix it and send it again.',
    },
    {
        title: 'Open your stall',
        body: 'Set your shipping fee, list your products and start taking orders. You pack and ship your own orders anywhere in the Philippines.',
    },
];

const lookFor = [
    'You make, grow or source what you sell, in the Philippines.',
    'You pack and ship your own orders.',
    'Your prices and photos are honest about what arrives.',
    'Your stock counts are accurate, so sold-out items show as sold out.',
    'Your shipping fee is clear before a shopper checks out.',
];

const needs = [
    'A store name and a one-line tagline',
    'A short description of what you sell and how it’s made',
    'An email or phone number we can reach you on',
    'The pickup address couriers collect from',
    'A logo and a banner, if you have them (you can add them later)',
];
</script>

<template>
    <Head :title="`Sell on ${$page.props.appName}`" />

    <StorefrontLayout flush-footer>
        <!-- Hero: the pitch and the one next step for whoever is looking. -->
        <section
            class="mx-auto max-w-market px-4 pb-12 pt-10 md:px-6 md:pb-16 md:pt-16"
        >
            <h1 class="sign max-w-3xl text-5xl md:text-7xl">
                Take a stall at {{ $page.props.appName }}
            </h1>
            <p
                class="mt-5 max-w-2xl text-pretty text-lg leading-relaxed text-kraft-ink md:text-xl"
            >
                A market for independent makers and small shops from around the
                Philippines. You set your prices and ship your own orders.
                Nobody pays to rank higher, and every stall is checked by our
                team before it opens, so shoppers trust what they find here.
            </p>

            <div class="mt-8 flex flex-wrap items-center gap-x-6 gap-y-4">
                <template v-if="next === 'sign-up'">
                    <Button :href="route('register')">
                        Create an account to apply
                        <ArrowRight class="h-5 w-5" aria-hidden="true" />
                    </Button>
                    <p class="text-kraft-ink">
                        Already shop here?
                        <Link
                            :href="route('sell.apply')"
                            class="font-semibold text-ink underline decoration-transparent underline-offset-4 transition-colors hover:decoration-current focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                            >Log in to apply</Link
                        >
                    </p>
                </template>

                <template v-else-if="next === 'confirm-email'">
                    <Button :href="route('verification.notice')">
                        Confirm your email to apply
                        <ArrowRight class="h-5 w-5" aria-hidden="true" />
                    </Button>
                    <p class="max-w-sm text-kraft-ink">
                        We need a confirmed email before you apply, so we can
                        send you the decision.
                    </p>
                </template>

                <template v-else-if="next === 'apply'">
                    <Button :href="route('sell.apply')">
                        Start your application
                        <ArrowRight class="h-5 w-5" aria-hidden="true" />
                    </Button>
                </template>

                <template v-else-if="application">
                    <Button
                        v-if="$page.props.auth.can.accessVendor"
                        :href="route('vendor.dashboard')"
                    >
                        Go to your seller dashboard
                        <ArrowRight class="h-5 w-5" aria-hidden="true" />
                    </Button>
                    <Button v-else :href="route('sell.application')">
                        See your application
                        <ArrowRight class="h-5 w-5" aria-hidden="true" />
                    </Button>
                    <p class="flex items-center gap-2 text-kraft-ink">
                        {{ application.name }}
                        <Badge :tone="statusTone[application.status]">{{
                            application.status_label
                        }}</Badge>
                    </p>
                </template>
            </div>
        </section>

        <!-- A sample stall card, so sellers see what their listing looks like. Labelled as a sample. -->
        <section
            aria-labelledby="preview-title"
            class="border-t-2 border-kraft-deep"
        >
            <div
                class="mx-auto grid max-w-market gap-8 px-4 py-12 md:grid-cols-2 md:items-center md:px-6 md:py-16"
            >
                <div class="space-y-3">
                    <h2 id="preview-title" class="sign text-3xl md:text-4xl">
                        Your stall, in the stalls list
                    </h2>
                    <p class="text-lg leading-relaxed">
                        Shoppers browse stalls as cards like this one. Your
                        name, your tagline and where you ship from show up here.
                    </p>
                </div>
                <div class="w-full max-w-sm md:justify-self-end">
                    <p class="mb-2 text-sm text-board-muted">
                        Sample, for illustration only.
                    </p>
                    <StoreStall
                        :href="route('sell')"
                        name="Your stall name"
                        :stall="1"
                        town="Your town"
                        sells="Your one-line tagline, in your own words."
                        :cod="true"
                    />
                </div>
            </div>
        </section>

        <!-- How it works: three numbered signs. -->
        <section
            aria-labelledby="how-title"
            class="border-t-2 border-kraft-deep"
        >
            <div class="mx-auto max-w-market px-4 py-12 md:px-6 md:py-16">
                <h2 id="how-title" class="sign text-4xl md:text-5xl">
                    How it works
                </h2>
                <ol class="mt-8 grid gap-8 md:grid-cols-3 md:gap-10">
                    <li v-for="(step, index) in steps" :key="step.title">
                        <span
                            class="sign flex h-12 w-12 items-center justify-center bg-ink text-3xl text-sun"
                            aria-hidden="true"
                            >{{ index + 1 }}</span
                        >
                        <h3 class="sign mt-4 text-3xl">
                            <span class="sr-only">Step {{ index + 1 }}: </span
                            >{{ step.title }}
                        </h3>
                        <p
                            class="mt-2 max-w-prose leading-relaxed text-kraft-ink"
                        >
                            {{ step.body }}
                        </p>
                    </li>
                </ol>
            </div>
        </section>

        <!-- What we look for / what you'll need, on boards. -->
        <section
            aria-label="Before you apply"
            class="mx-auto grid max-w-market gap-6 px-4 pb-16 md:grid-cols-2 md:px-6"
        >
            <div class="board p-5 sm:p-6">
                <h2 class="sign text-3xl">What we look for</h2>
                <ul class="mt-4 space-y-3">
                    <li
                        v-for="item in lookFor"
                        :key="item"
                        class="flex gap-3 leading-relaxed"
                    >
                        <span
                            class="mt-2.5 h-2 w-2 shrink-0 bg-tarp"
                            aria-hidden="true"
                        />
                        {{ item }}
                    </li>
                </ul>
            </div>
            <div class="board p-5 sm:p-6">
                <h2 class="sign text-3xl">What you’ll need</h2>
                <ul class="mt-4 space-y-3">
                    <li
                        v-for="item in needs"
                        :key="item"
                        class="flex gap-3 leading-relaxed"
                    >
                        <span
                            class="mt-2.5 h-2 w-2 shrink-0 bg-tarp"
                            aria-hidden="true"
                        />
                        {{ item }}
                    </li>
                </ul>
            </div>
            <p class="board p-5 leading-relaxed md:col-span-2 md:p-6">
                {{ $page.props.appName }} takes a commission on each sale. We
                show you the rate before your stall opens. There are no paid
                placements: nobody can buy a higher spot.
            </p>
        </section>
    </StorefrontLayout>
</template>
