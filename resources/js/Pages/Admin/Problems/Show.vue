<script setup lang="ts">
import Badge from '@/Components/Badge.vue';
import Button from '@/Components/Button.vue';
import Field from '@/Components/Field.vue';
import Price from '@/Components/Price.vue';
import ProductImage from '@/Components/ProductImage.vue';
import SelectInput from '@/Components/SelectInput.vue';
import TextInput from '@/Components/TextInput.vue';
import TextareaInput from '@/Components/TextareaInput.vue';
import { categoryIcon } from '@/Components/categoryIcons';
import DashboardLayout from '@/Layouts/DashboardLayout.vue';
import { problemTone, type ProblemDetail } from '@/types/problems';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ArrowLeft, CircleAlert } from 'lucide-vue-next';
import { computed, nextTick, ref } from 'vue';

/*
 * One problem report for staff: both sides' story, the money, and, when it's
 * escalated, the decision. A decision is final in the app and logged.
 */
type Decision = 'refund' | 'partial_refund' | 'replacement' | 'decline';

const props = defineProps<{
    report: ProblemDetail;
    shopper: { name: string; email: string } | null;
    store: { id: number; name: string };
    decision: {
        by: string;
        at: string;
        note: string;
        resolution_label: string | null;
    } | null;
    can: { decide: boolean };
    refundableItems: string;
    log: { id: number; actor: string; reason: string | null; at: string }[];
}>();

const cash = computed(() => !props.report.parcel.paid_online);
const left = computed(() => props.report.refundable);

const choices: { key: Decision; label: string; hint: string }[] = [
    {
        key: 'refund',
        label: 'Full refund',
        hint: 'Everything still refundable, shipping included.',
    },
    {
        key: 'partial_refund',
        label: 'Partial refund',
        hint: 'Part of the items. Shipping stays.',
    },
    {
        key: 'replacement',
        label: 'Replacement',
        hint: 'The stall sends the items again and adds the tracking.',
    },
    {
        key: 'decline',
        label: 'Decline',
        hint: 'No refund or replacement is due.',
    },
];

const methods = [
    { value: 'gcash' as const, label: 'GCash' },
    { value: 'bank' as const, label: 'Bank transfer' },
];

const form = useForm({
    decision: null as Decision | null,
    amount: '',
    method: 'gcash' as 'gcash' | 'bank' | null,
    reference: '',
    reason: '',
});
const formEl = ref<HTMLFormElement | null>(null);
const isRefund = computed(
    () => form.decision === 'refund' || form.decision === 'partial_refund',
);

function decide() {
    if (form.processing || !form.decision) return; // no double submits
    form.post(route('admin.problems.decide', props.report.id), {
        preserveScroll: true,
        onError: () =>
            nextTick(() =>
                formEl.value
                    ?.querySelector<HTMLElement>('[aria-invalid="true"]')
                    ?.focus(),
            ),
    });
}

const statusError = computed(
    () => (form.errors as Record<string, string>).status,
);
</script>

<template>
    <Head :title="`Problem ${report.reference} · Admin`" />

    <DashboardLayout area="admin" :title="`Problem ${report.reference}`">
        <template #actions>
            <Link
                :href="route('admin.problems.index')"
                class="inline-flex h-11 items-center gap-2 font-semibold underline-offset-4 hover:underline"
            >
                <ArrowLeft class="h-5 w-5" aria-hidden="true" />
                All problems
            </Link>
        </template>

        <div class="max-w-5xl space-y-8">
            <div class="flex flex-wrap items-center gap-x-4 gap-y-2">
                <Badge :tone="problemTone[report.status]">{{
                    report.resolution_label && report.status === 'resolved'
                        ? report.resolution_label
                        : report.status_label
                }}</Badge>
                <span class="text-board-muted">
                    {{ report.reason }} · parcel
                    <span class="tnum text-ink">{{
                        report.parcel.number
                    }}</span>
                    from
                    <Link
                        :href="route('admin.stores.show', store.id)"
                        class="font-semibold text-ink underline underline-offset-4"
                        >{{ store.name }}</Link
                    >
                    · reported {{ report.created_at }}
                </span>
            </div>

            <!-- Why it's here. -->
            <section
                v-if="report.escalation && report.status === 'escalated'"
                aria-labelledby="why-heading"
                class="space-y-2 border-2 border-ink bg-sun/25 p-5"
            >
                <h2 id="why-heading" class="text-lg font-semibold">
                    {{ report.escalation.reason }}
                </h2>
                <p class="text-sm text-board-muted">
                    Since {{ report.escalation.at }}
                </p>
                <p
                    v-if="report.escalation.note"
                    class="max-w-prose whitespace-pre-line"
                >
                    “{{ report.escalation.note }}”
                </p>
            </section>

            <!-- Decided. -->
            <section
                v-if="decision"
                aria-labelledby="decided-heading"
                class="space-y-2 border border-board-line p-5"
            >
                <h2 id="decided-heading" class="text-lg font-semibold">
                    Decided: {{ decision.resolution_label }}
                </h2>
                <p class="text-sm text-board-muted">
                    {{ decision.by }} · {{ decision.at }}
                </p>
                <p class="max-w-prose whitespace-pre-line">
                    {{ decision.note }}
                </p>
            </section>

            <!-- The decision. -->
            <section
                v-if="can.decide"
                aria-labelledby="decide-heading"
                class="space-y-5 border border-board-line p-5"
            >
                <div class="space-y-1">
                    <h2 id="decide-heading" class="text-lg font-semibold">
                        Your decision
                    </h2>
                    <p class="max-w-prose text-board-muted">
                        Final in the app. The shopper and the stall are emailed
                        your reason, and it goes in the moderation log. Refunds
                        are sent by {{ $page.props.appName }} and come off the
                        stall’s earnings.
                    </p>
                </div>

                <p
                    v-if="statusError"
                    role="alert"
                    class="flex items-start gap-2 font-semibold text-price"
                >
                    <CircleAlert
                        class="mt-0.5 h-5 w-5 shrink-0"
                        aria-hidden="true"
                    />
                    {{ statusError }}
                </p>

                <form
                    ref="formEl"
                    class="space-y-5"
                    novalidate
                    @submit.prevent="decide"
                >
                    <fieldset>
                        <legend class="sr-only">Decision</legend>
                        <div class="grid gap-2 sm:grid-cols-2">
                            <label
                                v-for="c in choices"
                                :key="c.key"
                                class="flex cursor-pointer gap-3 border-2 px-3 py-3"
                                :class="
                                    form.decision === c.key
                                        ? 'border-ink ring-2 ring-inset ring-ink'
                                        : 'border-board-line hover:border-ink'
                                "
                            >
                                <input
                                    v-model="form.decision"
                                    type="radio"
                                    name="decision"
                                    :value="c.key"
                                    class="radio mt-0.5"
                                />
                                <span class="space-y-1">
                                    <span class="block font-semibold"
                                        >{{ c.label
                                        }}<template v-if="c.key === 'refund'">
                                            ·
                                            <Price :cents="left.total_cents"
                                        /></template>
                                    </span>
                                    <span
                                        class="block text-sm leading-relaxed text-board-muted"
                                        >{{ c.hint }}</span
                                    >
                                </span>
                            </label>
                        </div>
                        <p
                            v-if="form.errors.decision"
                            class="mt-2 flex items-start gap-1.5 text-sm font-semibold text-price"
                        >
                            <CircleAlert
                                class="mt-px h-4 w-4 shrink-0"
                                aria-hidden="true"
                            />
                            {{ form.errors.decision }}
                        </p>
                    </fieldset>

                    <div
                        v-if="form.decision"
                        class="grid max-w-2xl gap-4 sm:grid-cols-2"
                    >
                        <div
                            v-if="form.decision === 'partial_refund'"
                            class="sm:col-span-2"
                        >
                            <Field
                                label="Amount to refund (₱)"
                                :hint="`Up to ${refundableItems}, what’s left of the items.`"
                                :error="form.errors.amount"
                                v-slot="{ control }"
                            >
                                <TextInput
                                    v-model="form.amount"
                                    v-bind="control"
                                    inputmode="decimal"
                                    autocomplete="off"
                                    class="tnum max-w-48"
                                />
                            </Field>
                        </div>
                        <p
                            v-else-if="form.errors.amount"
                            class="flex items-start gap-1.5 text-sm font-semibold text-price sm:col-span-2"
                        >
                            <CircleAlert
                                class="mt-px h-4 w-4 shrink-0"
                                aria-hidden="true"
                            />
                            {{ form.errors.amount }}
                        </p>

                        <template v-if="isRefund && cash">
                            <div
                                v-if="report.refund_account"
                                class="space-y-1 border border-board-line bg-board-line/30 p-4 sm:col-span-2"
                            >
                                <p class="text-sm text-board-muted">
                                    Send it to the shopper’s
                                    {{ report.refund_account.label }}
                                </p>
                                <p class="tnum text-lg font-semibold">
                                    {{ report.refund_account.number }}
                                </p>
                                <p>{{ report.refund_account.name }}</p>
                            </div>
                            <Field
                                label="How it was sent"
                                :error="form.errors.method"
                                v-slot="{ control }"
                            >
                                <SelectInput
                                    v-model="form.method"
                                    v-bind="control"
                                    :options="methods"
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
                                    maxlength="80"
                                    class="tnum"
                                />
                            </Field>
                        </template>
                        <p
                            v-else-if="isRefund"
                            class="text-board-muted sm:col-span-2"
                        >
                            Paid online: PayMongo sends it back to the account
                            the shopper paid with.
                        </p>

                        <div class="sm:col-span-2">
                            <Field
                                label="Reason"
                                hint="The shopper and the stall both read this."
                                :error="form.errors.reason"
                                v-slot="{ control }"
                            >
                                <TextareaInput
                                    v-model="form.reason"
                                    v-bind="control"
                                    :rows="4"
                                    maxlength="2000"
                                />
                            </Field>
                        </div>

                        <div class="sm:col-span-2">
                            <Button
                                type="submit"
                                :loading="form.processing"
                                loading-label="Saving…"
                                >Decide</Button
                            >
                        </div>
                    </div>
                </form>
            </section>

            <div class="grid gap-8 lg:grid-cols-5">
                <!-- The shopper's report. -->
                <section
                    aria-labelledby="reported-heading"
                    class="space-y-4 lg:col-span-3"
                >
                    <h2 id="reported-heading" class="text-lg font-semibold">
                        What the shopper reported
                    </h2>
                    <p v-if="shopper" class="text-board-muted">
                        {{ shopper.name }} ·
                        <a
                            :href="`mailto:${shopper.email}`"
                            class="text-ink underline underline-offset-4"
                            >{{ shopper.email }}</a
                        >
                        · asked for {{ report.wanted.toLowerCase() }}
                    </p>
                    <ul
                        class="divide-y divide-board-line border border-board-line"
                    >
                        <li
                            v-for="item in report.items"
                            :key="item.id"
                            class="flex items-center gap-3 px-4 py-3"
                        >
                            <div class="w-12 shrink-0 border border-board-line">
                                <ProductImage
                                    :src="item.image_url"
                                    alt=""
                                    :icon="categoryIcon(item.category_icon)"
                                />
                            </div>
                            <p
                                class="min-w-0 flex-1 font-semibold leading-snug"
                            >
                                {{ item.name }}
                            </p>
                            <p class="tnum shrink-0 text-right">
                                {{ item.quantity }} of {{ item.bought }}
                                <span class="block text-sm text-board-muted"
                                    ><Price :cents="item.unit_price_cents" />
                                    each</span
                                >
                            </p>
                        </li>
                    </ul>
                    <p class="max-w-prose whitespace-pre-line leading-relaxed">
                        {{ report.note }}
                    </p>
                    <div
                        v-if="report.photos.length"
                        class="flex flex-wrap gap-3"
                    >
                        <a
                            v-for="(photo, i) in report.photos"
                            :key="photo.id"
                            :href="photo.url"
                            target="_blank"
                            rel="noopener"
                            class="block h-24 w-24 border border-board-line"
                        >
                            <img
                                :src="photo.thumb_url"
                                :alt="`Shopper’s photo ${i + 1} (opens full size)`"
                                width="96"
                                height="96"
                                loading="lazy"
                                class="h-full w-full object-cover"
                            />
                        </a>
                    </div>
                </section>

                <aside class="space-y-6 lg:col-span-2">
                    <section aria-labelledby="money-heading" class="space-y-2">
                        <h2 id="money-heading" class="text-lg font-semibold">
                            The parcel
                        </h2>
                        <dl class="tnum space-y-1">
                            <div class="flex justify-between gap-4">
                                <dt class="text-board-muted">Items</dt>
                                <dd>
                                    <Price :cents="report.parcel.items_cents" />
                                </dd>
                            </div>
                            <div class="flex justify-between gap-4">
                                <dt class="text-board-muted">Shipping</dt>
                                <dd>
                                    <Price
                                        :cents="report.parcel.shipping_cents"
                                    />
                                </dd>
                            </div>
                            <div
                                class="flex justify-between gap-4 border-t border-board-line pt-1 font-semibold"
                            >
                                <dt>Still refundable</dt>
                                <dd><Price :cents="left.total_cents" /></dd>
                            </div>
                        </dl>
                        <p class="text-sm text-board-muted">
                            {{
                                report.parcel.paid_online
                                    ? 'Paid online'
                                    : 'Cash on Delivery'
                            }}
                            · delivered {{ report.parcel.delivered_at }}
                        </p>
                    </section>

                    <section aria-labelledby="stall-heading" class="space-y-3">
                        <h2 id="stall-heading" class="text-lg font-semibold">
                            The stall’s answer
                        </h2>
                        <p v-if="!report.stall" class="text-board-muted">
                            No reply.
                        </p>
                        <div v-else class="space-y-1">
                            <p class="font-semibold">
                                {{ report.stall.response_label }}
                            </p>
                            <p class="text-sm text-board-muted">
                                {{ report.stall.responded_at }}
                            </p>
                            <p
                                v-if="report.stall.note"
                                class="whitespace-pre-line"
                            >
                                {{ report.stall.note }}
                            </p>
                            <p v-if="report.stall.replacement" class="text-sm">
                                Replacement with
                                {{ report.stall.replacement.courier }} ·
                                <span class="tnum">{{
                                    report.stall.replacement.tracking
                                }}</span>
                            </p>
                        </div>
                        <ul v-if="report.refunds.length" class="space-y-2">
                            <li
                                v-for="refund in report.refunds"
                                :key="refund.id"
                            >
                                <p class="font-semibold">
                                    <Price :cents="refund.amount_cents" />
                                    refunded
                                </p>
                                <p class="text-sm text-board-muted">
                                    {{ refund.created_at }} ·
                                    {{ refund.method_label
                                    }}<template v-if="refund.reference">
                                        · ref
                                        <span class="tnum">{{
                                            refund.reference
                                        }}</span></template
                                    >
                                    · {{ refund.status_label }}
                                </p>
                            </li>
                        </ul>
                    </section>

                    <section
                        v-if="log.length"
                        aria-labelledby="log-heading"
                        class="space-y-2"
                    >
                        <h2 id="log-heading" class="text-lg font-semibold">
                            Log
                        </h2>
                        <ul class="space-y-2 text-sm">
                            <li v-for="entry in log" :key="entry.id">
                                <span class="font-semibold">{{
                                    entry.actor
                                }}</span>
                                · {{ entry.at }}
                                <span class="block text-board-muted">{{
                                    entry.reason
                                }}</span>
                            </li>
                        </ul>
                    </section>
                </aside>
            </div>
        </div>
    </DashboardLayout>
</template>
