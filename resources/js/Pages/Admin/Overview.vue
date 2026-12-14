<script setup lang="ts">
import DashboardLayout from '@/Layouts/DashboardLayout.vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { ArrowRight, Check, Inbox } from 'lucide-vue-next';
import { computed } from 'vue';

/*
 * Staff home. Queues and metrics arrive with their features; until then it
 * shows an honest empty queue and what this person's role covers. What is
 * shown comes from `auth.can`, never from the role itself.
 */
const page = usePage();
const user = computed(() => page.props.auth.user);
const can = computed(() => page.props.auth.can);
const pendingStores = computed(
    () => page.props.adminCounts?.pendingStores ?? 0,
);

const moderation = [
    'Review store applications and approve or reject them, with a reason',
    'Suspend stores that break the rules',
    'Unpublish products, with a reason the seller sees',
    'Hide reviews, with a reason',
    'View orders (read only)',
];

const platform = [
    'Manage categories',
    'Mark seller payouts as paid',
    'Set the commission rate and platform settings',
    'Suspend users and change staff roles',
];
</script>

<template>
    <Head title="Overview · Admin" />

    <DashboardLayout area="admin" title="Overview">
        <div class="max-w-4xl space-y-10">
            <p v-if="user" class="text-board-muted">
                Signed in as
                <span class="font-semibold text-ink">{{ user.name }}</span>
                · {{ user.role_label }}
            </p>

            <section aria-labelledby="queue-heading" class="space-y-3">
                <h2 id="queue-heading" class="text-lg font-semibold">
                    Waiting for review
                </h2>
                <Link
                    v-if="pendingStores > 0"
                    :href="route('admin.stores.index')"
                    class="flex items-center gap-4 border border-board-line px-5 py-4 transition-colors duration-feedback ease-market hover:bg-board-line/50"
                >
                    <span
                        class="tnum min-w-8 bg-sun px-2 py-1 text-center text-lg font-semibold"
                        >{{ pendingStores }}</span
                    >
                    <span class="flex-1">
                        <span class="block font-semibold">{{
                            pendingStores === 1
                                ? 'Store application in review'
                                : 'Store applications in review'
                        }}</span>
                        <span class="block text-board-muted"
                            >Oldest first. Approve them or send them back with a
                            reason.</span
                        >
                    </span>
                    <ArrowRight class="h-5 w-5 shrink-0" aria-hidden="true" />
                </Link>
                <div
                    v-else
                    class="flex items-start gap-4 border border-board-line px-5 py-6"
                >
                    <Inbox
                        class="mt-0.5 h-6 w-6 shrink-0 text-board-muted"
                        stroke-width="1.75"
                        aria-hidden="true"
                    />
                    <div class="space-y-1">
                        <p class="font-semibold">Nothing to review</p>
                        <p class="max-w-prose text-board-muted">
                            New store applications show up here. Unpublished
                            products and hidden reviews join them in later
                            updates.
                        </p>
                    </div>
                </div>
            </section>

            <section aria-labelledby="role-heading" class="space-y-3">
                <h2 id="role-heading" class="text-lg font-semibold">
                    What your role covers
                </h2>
                <div class="grid gap-8 md:grid-cols-2">
                    <div class="space-y-3">
                        <h3 class="font-semibold">Moderation</h3>
                        <ul class="space-y-2">
                            <li
                                v-for="item in moderation"
                                :key="item"
                                class="flex gap-2"
                            >
                                <Check
                                    class="mt-0.5 h-5 w-5 shrink-0"
                                    aria-hidden="true"
                                />
                                <span>{{ item }}</span>
                            </li>
                        </ul>
                    </div>
                    <div class="space-y-3">
                        <h3 class="font-semibold">Money, settings and staff</h3>
                        <ul v-if="can.managePlatform" class="space-y-2">
                            <li
                                v-for="item in platform"
                                :key="item"
                                class="flex gap-2"
                            >
                                <Check
                                    class="mt-0.5 h-5 w-5 shrink-0"
                                    aria-hidden="true"
                                />
                                <span>{{ item }}</span>
                            </li>
                        </ul>
                        <p v-else class="max-w-prose text-board-muted">
                            Payouts, commission, platform settings and staff
                            roles are handled by admins. Ask an admin if
                            something there needs changing.
                        </p>
                    </div>
                </div>
            </section>
        </div>
    </DashboardLayout>
</template>
