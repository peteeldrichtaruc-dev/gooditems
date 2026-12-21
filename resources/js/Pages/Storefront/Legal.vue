<script setup lang="ts">
import PageMeta from '@/Components/PageMeta.vue';
import StorefrontLayout from '@/Layouts/StorefrontLayout.vue';
import type { LegalPageProps } from '@/types/legal';
import { Link } from '@inertiajs/vue3';
import { Mail } from 'lucide-vue-next';
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';

/*
 * Terms of Use, Seller Agreement and Privacy Policy. The text is Markdown in
 * resources/legal, turned into HTML on the server (raw HTML in the source is
 * stripped), with names and emails filled in from config/gooditems.php.
 * Read register: a contents list, a readable measure, no motion.
 */
const props = defineProps<LegalPageProps>();

/** The section currently under the top of the window, for the contents list. */
const activeId = ref<string | null>(null);
let observer: IntersectionObserver | undefined;

// Runs only after mount, so the server render never touches the window.
onMounted(() => {
    observer = new IntersectionObserver(
        (entries) => {
            for (const entry of entries) {
                if (entry.isIntersecting) activeId.value = entry.target.id;
            }
        },
        { rootMargin: '0px 0px -70% 0px' },
    );
    for (const item of props.document.toc) {
        const el = window.document.getElementById(item.id);
        if (el) observer.observe(el);
    }
});

onBeforeUnmount(() => observer?.disconnect());

// Privacy questions go to the Data Protection Officer; the rest to legal.
const askEmail = computed(() =>
    props.document.key === 'privacy'
        ? props.contact.privacy_email
        : props.contact.legal_email,
);
</script>

<template>
    <PageMeta :title="document.title" :meta="meta" />

    <StorefrontLayout :aisle-nav="false">
        <div class="mx-auto max-w-market px-4 pt-8 md:px-6 md:pt-12">
            <nav
                aria-label="Policies"
                class="flex flex-wrap gap-x-5 gap-y-2 text-sm print:hidden"
            >
                <template v-for="doc in documents" :key="doc.key">
                    <span
                        v-if="doc.key === document.key"
                        aria-current="page"
                        class="font-semibold text-ink"
                        >{{ doc.title }}</span
                    >
                    <Link
                        v-else
                        :href="doc.url"
                        class="text-kraft-ink underline-offset-4 hover:text-ink hover:underline"
                        >{{ doc.title }}</Link
                    >
                </template>
            </nav>

            <header class="mt-6 max-w-3xl">
                <h1 class="sign text-balance text-5xl md:text-6xl">
                    {{ document.title }}
                </h1>
                <p
                    class="mt-4 max-w-prose text-pretty text-lg leading-relaxed text-kraft-ink"
                >
                    {{ document.summary }}
                </p>
                <p
                    class="mt-3 text-sm text-ink"
                    :class="document.upcoming && 'font-semibold'"
                >
                    {{ document.upcoming ? 'Takes effect on' : 'Effective' }}
                    <time :datetime="document.effective_iso">{{
                        document.effective
                    }}</time>
                </p>
            </header>

            <div class="mt-10 grid gap-10 lg:grid-cols-4 lg:gap-16">
                <aside class="lg:col-span-1 print:hidden">
                    <nav aria-labelledby="toc-title" class="lg:sticky lg:top-6">
                        <h2 id="toc-title" class="sign text-xl">
                            On this page
                        </h2>
                        <ol class="mt-3 space-y-2 text-sm">
                            <li v-for="item in document.toc" :key="item.id">
                                <a
                                    :href="`#${item.id}`"
                                    :aria-current="
                                        activeId === item.id
                                            ? 'location'
                                            : undefined
                                    "
                                    class="underline-offset-4 hover:text-ink hover:underline"
                                    :class="
                                        activeId === item.id
                                            ? 'font-semibold text-ink underline decoration-2'
                                            : 'text-kraft-ink'
                                    "
                                    >{{ item.title }}</a
                                >
                            </li>
                        </ol>

                        <div
                            class="mt-8 hidden border-t-2 border-dashed border-kraft-deep pt-6 text-sm lg:block"
                        >
                            <h2 class="sign text-xl">Questions?</h2>
                            <p class="mt-2 leading-relaxed text-kraft-ink">
                                Write to us and a person will answer.
                            </p>
                            <a
                                :href="`mailto:${askEmail}`"
                                class="mt-3 inline-flex items-center gap-2 break-all font-semibold underline underline-offset-4 hover:no-underline"
                            >
                                <Mail
                                    class="h-4 w-4 shrink-0"
                                    aria-hidden="true"
                                />
                                {{ askEmail }}
                            </a>
                        </div>
                    </nav>
                </aside>

                <!-- eslint-disable-next-line vue/no-v-html -- built on the server from our own Markdown, raw HTML stripped -->
                <article
                    class="legal-prose lg:col-span-3"
                    v-html="document.html"
                />
            </div>
        </div>
    </StorefrontLayout>
</template>
