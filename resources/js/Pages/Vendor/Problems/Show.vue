<script setup lang="ts">
import Badge from '@/Components/Badge.vue';
import Button from '@/Components/Button.vue';
import Checkbox from '@/Components/Checkbox.vue';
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
import { ArrowLeft, CircleAlert, Clock, PackageCheck } from 'lucide-vue-next';
import { computed, nextTick, ref } from 'vue';

/*
 * One problem report from the stall's side: the reply first, then what the
 * shopper reported. One choice opens one small form; amounts are worked out
 * on the server, the page only says what they'll be.
 */
type Choice = 'full' | 'partial' | 'replacement' | 'return' | 'decline';

const props = defineProps<{
    report: ProblemDetail;
    can: {
        respond: boolean;
        settleReturn: boolean;
        markReturned: boolean;
        shipReplacement: boolean;
    };
    decisionNote: string | null;
    refundableItems: string;
    returnDays: number;
    couriers: string[];
}>();

const cash = computed(() => !props.report.parcel.paid_online);
const left = computed(() => props.report.refundable);

const choices = computed(() => {
    const all: { key: Choice; label: string; hint: string }[] = [
        {
            key: 'full',
            label: 'Full refund',
            hint: cash.value
                ? 'You send the shopper everything still refundable, shipping included.'
                : 'Everything still refundable, shipping included, goes back through PayMongo.',
        },
        {
            key: 'partial',
            label: 'Partial refund',
            hint: 'Part of the items, for example one broken piece. Shipping stays.',
        },
        {
            key: 'replacement',
            label: 'Send a replacement',
            hint: 'The same items again, from your stock. Nothing for the shopper to pay.',
        },
        {
            key: 'return',
            label: 'Ask for it back first',
            hint: 'You arrange the pickup or pay the return, then refund or replace.',
        },
        {
            key: 'decline',
            label: 'Decline',
            hint: 'Say why. The shopper can ask our team to decide.',
        },
    ];
    // Once the item is back, only refunding or replacing are left.
    return props.can.settleReturn
        ? all.filter((c) => ['full', 'partial', 'replacement'].includes(c.key))
        : all;
});

const methods = [
    { value: 'gcash' as const, label: 'GCash' },
    { value: 'bank' as const, label: 'Bank transfer' },
];

// Staff decided on a replacement: the form opens on it.
const choice = ref<Choice | null>(
    props.can.shipReplacement ? 'replacement' : null,
);
const form = useForm({
    type: 'full' as 'full' | 'partial',
    amount: '',
    method: 'gcash' as 'gcash' | 'bank' | null,
    reference: '',
    note: '',
    courier: '',
    tracking_number: '',
});
const formEl = ref<HTMLFormElement | null>(null);

function pick(next: Choice) {
    choice.value = next;
    form.clearErrors();
    form.type = next === 'partial' ? 'partial' : 'full';
}

function close() {
    choice.value = null;
    form.clearErrors();
}

const isRefund = computed(
    () => choice.value === 'full' || choice.value === 'partial',
);

const submitLabel = computed(() => {
    switch (choice.value) {
        case 'replacement':
            return 'Mark the replacement shipped';
        case 'return':
            return 'Ask for it back';
        case 'decline':
            return 'Decline the report';
        case 'partial':
            return cash.value
                ? 'Record the partial refund'
                : 'Refund through PayMongo';
        default:
            return cash.value ? 'Record the refund' : 'Refund through PayMongo';
    }
});

const noteLabel = computed(() => {
    switch (choice.value) {
        case 'return':
            return 'How the return works';
        case 'decline':
            return 'Why you’re declining';
        case 'partial':
            return 'What this refund covers';
        default:
            return 'A note for the shopper';
    }
});

const noteHint = computed(() => {
    switch (choice.value) {
        case 'return':
            return 'Who picks it up and when, or where to send it and how you’ll pay the shipping.';
        case 'decline':
            return 'The shopper reads this, and so does our team if they ask us to look.';
        case 'partial':
            return 'For example: “One plate arrived chipped; refunding that plate.”';
        default:
            return undefined;
    }
});

function submit() {
    if (form.processing || !choice.value) return; // no double submits
    const target = {
        full: 'vendor.problems.refund',
        partial: 'vendor.problems.refund',
        replacement: 'vendor.problems.replace',
        return: 'vendor.problems.return',
        decline: 'vendor.problems.decline',
    }[choice.value];
    form.post(route(target, props.report.id), {
        preserveScroll: true,
        onSuccess: () => {
            choice.value = null;
            form.reset();
        },
        onError: () =>
            nextTick(() =>
                formEl.value
                    ?.querySelector<HTMLElement>('[aria-invalid="true"]')
                    ?.focus(),
            ),
    });
}

const receivedForm = useForm({ restock: true });
function markReceived() {
    if (receivedForm.processing) return;
    receivedForm.post(route('vendor.problems.received', props.report.id), {
        preserveScroll: true,
    });
}

// "status": the report moved on since the page loaded (ResolveProblem::refuse).
const pageError = computed(
    () =>
        (form.errors as Record<string, string>).status ??
        (receivedForm.errors as Record<string, string>).status,
);
</script>

<template>
    <Head :title="`Problem ${report.reference} · Seller`" />

    <DashboardLayout area="vendor" :title="`Problem ${report.reference}`">
        <template #actions>
            <Link
                :href="route('vendor.problems.index')"
                class="inline-flex h-11 items-center gap-2 font-semibold underline-offset-4 hover:underline"
            >
                <ArrowLeft class="h-5 w-5" aria-hidden="true" />
                All problems
            </Link>
        </template>

        <div class="max-w-5xl space-y-8">
            <div class="flex flex-wrap items-center gap-x-4 gap-y-2">
                <Badge :tone="problemTone[report.status]">{{
                    report.status_label
                }}</Badge>
                <span class="text-board-muted">
                    {{ report.reason }} · parcel
                    <Link
                        :href="
                            route('vendor.orders.show', report.parcel.number)
                        "
                        class="tnum font-semibold text-ink underline underline-offset-4"
                        >{{ report.parcel.number }}</Link
                    >
                    · reported {{ report.created_at }}
                </span>
            </div>

            <p
                v-if="pageError"
                role="alert"
                class="flex items-start gap-2 font-semibold text-price"
            >
                <CircleAlert
                    class="mt-0.5 h-5 w-5 shrink-0"
                    aria-hidden="true"
                />
                {{ pageError }}
            </p>

            <!-- Staff decided; final in the app. -->
            <section
                v-if="decisionNote"
                aria-labelledby="decision-heading"
                class="space-y-2 border-2 border-ink p-5"
            >
                <h2 id="decision-heading" class="text-lg font-semibold">
                    Our team’s decision: {{ report.resolution_label }}
                </h2>
                <p class="max-w-prose whitespace-pre-line">
                    {{ decisionNote }}
                </p>
                <p class="text-sm text-board-muted">
                    This decision is final in the app.
                    <template v-if="can.shipReplacement"
                        >Send the same items again and add the courier and
                        tracking number below.</template
                    >
                </p>
            </section>

            <!-- Waiting for the item to come back. -->
            <section
                v-if="can.markReturned"
                aria-labelledby="return-heading"
                class="space-y-4 border border-board-line p-5"
            >
                <h2 id="return-heading" class="text-lg font-semibold">
                    Next: mark it received when it’s back
                </h2>
                <p class="max-w-prose text-board-muted">
                    You asked for it back on
                    {{ report.stall?.return_requested_at }}. Once it arrives,
                    mark it received, then refund or replace. If it isn’t marked
                    received within {{ returnDays }} days of asking, our team
                    takes over.
                </p>
                <Checkbox v-model:checked="receivedForm.restock"
                    >Put the returned items back in stock</Checkbox
                >
                <div>
                    <Button
                        :loading="receivedForm.processing"
                        loading-label="Saving…"
                        @click="markReceived"
                    >
                        <PackageCheck class="h-5 w-5" aria-hidden="true" />
                        Mark as received
                    </Button>
                </div>
            </section>

            <!-- The reply. -->
            <section
                v-if="can.respond || can.settleReturn || can.shipReplacement"
                aria-labelledby="reply-heading"
                class="space-y-5 border border-board-line p-5"
            >
                <div class="space-y-1">
                    <h2 id="reply-heading" class="text-lg font-semibold">
                        {{
                            can.shipReplacement
                                ? 'Send the replacement'
                                : can.settleReturn
                                  ? 'The item is back: refund or replace'
                                  : 'Your reply'
                        }}
                    </h2>
                    <p
                        v-if="report.status === 'open'"
                        class="flex items-start gap-2"
                        :class="
                            report.overdue
                                ? 'font-semibold text-price'
                                : 'text-board-muted'
                        "
                    >
                        <Clock
                            class="mt-0.5 h-5 w-5 shrink-0"
                            aria-hidden="true"
                        />
                        <span v-if="report.overdue"
                            >The time to reply has passed. Reply now, before our
                            team takes it over.</span
                        >
                        <span v-else
                            >Reply by
                            <time :datetime="report.reply_due_iso">{{
                                report.reply_due_at
                            }}</time>, or our team takes over. The shopper asked
                            for {{ report.wanted.toLowerCase() }}.</span
                        >
                    </p>
                </div>

                <fieldset v-if="!can.shipReplacement">
                    <legend class="sr-only">What you’ll do</legend>
                    <div class="grid gap-2 sm:grid-cols-2 lg:grid-cols-3">
                        <label
                            v-for="c in choices"
                            :key="c.key"
                            class="flex cursor-pointer gap-3 border-2 px-3 py-3"
                            :class="
                                choice === c.key
                                    ? 'border-ink ring-2 ring-inset ring-ink'
                                    : 'border-board-line hover:border-ink'
                            "
                        >
                            <input
                                type="radio"
                                name="choice"
                                :value="c.key"
                                :checked="choice === c.key"
                                class="radio mt-0.5"
                                @change="pick(c.key)"
                            />
                            <span class="space-y-1">
                                <span class="block font-semibold"
                                    >{{ c.label
                                    }}<template v-if="c.key === 'full'">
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
                </fieldset>

                <form
                    v-if="choice"
                    ref="formEl"
                    class="grid max-w-2xl gap-4 sm:grid-cols-2"
                    novalidate
                    @submit.prevent="submit"
                >
                    <div v-if="choice === 'partial'" class="sm:col-span-2">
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
                        v-else-if="choice === 'full' && form.errors.amount"
                        class="flex items-start gap-1.5 text-sm font-semibold text-price sm:col-span-2"
                    >
                        <CircleAlert
                            class="mt-px h-4 w-4 shrink-0"
                            aria-hidden="true"
                        />
                        {{ form.errors.amount }}
                    </p>

                    <!-- Cash on Delivery: the stall sends it and says how. -->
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
                            label="How you sent it"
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
                            hint="From your GCash or bank receipt."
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
                        The shopper paid online, so PayMongo sends it back to
                        the account they paid with. It usually shows within 5 to
                        10 banking days.
                    </p>

                    <template v-if="choice === 'replacement'">
                        <Field
                            label="Courier"
                            hint="Pick one or type another."
                            :error="form.errors.courier"
                            v-slot="{ control }"
                        >
                            <TextInput
                                v-model="form.courier"
                                v-bind="control"
                                list="courier-options"
                                autocomplete="off"
                                maxlength="60"
                            />
                        </Field>
                        <datalist id="courier-options">
                            <option
                                v-for="courier in couriers"
                                :key="courier"
                                :value="courier"
                            />
                        </datalist>
                        <Field
                            label="Tracking number"
                            hint="Letters, numbers and dashes."
                            :error="form.errors.tracking_number"
                            v-slot="{ control }"
                        >
                            <TextInput
                                v-model="form.tracking_number"
                                v-bind="control"
                                autocomplete="off"
                                autocapitalize="characters"
                                spellcheck="false"
                                maxlength="40"
                                class="tnum"
                            />
                        </Field>
                        <p class="text-sm text-board-muted sm:col-span-2">
                            The reported items come out of your stock. If there
                            isn’t enough, refund instead.
                        </p>
                    </template>

                    <div class="sm:col-span-2">
                        <Field
                            :label="noteLabel"
                            :hint="noteHint"
                            :optional="
                                choice === 'full' || choice === 'replacement'
                            "
                            :error="form.errors.note"
                            v-slot="{ control }"
                        >
                            <TextareaInput
                                v-model="form.note"
                                v-bind="control"
                                :rows="3"
                                maxlength="1000"
                            />
                        </Field>
                    </div>

                    <div class="flex flex-wrap gap-3 sm:col-span-2">
                        <Button
                            type="submit"
                            :variant="
                                choice === 'decline' ? 'secondary' : 'primary'
                            "
                            :loading="form.processing"
                            loading-label="Saving…"
                        >
                            {{ submitLabel }}
                        </Button>
                        <Button
                            v-if="!can.shipReplacement"
                            variant="secondary"
                            @click="close"
                        >
                            Not now
                        </Button>
                    </div>
                </form>
            </section>

            <div class="grid gap-8 lg:grid-cols-5">
                <!-- What the shopper reported. -->
                <section
                    aria-labelledby="reported-heading"
                    class="space-y-4 lg:col-span-3"
                >
                    <h2 id="reported-heading" class="text-lg font-semibold">
                        What the shopper reported
                    </h2>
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
                            <div class="min-w-0 flex-1">
                                <p class="font-semibold leading-snug">
                                    {{ item.name }}
                                </p>
                                <p
                                    v-if="item.sku"
                                    class="tnum text-sm text-board-muted"
                                >
                                    {{ item.sku }}
                                </p>
                            </div>
                            <p class="tnum shrink-0 text-right">
                                {{ item.quantity }} of {{ item.bought }}
                                <span class="block text-sm text-board-muted"
                                    ><Price :cents="item.unit_price_cents" />
                                    each</span
                                >
                            </p>
                        </li>
                    </ul>
                    <dl class="space-y-4">
                        <div>
                            <dt class="text-sm text-board-muted">Their note</dt>
                            <dd
                                class="mt-1 max-w-prose whitespace-pre-line leading-relaxed"
                            >
                                {{ report.note }}
                            </dd>
                        </div>
                        <div>
                            <dt class="text-sm text-board-muted">
                                They asked for
                            </dt>
                            <dd class="mt-1 font-semibold">
                                {{ report.wanted }}
                            </dd>
                        </div>
                        <div v-if="report.photos.length">
                            <dt class="text-sm text-board-muted">Photos</dt>
                            <dd class="mt-2 flex flex-wrap gap-3">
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
                            </dd>
                        </div>
                    </dl>
                </section>

                <!-- Money and what's happened so far. -->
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
                            · delivered {{ report.parcel.delivered_at }}. A
                            refund comes off your earnings, and the commission
                            on it comes back to you.
                        </p>
                    </section>

                    <section
                        v-if="
                            report.stall ||
                            report.refunds.length ||
                            report.escalation
                        "
                        aria-labelledby="history-heading"
                        class="space-y-3"
                    >
                        <h2 id="history-heading" class="text-lg font-semibold">
                            So far
                        </h2>
                        <ul class="space-y-3">
                            <li v-if="report.stall">
                                <p class="font-semibold">
                                    {{ report.stall.response_label }}
                                </p>
                                <p class="text-sm text-board-muted">
                                    {{ report.stall.responded_at }}
                                </p>
                                <p
                                    v-if="report.stall.note"
                                    class="mt-1 whitespace-pre-line"
                                >
                                    {{ report.stall.note }}
                                </p>
                                <p
                                    v-if="report.stall.return_received_at"
                                    class="mt-1 text-sm"
                                >
                                    Back on
                                    {{ report.stall.return_received_at
                                    }}{{
                                        report.stall.return_restocked
                                            ? ', put back in stock'
                                            : ''
                                    }}.
                                </p>
                                <p
                                    v-if="report.stall.replacement"
                                    class="mt-1 text-sm"
                                >
                                    Replacement with
                                    {{ report.stall.replacement.courier }} ·
                                    <span class="tnum">{{
                                        report.stall.replacement.tracking
                                    }}</span>
                                </p>
                            </li>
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
                            <li v-if="report.escalation">
                                <p class="font-semibold">
                                    With the {{ $page.props.appName }} team
                                </p>
                                <p class="text-sm text-board-muted">
                                    {{ report.escalation.at }} ·
                                    {{ report.escalation.reason }}
                                </p>
                            </li>
                        </ul>
                    </section>
                </aside>
            </div>
        </div>
    </DashboardLayout>
</template>
