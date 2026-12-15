<script setup lang="ts">
import Badge from '@/Components/Badge.vue';
import Button from '@/Components/Button.vue';
import Field from '@/Components/Field.vue';
import Modal from '@/Components/Modal.vue';
import Price from '@/Components/Price.vue';
import TextareaInput from '@/Components/TextareaInput.vue';
import TextInput from '@/Components/TextInput.vue';
import DashboardLayout from '@/Layouts/DashboardLayout.vue';
import { manilaDate, type AdminPayout } from '@/types/admin';
import type { EarningsSummary } from '@/types/vendor';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ArrowLeft, CircleAlert, History } from 'lucide-vue-next';
import { computed, ref } from 'vue';

/*
 * One payout, admins only. While it's requested, the full account is shown so
 * the admin can send the money; then "Mark as paid" takes the transfer's
 * reference. "Decline" asks for a reason the seller reads.
 */
const props = defineProps<{
    payout: AdminPayout;
    store: {
        id: number;
        name: string;
        owner: string | null;
        email: string | null;
    };
    earnings: EarningsSummary;
    history: {
        id: number;
        actor: string;
        action: string;
        reason: string | null;
        at: string;
    }[];
    can: { decide: boolean };
}>();

const paidForm = useForm({ reference: '' });
const declineForm = useForm({ reason: '' });
const declining = ref(false);

const decisionError = computed(
    () =>
        (paidForm.errors as Record<string, string>).payout ??
        (declineForm.errors as Record<string, string>).payout,
);

function markPaid() {
    if (paidForm.processing) return;
    paidForm.put(route('admin.payouts.paid', props.payout.id), {
        preserveScroll: true,
    });
}

function decline() {
    if (declineForm.processing) return;
    declineForm.put(route('admin.payouts.decline', props.payout.id), {
        preserveScroll: true,
        onSuccess: () => (declining.value = false),
        onError: (errors) => {
            if (!errors.reason) declining.value = false;
        },
    });
}

function closeDecline() {
    declining.value = false;
    declineForm.clearErrors();
}

const tone = computed(
    () => ({ requested: 'sun', paid: 'tarp', declined: 'ink' }) as const,
);
</script>

<template>
    <Head :title="`Payout to ${store.name} · Admin`" />

    <DashboardLayout area="admin" :title="`Payout to ${store.name}`">
        <template #actions>
            <Link
                :href="route('admin.payouts.index')"
                class="inline-flex h-11 items-center gap-2 font-semibold underline-offset-4 hover:underline"
            >
                <ArrowLeft class="h-4 w-4" aria-hidden="true" />
                All payouts
            </Link>
        </template>

        <div class="max-w-3xl space-y-8">
            <p class="flex flex-wrap items-center gap-x-3 gap-y-1">
                <Badge :tone="tone[payout.status]">{{
                    payout.status_label
                }}</Badge>
                <span class="text-board-muted"
                    >Asked {{ manilaDate(payout.requested_at, true) }}</span
                >
            </p>

            <p
                v-if="decisionError"
                role="alert"
                class="flex items-start gap-2 font-semibold text-price"
            >
                <CircleAlert
                    class="mt-0.5 h-5 w-5 shrink-0"
                    aria-hidden="true"
                />
                {{ decisionError }}
            </p>

            <!-- What to send and where. -->
            <section
                aria-labelledby="send-heading"
                class="space-y-4 border border-board-line p-5"
            >
                <h2 id="send-heading" class="text-lg font-semibold">
                    {{ payout.status === 'requested' ? 'Send' : 'Sent to' }}
                </h2>
                <dl class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <dt class="text-board-muted">Amount</dt>
                        <dd class="tnum text-3xl font-semibold">
                            <Price :cents="payout.amount_cents" />
                        </dd>
                    </div>
                    <div>
                        <dt class="text-board-muted">
                            {{
                                payout.account.type === 'gcash'
                                    ? 'GCash'
                                    : payout.account.provider
                            }}
                        </dt>
                        <dd>
                            <span class="tnum block text-xl font-semibold">{{
                                payout.account.number
                            }}</span>
                            <span class="block">{{ payout.account.name }}</span>
                        </dd>
                    </div>
                </dl>
                <p class="text-sm text-board-muted">
                    The account as it was when {{ store.owner ?? 'the seller' }}
                    asked. Check the name matches before sending.
                </p>

                <form
                    v-if="can.decide"
                    class="flex flex-wrap items-end gap-3 border-t border-board-line pt-4"
                    novalidate
                    @submit.prevent="markPaid"
                >
                    <Field
                        label="Reference number"
                        hint="From the bank or GCash receipt, once you’ve sent it."
                        :error="paidForm.errors.reference"
                        class="min-w-0 flex-1"
                        v-slot="{ control }"
                    >
                        <TextInput
                            v-model="paidForm.reference"
                            v-bind="control"
                            maxlength="60"
                            autocomplete="off"
                            spellcheck="false"
                            class="tnum"
                        />
                    </Field>
                    <Button
                        type="submit"
                        :loading="paidForm.processing"
                        loading-label="Saving…"
                        >Mark as paid</Button
                    >
                    <Button
                        type="button"
                        variant="secondary"
                        @click="declining = true"
                        >Decline</Button
                    >
                </form>

                <p v-else-if="payout.status === 'paid'">
                    Paid {{ manilaDate(payout.decided_at, true) }} by
                    {{ payout.decided_by ?? 'a former admin' }} · reference
                    <span class="tnum font-semibold">{{
                        payout.reference
                    }}</span>
                </p>
                <div v-else class="space-y-1">
                    <p>
                        Declined {{ manilaDate(payout.decided_at, true) }} by
                        {{ payout.decided_by ?? 'a former admin' }}.
                    </p>
                    <p class="border-l-2 border-board-line pl-4">
                        {{ payout.decline_reason }}
                    </p>
                </div>
            </section>

            <!-- The store, and its balance with this payout taken off. -->
            <section aria-labelledby="store-heading" class="space-y-3">
                <h2 id="store-heading" class="text-lg font-semibold">
                    The store
                </h2>
                <p>
                    <Link
                        :href="route('admin.stores.show', store.id)"
                        class="font-semibold underline underline-offset-4 hover:no-underline"
                        >{{ store.name }}</Link
                    >
                    <span v-if="store.owner" class="text-board-muted">
                        · {{ store.owner }} · {{ store.email }}</span
                    >
                </p>
                <dl
                    class="grid grid-cols-2 divide-x divide-board-line border border-board-line sm:grid-cols-3"
                >
                    <div class="px-4 py-3">
                        <dt class="text-sm text-board-muted">
                            {{
                                payout.status === 'requested'
                                    ? 'Balance after this'
                                    : 'Balance now'
                            }}
                        </dt>
                        <dd
                            class="tnum font-semibold"
                            :class="{
                                'text-price': earnings.balance_cents < 0,
                            }"
                        >
                            <Price :cents="earnings.balance_cents" />
                        </dd>
                    </div>
                    <div class="px-4 py-3">
                        <dt class="text-sm text-board-muted">
                            Pending delivery
                        </dt>
                        <dd class="tnum font-semibold">
                            <Price :cents="earnings.pending_cents" />
                        </dd>
                    </div>
                    <div
                        class="col-span-2 border-t border-board-line px-4 py-3 sm:col-span-1 sm:border-t-0"
                    >
                        <dt class="text-sm text-board-muted">
                            Paid out so far
                        </dt>
                        <dd class="tnum font-semibold">
                            <Price :cents="earnings.paid_out_cents" />
                        </dd>
                    </div>
                </dl>
            </section>

            <section
                v-if="history.length"
                aria-labelledby="history-heading"
                class="space-y-3"
            >
                <h2
                    id="history-heading"
                    class="flex items-center gap-2 text-lg font-semibold"
                >
                    <History class="h-5 w-5" aria-hidden="true" />
                    History
                </h2>
                <ol class="space-y-4">
                    <li
                        v-for="entry in history"
                        :key="entry.id"
                        class="border-l-2 border-board-line pl-4"
                    >
                        <p>
                            <span class="font-semibold">{{ entry.actor }}</span>
                            · {{ entry.action.toLowerCase() }}
                        </p>
                        <p v-if="entry.reason">{{ entry.reason }}</p>
                        <p class="text-sm text-board-muted">
                            {{ manilaDate(entry.at, true) }}
                        </p>
                    </li>
                </ol>
            </section>
        </div>

        <Modal
            :show="declining"
            :title="`Decline the payout to ${store.name}?`"
            max-width="xl"
            @close="closeDecline"
        >
            <form
                class="space-y-5 px-5 pb-5 pt-3 sm:px-6 sm:pb-6"
                novalidate
                @submit.prevent="decline"
            >
                <p class="leading-relaxed">
                    The amount goes back to the store’s balance.
                    {{ store.owner ?? 'The seller' }} reads your reason in an
                    email, so say what to fix, like a name that doesn’t match.
                </p>
                <Field
                    label="Reason"
                    hint="At least 10 characters."
                    :error="declineForm.errors.reason"
                    v-slot="{ control }"
                >
                    <TextareaInput
                        v-model="declineForm.reason"
                        v-bind="control"
                        :rows="4"
                        maxlength="500"
                    />
                </Field>
                <div class="flex flex-wrap gap-3">
                    <Button
                        type="submit"
                        variant="danger"
                        :loading="declineForm.processing"
                        loading-label="Declining…"
                        >Decline payout</Button
                    >
                    <Button
                        type="button"
                        variant="secondary"
                        @click="closeDecline"
                        >Keep it</Button
                    >
                </div>
            </form>
        </Modal>
    </DashboardLayout>
</template>
