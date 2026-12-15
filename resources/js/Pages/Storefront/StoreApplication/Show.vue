<script setup lang="ts">
import Badge from '@/Components/Badge.vue';
import Button from '@/Components/Button.vue';
import StorefrontLayout from '@/Layouts/StorefrontLayout.vue';
import { statusTone, type StoreApplication } from '@/types/sell';
import { Head, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

/*
 * The owner's view of their application: where it stands, what happens next,
 * and what they sent.
 */
const props = defineProps<{
    application: StoreApplication;
    can: { edit: boolean };
}>();

const app = computed(() => props.application);

const heading = computed(
    () =>
        ({
            pending: `We’re reviewing ${app.value.name}`,
            rejected: `We couldn’t approve ${app.value.name} yet`,
            approved: `${app.value.name} is approved`,
            suspended: `${app.value.name} is suspended`,
        })[app.value.status],
);

const email = computed(() => usePage().props.auth.user?.email);

// Dates in Manila time on the server render and in the browser alike.
const formatDate = (iso: string | null) =>
    iso
        ? new Intl.DateTimeFormat('en-PH', {
              dateStyle: 'long',
              timeZone: 'Asia/Manila',
          }).format(new Date(iso))
        : null;

const details = computed(() => [
    { label: 'Web address', value: `/stores/${app.value.slug}` },
    { label: 'Tagline', value: app.value.tagline },
    { label: 'About your store', value: app.value.description },
    {
        label: 'Contact',
        value: [app.value.contact_email, app.value.contact_phone]
            .filter(Boolean)
            .join(' · '),
    },
    {
        label: 'Pickup address',
        value: [
            app.value.address_street,
            app.value.address_barangay,
            app.value.address_city,
            app.value.address_province,
            `${app.value.address_region} ${app.value.address_postal_code}`,
        ].join(', '),
    },
]);
</script>

<template>
    <Head title="Your application" />

    <StorefrontLayout :aisle-nav="false">
        <div class="mx-auto max-w-2xl px-4 pt-8 md:pt-12">
            <p class="flex flex-wrap items-center gap-2 text-kraft-ink">
                Your application
                <Badge :tone="statusTone[app.status]">{{
                    app.status_label
                }}</Badge>
            </p>
            <h1 class="sign mt-2 text-4xl md:text-5xl">{{ heading }}</h1>

            <div
                class="mt-4 max-w-prose space-y-3 text-pretty text-lg leading-relaxed text-kraft-ink"
            >
                <template v-if="app.status === 'pending'">
                    <p>
                        Sent {{ formatDate(app.submitted_at) }}. Someone on our
                        team reads every application, and we’ll email
                        <strong class="font-semibold text-ink">{{
                            email
                        }}</strong>
                        when we’ve decided.
                    </p>
                    <p>
                        You can still change your application while it’s in
                        review.
                    </p>
                </template>
                <template v-else-if="app.status === 'rejected'">
                    <p>
                        Reviewed {{ formatDate(app.reviewed_at) }}. Fix what our
                        team asked about and send it again; it goes back into
                        review.
                    </p>
                </template>
                <template v-else-if="app.status === 'approved'">
                    <p>
                        Approved {{ formatDate(app.reviewed_at) }}. Set your
                        shipping fee and finish your store page from your seller
                        dashboard.
                    </p>
                </template>
                <template v-else>
                    <p>
                        Your store is hidden from the market while it’s
                        suspended. You can still pack, ship or cancel the orders
                        shoppers already placed. Reply to the email we sent if
                        you think this is a mistake.
                    </p>
                </template>
            </div>

            <div
                v-if="app.status === 'rejected' && app.rejection_reason"
                class="board mt-6 border-l-8 p-5 sm:p-6"
            >
                <h2 class="font-semibold">What our team said</h2>
                <p class="mt-2 whitespace-pre-line leading-relaxed">
                    {{ app.rejection_reason }}
                </p>
            </div>

            <div
                v-if="app.status === 'suspended' && app.suspension_reason"
                class="board mt-6 border-l-8 p-5 sm:p-6"
            >
                <h2 class="font-semibold">What our team said</h2>
                <p class="mt-2 whitespace-pre-line leading-relaxed">
                    {{ app.suspension_reason }}
                </p>
            </div>

            <div v-if="app.status === 'suspended'" class="mt-6">
                <Button :href="route('vendor.orders.index')">
                    Go to your orders
                </Button>
            </div>

            <div v-if="app.status === 'approved'" class="mt-6">
                <Button :href="route('vendor.dashboard')">
                    Go to your seller dashboard
                </Button>
            </div>

            <div v-if="can.edit" class="mt-6">
                <Button :href="route('sell.application.edit')">
                    {{
                        app.status === 'rejected'
                            ? 'Fix and send again'
                            : 'Edit your application'
                    }}
                </Button>
            </div>

            <section
                aria-labelledby="sent-title"
                class="board mt-10 p-5 sm:p-6"
            >
                <h2 id="sent-title" class="sign text-3xl">What you sent</h2>

                <div
                    v-if="app.banner_url || app.logo_url"
                    class="mt-5 space-y-3"
                >
                    <img
                        v-if="app.banner_url"
                        :src="app.banner_url"
                        alt="Your store banner"
                        width="1200"
                        height="300"
                        class="aspect-[4/1] w-full border border-board-line object-cover"
                    />
                    <img
                        v-if="app.logo_url"
                        :src="app.logo_url"
                        alt="Your store logo"
                        width="96"
                        height="96"
                        class="h-24 w-24 border border-board-line object-cover"
                    />
                </div>

                <dl class="mt-5 divide-y divide-board-line">
                    <div
                        v-for="item in details"
                        :key="item.label"
                        class="grid gap-1 py-3 sm:grid-cols-3 sm:gap-4"
                    >
                        <dt class="font-semibold">{{ item.label }}</dt>
                        <dd
                            class="whitespace-pre-line leading-relaxed sm:col-span-2"
                        >
                            {{ item.value }}
                        </dd>
                    </div>
                </dl>
            </section>
        </div>
    </StorefrontLayout>
</template>
