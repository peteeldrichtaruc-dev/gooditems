<script setup lang="ts">
import Badge from '@/Components/Badge.vue';
import Button from '@/Components/Button.vue';
import Field from '@/Components/Field.vue';
import Modal from '@/Components/Modal.vue';
import Price from '@/Components/Price.vue';
import TextareaInput from '@/Components/TextareaInput.vue';
import TextInput from '@/Components/TextInput.vue';
import DashboardLayout from '@/Layouts/DashboardLayout.vue';
import { statusTone } from '@/orderStatus';
import { manilaDate } from '@/types/admin';
import type { VendorOrderDetail } from '@/types/vendor';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import {
    ArrowLeft,
    Banknote,
    CircleAlert,
    ImageOff,
    MessageSquareWarning,
    Phone,
    Truck,
} from 'lucide-vue-next';
import { computed, ref } from 'vue';

/*
 * One parcel, for the stall: what to pack, where it goes, what the courier
 * collects, and the one next step as the main button. Cancelling (before it
 * ships) asks for a reason the shopper reads and puts the stock back.
 */
const props = defineProps<{
    order: VendorOrderDetail;
    can: { update: boolean; cancel: boolean };
    couriers: string[];
}>();

const page = usePage();
const statusError = computed(
    () => (page.props.errors as Record<string, string>).status,
);

const packForm = useForm({});
const deliverForm = useForm({});
const shipForm = useForm({
    courier: props.order.courier ?? '',
    tracking_number: props.order.tracking_number ?? '',
});
const cancelForm = useForm({ reason: '' });

const confirmingDelivery = ref(false);
const cancelling = ref(false);
const correctingTracking = ref(false);

function startPacking() {
    if (packForm.processing) return;
    packForm.post(route('vendor.orders.pack', props.order.number), {
        preserveScroll: true,
    });
}

function ship() {
    if (shipForm.processing) return;
    const corrected = props.order.status === 'shipped';
    const options = {
        preserveScroll: true,
        onSuccess: () => (correctingTracking.value = false),
    };
    if (corrected) {
        shipForm.put(
            route('vendor.orders.tracking', props.order.number),
            options,
        );
    } else {
        shipForm.post(route('vendor.orders.ship', props.order.number), options);
    }
}

function deliver() {
    if (deliverForm.processing) return;
    deliverForm.post(route('vendor.orders.deliver', props.order.number), {
        preserveScroll: true,
        onFinish: () => (confirmingDelivery.value = false),
    });
}

function cancel() {
    if (cancelForm.processing) return;
    cancelForm.post(route('vendor.orders.cancel', props.order.number), {
        preserveScroll: true,
        onSuccess: () => (cancelling.value = false),
        onError: (errors) => {
            if (!errors.reason) cancelling.value = false;
        },
    });
}

function closeCancel() {
    cancelling.value = false;
    cancelForm.clearErrors();
}

const itemCount = computed(() =>
    props.order.items.reduce((sum, item) => sum + item.quantity, 0),
);

const toPack = computed(() =>
    ['pending', 'processing'].includes(props.order.status),
);

const open = computed(() =>
    ['pending', 'processing', 'shipped'].includes(props.order.status),
);
</script>

<template>
    <Head :title="`Order ${order.number} · Seller`" />

    <DashboardLayout area="vendor" :title="`Order ${order.number}`">
        <template #actions>
            <Link
                :href="route('vendor.orders.index')"
                class="inline-flex h-11 items-center gap-2 font-semibold underline-offset-4 hover:underline"
            >
                <ArrowLeft class="h-5 w-5" aria-hidden="true" />
                All orders
            </Link>
        </template>

        <div class="max-w-5xl space-y-8">
            <div class="flex flex-wrap items-center gap-x-4 gap-y-2">
                <Badge :tone="statusTone[order.status]">{{
                    order.status_label
                }}</Badge>
                <span class="text-board-muted">
                    Placed {{ manilaDate(order.placed_at, true) }} ·
                    {{ order.payment_label }}
                </span>
            </div>

            <!-- A problem the shopper reported comes before everything else. -->
            <section
                v-if="order.problem"
                aria-labelledby="problem-heading"
                :class="[
                    'flex flex-wrap items-start gap-x-4 gap-y-3 border p-5',
                    order.problem.needs_you
                        ? 'border-2 border-ink bg-sun/25'
                        : 'border-board-line',
                ]"
            >
                <MessageSquareWarning
                    class="mt-0.5 h-6 w-6 shrink-0"
                    aria-hidden="true"
                />
                <div class="min-w-0 flex-1 space-y-1">
                    <h2 id="problem-heading" class="font-semibold">
                        {{
                            order.problem.needs_you
                                ? 'The shopper reported a problem'
                                : 'A problem was reported'
                        }}:
                        {{ order.problem.reason.toLowerCase() }}
                    </h2>
                    <p class="text-board-muted">
                        {{ order.problem.reference }} ·
                        {{ order.problem.status_label
                        }}<template v-if="order.problem.reply_due_at">
                            · reply by
                            <time :datetime="order.problem.reply_due_at">{{
                                manilaDate(order.problem.reply_due_at, true)
                            }}</time></template
                        >
                    </p>
                </div>
                <Link
                    :href="route('vendor.problems.show', order.problem.id)"
                    class="inline-flex h-11 items-center font-semibold underline underline-offset-4"
                >
                    {{ order.problem.needs_you ? 'Reply' : 'See the report' }}
                </Link>
            </section>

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

            <!-- The next step: one main button, or the ship form. -->
            <section
                v-if="can.update && open"
                aria-labelledby="next-heading"
                class="space-y-4 border border-board-line p-5"
            >
                <template v-if="order.status === 'pending'">
                    <h2 id="next-heading" class="text-lg font-semibold">
                        Next: start packing
                    </h2>
                    <p class="max-w-prose text-board-muted">
                        The shopper sees “Being packed” once you start. Check
                        you have every item first; if you can’t send it, cancel
                        instead and say why.
                    </p>
                    <div class="flex flex-wrap gap-3">
                        <Button
                            :loading="packForm.processing"
                            loading-label="Saving…"
                            @click="startPacking"
                        >
                            Start packing
                        </Button>
                        <Button variant="secondary" @click="cancelling = true">
                            Cancel order
                        </Button>
                    </div>
                </template>

                <template
                    v-else-if="
                        order.status === 'processing' ||
                        (order.status === 'shipped' && correctingTracking)
                    "
                >
                    <h2 id="next-heading" class="text-lg font-semibold">
                        {{
                            order.status === 'processing'
                                ? 'Next: hand it to the courier'
                                : 'Fix the courier or tracking number'
                        }}
                    </h2>
                    <p
                        v-if="order.status === 'processing'"
                        class="max-w-prose text-board-muted"
                    >
                        Enter the courier and the tracking number from the
                        receipt. The shopper gets both so they can follow the
                        parcel.
                    </p>
                    <form
                        class="grid max-w-2xl gap-4 sm:grid-cols-2"
                        novalidate
                        @submit.prevent="ship"
                    >
                        <Field
                            label="Courier"
                            hint="Pick one or type another."
                            :error="shipForm.errors.courier"
                            v-slot="{ control }"
                        >
                            <TextInput
                                v-model="shipForm.courier"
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
                            :error="shipForm.errors.tracking_number"
                            v-slot="{ control }"
                        >
                            <TextInput
                                v-model="shipForm.tracking_number"
                                v-bind="control"
                                autocomplete="off"
                                autocapitalize="characters"
                                spellcheck="false"
                                maxlength="40"
                                class="tnum"
                            />
                        </Field>
                        <div class="flex flex-wrap gap-3 sm:col-span-2">
                            <Button
                                type="submit"
                                :loading="shipForm.processing"
                                loading-label="Saving…"
                            >
                                {{
                                    order.status === 'processing'
                                        ? 'Mark as shipped'
                                        : 'Save'
                                }}
                            </Button>
                            <Button
                                v-if="order.status === 'processing'"
                                variant="secondary"
                                @click="cancelling = true"
                            >
                                Cancel order
                            </Button>
                            <Button
                                v-else
                                variant="secondary"
                                @click="correctingTracking = false"
                            >
                                Keep as it was
                            </Button>
                        </div>
                    </form>
                </template>

                <template v-else>
                    <h2 id="next-heading" class="text-lg font-semibold">
                        Next: mark it delivered
                    </h2>
                    <p class="max-w-prose text-board-muted">
                        Do this once the courier confirms the shopper received
                        the parcel and paid
                        <Price
                            :cents="order.total_cents"
                            class="font-semibold text-ink"
                        />.
                    </p>
                    <div class="flex flex-wrap gap-3">
                        <Button @click="confirmingDelivery = true">
                            Mark as delivered
                        </Button>
                        <Button
                            variant="secondary"
                            @click="correctingTracking = true"
                        >
                            Fix courier or tracking
                        </Button>
                    </div>
                </template>
            </section>

            <section
                v-if="order.status === 'cancelled' && order.cancel_reason"
                aria-labelledby="cancel-heading"
                class="space-y-2 border border-board-line p-5"
            >
                <h2 id="cancel-heading" class="text-lg font-semibold">
                    Reason sent to the shopper
                </h2>
                <p class="max-w-prose whitespace-pre-line leading-relaxed">
                    {{ order.cancel_reason }}
                </p>
            </section>

            <div class="grid gap-8 lg:grid-cols-3 lg:items-start">
                <!-- What to pack -->
                <section
                    aria-labelledby="items-heading"
                    class="min-w-0 space-y-3 lg:col-span-2"
                >
                    <h2 id="items-heading" class="text-lg font-semibold">
                        {{ toPack ? 'To pack' : 'Items' }} ·
                        <span class="tnum"
                            >{{ itemCount }}
                            {{ itemCount === 1 ? 'item' : 'items' }}</span
                        >
                    </h2>
                    <ul
                        class="divide-y divide-board-line border border-board-line"
                    >
                        <li
                            v-for="item in order.items"
                            :key="item.id"
                            class="flex items-center gap-3 px-4 py-3"
                        >
                            <img
                                v-if="item.image_url"
                                :src="item.image_url"
                                alt=""
                                width="48"
                                height="48"
                                loading="lazy"
                                class="h-12 w-12 shrink-0 border border-board-line object-cover"
                            />
                            <span
                                v-else
                                class="flex h-12 w-12 shrink-0 items-center justify-center border border-dashed border-board-muted text-board-muted"
                            >
                                <ImageOff class="h-5 w-5" aria-hidden="true" />
                            </span>
                            <div class="min-w-0 flex-1">
                                <Link
                                    v-if="item.product_id"
                                    :href="
                                        route(
                                            'vendor.products.edit',
                                            item.product_id,
                                        )
                                    "
                                    class="font-semibold leading-snug underline-offset-4 hover:underline"
                                    >{{ item.name }}</Link
                                >
                                <p v-else class="font-semibold leading-snug">
                                    {{ item.name }}
                                </p>
                                <p class="text-sm text-board-muted">
                                    <template v-if="item.sku"
                                        >SKU {{ item.sku }} ·
                                    </template>
                                    <Price :cents="item.unit_price_cents" />
                                    each
                                </p>
                            </div>
                            <p class="tnum shrink-0 text-lg font-semibold">
                                × {{ item.quantity }}
                            </p>
                        </li>
                    </ul>
                    <dl class="max-w-sm space-y-1 sm:ml-auto">
                        <div class="flex justify-between gap-4">
                            <dt>Items</dt>
                            <dd><Price :cents="order.items_cents" /></dd>
                        </div>
                        <div class="flex justify-between gap-4">
                            <dt>Shipping</dt>
                            <dd>
                                <span v-if="order.shipping_cents === 0"
                                    >Free</span
                                >
                                <Price v-else :cents="order.shipping_cents" />
                            </dd>
                        </div>
                        <div
                            class="flex items-center justify-between gap-4 border-t border-board-line pt-1 font-semibold"
                        >
                            <dt class="flex items-center gap-2">
                                <Banknote class="h-4 w-4" aria-hidden="true" />
                                {{
                                    order.status === 'cancelled'
                                        ? order.paid_online
                                            ? 'Refunded to the shopper'
                                            : 'Not charged'
                                        : order.paid_online
                                          ? 'Paid online, nothing to collect'
                                          : order.status === 'delivered'
                                            ? 'Collected on delivery'
                                            : 'Courier collects'
                                }}
                            </dt>
                            <dd><Price :cents="order.total_cents" /></dd>
                        </div>
                        <template v-if="order.status !== 'cancelled'">
                            <div
                                class="flex justify-between gap-4 text-board-muted"
                            >
                                <dt>
                                    Commission ({{ order.commission_label }})
                                </dt>
                                <dd>
                                    −<Price :cents="order.commission_cents" />
                                </dd>
                            </div>
                            <div
                                class="flex justify-between gap-4 border-t border-board-line pt-1 font-semibold"
                            >
                                <dt>You earn</dt>
                                <dd><Price :cents="order.net_cents" /></dd>
                            </div>
                            <p
                                v-if="!order.paid_online"
                                class="pt-1 text-sm text-board-muted"
                            >
                                You keep the cash; the commission comes off your
                                online earnings once it’s delivered.
                            </p>
                        </template>
                    </dl>
                </section>

                <aside class="space-y-8">
                    <section aria-labelledby="ship-heading" class="space-y-2">
                        <h2 id="ship-heading" class="text-lg font-semibold">
                            Ship to
                        </h2>
                        <address class="not-italic leading-relaxed">
                            <span class="block font-semibold">{{
                                order.delivery.recipient_name
                            }}</span>
                            <a
                                :href="`tel:${order.delivery.phone.replace(/\s/g, '')}`"
                                class="tnum inline-flex items-center gap-1.5 underline-offset-4 hover:underline"
                            >
                                <Phone class="h-4 w-4" aria-hidden="true" />
                                {{ order.delivery.phone }}
                            </a>
                            <span
                                v-for="line in order.delivery.lines"
                                :key="line"
                                class="block"
                                >{{ line }}</span
                            >
                            <span class="block">{{
                                order.delivery.region
                            }}</span>
                        </address>
                    </section>

                    <section
                        v-if="order.courier"
                        aria-labelledby="courier-heading"
                        class="space-y-2"
                    >
                        <h2 id="courier-heading" class="text-lg font-semibold">
                            Courier
                        </h2>
                        <p class="flex items-start gap-2">
                            <Truck
                                class="mt-0.5 h-5 w-5 shrink-0"
                                aria-hidden="true"
                            />
                            <span>
                                {{ order.courier }}
                                <span class="tnum block font-semibold">{{
                                    order.tracking_number
                                }}</span>
                            </span>
                        </p>
                    </section>

                    <section
                        aria-labelledby="history-heading"
                        class="space-y-3"
                    >
                        <h2 id="history-heading" class="text-lg font-semibold">
                            History
                        </h2>
                        <ol class="space-y-3 border-l-2 border-board-line pl-4">
                            <li
                                v-for="entry in order.timeline"
                                :key="entry.step"
                            >
                                <p class="font-semibold">{{ entry.label }}</p>
                                <p class="text-sm text-board-muted">
                                    {{ manilaDate(entry.at, true) }}
                                </p>
                            </li>
                        </ol>
                    </section>
                </aside>
            </div>
        </div>

        <Modal
            :show="confirmingDelivery"
            title="Mark as delivered?"
            @close="confirmingDelivery = false"
        >
            <div class="space-y-5 px-5 pb-5 pt-3 sm:px-6 sm:pb-6">
                <p class="leading-relaxed">
                    Only do this once the courier confirms
                    {{ order.delivery.recipient_name }} received the
                    parcel<template v-if="order.paid_online"
                        >. It was paid online, so there’s nothing to
                        collect</template
                    ><template v-else>
                        and paid <Price :cents="order.total_cents" /></template
                    >. You can’t undo it.
                </p>
                <div class="flex flex-wrap gap-3">
                    <Button
                        :loading="deliverForm.processing"
                        loading-label="Saving…"
                        @click="deliver"
                    >
                        Mark as delivered
                    </Button>
                    <Button
                        variant="secondary"
                        @click="confirmingDelivery = false"
                    >
                        Not yet
                    </Button>
                </div>
            </div>
        </Modal>

        <Modal
            :show="cancelling"
            :title="`Cancel order ${order.number}?`"
            max-width="xl"
            @close="closeCancel"
        >
            <form
                class="space-y-5 px-5 pb-5 pt-3 sm:px-6 sm:pb-6"
                novalidate
                @submit.prevent="cancel"
            >
                <p class="leading-relaxed">
                    {{ order.delivery.recipient_name }} isn’t charged, and the
                    items go back into your stock. They read your reason on
                    their order page.
                </p>
                <Field
                    label="Reason"
                    hint="At least 10 characters."
                    :error="cancelForm.errors.reason"
                    v-slot="{ control }"
                >
                    <TextareaInput
                        v-model="cancelForm.reason"
                        v-bind="control"
                        :rows="4"
                        maxlength="500"
                    />
                </Field>
                <div class="flex flex-wrap gap-3">
                    <Button
                        type="submit"
                        variant="danger"
                        :loading="cancelForm.processing"
                        loading-label="Cancelling…"
                    >
                        Cancel order
                    </Button>
                    <Button variant="secondary" @click="closeCancel">
                        Keep the order
                    </Button>
                </div>
            </form>
        </Modal>
    </DashboardLayout>
</template>
