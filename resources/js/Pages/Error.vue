<script setup lang="ts">
import DemoBanner from '@/Components/DemoBanner.vue';
import SearchForm from '@/Components/SearchForm.vue';
import Wordmark from '@/Components/Wordmark.vue';
import { Head, usePage } from '@inertiajs/vue3';
import {
    ArrowRight,
    Clock,
    Hourglass,
    Lock,
    RotateCw,
    SearchX,
    Wrench,
    type LucideIcon,
} from 'lucide-vue-next';
import { computed } from 'vue';

/*
 * Error pages (403, 404, 419, 429, 500, 503), rendered by bootstrap/app.php.
 * They can appear before the usual shared props exist (an unknown address
 * never reaches the web middleware), so this page only uses its own props:
 * no account menu, basket or aisle row. Each message says what happened and
 * what to do next. Links are plain <a> tags: after an error, a full page load
 * is the safest way back.
 */
const props = defineProps<{
    status: 403 | 404 | 419 | 429 | 500 | 503;
    appName: string;
    demoBanner: string | null;
}>();

interface Message {
    title: string;
    body: string;
    icon: LucideIcon;
    // "reload" offers a Try again button; "search" shows the search box.
    action: 'reload' | 'search' | 'none';
}

const messages: Record<typeof props.status, Message> = {
    404: {
        title: 'This stall isn’t here',
        body: 'The page may have moved, or the seller took the product down. Search the market, or start again from the front.',
        icon: SearchX,
        action: 'search',
    },
    403: {
        title: 'This part is closed to you',
        body: 'Your account doesn’t have access to this page. If you think it should, log in with the right account.',
        icon: Lock,
        action: 'none',
    },
    419: {
        title: 'This page sat open too long',
        body: 'For your safety, the form expired. Reload the page and send it again.',
        icon: Clock,
        action: 'reload',
    },
    429: {
        title: 'Slow down a little',
        body: 'We had a lot of requests from your connection in a short time. Wait a minute, then try again.',
        icon: Hourglass,
        action: 'reload',
    },
    500: {
        title: 'Something broke on our side',
        body: 'It’s not you. We’ve logged the problem and will look into it. Try again in a few minutes; your basket is safe.',
        icon: Wrench,
        action: 'reload',
    },
    503: {
        title: 'We’re setting up the stalls',
        body: 'The market is closed for a short update. Come back in a few minutes.',
        icon: Wrench,
        action: 'reload',
    },
};

const message = computed(() => messages[props.status] ?? messages[500]);

const reload = () => window.location.reload();

// Known only when the shared props exist (the request reached the web middleware).
const signedIn = computed(() => Boolean(usePage().props.auth?.user));
</script>

<template>
    <Head :title="message.title">
        <meta head-key="robots" name="robots" content="noindex" />
    </Head>

    <div class="flex min-h-screen flex-col bg-kraft text-ink">
        <DemoBanner :text="demoBanner" />
        <header class="on-tarp bg-tarp text-board">
            <div
                class="mx-auto flex max-w-market items-center px-4 pb-3 pt-4 md:px-6"
            >
                <a href="/" :aria-label="`${appName} home`">
                    <Wordmark />
                </a>
            </div>
        </header>
        <div class="awning" aria-hidden="true" />

        <main
            id="content"
            class="mx-auto flex w-full max-w-market flex-1 items-start justify-center px-4 pb-16 pt-10 md:px-6 md:pt-20"
        >
            <section
                class="board w-full max-w-2xl overflow-hidden"
                aria-labelledby="error-title"
            >
                <div class="awning-sm" aria-hidden="true" />
                <div class="px-5 pb-8 pt-6 md:px-10 md:pb-10 md:pt-8">
                    <component
                        :is="message.icon"
                        class="h-12 w-12 text-kraft-ink"
                        :stroke-width="1.5"
                        aria-hidden="true"
                    />
                    <h1
                        id="error-title"
                        class="sign mt-5 text-balance text-4xl md:text-5xl"
                    >
                        {{ message.title }}
                    </h1>
                    <p
                        class="mt-3 max-w-prose text-base leading-relaxed text-kraft-ink md:text-lg"
                    >
                        {{ message.body }}
                    </p>

                    <div v-if="message.action === 'search'" class="mt-6">
                        <SearchForm />
                    </div>

                    <div class="mt-6 flex flex-wrap items-center gap-3">
                        <button
                            v-if="message.action === 'reload'"
                            type="button"
                            class="sign inline-flex h-12 items-center gap-2 border-2 border-ink bg-sun px-5 text-xl text-ink transition-colors duration-feedback ease-market hover:bg-sun-deep"
                            @click="reload"
                        >
                            <RotateCw class="h-5 w-5" aria-hidden="true" />
                            Try again
                        </button>
                        <a
                            v-if="status === 403 && !signedIn"
                            href="/login"
                            class="sign inline-flex h-12 items-center gap-2 border-2 border-ink bg-sun px-5 text-xl text-ink transition-colors duration-feedback ease-market hover:bg-sun-deep"
                        >
                            Log in
                        </a>
                        <a
                            href="/"
                            class="sign inline-flex h-12 items-center gap-2 border-2 border-ink bg-board px-5 text-xl text-ink transition-colors duration-feedback ease-market hover:bg-sun/40"
                        >
                            Back to the market
                            <ArrowRight class="h-5 w-5" aria-hidden="true" />
                        </a>
                    </div>

                    <p class="mt-8 text-sm text-kraft-ink">
                        Error {{ status }}
                    </p>
                </div>
            </section>
        </main>
    </div>
</template>
