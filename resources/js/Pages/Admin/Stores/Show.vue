<script setup lang="ts">
import Badge from '@/Components/Badge.vue';
import Button from '@/Components/Button.vue';
import Field from '@/Components/Field.vue';
import Modal from '@/Components/Modal.vue';
import StoreSettlements from '@/Components/StoreSettlements.vue';
import TextInput from '@/Components/TextInput.vue';
import TextareaInput from '@/Components/TextareaInput.vue';
import DashboardLayout from '@/Layouts/DashboardLayout.vue';
import {
    manilaDate,
    type AdminStore,
    type ModerationEntry,
    type StoreCommission,
    type StoreMoney,
} from '@/types/admin';
import { statusTone } from '@/types/sell';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ArrowLeft, CircleAlert, History } from 'lucide-vue-next';
import { computed, nextTick, ref } from 'vue';

/*
 * One store application in full, for staff. While it's in review the decision
 * sits at the top: approve (confirmed in a dialog, since it can't be undone
 * here) or send it back with a reason the seller will read.
 */
const props = defineProps<{
    store: AdminStore;
    history: ModerationEntry[];
    commission: StoreCommission;
    money: StoreMoney | null;
    can: {
        review: boolean;
        manageCommission: boolean;
        suspend: boolean;
        reinstate: boolean;
    };
}>();

// Admins only: this store's own commission (blank = the platform rate).
const commissionForm = useForm({ commission: props.commission.override });
function saveCommission() {
    if (commissionForm.processing) return;
    commissionForm.put(route('admin.stores.commission', props.store.id), {
        preserveScroll: true,
    });
}

const confirmingApprove = ref(false);
const rejecting = ref(false);

const approveForm = useForm({});
const rejectForm = useForm({ reason: '' });

const decisionError = computed(
    () =>
        (approveForm.errors as Record<string, string>).decision ??
        (rejectForm.errors as Record<string, string>).decision,
);

function approve() {
    if (approveForm.processing) return; // no double submits
    approveForm.post(route('admin.stores.approve', props.store.id), {
        onFinish: () => (confirmingApprove.value = false),
    });
}

function reject() {
    if (rejectForm.processing) return; // no double submits
    rejectForm.post(route('admin.stores.reject', props.store.id), {
        onSuccess: () => (rejecting.value = false),
        onError: (errors) => {
            if (!errors.reason) rejecting.value = false;
        },
    });
}

function closeReject() {
    rejecting.value = false;
    rejectForm.clearErrors();
}

// Suspend (with a reason the owner reads) or reinstate an approved store.
const suspending = ref(false);
const reinstating = ref(false);
const suspendForm = useForm({ reason: '' });
const reinstateForm = useForm({ note: '' });

function focusInvalid() {
    nextTick(() =>
        document
            .querySelector<HTMLElement>('dialog[open] [aria-invalid="true"]')
            ?.focus(),
    );
}

function suspend() {
    if (suspendForm.processing) return;
    suspendForm.post(route('admin.stores.suspend', props.store.id), {
        preserveScroll: true,
        onSuccess: () => {
            suspending.value = false;
            suspendForm.reset();
        },
        onError: focusInvalid,
    });
}

function reinstate() {
    if (reinstateForm.processing) return;
    reinstateForm.post(route('admin.stores.reinstate', props.store.id), {
        preserveScroll: true,
        onSuccess: () => {
            reinstating.value = false;
            reinstateForm.reset();
        },
        onError: focusInvalid,
    });
}

function closeSuspend() {
    suspending.value = false;
    suspendForm.clearErrors();
}

function closeReinstate() {
    reinstating.value = false;
    reinstateForm.clearErrors();
}

const address = computed(() => {
    const a = props.store.address;
    return [
        a.street,
        a.barangay,
        a.city,
        a.province,
        `${a.region} ${a.postal_code}`,
    ].join(', ');
});
</script>

<template>
    <Head :title="`${store.name} · Stores · Admin`" />

    <DashboardLayout area="admin" :title="store.name">
        <template #actions>
            <Link
                :href="route('admin.stores.index', { status: store.status })"
                class="inline-flex h-11 items-center gap-2 font-semibold underline-offset-4 hover:underline"
            >
                <ArrowLeft class="h-5 w-5" aria-hidden="true" />
                All {{ store.status_label.toLowerCase() }}
            </Link>
        </template>

        <div class="max-w-4xl space-y-8">
            <div class="flex flex-wrap items-center gap-x-4 gap-y-2">
                <Badge :tone="statusTone[store.status]">{{
                    store.status_label
                }}</Badge>
                <span v-if="store.stall_number" class="tnum font-semibold"
                    >Stall {{ store.stall_number }}</span
                >
                <span class="text-board-muted">
                    Sent {{ manilaDate(store.submitted_at, true) }}
                    <template v-if="store.reviewed_at">
                        · Reviewed {{ manilaDate(store.reviewed_at, true) }}
                    </template>
                </span>
            </div>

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

            <!-- The decision, while the application is in review. -->
            <section
                v-if="can.review"
                aria-labelledby="decision-heading"
                class="space-y-3 border border-board-line p-5"
            >
                <h2 id="decision-heading" class="text-lg font-semibold">
                    Your decision
                </h2>
                <p class="max-w-prose text-board-muted">
                    Approving gives the store the next stall number and emails
                    the owner. Sending it back emails them your reason, and they
                    can fix the application and send it again.
                </p>
                <div class="flex flex-wrap gap-3 pt-1">
                    <Button @click="confirmingApprove = true">Approve</Button>
                    <Button variant="secondary" @click="rejecting = true">
                        Send back with a reason
                    </Button>
                </div>
            </section>

            <section
                v-else-if="can.suspend || can.reinstate"
                aria-labelledby="standing-heading"
                class="space-y-3 border border-board-line p-5"
                :class="can.reinstate ? 'border-l-4 border-l-ink' : ''"
            >
                <h2 id="standing-heading" class="text-lg font-semibold">
                    {{ can.reinstate ? 'Suspended' : 'Open on the market' }}
                </h2>
                <template v-if="can.reinstate">
                    <p class="text-sm text-board-muted">
                        Since {{ manilaDate(store.suspended_at, true) }}.
                        Products are hidden; the seller can still finish orders
                        already placed. Reason sent to the seller:
                    </p>
                    <p class="max-w-prose whitespace-pre-line leading-relaxed">
                        {{ store.suspension_reason }}
                    </p>
                    <div class="pt-1">
                        <Button @click="reinstating = true">Reinstate</Button>
                    </div>
                </template>
                <template v-else>
                    <p class="max-w-prose text-board-muted">
                        Suspending hides every product and closes the seller
                        dashboard, except for orders already placed. The owner
                        is emailed your reason.
                    </p>
                    <div class="pt-1">
                        <Button variant="secondary" @click="suspending = true">
                            Suspend this store
                        </Button>
                    </div>
                </template>
            </section>

            <section
                v-else-if="
                    store.status === 'rejected' && store.rejection_reason
                "
                aria-labelledby="reason-heading"
                class="space-y-2 border border-board-line p-5"
            >
                <h2 id="reason-heading" class="text-lg font-semibold">
                    Reason sent to the seller
                </h2>
                <p class="max-w-prose whitespace-pre-line leading-relaxed">
                    {{ store.rejection_reason }}
                </p>
            </section>

            <section aria-labelledby="about-heading" class="space-y-4">
                <h2 id="about-heading" class="text-lg font-semibold">
                    The store
                </h2>
                <img
                    v-if="store.banner_url"
                    :src="store.banner_url"
                    :alt="`Banner for ${store.name}`"
                    width="1200"
                    height="300"
                    class="aspect-[4/1] w-full border border-board-line object-cover"
                />
                <div class="flex items-start gap-4">
                    <img
                        v-if="store.logo_url"
                        :src="store.logo_url"
                        :alt="`Logo for ${store.name}`"
                        width="80"
                        height="80"
                        class="h-20 w-20 shrink-0 border border-board-line object-cover"
                    />
                    <div class="space-y-1">
                        <p class="font-semibold">{{ store.tagline }}</p>
                        <p class="text-sm text-board-muted">
                            /stores/{{ store.slug }}
                            <template
                                v-if="!store.logo_url && !store.banner_url"
                            >
                                · No logo or banner yet
                            </template>
                        </p>
                    </div>
                </div>
                <p class="max-w-prose whitespace-pre-line leading-relaxed">
                    {{ store.description }}
                </p>
            </section>

            <dl
                class="grid gap-x-8 gap-y-5 border-t border-board-line pt-6 sm:grid-cols-2"
            >
                <div>
                    <dt class="font-semibold">Owner</dt>
                    <dd>{{ store.owner.name }}</dd>
                    <dd class="text-board-muted">
                        {{ store.owner.email }} · joined
                        {{ manilaDate(store.owner.joined_at) }}
                    </dd>
                </div>
                <div>
                    <dt class="font-semibold">Store contact</dt>
                    <dd v-if="store.contact_email">
                        {{ store.contact_email }}
                    </dd>
                    <dd v-if="store.contact_phone" class="tnum">
                        {{ store.contact_phone }}
                    </dd>
                </div>
                <div class="sm:col-span-2">
                    <dt class="font-semibold">Pickup address</dt>
                    <dd>{{ address }}</dd>
                </div>
            </dl>

            <form
                v-if="can.manageCommission"
                aria-labelledby="commission-heading"
                class="space-y-4 border-t border-board-line pt-6"
                novalidate
                @submit.prevent="saveCommission"
            >
                <div class="space-y-1">
                    <h2 id="commission-heading" class="text-lg font-semibold">
                        Commission
                    </h2>
                    <p class="text-board-muted">
                        New orders from this store pay
                        <span class="font-semibold text-ink">{{
                            commission.effective
                        }}</span>
                        on their items.
                    </p>
                </div>
                <Field
                    label="This store’s rate"
                    :hint="`Leave blank to use the platform rate (${commission.platform}). Applies to new orders only.`"
                    :error="commissionForm.errors.commission"
                    optional
                    v-slot="{ control }"
                >
                    <div class="flex max-w-40 items-center gap-2">
                        <TextInput
                            v-model="commissionForm.commission"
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
                    variant="secondary"
                    :loading="commissionForm.processing"
                    loading-label="Saving…"
                    >Save rate</Button
                >
            </form>

            <StoreSettlements
                v-if="money"
                :store-id="store.id"
                :store-name="store.name"
                :money="money"
            />

            <section aria-labelledby="history-heading" class="space-y-3">
                <h2 id="history-heading" class="text-lg font-semibold">
                    History
                </h2>
                <ol v-if="history.length" class="space-y-4">
                    <li
                        v-for="entry in history"
                        :key="entry.id"
                        class="border-l-2 border-board-line pl-4"
                    >
                        <p>
                            <span class="font-semibold">{{ entry.actor }}</span>
                            · {{ entry.action_label.toLowerCase() }}
                        </p>
                        <p class="text-sm text-board-muted">
                            {{ manilaDate(entry.at, true) }}
                        </p>
                        <p
                            v-if="entry.reason"
                            class="mt-1 max-w-prose whitespace-pre-line"
                        >
                            “{{ entry.reason }}”
                        </p>
                    </li>
                </ol>
                <div
                    v-else
                    class="flex items-start gap-3 border border-board-line px-5 py-4 text-board-muted"
                >
                    <History
                        class="mt-0.5 h-5 w-5 shrink-0"
                        aria-hidden="true"
                    />
                    No decisions yet. Approvals and rejections are recorded here
                    with who made them.
                </div>
            </section>
        </div>

        <Modal
            :show="confirmingApprove"
            :title="`Approve ${store.name}?`"
            @close="confirmingApprove = false"
        >
            <div class="space-y-5 px-5 pb-5 pt-3 sm:px-6 sm:pb-6">
                <p class="leading-relaxed">
                    The store gets the next stall number and we email
                    {{ store.owner.name }}. You can’t undo this from here.
                </p>
                <div class="flex flex-wrap gap-3">
                    <Button
                        :loading="approveForm.processing"
                        loading-label="Approving…"
                        @click="approve"
                    >
                        Approve
                    </Button>
                    <Button
                        variant="secondary"
                        @click="confirmingApprove = false"
                    >
                        Cancel
                    </Button>
                </div>
            </div>
        </Modal>

        <Modal
            :show="rejecting"
            :title="`Send ${store.name} back`"
            max-width="xl"
            @close="closeReject"
        >
            <form
                class="space-y-5 px-5 pb-5 pt-3 sm:px-6 sm:pb-6"
                novalidate
                @submit.prevent="reject"
            >
                <p class="leading-relaxed">
                    {{ store.owner.name }} reads this in an email and on their
                    application. Say what’s missing and what would change your
                    mind.
                </p>
                <Field
                    label="Reason"
                    hint="At least 20 characters."
                    :error="rejectForm.errors.reason"
                    v-slot="{ control }"
                >
                    <TextareaInput
                        v-model="rejectForm.reason"
                        v-bind="control"
                        :rows="5"
                        maxlength="1000"
                    />
                </Field>
                <div class="flex flex-wrap gap-3">
                    <Button
                        type="submit"
                        variant="danger"
                        :loading="rejectForm.processing"
                        loading-label="Sending back…"
                    >
                        Send back
                    </Button>
                    <Button variant="secondary" @click="closeReject">
                        Cancel
                    </Button>
                </div>
            </form>
        </Modal>

        <Modal
            :show="suspending"
            :title="`Suspend ${store.name}`"
            max-width="xl"
            @close="closeSuspend"
        >
            <form
                class="space-y-5 px-5 pb-5 pt-3 sm:px-6 sm:pb-6"
                novalidate
                @submit.prevent="suspend"
            >
                <p class="leading-relaxed">
                    Its products leave the market at once and
                    {{ store.owner.name }} can only finish the orders already
                    placed. They read your reason in an email.
                </p>
                <Field
                    label="Reason"
                    hint="At least 20 characters."
                    :error="suspendForm.errors.reason"
                    v-slot="{ control }"
                >
                    <TextareaInput
                        v-model="suspendForm.reason"
                        v-bind="control"
                        :rows="5"
                        maxlength="1000"
                    />
                </Field>
                <div class="flex flex-wrap gap-3">
                    <Button
                        type="submit"
                        variant="danger"
                        :loading="suspendForm.processing"
                        loading-label="Suspending…"
                    >
                        Suspend
                    </Button>
                    <Button variant="secondary" @click="closeSuspend">
                        Cancel
                    </Button>
                </div>
            </form>
        </Modal>

        <Modal
            :show="reinstating"
            :title="`Reinstate ${store.name}?`"
            max-width="xl"
            @close="closeReinstate"
        >
            <form
                class="space-y-5 px-5 pb-5 pt-3 sm:px-6 sm:pb-6"
                novalidate
                @submit.prevent="reinstate"
            >
                <p class="leading-relaxed">
                    Its published products return to the market and the seller
                    dashboard opens again. We email {{ store.owner.name }}.
                </p>
                <Field
                    label="Note for the log (optional)"
                    hint="Only staff see this."
                    :error="reinstateForm.errors.note"
                    v-slot="{ control }"
                >
                    <TextareaInput
                        v-model="reinstateForm.note"
                        v-bind="control"
                        :rows="3"
                        maxlength="1000"
                    />
                </Field>
                <div class="flex flex-wrap gap-3">
                    <Button
                        type="submit"
                        :loading="reinstateForm.processing"
                        loading-label="Reinstating…"
                    >
                        Reinstate
                    </Button>
                    <Button variant="secondary" @click="closeReinstate">
                        Cancel
                    </Button>
                </div>
            </form>
        </Modal>
    </DashboardLayout>
</template>
