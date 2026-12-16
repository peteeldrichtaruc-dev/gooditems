<script setup lang="ts">
import Badge from '@/Components/Badge.vue';
import Button from '@/Components/Button.vue';
import Field from '@/Components/Field.vue';
import Price from '@/Components/Price.vue';
import ProductImage from '@/Components/ProductImage.vue';
import TextareaInput from '@/Components/TextareaInput.vue';
import { categoryIcon } from '@/Components/categoryIcons';
import StorefrontLayout from '@/Layouts/StorefrontLayout.vue';
import { problemTone, type ProblemDetail } from '@/types/problems';
import { Head, Link, useForm } from '@inertiajs/vue3';
import {
    ChevronLeft,
    CircleCheck,
    Clock,
    PackageOpen,
    Truck,
    Users,
} from 'lucide-vue-next';
import { nextTick, ref } from 'vue';

/*
 * One problem report, as the shopper sees it: where it stands and what
 * happens next first, then what they reported.
 */
const props = defineProps<{
    report: ProblemDetail;
    can: { escalate: boolean; confirm: number[]; dispute: number[] };
    escalateUntil: string | null;
    confirmDays: number;
}>();

const stall = props.report.stall;

// Asking our team to look again at the stall's answer.
const escalating = ref(false);
const escalateForm = useForm({ note: '' });
async function openEscalate() {
    escalating.value = true;
    await nextTick();
    document.getElementById('escalate-note')?.focus();
}
function escalate() {
    if (escalateForm.processing) return;
    escalateForm.post(route('account.problems.escalate', props.report.id), {
        preserveScroll: true,
        onError: () => document.getElementById('escalate-note')?.focus(),
    });
}

// Confirming a GCash or bank refund arrived, or saying it didn't.
const refundForm = useForm({});
const busyRefund = ref<number | null>(null);
function answer(refundId: number, arrived: boolean) {
    if (refundForm.processing) return;
    busyRefund.value = refundId;
    refundForm.post(
        route(
            arrived
                ? 'account.problems.refunds.confirm'
                : 'account.problems.refunds.dispute',
            { problem: props.report.id, refund: refundId },
        ),
        { preserveScroll: true, onFinish: () => (busyRefund.value = null) },
    );
}
</script>

<template>
    <Head :title="`Problem ${report.reference}`" />

    <StorefrontLayout :aisle-nav="false">
        <div class="mx-auto max-w-3xl px-4 py-8 md:px-6 md:py-12">
            <Link
                :href="route('account.orders.show', report.parcel.order_number)"
                class="text-link inline-flex items-center gap-1 text-kraft-ink"
            >
                <ChevronLeft class="h-4 w-4" aria-hidden="true" />
                Order {{ report.parcel.order_number }}
            </Link>
            <div class="mt-3 flex flex-wrap items-center gap-3">
                <h1 class="sign text-balance text-4xl md:text-5xl">
                    {{ report.reason }}
                </h1>
                <Badge :tone="problemTone[report.status]">{{
                    report.status_label
                }}</Badge>
            </div>
            <p class="mt-2 text-kraft-ink">
                Parcel {{ report.parcel.number }} from
                <Link
                    :href="route('stores.show', report.parcel.store_slug)"
                    class="text-link"
                    >{{ report.parcel.store_name }}</Link
                >
                · reported {{ report.created_at }} · {{ report.reference }}
            </p>

            <!-- Where it stands and what happens next. -->
            <section
                class="board mt-6"
                aria-labelledby="next-title"
                aria-live="polite"
            >
                <h2
                    id="next-title"
                    class="sign border-b-2 border-ink px-5 py-3 text-2xl md:px-8"
                >
                    What happens next
                </h2>
                <div
                    v-if="report.status === 'open'"
                    class="flex items-start gap-3 px-5 py-5 md:px-8"
                >
                    <Clock class="mt-0.5 h-5 w-5 shrink-0" aria-hidden="true" />
                    <p class="leading-relaxed">
                        {{ report.parcel.store_name }} has until
                        <time
                            :datetime="report.reply_due_iso"
                            class="font-semibold"
                            >{{ report.reply_due_at }}</time
                        >
                        to reply. We’ll email you when they do. If they don’t,
                        our team takes over.
                    </p>
                </div>
                <div
                    v-else-if="report.status === 'awaiting_return'"
                    class="flex items-start gap-3 px-5 py-5 md:px-8"
                >
                    <PackageOpen
                        class="mt-0.5 h-5 w-5 shrink-0"
                        aria-hidden="true"
                    />
                    <div class="space-y-2 leading-relaxed">
                        <p>
                            {{ report.parcel.store_name }} would like the item
                            back first. Return shipping is free for you: they
                            arrange the pickup or pay for it.
                            <template v-if="stall?.return_received_at"
                                >They got it back on
                                {{ stall.return_received_at }} and will refund
                                or replace it next.</template
                            >
                        </p>
                        <p
                            v-if="stall?.note"
                            class="whitespace-pre-line border-l-4 border-ink pl-3"
                        >
                            {{ stall.note }}
                        </p>
                    </div>
                </div>
                <div
                    v-else-if="report.status === 'escalated'"
                    class="flex items-start gap-3 px-5 py-5 md:px-8"
                >
                    <Users class="mt-0.5 h-5 w-5 shrink-0" aria-hidden="true" />
                    <p class="leading-relaxed">
                        Our team is looking at it ({{
                            report.escalation?.reason.toLowerCase()
                        }}). We’ll look at what you and the stall sent and email
                        you our decision.
                    </p>
                </div>
                <div v-else class="flex items-start gap-3 px-5 py-5 md:px-8">
                    <CircleCheck
                        class="mt-0.5 h-5 w-5 shrink-0"
                        aria-hidden="true"
                    />
                    <div class="space-y-2 leading-relaxed">
                        <p class="font-semibold">
                            {{ report.resolution_label }}
                        </p>
                        <p
                            v-if="
                                report.resolution === 'replaced' &&
                                stall?.replacement
                            "
                            class="flex items-start gap-2"
                        >
                            <Truck
                                class="mt-0.5 h-5 w-5 shrink-0"
                                aria-hidden="true"
                            />
                            <span
                                >A replacement is on its way with
                                {{ stall.replacement.courier }}. Tracking number
                                <span class="tnum font-semibold">{{
                                    stall.replacement.tracking
                                }}</span>.</span
                            >
                        </p>
                        <p
                            v-else-if="report.resolution === 'replaced'"
                            class="flex items-start gap-2"
                        >
                            <Truck
                                class="mt-0.5 h-5 w-5 shrink-0"
                                aria-hidden="true"
                            />
                            <span
                                >{{ report.parcel.store_name }} will send a
                                replacement. We’ll email you the tracking
                                number.</span
                            >
                        </p>
                        <template v-if="report.decision">
                            <p class="text-sm text-board-muted">
                                Our team decided on {{ report.decision.at }}.
                                This decision is final in the app.
                            </p>
                            <p
                                class="whitespace-pre-line border-l-4 border-ink pl-3"
                            >
                                {{ report.decision.note }}
                            </p>
                        </template>
                        <p
                            v-else-if="stall?.note"
                            class="whitespace-pre-line border-l-4 border-ink pl-3"
                        >
                            {{ stall.note }}
                        </p>
                    </div>
                </div>

                <ul
                    v-if="report.refunds.length"
                    class="divide-y divide-dashed divide-board-line border-t border-dashed border-board-line"
                    aria-label="Refunds"
                >
                    <li
                        v-for="refund in report.refunds"
                        :key="refund.id"
                        class="flex flex-wrap items-baseline justify-between gap-x-4 gap-y-1 px-5 py-3 md:px-8"
                    >
                        <span class="min-w-0">
                            <span class="block font-semibold"
                                ><Price :cents="refund.amount_cents" />
                                refunded</span
                            >
                            <span class="block text-sm text-board-muted"
                                >{{ refund.created_at }} ·
                                {{ refund.method_label
                                }}<template v-if="refund.reference">
                                    · reference
                                    <span class="tnum">{{
                                        refund.reference
                                    }}</span></template
                                ></span
                            >
                        </span>
                        <span class="text-sm font-semibold">{{
                            refund.status_label
                        }}</span>
                        <span
                            v-if="can.confirm.includes(refund.id)"
                            class="basis-full space-y-2 pt-1"
                        >
                            <span class="block text-sm text-board-muted"
                                >Did it arrive? If you don’t answer, we count it
                                as received after {{ confirmDays }} days.</span
                            >
                            <span class="flex flex-wrap gap-2">
                                <Button
                                    size="sm"
                                    :loading="
                                        refundForm.processing &&
                                        busyRefund === refund.id
                                    "
                                    loading-label="Saving…"
                                    @click="answer(refund.id, true)"
                                    >It arrived</Button
                                >
                                <Button
                                    v-if="can.dispute.includes(refund.id)"
                                    size="sm"
                                    variant="secondary"
                                    :disabled="refundForm.processing"
                                    @click="answer(refund.id, false)"
                                    >It never arrived</Button
                                >
                            </span>
                        </span>
                    </li>
                </ul>

                <!-- Not put right: ask our team to look. -->
                <div
                    v-if="can.escalate"
                    class="space-y-3 border-t-2 border-ink px-5 py-5 md:px-8"
                >
                    <p class="leading-relaxed">
                        Not put right? Ask our team to look at what you and
                        {{ report.parcel.store_name }} sent. You can until
                        <span class="font-semibold">{{ escalateUntil }}</span>.
                    </p>
                    <Button
                        v-if="!escalating"
                        variant="secondary"
                        @click="openEscalate"
                        >Ask our team to look</Button
                    >
                    <form
                        v-else
                        class="space-y-3"
                        novalidate
                        @submit.prevent="escalate"
                    >
                        <Field
                            id="escalate-note"
                            label="What’s still wrong"
                            hint="Our team reads this along with your report and the stall’s answer."
                            :error="escalateForm.errors.note"
                            v-slot="{ control }"
                        >
                            <TextareaInput
                                v-model="escalateForm.note"
                                v-bind="control"
                                :rows="3"
                                maxlength="2000"
                            />
                        </Field>
                        <div class="flex flex-wrap gap-3">
                            <Button
                                type="submit"
                                :loading="escalateForm.processing"
                                loading-label="Sending…"
                                >Send to our team</Button
                            >
                            <Button
                                variant="secondary"
                                @click="escalating = false"
                                >Not now</Button
                            >
                        </div>
                    </form>
                </div>
            </section>

            <!-- What was reported. -->
            <section class="board mt-6" aria-labelledby="reported-title">
                <h2
                    id="reported-title"
                    class="sign border-b-2 border-ink px-5 py-3 text-2xl md:px-8"
                >
                    What you reported
                </h2>
                <ul
                    class="divide-y divide-dashed divide-board-line border-b border-dashed border-board-line"
                >
                    <li
                        v-for="item in report.items"
                        :key="item.id"
                        class="flex items-center gap-3 px-5 py-3 md:px-8"
                    >
                        <div class="w-12 shrink-0 border-2 border-ink">
                            <ProductImage
                                :src="item.image_url"
                                alt=""
                                :icon="categoryIcon(item.category_icon)"
                            />
                        </div>
                        <p class="min-w-0 flex-1 font-semibold leading-snug">
                            {{ item.name }}
                        </p>
                        <p class="tnum shrink-0 text-board-muted">
                            × {{ item.quantity }}
                        </p>
                    </li>
                </ul>
                <dl class="space-y-4 px-5 py-5 md:px-8">
                    <div>
                        <dt class="text-sm text-board-muted">Your note</dt>
                        <dd class="mt-1 whitespace-pre-line leading-relaxed">
                            {{ report.note }}
                        </dd>
                    </div>
                    <div>
                        <dt class="text-sm text-board-muted">You asked for</dt>
                        <dd class="mt-1 font-semibold">{{ report.wanted }}</dd>
                    </div>
                    <div v-if="report.refund_to">
                        <dt class="text-sm text-board-muted">
                            A refund goes to
                        </dt>
                        <dd class="tnum mt-1 font-semibold">
                            {{ report.refund_to }}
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
                                class="block h-24 w-24 border-2 border-ink"
                            >
                                <img
                                    :src="photo.thumb_url"
                                    :alt="`Your photo ${i + 1} (opens full size)`"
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
        </div>
    </StorefrontLayout>
</template>
