<script setup lang="ts">
import Badge from '@/Components/Badge.vue';
import Button from '@/Components/Button.vue';
import Field from '@/Components/Field.vue';
import Modal from '@/Components/Modal.vue';
import Price from '@/Components/Price.vue';
import SelectInput from '@/Components/SelectInput.vue';
import TextInput from '@/Components/TextInput.vue';
import TextareaInput from '@/Components/TextareaInput.vue';
import type { StoreMoney } from '@/types/admin';
import { manilaDate } from '@/types/admin';
import type { SettlementRow } from '@/types/vendor';
import { useForm } from '@inertiajs/vue3';
import { nextTick, ref } from 'vue';

/*
 * Admins only, on a store's admin page: what the store owes Gooditems for
 * Cash on Delivery commission, recording money it sent (capped at what it
 * owes), and voiding a settlement recorded by mistake.
 */
const props = defineProps<{
    storeId: number;
    storeName: string;
    money: StoreMoney;
}>();

// Manila's today, as the date input wants it.
const today = new Intl.DateTimeFormat('en-CA', {
    timeZone: 'Asia/Manila',
}).format(new Date());

const form = useForm({
    amount: '',
    method: 'gcash',
    reference: '',
    received_on: today,
    note: '',
});

function focusFirstError() {
    nextTick(() =>
        document
            .querySelector<HTMLElement>('#money-owed [aria-invalid="true"]')
            ?.focus(),
    );
}

function record() {
    if (form.processing) return;
    form.post(route('admin.settlements.store', props.storeId), {
        preserveScroll: true,
        onSuccess: () => form.reset(),
        onError: focusFirstError,
    });
}

const voiding = ref<SettlementRow | null>(null);
const voidForm = useForm({ reason: '' });
function closeVoid() {
    voiding.value = null;
    voidForm.reset();
    voidForm.clearErrors();
}
function voidIt() {
    if (!voiding.value || voidForm.processing) return;
    voidForm.put(route('admin.settlements.void', voiding.value.id), {
        preserveScroll: true,
        onSuccess: closeVoid,
        onError: () =>
            nextTick(() =>
                document
                    .querySelector<HTMLElement>(
                        'dialog[open] [aria-invalid="true"]',
                    )
                    ?.focus(),
            ),
    });
}
</script>

<template>
    <section
        id="money-owed"
        aria-labelledby="money-owed-heading"
        class="space-y-4 border-t border-board-line pt-6"
    >
        <div class="space-y-1">
            <h2 id="money-owed-heading" class="text-lg font-semibold">
                Money owed
            </h2>
            <p v-if="money.owed_cents > 0">
                {{ storeName }} owes
                <Price :cents="money.owed_cents" class="font-semibold" /> in
                Cash on Delivery commission, after its online earnings.
            </p>
            <p class="text-sm">
                <span class="font-semibold">Takes Cash on Delivery:</span>
                {{
                    money.accepts_cod
                        ? 'Yes'
                        : 'No, the seller turned it off (online payment only)'
                }}
            </p>
            <p v-if="money.owed_cents > 0" class="text-sm text-board-muted">
                <template v-if="money.cod_blocked"
                    ><span class="font-semibold text-price"
                        >Cash on Delivery is off for its items</span
                    >: it owes the limit of
                    <Price :cents="money.limit_cents" /> or more.</template
                >
                <template v-else
                    >Cash on Delivery turns off for its items at
                    <Price :cents="money.limit_cents" />.</template
                >
            </p>
            <p v-else class="text-board-muted">
                {{ storeName }} doesn’t owe anything right now. Its balance is
                <Price :cents="money.balance_cents" />.
            </p>
        </div>

        <form
            v-if="money.owed_cents > 0"
            class="grid gap-4 border border-board-line px-5 py-4 sm:grid-cols-2"
            novalidate
            @submit.prevent="record"
        >
            <h3 class="font-semibold sm:col-span-2">Record money received</h3>
            <Field
                label="Amount received"
                :error="form.errors.amount"
                v-slot="{ control }"
            >
                <div class="flex max-w-48 items-center gap-2">
                    <span aria-hidden="true" class="font-semibold">₱</span>
                    <TextInput
                        v-model="form.amount"
                        v-bind="control"
                        inputmode="decimal"
                        autocomplete="off"
                        class="tnum"
                    />
                </div>
            </Field>
            <Field
                label="Sent by"
                :error="form.errors.method"
                v-slot="{ control }"
            >
                <SelectInput
                    v-model="form.method"
                    v-bind="control"
                    :options="
                        Object.entries(money.methods).map(([value, label]) => ({
                            value,
                            label,
                        }))
                    "
                />
            </Field>
            <Field
                label="Reference number"
                hint="From the GCash or bank receipt."
                :error="form.errors.reference"
                v-slot="{ control }"
            >
                <TextInput
                    v-model="form.reference"
                    v-bind="control"
                    autocomplete="off"
                    maxlength="60"
                    class="tnum"
                />
            </Field>
            <Field
                label="Date received"
                :error="form.errors.received_on"
                v-slot="{ control }"
            >
                <TextInput
                    v-model="form.received_on"
                    v-bind="control"
                    type="date"
                    :max="today"
                    class="tnum max-w-48"
                />
            </Field>
            <Field
                label="Note for staff"
                optional
                :error="form.errors.note"
                class="sm:col-span-2"
                v-slot="{ control }"
            >
                <TextareaInput
                    v-model="form.note"
                    v-bind="control"
                    :rows="2"
                    maxlength="500"
                />
            </Field>
            <div class="sm:col-span-2">
                <Button
                    type="submit"
                    :loading="form.processing"
                    loading-label="Recording…"
                    >Record settlement</Button
                >
                <p class="mt-2 text-sm text-board-muted">
                    Up to <Price :cents="money.owed_cents" />. The seller is
                    emailed, and it’s logged.
                </p>
            </div>
        </form>

        <div v-if="money.settlements.length" class="space-y-2">
            <h3 class="font-semibold">Settlements</h3>
            <ul
                class="divide-y divide-board-line border-y border-board-line"
                aria-label="Settlements"
            >
                <li
                    v-for="row in money.settlements"
                    :key="row.id"
                    class="flex flex-wrap items-start justify-between gap-3 py-3"
                >
                    <div class="min-w-0 space-y-1">
                        <p class="flex flex-wrap items-center gap-2">
                            <Price
                                :cents="row.amount_cents"
                                class="font-semibold"
                                :class="row.voided ? 'line-through' : ''"
                            />
                            <Badge :tone="row.voided ? 'ink' : 'tarp'">{{
                                row.voided ? 'Voided' : 'Counted'
                            }}</Badge>
                        </p>
                        <p class="text-sm text-board-muted">
                            {{ row.method }} · reference
                            <span class="tnum text-ink">{{
                                row.reference
                            }}</span>
                            · received {{ manilaDate(row.received_on) }} ·
                            recorded by {{ row.recorded_by }}
                        </p>
                        <p v-if="row.note" class="text-sm">{{ row.note }}</p>
                        <p v-if="row.voided" class="text-sm">
                            Voided by {{ row.voided_by }} on
                            {{ manilaDate(row.voided_at) }}:
                            {{ row.void_reason }}
                        </p>
                    </div>
                    <Button
                        v-if="!row.voided"
                        variant="secondary"
                        size="sm"
                        @click="voiding = row"
                        >Void</Button
                    >
                </li>
            </ul>
        </div>

        <Modal
            :show="voiding !== null"
            title="Void this settlement"
            max-width="xl"
            @close="closeVoid"
        >
            <form
                v-if="voiding"
                class="space-y-5 px-5 pb-5 pt-3 sm:px-6 sm:pb-6"
                novalidate
                @submit.prevent="voidIt"
            >
                <p class="leading-relaxed">
                    <Price
                        :cents="voiding.amount_cents"
                        class="font-semibold"
                    />
                    (reference {{ voiding.reference }}) stops counting, so
                    {{ storeName }} owes that much again. It stays on record,
                    and the seller reads your reason in an email.
                </p>
                <Field
                    label="Reason"
                    hint="At least 10 characters."
                    :error="voidForm.errors.reason"
                    v-slot="{ control }"
                >
                    <TextareaInput
                        v-model="voidForm.reason"
                        v-bind="control"
                        :rows="4"
                        maxlength="500"
                    />
                </Field>
                <div class="flex flex-wrap gap-3">
                    <Button
                        type="submit"
                        variant="danger"
                        :loading="voidForm.processing"
                        >Void settlement</Button
                    >
                    <Button variant="secondary" @click="closeVoid"
                        >Cancel</Button
                    >
                </div>
            </form>
        </Modal>
    </section>
</template>
