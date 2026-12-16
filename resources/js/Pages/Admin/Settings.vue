<script setup lang="ts">
import Button from '@/Components/Button.vue';
import Field from '@/Components/Field.vue';
import TextInput from '@/Components/TextInput.vue';
import DashboardLayout from '@/Layouts/DashboardLayout.vue';
import {
    manilaDate,
    type CommissionSettings,
    type SettingChange,
} from '@/types/admin';
import { Head, Link, useForm } from '@inertiajs/vue3';

/*
 * Platform settings, admins only: Gooditems' commission on each parcel's
 * items (a change applies to orders placed afterwards; every parcel keeps the
 * rate it was placed at), the shipping defaults for stores, and where stores
 * pay what they owe.
 */
const props = defineProps<{
    commission: CommissionSettings;
    history: SettingChange[];
    shipping: { suggested: string; max: string; above_max: number };
    settlement: {
        gcash_number: string;
        gcash_name: string;
        bank_name: string;
        bank_account_name: string;
        bank_account_number: string;
    };
    codLimit: { limit: string; ceiling: string };
}>();

// The most a store may owe before Cash on Delivery turns off for its items.
const limitForm = useForm({ limit: props.codLimit.limit });
function saveLimit() {
    if (limitForm.processing) return;
    limitForm.put(route('admin.settings.cod_limit'), { preserveScroll: true });
}

// Where stores send what they owe; shown on a store's earnings page when it owes.
const settleForm = useForm({ ...props.settlement });
function saveSettlement() {
    if (settleForm.processing) return;
    settleForm.put(route('admin.settings.settlement'), {
        preserveScroll: true,
    });
}

const shippingForm = useForm({
    suggested: props.shipping.suggested,
    max: props.shipping.max,
});

function saveShipping() {
    if (shippingForm.processing) return;
    shippingForm.put(route('admin.settings.shipping'), {
        preserveScroll: true,
    });
}

const form = useForm({ commission: props.commission.percent });

function save() {
    if (form.processing) return;
    form.put(route('admin.settings.commission'), { preserveScroll: true });
}
</script>

<template>
    <Head title="Settings · Admin" />

    <DashboardLayout area="admin" title="Settings">
        <div class="max-w-2xl space-y-8">
            <form
                class="space-y-5 border border-board-line p-5"
                aria-labelledby="commission-title"
                novalidate
                @submit.prevent="save"
            >
                <div class="space-y-1">
                    <h2 id="commission-title" class="text-lg font-semibold">
                        Commission
                    </h2>
                    <p class="max-w-prose text-board-muted">
                        Gooditems’ cut of each parcel’s items. Shipping goes to
                        the stall in full. A change applies to orders placed
                        after you save; earlier orders keep their rate.
                    </p>
                </div>

                <Field
                    label="Commission on items"
                    hint="A percent from 0 to 50, like 10 or 7.5."
                    :error="form.errors.commission"
                    v-slot="{ control }"
                >
                    <div class="flex max-w-40 items-center gap-2">
                        <TextInput
                            v-model="form.commission"
                            v-bind="control"
                            inputmode="decimal"
                            autocomplete="off"
                            class="tnum"
                        />
                        <span aria-hidden="true" class="font-semibold">%</span>
                    </div>
                </Field>

                <Button
                    type="submit"
                    :loading="form.processing"
                    loading-label="Saving…"
                    >Save commission</Button
                >
            </form>

            <form
                class="space-y-5 border border-board-line p-5"
                aria-labelledby="shipping-title"
                novalidate
                @submit.prevent="saveShipping"
            >
                <div class="space-y-1">
                    <h2 id="shipping-title" class="text-lg font-semibold">
                        Shipping defaults
                    </h2>
                    <p class="max-w-prose text-board-muted">
                        Each store sets one flat fee per order. The suggested
                        fee fills in a store’s fee field until it saves its own;
                        the maximum is the most any store may charge.
                    </p>
                </div>

                <Field
                    label="Suggested fee (optional)"
                    hint="Leave blank to suggest nothing."
                    :error="shippingForm.errors.suggested"
                    v-slot="{ control }"
                >
                    <div class="flex max-w-48 items-stretch">
                        <span
                            class="flex items-center border-2 border-r-0 border-ink bg-board-line px-3 font-semibold"
                            aria-hidden="true"
                            >₱</span
                        >
                        <TextInput
                            v-model="shippingForm.suggested"
                            v-bind="control"
                            inputmode="decimal"
                            autocomplete="off"
                            placeholder="0.00"
                            class="tnum"
                        />
                    </div>
                </Field>

                <Field
                    label="Maximum fee"
                    hint="Up to ₱5,000. Stores already above it keep their fee until they next save."
                    :error="shippingForm.errors.max"
                    v-slot="{ control }"
                >
                    <div class="flex max-w-48 items-stretch">
                        <span
                            class="flex items-center border-2 border-r-0 border-ink bg-board-line px-3 font-semibold"
                            aria-hidden="true"
                            >₱</span
                        >
                        <TextInput
                            v-model="shippingForm.max"
                            v-bind="control"
                            inputmode="decimal"
                            autocomplete="off"
                            class="tnum"
                        />
                    </div>
                </Field>
                <p
                    v-if="shipping.above_max > 0"
                    class="text-sm text-board-muted"
                >
                    {{ shipping.above_max }}
                    {{
                        shipping.above_max === 1
                            ? 'store charges'
                            : 'stores charge'
                    }}
                    more than the current maximum.
                </p>

                <Button
                    type="submit"
                    :loading="shippingForm.processing"
                    loading-label="Saving…"
                    >Save shipping defaults</Button
                >
            </form>

            <form
                class="space-y-5 border border-board-line p-5"
                aria-labelledby="limit-title"
                novalidate
                @submit.prevent="saveLimit"
            >
                <div class="space-y-1">
                    <h2 id="limit-title" class="text-lg font-semibold">
                        Cash on Delivery limit
                    </h2>
                    <p class="max-w-prose text-board-muted">
                        A store keeps the cash on Cash on Delivery orders and
                        owes us the commission. When what it owes reaches this
                        amount, shoppers can only pay for its items online until
                        it pays the amount down. Other stores in the same basket
                        aren’t affected.
                    </p>
                </div>
                <Field
                    label="Maximum a store may owe"
                    :hint="`At least ₱100, up to ${codLimit.ceiling}.`"
                    :error="limitForm.errors.limit"
                    v-slot="{ control }"
                >
                    <div class="flex max-w-48 items-stretch">
                        <span
                            class="flex items-center border-2 border-r-0 border-ink bg-board-line px-3 font-semibold"
                            aria-hidden="true"
                            >₱</span
                        >
                        <TextInput
                            v-model="limitForm.limit"
                            v-bind="control"
                            inputmode="decimal"
                            autocomplete="off"
                            class="tnum"
                        />
                    </div>
                </Field>
                <Button
                    type="submit"
                    :loading="limitForm.processing"
                    loading-label="Saving…"
                    >Save limit</Button
                >
            </form>

            <form
                class="space-y-5 border border-board-line p-5"
                aria-labelledby="settle-title"
                novalidate
                @submit.prevent="saveSettlement"
            >
                <div class="space-y-1">
                    <h2 id="settle-title" class="text-lg font-semibold">
                        Where stores pay what they owe
                    </h2>
                    <p class="max-w-prose text-board-muted">
                        A store that owes Cash on Delivery commission sees these
                        on its earnings page. Fill in GCash, a bank account or
                        both; leave one blank to hide it.
                    </p>
                </div>

                <fieldset class="grid gap-4 sm:grid-cols-2">
                    <legend class="mb-2 font-semibold">GCash</legend>
                    <Field
                        label="GCash number"
                        optional
                        :error="settleForm.errors.gcash_number"
                        v-slot="{ control }"
                    >
                        <TextInput
                            v-model="settleForm.gcash_number"
                            v-bind="control"
                            inputmode="tel"
                            autocomplete="off"
                            class="tnum"
                        />
                    </Field>
                    <Field
                        label="Name on the account"
                        optional
                        :error="settleForm.errors.gcash_name"
                        v-slot="{ control }"
                    >
                        <TextInput
                            v-model="settleForm.gcash_name"
                            v-bind="control"
                            autocomplete="off"
                        />
                    </Field>
                </fieldset>

                <fieldset class="grid gap-4 sm:grid-cols-3">
                    <legend class="mb-2 font-semibold">Bank account</legend>
                    <Field
                        label="Bank"
                        optional
                        :error="settleForm.errors.bank_name"
                        v-slot="{ control }"
                    >
                        <TextInput
                            v-model="settleForm.bank_name"
                            v-bind="control"
                            autocomplete="off"
                        />
                    </Field>
                    <Field
                        label="Name on the account"
                        optional
                        :error="settleForm.errors.bank_account_name"
                        v-slot="{ control }"
                    >
                        <TextInput
                            v-model="settleForm.bank_account_name"
                            v-bind="control"
                            autocomplete="off"
                        />
                    </Field>
                    <Field
                        label="Account number"
                        optional
                        :error="settleForm.errors.bank_account_number"
                        v-slot="{ control }"
                    >
                        <TextInput
                            v-model="settleForm.bank_account_number"
                            v-bind="control"
                            inputmode="numeric"
                            autocomplete="off"
                            class="tnum"
                        />
                    </Field>
                </fieldset>

                <Button
                    type="submit"
                    :loading="settleForm.processing"
                    loading-label="Saving…"
                    >Save payment details</Button
                >
            </form>

            <section aria-labelledby="overrides-title" class="space-y-3">
                <h2 id="overrides-title" class="text-lg font-semibold">
                    Stores with their own rate
                </h2>
                <ul
                    v-if="commission.overrides.length"
                    class="divide-y divide-board-line border-y border-board-line"
                >
                    <li
                        v-for="store in commission.overrides"
                        :key="store.id"
                        class="flex items-center justify-between gap-4 py-3"
                    >
                        <Link
                            :href="route('admin.stores.show', store.id)"
                            class="font-semibold underline-offset-4 hover:underline"
                            >{{ store.name }}</Link
                        >
                        <span class="tnum">{{ store.label }}</span>
                    </li>
                </ul>
                <p v-else class="text-board-muted">
                    None. Every store pays {{ commission.label }}. Set a store’s
                    own rate on its page under Stores.
                </p>
            </section>

            <section
                v-if="history.length"
                aria-labelledby="changes-title"
                class="space-y-3"
            >
                <h2 id="changes-title" class="text-lg font-semibold">
                    Changes
                </h2>
                <ol class="space-y-4">
                    <li
                        v-for="entry in history"
                        :key="entry.id"
                        class="border-l-2 border-board-line pl-4"
                    >
                        <p>
                            <span class="font-semibold">{{ entry.actor }}</span>
                            · {{ entry.reason }}
                        </p>
                        <p class="text-sm text-board-muted">
                            {{ manilaDate(entry.at, true) }}
                        </p>
                    </li>
                </ol>
            </section>
        </div>
    </DashboardLayout>
</template>
