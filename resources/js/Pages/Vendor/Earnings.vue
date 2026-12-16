<script setup lang="ts">
import Badge from '@/Components/Badge.vue';
import Button from '@/Components/Button.vue';
import CodLimitMeter from '@/Components/CodLimitMeter.vue';
import DataTable, { type Column } from '@/Components/DataTable.vue';
import Field from '@/Components/Field.vue';
import Pagination from '@/Components/Pagination.vue';
import Price from '@/Components/Price.vue';
import TextInput from '@/Components/TextInput.vue';
import DashboardLayout from '@/Layouts/DashboardLayout.vue';
import type { Paginated } from '@/types';
import { manilaDate } from '@/types/admin';
import type {
    CodLimitState,
    EarningsRefund,
    EarningsRow,
    EarningsSummary,
    EarningsTab,
    PayoutPanel,
    PayoutRow,
    SettleDetails,
    SettlementRow,
} from '@/types/vendor';
import { Head, Link, useForm } from '@inertiajs/vue3';
import {
    Banknote,
    CreditCard,
    Landmark,
    Smartphone,
    Wallet,
} from 'lucide-vue-next';
import { computed } from 'vue';

/*
 * The stall's money with Gooditems. Online payments: Gooditems holds them and
 * owes the stall its share once the parcel is delivered. Cash on Delivery:
 * the stall keeps the cash and owes the commission, taken from its online
 * earnings. One balance combines both; below zero, the stall owes.
 */
const props = defineProps<{
    summary: EarningsSummary;
    rate: string;
    tab: EarningsTab;
    account: { label: string; account_name: string } | null;
    payout: PayoutPanel;
    refunds: EarningsRefund[];
    settlements: SettlementRow[];
    settle: SettleDetails;
    codLimit: CodLimitState;
    parcels: Paginated<EarningsRow>;
}>();

const owes = computed(() => props.summary.balance_cents < 0);

const pesos = (cents: number) => (cents / 100).toFixed(2);
const form = useForm({
    amount:
        props.summary.balance_cents > 0
            ? pesos(props.summary.balance_cents)
            : '',
});
function requestPayout() {
    if (form.processing) return;
    form.post(route('vendor.earnings.payouts.store'), {
        preserveScroll: true,
        onSuccess: () => form.reset(),
    });
}

const payoutTone: Record<PayoutRow['status'], 'sun' | 'tarp' | 'ink'> = {
    requested: 'sun',
    paid: 'tarp',
    declined: 'ink',
};

const tabs: { key: EarningsTab; label: string }[] = [
    { key: 'all', label: 'All' },
    { key: 'available', label: 'Available' },
    { key: 'pending', label: 'Pending' },
    { key: 'cod', label: 'Cash on delivery' },
];

const columns: Column[] = [
    { key: 'number', label: 'Order' },
    { key: 'payment', label: 'Paid', phoneHidden: true },
    { key: 'sale', label: 'Sale', align: 'right', phoneHidden: true },
    {
        key: 'commission',
        label: 'Commission',
        align: 'right',
        phoneHidden: true,
    },
    { key: 'net', label: 'You earn', align: 'right' },
];

const states: Record<
    EarningsRow['state'],
    { label: string; tone: 'tarp' | 'sun' | 'neutral' | 'ink' }
> = {
    available: { label: 'Available', tone: 'tarp' },
    pending: { label: 'Pending delivery', tone: 'sun' },
    cod_owed: { label: 'Commission owed', tone: 'ink' },
    cod_pending: { label: 'On its way', tone: 'neutral' },
};
</script>

<template>
    <Head title="Earnings · Seller" />

    <DashboardLayout area="vendor" title="Earnings">
        <div class="space-y-8">
            <!-- The balance and what makes it up. -->
            <section aria-labelledby="balance-heading" class="space-y-3">
                <h2 id="balance-heading" class="sr-only">Your balance</h2>
                <dl
                    class="grid border border-board-line sm:grid-cols-3 sm:divide-x sm:divide-board-line"
                >
                    <div
                        class="border-b border-board-line px-5 py-4 sm:border-b-0"
                    >
                        <dt class="text-board-muted">
                            {{
                                owes
                                    ? 'You owe Gooditems'
                                    : 'Available to pay out'
                            }}
                        </dt>
                        <dd
                            class="tnum text-3xl font-semibold"
                            :class="owes ? 'text-price' : ''"
                        >
                            <Price :cents="Math.abs(summary.balance_cents)" />
                        </dd>
                    </div>
                    <div
                        class="border-b border-board-line px-5 py-4 sm:border-b-0"
                    >
                        <dt class="text-board-muted">Pending delivery</dt>
                        <dd class="tnum text-2xl font-semibold">
                            <Price :cents="summary.pending_cents" />
                        </dd>
                    </div>
                    <div class="px-5 py-4">
                        <dt class="text-board-muted">Paid out</dt>
                        <dd class="tnum text-2xl font-semibold">
                            <Price :cents="summary.paid_out_cents" />
                        </dd>
                        <p
                            v-if="summary.requested_cents > 0"
                            class="text-sm text-board-muted"
                        >
                            Plus <Price :cents="summary.requested_cents" />
                            requested
                        </p>
                    </div>
                </dl>

                <div class="space-y-2 text-sm leading-relaxed">
                    <p class="flex items-start gap-2">
                        <CreditCard
                            class="mt-0.5 h-4 w-4 shrink-0 text-board-muted"
                            aria-hidden="true"
                        />
                        <span
                            ><span class="font-semibold">Paid online:</span> we
                            hold the payment and pay you your share once the
                            parcel is delivered. Delivered so far:
                            <Price :cents="summary.available_cents"
                        /></span>
                    </p>
                    <p class="flex items-start gap-2">
                        <Banknote
                            class="mt-0.5 h-4 w-4 shrink-0 text-board-muted"
                            aria-hidden="true"
                        />
                        <span
                            ><span class="font-semibold"
                                >Cash on delivery:</span
                            >
                            you keep the cash, and our commission comes off your
                            online earnings once the parcel is delivered. Owed
                            so far:
                            <Price :cents="summary.cod_owed_cents" /><template
                                v-if="summary.cod_pending_cents > 0"
                                >, plus
                                <Price :cents="summary.cod_pending_cents" /> on
                                parcels still on their way</template
                            >.</span
                        >
                    </p>
                </div>
            </section>

            <!-- Below zero: what's owed and how to pay it. -->
            <section
                v-if="owes"
                aria-labelledby="owe-heading"
                class="space-y-4 border-2 border-ink px-5 py-4"
            >
                <div class="space-y-1">
                    <h2 id="owe-heading" class="text-lg font-semibold">
                        Paying what you owe
                    </h2>
                    <p class="max-w-prose">
                        Your Cash on Delivery commission is more than your
                        online earnings, by
                        <Price
                            :cents="-summary.balance_cents"
                            class="font-semibold"
                        />. It evens out as online orders are delivered, or you
                        can pay it now.
                    </p>
                </div>

                <CodLimitMeter
                    :owed-cents="-summary.balance_cents"
                    :limit-cents="codLimit.limit_cents"
                    :blocked="codLimit.blocked"
                />

                <ul
                    v-if="settle.gcash || settle.bank"
                    class="grid gap-3 sm:grid-cols-2"
                    aria-label="Where to send it"
                >
                    <li
                        v-if="settle.gcash"
                        class="flex items-start gap-3 bg-board-line/40 px-4 py-3"
                    >
                        <Smartphone
                            class="mt-0.5 h-5 w-5 shrink-0"
                            aria-hidden="true"
                        />
                        <div>
                            <p class="font-semibold">GCash</p>
                            <p class="tnum text-lg">
                                {{ settle.gcash.number }}
                            </p>
                            <p class="text-sm text-board-muted">
                                {{ settle.gcash.name }}
                            </p>
                        </div>
                    </li>
                    <li
                        v-if="settle.bank"
                        class="flex items-start gap-3 bg-board-line/40 px-4 py-3"
                    >
                        <Landmark
                            class="mt-0.5 h-5 w-5 shrink-0"
                            aria-hidden="true"
                        />
                        <div>
                            <p class="font-semibold">{{ settle.bank.bank }}</p>
                            <p class="tnum text-lg">
                                {{ settle.bank.number }}
                            </p>
                            <p class="text-sm text-board-muted">
                                {{ settle.bank.name }}
                            </p>
                        </div>
                    </li>
                </ul>

                <p class="max-w-prose text-sm leading-relaxed">
                    <template v-if="settle.gcash || settle.bank">
                        Then email the amount and the reference number to
                        <a
                            :href="`mailto:${settle.email}`"
                            class="font-semibold underline underline-offset-4"
                            >{{ settle.email }}</a>. We record it here and email
                        you, usually within a working day.
                    </template>
                    <template v-else>
                        Write to
                        <a
                            :href="`mailto:${settle.email}`"
                            class="font-semibold underline underline-offset-4"
                            >{{ settle.email }}</a
                        >
                        and we’ll tell you where to send it.
                    </template>
                </p>
            </section>

            <!-- Where payouts go. -->
            <section
                aria-labelledby="account-heading"
                class="flex flex-wrap items-center justify-between gap-4 border border-board-line px-5 py-4"
            >
                <div class="flex items-start gap-3">
                    <component
                        :is="account ? Landmark : Wallet"
                        class="mt-0.5 h-5 w-5 shrink-0"
                        aria-hidden="true"
                    />
                    <div>
                        <h2 id="account-heading" class="font-semibold">
                            Payout account
                        </h2>
                        <p v-if="account">
                            {{ account.label }} · {{ account.account_name }}
                        </p>
                        <p v-else class="text-board-muted">
                            Add a bank account or GCash number so we can pay
                            you.
                        </p>
                    </div>
                </div>
                <Link
                    :href="route('vendor.earnings.account.edit')"
                    class="inline-flex h-11 items-center border-2 border-ink px-4 font-semibold hover:bg-board-line/50"
                    >{{ account ? 'Change' : 'Add payout account' }}</Link
                >
            </section>

            <!-- Ask for a payout, and what was asked before. -->
            <section aria-labelledby="payouts-heading" class="space-y-4">
                <h2 id="payouts-heading" class="text-lg font-semibold">
                    Payouts
                </h2>

                <form
                    v-if="payout.blocked === null"
                    class="flex flex-wrap items-end gap-3 border border-board-line px-5 py-4"
                    novalidate
                    @submit.prevent="requestPayout"
                >
                    <Field
                        label="Amount to pay out"
                        :hint="`At least ₱500, up to what’s available. We send it to ${account?.label}.`"
                        :error="form.errors.amount"
                        class="min-w-0 flex-1"
                        v-slot="{ control }"
                    >
                        <div class="flex max-w-48 items-center gap-2">
                            <span aria-hidden="true" class="font-semibold"
                                >₱</span
                            >
                            <TextInput
                                v-model="form.amount"
                                v-bind="control"
                                inputmode="decimal"
                                autocomplete="off"
                                class="tnum"
                            />
                        </div>
                    </Field>
                    <Button
                        type="submit"
                        :loading="form.processing"
                        loading-label="Requesting…"
                        >Request payout</Button
                    >
                </form>
                <p
                    v-else
                    class="border border-board-line px-5 py-4 text-board-muted"
                >
                    <template v-if="payout.blocked === 'open'">
                        Your payout of
                        <Price
                            :cents="summary.requested_cents"
                            class="font-semibold text-ink"
                        />
                        is with our team. We’ll email you when it’s sent, then
                        you can ask for the next one.
                    </template>
                    <template v-else-if="payout.blocked === 'no_account'">
                        Add a payout account above to ask for a payout.
                    </template>
                    <template v-else>
                        You can ask for a payout once you have
                        <Price :cents="payout.minimum_cents" /> available.
                    </template>
                </p>

                <ul
                    v-if="payout.history.length"
                    class="divide-y divide-board-line border-y border-board-line"
                    aria-label="Your payouts"
                >
                    <li
                        v-for="row in payout.history"
                        :key="row.id"
                        class="space-y-1 py-3"
                    >
                        <p class="flex flex-wrap items-center gap-2">
                            <Price
                                :cents="row.amount_cents"
                                class="font-semibold"
                            />
                            <Badge :tone="payoutTone[row.status]">{{
                                row.status_label
                            }}</Badge>
                        </p>
                        <p class="text-sm text-board-muted">
                            To {{ row.account }} · asked
                            {{ manilaDate(row.requested_at) }}
                            <template v-if="row.status === 'paid'">
                                · sent {{ manilaDate(row.decided_at) }} ·
                                reference
                                <span class="tnum text-ink">{{
                                    row.reference
                                }}</span>
                            </template>
                        </p>
                        <p v-if="row.status === 'declined'" class="text-sm">
                            Not sent: {{ row.decline_reason }}
                        </p>
                    </li>
                </ul>

                <div v-if="settlements.length" class="space-y-2">
                    <h3 class="font-semibold">What you’ve paid us</h3>
                    <ul
                        class="divide-y divide-board-line border-y border-board-line"
                        aria-label="What you’ve paid us"
                    >
                        <li
                            v-for="row in settlements"
                            :key="row.id"
                            class="space-y-1 py-3"
                        >
                            <p class="flex flex-wrap items-center gap-2">
                                <Price
                                    :cents="row.amount_cents"
                                    class="font-semibold"
                                    :class="row.voided ? 'line-through' : ''"
                                />
                                <Badge :tone="row.voided ? 'ink' : 'tarp'">{{
                                    row.voided ? 'Doesn’t count' : 'Received'
                                }}</Badge>
                            </p>
                            <p class="text-sm text-board-muted">
                                By {{ row.method }} · received
                                {{ manilaDate(row.received_on) }} · reference
                                <span class="tnum text-ink">{{
                                    row.reference
                                }}</span>
                            </p>
                            <p v-if="row.voided" class="text-sm">
                                Corrected: {{ row.void_reason }}
                            </p>
                        </li>
                    </ul>
                </div>
            </section>

            <!-- Refunds after problem reports, one line each. -->
            <section
                v-if="refunds.length"
                aria-labelledby="refunds-heading"
                class="space-y-3"
            >
                <div class="space-y-1">
                    <h2 id="refunds-heading" class="text-lg font-semibold">
                        Refunds
                    </h2>
                    <p class="max-w-prose text-sm text-board-muted">
                        Refunds after a problem report come off your earnings,
                        and the commission on them comes back to you. On Cash on
                        Delivery parcels you sent the refund yourself, so only
                        the commission comes back, as less owed.
                    </p>
                </div>
                <ul
                    class="divide-y divide-board-line border-y border-board-line"
                >
                    <li
                        v-for="refund in refunds"
                        :key="refund.id"
                        class="flex flex-wrap items-baseline justify-between gap-x-4 gap-y-1 py-3"
                    >
                        <p class="min-w-0">
                            <Link
                                v-if="refund.problem_id"
                                :href="
                                    route(
                                        'vendor.problems.show',
                                        refund.problem_id,
                                    )
                                "
                                class="tnum font-semibold underline underline-offset-4"
                                >{{ refund.parcel }}</Link
                            >
                            <span v-else class="tnum font-semibold">{{
                                refund.parcel
                            }}</span>
                            <span class="block text-sm text-board-muted"
                                >{{ manilaDate(refund.created_at) }} ·
                                {{
                                    refund.online
                                        ? 'Refunded online'
                                        : 'You sent it (Cash on Delivery)'
                                }}
                                · commission back
                                <Price
                                    :cents="refund.commission_returned_cents"
                            /></span>
                        </p>
                        <p class="tnum text-right font-semibold">
                            <template v-if="refund.online"
                                >−<Price
                                    :cents="
                                        refund.amount_cents -
                                        refund.commission_returned_cents
                                    "
                            /></template>
                            <template v-else
                                >+<Price
                                    :cents="refund.commission_returned_cents"
                            /></template>
                            <span
                                class="block text-sm font-normal text-board-muted"
                                ><Price :cents="refund.amount_cents" />
                                refunded</span
                            >
                        </p>
                    </li>
                </ul>
            </section>

            <!-- Parcel by parcel. -->
            <section aria-labelledby="parcels-heading" class="space-y-4">
                <div class="space-y-1">
                    <h2 id="parcels-heading" class="text-lg font-semibold">
                        Parcel by parcel
                    </h2>
                    <p class="text-sm text-board-muted">
                        Commission is {{ rate }} of the items on new orders;
                        each parcel keeps the rate it was placed at. Shipping is
                        all yours. Cancelled parcels aren’t listed.
                    </p>
                </div>

                <nav aria-label="Filter parcels" class="min-w-0 max-w-full">
                    <ul class="tab-row scroll-cue">
                        <li v-for="t in tabs" :key="t.key" class="shrink-0">
                            <Link
                                :href="
                                    route('vendor.earnings.index', {
                                        show:
                                            t.key === 'all' ? undefined : t.key,
                                    })
                                "
                                class="flex h-11 items-center border-b-2 px-3 font-semibold"
                                :class="
                                    tab === t.key
                                        ? 'border-ink text-ink'
                                        : 'border-transparent text-board-muted hover:text-ink'
                                "
                                :aria-current="
                                    tab === t.key ? 'page' : undefined
                                "
                                >{{ t.label }}</Link
                            >
                        </li>
                    </ul>
                </nav>

                <DataTable
                    :columns="columns"
                    :rows="parcels.data"
                    :row-key="(row) => row.number"
                    caption="Your parcels and what you earn from each"
                >
                    <template #cell-number="{ row }">
                        <Link
                            :href="route('vendor.orders.show', row.number)"
                            class="tnum font-semibold underline-offset-4 hover:underline"
                            >{{ row.number }}</Link
                        >
                        <span class="block text-sm text-board-muted">{{
                            manilaDate(row.placed_at)
                        }}</span>
                        <span class="mt-1 block">
                            <Badge :tone="states[row.state].tone">{{
                                states[row.state].label
                            }}</Badge>
                        </span>
                        <span class="block text-sm text-board-muted sm:hidden"
                            >{{ row.online ? 'Online' : 'Cash' }} ·
                            <Price :cents="row.total_cents" /> sale · −<Price
                                :cents="row.commission_cents"
                        /></span>
                    </template>
                    <template #cell-payment="{ row }">
                        {{ row.online ? 'Online' : 'Cash' }}
                    </template>
                    <template #cell-sale="{ row }">
                        <Price :cents="row.total_cents" />
                    </template>
                    <template #cell-commission="{ row }">
                        <span class="text-board-muted"
                            >−<Price :cents="row.commission_cents"
                        /></span>
                    </template>
                    <template #cell-net="{ row }">
                        <Price :cents="row.net_cents" class="font-semibold" />
                    </template>
                    <template #empty>
                        <p class="py-4 text-center">
                            {{
                                tab === 'all'
                                    ? 'No earnings yet. Your parcels show here once shoppers order.'
                                    : 'No parcels here right now.'
                            }}
                        </p>
                    </template>
                </DataTable>

                <Pagination :page="parcels" noun="parcels" />
            </section>
        </div>
    </DashboardLayout>
</template>
