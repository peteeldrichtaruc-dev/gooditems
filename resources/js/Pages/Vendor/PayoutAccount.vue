<script setup lang="ts">
import Button from '@/Components/Button.vue';
import Field from '@/Components/Field.vue';
import TextInput from '@/Components/TextInput.vue';
import DashboardLayout from '@/Layouts/DashboardLayout.vue';
import type { PayoutAccountCard } from '@/types/vendor';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ArrowLeft, Landmark, Lock, Smartphone } from 'lucide-vue-next';
import { computed } from 'vue';

/*
 * Where the stall's payouts go: a bank account or a GCash number. The saved
 * number never comes back to the page; it's shown masked, and changing the
 * account means typing the whole number again.
 */
const props = defineProps<{
    account: PayoutAccountCard | null;
    banks: string[];
}>();

const form = useForm({
    type: (props.account?.type ?? 'bank') as 'bank' | 'gcash',
    bank_name: props.account?.bank_name ?? '',
    account_name: props.account?.account_name ?? '',
    account_number: '',
});

const gcash = computed(() => form.type === 'gcash');

function save() {
    if (form.processing) return;
    form.put(route('vendor.earnings.account.update'));
}
</script>

<template>
    <Head title="Payout account · Seller" />

    <DashboardLayout area="vendor" title="Payout account">
        <template #actions>
            <Link
                :href="route('vendor.earnings.index')"
                class="inline-flex h-11 items-center gap-2 font-semibold underline-offset-4 hover:underline"
            >
                <ArrowLeft class="h-4 w-4" aria-hidden="true" />
                Earnings
            </Link>
        </template>

        <form class="max-w-2xl space-y-6" novalidate @submit.prevent="save">
            <p class="max-w-prose text-board-muted">
                We send your payouts here. Use an account in the same name as
                you or your business.
                <template v-if="account">
                    Now saved:
                    <span class="font-semibold text-ink">{{
                        account.label
                    }}</span>. To change it, enter the full details again.
                </template>
            </p>

            <fieldset class="space-y-3">
                <legend class="mb-2 font-semibold">Send payouts to</legend>
                <div class="grid gap-3 sm:grid-cols-2">
                    <label
                        v-for="option in [
                            {
                                value: 'bank',
                                label: 'Bank account',
                                icon: Landmark,
                            },
                            {
                                value: 'gcash',
                                label: 'GCash',
                                icon: Smartphone,
                            },
                        ] as const"
                        :key="option.value"
                        class="flex cursor-pointer items-center gap-3 border-2 px-3 py-3"
                        :class="
                            form.type === option.value
                                ? 'border-ink ring-2 ring-inset ring-ink'
                                : 'border-board-line hover:border-ink'
                        "
                    >
                        <input
                            v-model="form.type"
                            type="radio"
                            name="type"
                            :value="option.value"
                            class="radio"
                        />
                        <component
                            :is="option.icon"
                            class="h-5 w-5 shrink-0"
                            aria-hidden="true"
                        />
                        <span class="font-semibold">{{ option.label }}</span>
                    </label>
                </div>
                <p
                    v-if="form.errors.type"
                    class="text-sm font-semibold text-price"
                >
                    {{ form.errors.type }}
                </p>
            </fieldset>

            <Field
                v-if="!gcash"
                label="Bank"
                hint="Like BDO, BPI or Metrobank."
                :error="form.errors.bank_name"
                v-slot="{ control }"
            >
                <TextInput
                    v-model="form.bank_name"
                    v-bind="control"
                    list="bank-names"
                    maxlength="60"
                    autocomplete="off"
                />
                <datalist id="bank-names">
                    <option v-for="bank in banks" :key="bank" :value="bank" />
                </datalist>
            </Field>

            <Field
                label="Name on the account"
                hint="Exactly as the bank or GCash has it."
                :error="form.errors.account_name"
                v-slot="{ control }"
            >
                <TextInput
                    v-model="form.account_name"
                    v-bind="control"
                    maxlength="100"
                    autocomplete="name"
                />
            </Field>

            <Field
                :label="gcash ? 'GCash number' : 'Account number'"
                :hint="
                    gcash
                        ? 'Like 0917 123 4567.'
                        : 'Digits only; spaces and dashes are fine, we remove them.'
                "
                :error="form.errors.account_number"
                v-slot="{ control }"
            >
                <TextInput
                    v-model="form.account_number"
                    v-bind="control"
                    :inputmode="gcash ? 'tel' : 'numeric'"
                    autocomplete="off"
                    class="tnum"
                />
            </Field>

            <p class="flex items-start gap-2 text-sm text-board-muted">
                <Lock class="mt-0.5 h-4 w-4 shrink-0" aria-hidden="true" />
                We store the number encrypted and only show its last four
                digits. Only Gooditems admins see it in full, to send your
                payout.
            </p>

            <Button
                type="submit"
                :loading="form.processing"
                loading-label="Saving…"
                >Save payout account</Button
            >
        </form>
    </DashboardLayout>
</template>
