<script setup lang="ts">
import Price from '@/Components/Price.vue';
import SalesChart from '@/Components/SalesChart.vue';
import DashboardLayout from '@/Layouts/DashboardLayout.vue';
import type { AdminOverviewProps, Compared } from '@/types/admin';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { ArrowDown, ArrowRight, ArrowUp, Check, Inbox } from 'lucide-vue-next';
import { computed } from 'vue';

/*
 * Staff home: what's waiting first, then the period's figures beside the
 * period before. Money figures arrive only for admins (the server sends null
 * to moderators); what shows comes from the props and `auth.can`, never the role.
 */
const props = defineProps<AdminOverviewProps>();

const page = usePage();
const user = computed(() => page.props.auth.user);

const rangeLabel = computed(
    () => props.ranges.find((r) => r.key === props.range)?.label ?? '',
);
const previousLabel = computed(() =>
    props.range === 'month'
        ? 'the same days last month'
        : `the ${rangeLabel.value.toLowerCase().replace('last ', 'previous ')}`,
);

/** "▲ 12% vs …", "Same as …", or "None in …" when there's nothing to compare. */
const pesos = (cents: number) =>
    new Intl.NumberFormat('en-PH', {
        style: 'currency',
        currency: 'PHP',
        minimumFractionDigits: 2,
    }).format(cents / 100);

function change([now, before]: Compared, money = false) {
    if (before === 0)
        return now === 0
            ? { dir: 0, text: `None in ${previousLabel.value} either` }
            : { dir: 0, text: `None in ${previousLabel.value}` };
    if (now === 0)
        return {
            dir: -1,
            text: `Down from ${money ? pesos(before) : before.toLocaleString('en-PH')} in ${previousLabel.value}`,
        };
    const pct = Math.round(((now - before) / before) * 100);
    if (pct === 0) return { dir: 0, text: `Same as ${previousLabel.value}` };
    return {
        dir: pct > 0 ? 1 : -1,
        text: `${Math.abs(pct)}% ${pct > 0 ? 'more' : 'less'} than ${previousLabel.value}`,
    };
}

interface Figure {
    label: string;
    value: number;
    money?: boolean;
    compared?: Compared;
    note?: string;
    href?: string;
}

const money = computed<Figure[]>(() =>
    props.sales
        ? [
              {
                  label: 'Sales',
                  value: props.sales.sales_cents[0],
                  money: true,
                  compared: props.sales.sales_cents,
                  note: 'Items on placed orders, cancelled parcels left out',
              },
              {
                  label: 'Orders',
                  value: props.sales.orders[0],
                  compared: props.sales.orders,
                  href: route('admin.orders.index'),
              },
              {
                  label: 'Average order',
                  value: props.sales.average_cents[0],
                  money: true,
                  compared: props.sales.average_cents,
              },
              {
                  label: 'Commission earned',
                  value: props.sales.commission_cents[0],
                  money: true,
                  compared: props.sales.commission_cents,
              },
              ...(props.newUsers
                  ? [
                        {
                            label: 'New accounts',
                            value: props.newUsers[0],
                            compared: props.newUsers,
                        },
                    ]
                  : []),
          ]
        : [],
);

const moderationFigures = computed<Figure[]>(() => [
    {
        label: '1–2 star reviews',
        value: props.moderation.low_reviews[0],
        compared: props.moderation.low_reviews,
        href: route('admin.reviews.index', { tab: 'low' }),
    },
    {
        label: 'Reviews hidden',
        value: props.moderation.hidden_reviews[0],
        compared: props.moderation.hidden_reviews,
        href: route('admin.reviews.index', { tab: 'hidden' }),
    },
    {
        label: 'Products unpublished',
        value: props.moderation.unpublished_products[0],
        compared: props.moderation.unpublished_products,
    },
    {
        label: 'Stores suspended',
        value: props.moderation.suspended_stores,
        note: 'Right now',
        href: route('admin.stores.index', { status: 'suspended' }),
    },
]);

const waiting = computed(() => {
    const items: {
        count: number;
        title: string;
        body: string;
        href: string;
    }[] = [];
    if (props.moderation.pending_stores > 0)
        items.push({
            count: props.moderation.pending_stores,
            title:
                props.moderation.pending_stores === 1
                    ? 'Store application in review'
                    : 'Store applications in review',
            body: 'Oldest first. Approve them or send them back with a reason.',
            href: route('admin.stores.index'),
        });
    if (props.payouts && props.payouts.count > 0)
        items.push({
            count: props.payouts.count,
            title:
                props.payouts.count === 1
                    ? 'Payout request'
                    : 'Payout requests',
            body: 'Send the money, then mark each one paid with the reference.',
            href: route('admin.payouts.index'),
        });
    return items;
});
</script>

<template>
    <Head title="Overview · Admin" />

    <DashboardLayout area="admin" title="Overview">
        <div class="max-w-5xl space-y-10">
            <p v-if="user" class="text-board-muted">
                Signed in as
                <span class="font-semibold text-ink">{{ user.name }}</span>
                · {{ user.role_label }}
            </p>

            <section aria-labelledby="queue-heading" class="space-y-3">
                <h2 id="queue-heading" class="text-lg font-semibold">
                    Waiting for you
                </h2>
                <ul v-if="waiting.length" class="space-y-3">
                    <li v-for="item in waiting" :key="item.href">
                        <Link
                            :href="item.href"
                            class="flex items-center gap-4 border border-board-line px-5 py-4 transition-colors duration-feedback ease-market hover:bg-board-line/50"
                        >
                            <span
                                class="tnum min-w-8 bg-sun px-2 py-1 text-center text-lg font-semibold"
                                >{{ item.count }}</span
                            >
                            <span class="flex-1">
                                <span class="block font-semibold">{{
                                    item.title
                                }}</span>
                                <span class="block text-board-muted">
                                    <template
                                        v-if="
                                            payouts &&
                                            item.href ===
                                                route('admin.payouts.index')
                                        "
                                        ><Price :cents="payouts.amount_cents" />
                                        in total. </template
                                    >{{ item.body }}</span
                                >
                            </span>
                            <ArrowRight
                                class="h-5 w-5 shrink-0"
                                aria-hidden="true"
                            />
                        </Link>
                    </li>
                </ul>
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
                        <p class="font-semibold">Nothing waiting</p>
                        <p class="max-w-prose text-board-muted">
                            New store applications<template v-if="payouts">
                                and payout requests</template
                            >
                            show up here.
                        </p>
                    </div>
                </div>
            </section>

            <section aria-labelledby="period-heading" class="space-y-5">
                <div
                    class="flex flex-wrap items-end justify-between gap-x-6 gap-y-3"
                >
                    <div>
                        <h2 id="period-heading" class="text-lg font-semibold">
                            {{ rangeLabel }}
                        </h2>
                        <p class="text-sm text-board-muted">
                            {{ period.from }} to {{ period.to }}, Manila time
                        </p>
                    </div>
                    <nav aria-label="Period" class="min-w-0 max-w-full">
                        <ul class="tab-row scroll-cue">
                            <li
                                v-for="r in ranges"
                                :key="r.key"
                                class="shrink-0"
                            >
                                <Link
                                    :href="
                                        route('admin.overview', {
                                            range:
                                                r.key === '30d'
                                                    ? undefined
                                                    : r.key,
                                        })
                                    "
                                    preserve-scroll
                                    class="flex h-11 items-center border-b-2 px-3 font-semibold"
                                    :class="
                                        range === r.key
                                            ? 'border-ink text-ink'
                                            : 'border-transparent text-board-muted hover:text-ink'
                                    "
                                    :aria-current="
                                        range === r.key ? 'page' : undefined
                                    "
                                    >{{ r.label }}</Link
                                >
                            </li>
                        </ul>
                    </nav>
                </div>

                <template
                    v-for="group in [
                        { key: 'money', title: 'Sales', figures: money },
                        {
                            key: 'moderation',
                            title: 'Moderation',
                            figures: moderationFigures,
                        },
                    ]"
                    :key="group.key"
                >
                    <div v-if="group.figures.length" class="space-y-3">
                        <h3 class="font-semibold">{{ group.title }}</h3>
                        <dl
                            class="grid border-l border-t border-board-line sm:grid-cols-2 lg:grid-cols-4"
                            :class="
                                group.key === 'moderation'
                                    ? 'grid-cols-2'
                                    : 'grid-cols-1'
                            "
                        >
                            <div
                                v-for="f in group.figures"
                                :key="f.label"
                                class="space-y-1 border-b border-r border-board-line bg-board px-4 py-4"
                            >
                                <dt class="text-sm text-board-muted">
                                    <Link
                                        v-if="f.href"
                                        :href="f.href"
                                        class="underline-offset-4 hover:text-ink hover:underline"
                                        >{{ f.label }}</Link
                                    >
                                    <template v-else>{{ f.label }}</template>
                                </dt>
                                <dd class="tnum text-3xl font-semibold">
                                    <Price v-if="f.money" :cents="f.value" />
                                    <template v-else>{{
                                        f.value.toLocaleString('en-PH')
                                    }}</template>
                                </dd>
                                <dd
                                    v-if="f.compared"
                                    class="flex items-start gap-1 text-sm text-board-muted"
                                >
                                    <ArrowUp
                                        v-if="
                                            change(f.compared, f.money).dir > 0
                                        "
                                        class="mt-0.5 h-4 w-4 shrink-0 text-ink"
                                        aria-hidden="true"
                                    />
                                    <ArrowDown
                                        v-else-if="
                                            change(f.compared, f.money).dir < 0
                                        "
                                        class="mt-0.5 h-4 w-4 shrink-0 text-ink"
                                        aria-hidden="true"
                                    />
                                    <span>{{
                                        change(f.compared, f.money).text
                                    }}</span>
                                </dd>
                                <dd
                                    v-if="f.note"
                                    class="text-sm text-board-muted"
                                >
                                    {{ f.note }}
                                </dd>
                            </div>
                        </dl>
                    </div>
                </template>

                <div v-if="sales" class="space-y-3">
                    <h3 id="chart-heading" class="font-semibold">
                        Sales per {{ sales.chart.unit }}
                    </h3>
                    <SalesChart
                        :bars="sales.chart.bars"
                        :unit="sales.chart.unit"
                        aria-labelledby="chart-heading"
                    />
                </div>
            </section>

            <section
                v-if="!sales"
                aria-labelledby="role-heading"
                class="space-y-2"
            >
                <h2 id="role-heading" class="text-lg font-semibold">
                    What your role covers
                </h2>
                <p class="flex max-w-prose gap-2 text-board-muted">
                    <Check
                        class="mt-0.5 h-5 w-5 shrink-0 text-ink"
                        aria-hidden="true"
                    />
                    Moderation: store applications, unpublishing products,
                    hiding reviews and reading orders. Sales, payouts,
                    commission, settings and staff roles are handled by admins.
                </p>
            </section>
        </div>
    </DashboardLayout>
</template>
