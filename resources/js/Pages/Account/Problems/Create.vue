<script setup lang="ts">
import Button from '@/Components/Button.vue';
import Field from '@/Components/Field.vue';
import Price from '@/Components/Price.vue';
import ProductImage from '@/Components/ProductImage.vue';
import QuantityInput from '@/Components/QuantityInput.vue';
import TextInput from '@/Components/TextInput.vue';
import TextareaInput from '@/Components/TextareaInput.vue';
import { categoryIcon } from '@/Components/categoryIcons';
import StorefrontLayout from '@/Layouts/StorefrontLayout.vue';
import type { Choice, ProblemFormParcel } from '@/types/problems';
import { Head, Link, useForm } from '@inertiajs/vue3';
import {
    ChevronLeft,
    CircleAlert,
    ImagePlus,
    Landmark,
    Smartphone,
    X,
} from 'lucide-vue-next';
import { computed, onUnmounted, reactive, ref, watch } from 'vue';

/*
 * Report a problem with a delivered parcel: what happened, which items, a
 * note, up to a few photos, and what the shopper would like. The stall
 * answers within replyDays; Gooditems steps in if they can't agree.
 */
const props = defineProps<{
    parcel: ProblemFormParcel;
    reasons: Choice[];
    outcomes: Choice[];
    maxPhotos: number;
    replyDays: number;
    /** Bank name suggestions (Cash on Delivery refunds). */
    banks: string[];
}>();

// Which items, and how many of each. Single items start ticked.
const picked = reactive(
    Object.fromEntries(
        props.parcel.items.map((item) => [
            item.id,
            { on: props.parcel.items.length === 1, quantity: item.quantity },
        ]),
    ) as Record<number, { on: boolean; quantity: number }>,
);

const form = useForm<{
    reason: string;
    note: string;
    wanted: string;
    photos: File[];
    items: { id: number; quantity: number }[];
    refund_account_type: 'gcash' | 'bank';
    refund_bank_name: string;
    refund_account_name: string;
    refund_account_number: string;
}>({
    reason: '',
    note: '',
    wanted: '',
    photos: [],
    items: [],
    refund_account_type: 'gcash',
    refund_bank_name: '',
    refund_account_name: '',
    refund_account_number: '',
});

const gcash = computed(() => form.refund_account_type === 'gcash');

// "Never arrived" is about the whole parcel.
watch(
    () => form.reason,
    (reason) => {
        if (reason !== 'not_received') return;
        for (const item of props.parcel.items) {
            picked[item.id] = { on: true, quantity: item.quantity };
        }
    },
);

// Photos, with previews that are freed when removed or when leaving.
const previews = ref<string[]>([]);

function addPhotos(event: Event) {
    const input = event.target as HTMLInputElement;
    const room = props.maxPhotos - form.photos.length;
    for (const file of Array.from(input.files ?? []).slice(0, room)) {
        form.photos.push(file);
        previews.value.push(URL.createObjectURL(file));
    }
    input.value = '';
}

function removePhoto(index: number) {
    URL.revokeObjectURL(previews.value[index]);
    previews.value.splice(index, 1);
    form.photos.splice(index, 1);
    form.clearErrors('photos');
}

onUnmounted(() => previews.value.forEach((url) => URL.revokeObjectURL(url)));

const photoError = computed(
    () =>
        form.errors.photos ??
        Object.entries(form.errors).find(([key]) =>
            key.startsWith('photos.'),
        )?.[1],
);
const itemsError = computed(
    () =>
        form.errors.items ??
        Object.entries(form.errors).find(([key]) =>
            key.startsWith('items.'),
        )?.[1],
);

const focusFirstError = () =>
    requestAnimationFrame(() => {
        const el = document.querySelector<HTMLElement>('[aria-invalid="true"]');
        const target = el?.matches('fieldset')
            ? el.querySelector<HTMLElement>('input')
            : el;
        target?.focus();
    });

function submit() {
    if (form.processing) return; // no double submits
    form.transform((data) => ({
        ...data,
        items: props.parcel.items
            .filter((item) => picked[item.id].on)
            .map((item) => ({
                id: item.id,
                quantity: picked[item.id].quantity,
            })),
    })).post(route('account.problems.store', props.parcel.number), {
        preserveScroll: 'errors',
        onError: focusFirstError,
    });
}

const outcomeHint: Record<string, string> = {
    refund: props.parcel.paid_online
        ? 'Back to the account or card you paid with, through PayMongo.'
        : 'You paid in cash, so the stall sends it to your GCash or bank account.',
    replacement:
        'The stall sends the same item again, if they still have it. Return shipping is free for you.',
};
</script>

<template>
    <Head title="Report a problem" />

    <StorefrontLayout :aisle-nav="false">
        <div class="mx-auto max-w-3xl px-4 py-8 md:px-6 md:py-12">
            <Link
                :href="route('account.orders.show', parcel.order_number)"
                class="text-link inline-flex items-center gap-1 text-kraft-ink"
            >
                <ChevronLeft class="h-4 w-4" aria-hidden="true" />
                Order {{ parcel.order_number }}
            </Link>
            <h1 class="sign mt-3 text-balance text-4xl md:text-5xl">
                What went wrong?
            </h1>
            <p
                class="mt-3 max-w-prose text-pretty text-lg leading-relaxed text-kraft-ink"
            >
                Parcel {{ parcel.number }} from {{ parcel.store_name }},
                delivered {{ parcel.delivered_at }}. You can report it until
                <strong class="font-semibold text-ink">{{
                    parcel.report_until
                }}</strong>. {{ parcel.store_name }} has {{ replyDays }} days to
                reply.
            </p>

            <form class="board mt-6" novalidate @submit.prevent="submit">
                <div class="space-y-8 px-5 py-6 md:px-8">
                    <fieldset
                        :aria-invalid="form.errors.reason ? 'true' : undefined"
                        :aria-describedby="
                            form.errors.reason ? 'reason-error' : undefined
                        "
                    >
                        <legend class="font-semibold">What happened</legend>
                        <div class="mt-3 grid gap-2 sm:grid-cols-2">
                            <label
                                v-for="reason in reasons"
                                :key="reason.value"
                                class="flex min-h-12 cursor-pointer items-center gap-3 border-2 px-3 py-2"
                                :class="
                                    form.reason === reason.value
                                        ? 'border-ink ring-2 ring-inset ring-ink'
                                        : 'border-board-line hover:border-ink'
                                "
                            >
                                <input
                                    v-model="form.reason"
                                    type="radio"
                                    name="reason"
                                    :value="reason.value"
                                    class="radio"
                                />
                                <span class="font-semibold">{{
                                    reason.label
                                }}</span>
                            </label>
                        </div>
                        <p
                            v-if="form.errors.reason"
                            id="reason-error"
                            class="mt-2 flex items-start gap-1.5 text-sm font-semibold text-price"
                        >
                            <CircleAlert
                                class="mt-px h-4 w-4 shrink-0"
                                aria-hidden="true"
                            />
                            {{ form.errors.reason }}
                        </p>
                    </fieldset>

                    <fieldset
                        :aria-invalid="itemsError ? 'true' : undefined"
                        :aria-describedby="
                            itemsError ? 'items-error' : undefined
                        "
                    >
                        <legend class="font-semibold">
                            Which items it’s about
                        </legend>
                        <ul
                            class="mt-3 divide-y divide-dashed divide-board-line border-y border-dashed border-board-line"
                        >
                            <li
                                v-for="item in parcel.items"
                                :key="item.id"
                                class="flex flex-wrap items-center gap-3 py-3"
                            >
                                <label
                                    class="flex min-w-0 flex-1 basis-56 cursor-pointer items-center gap-3"
                                >
                                    <input
                                        v-model="picked[item.id].on"
                                        type="checkbox"
                                        class="checkbox"
                                    />
                                    <span
                                        class="w-12 shrink-0 border-2 border-ink"
                                    >
                                        <ProductImage
                                            :src="item.image_url"
                                            alt=""
                                            :icon="
                                                categoryIcon(item.category_icon)
                                            "
                                        />
                                    </span>
                                    <span class="min-w-0">
                                        <span
                                            class="block font-semibold leading-snug"
                                            >{{ item.name }}</span
                                        >
                                        <span
                                            class="block text-sm text-board-muted"
                                            >{{ item.quantity }} ×
                                            <Price
                                                :cents="item.unit_price_cents"
                                        /></span>
                                    </span>
                                </label>
                                <QuantityInput
                                    v-if="
                                        picked[item.id].on && item.quantity > 1
                                    "
                                    v-model="picked[item.id].quantity"
                                    :max="item.quantity"
                                    :label="`How many ${item.name}`"
                                    hide-label
                                />
                            </li>
                        </ul>
                        <p
                            v-if="itemsError"
                            id="items-error"
                            class="mt-2 flex items-start gap-1.5 text-sm font-semibold text-price"
                        >
                            <CircleAlert
                                class="mt-px h-4 w-4 shrink-0"
                                aria-hidden="true"
                            />
                            {{ itemsError }}
                        </p>
                    </fieldset>

                    <Field
                        v-slot="{ control }"
                        label="Tell the stall what happened"
                        hint="What you expected, what arrived, and anything that helps them put it right."
                        :error="form.errors.note"
                    >
                        <TextareaInput
                            v-model="form.note"
                            v-bind="control"
                            :rows="5"
                            :maxlength="2000"
                        />
                    </Field>

                    <div>
                        <p id="photos-label" class="font-semibold">
                            Photos
                            <span class="font-normal text-board-muted">
                                (optional, up to {{ maxPhotos }})</span
                            >
                        </p>
                        <p class="mt-1 text-sm text-board-muted">
                            The damage, the label, or what arrived. Only the
                            stall and our team see them.
                        </p>
                        <ul
                            class="mt-3 flex flex-wrap gap-3"
                            aria-labelledby="photos-label"
                        >
                            <li
                                v-for="(url, i) in previews"
                                :key="url"
                                class="relative h-24 w-24 border-2 border-ink"
                            >
                                <img
                                    :src="url"
                                    :alt="`Photo ${i + 1}`"
                                    class="h-full w-full object-cover"
                                />
                                <button
                                    type="button"
                                    class="absolute -right-3 -top-3 flex h-11 w-11 items-center justify-center"
                                    :aria-label="`Remove photo ${i + 1}`"
                                    @click="removePhoto(i)"
                                >
                                    <span
                                        class="flex h-7 w-7 items-center justify-center border-2 border-ink bg-board"
                                    >
                                        <X class="h-4 w-4" aria-hidden="true" />
                                    </span>
                                </button>
                            </li>
                            <li v-if="form.photos.length < maxPhotos">
                                <label
                                    class="flex h-24 w-24 cursor-pointer flex-col items-center justify-center gap-1 border-2 border-dashed border-board-line text-sm font-semibold text-board-muted focus-within:border-ink focus-within:text-ink hover:border-ink hover:text-ink"
                                >
                                    <ImagePlus
                                        class="h-6 w-6"
                                        aria-hidden="true"
                                    />
                                    Add photo
                                    <input
                                        type="file"
                                        accept="image/jpeg,image/png,image/webp"
                                        multiple
                                        class="sr-only"
                                        :aria-invalid="
                                            photoError ? 'true' : undefined
                                        "
                                        :aria-describedby="
                                            photoError
                                                ? 'photos-error'
                                                : undefined
                                        "
                                        @change="addPhotos"
                                    />
                                </label>
                            </li>
                        </ul>
                        <p
                            v-if="photoError"
                            id="photos-error"
                            class="mt-2 flex items-start gap-1.5 text-sm font-semibold text-price"
                        >
                            <CircleAlert
                                class="mt-px h-4 w-4 shrink-0"
                                aria-hidden="true"
                            />
                            {{ photoError }}
                        </p>
                    </div>

                    <fieldset
                        :aria-invalid="form.errors.wanted ? 'true' : undefined"
                        :aria-describedby="
                            form.errors.wanted ? 'wanted-error' : undefined
                        "
                    >
                        <legend class="font-semibold">What you’d like</legend>
                        <div class="mt-3 grid gap-2 sm:grid-cols-2">
                            <label
                                v-for="outcome in outcomes"
                                :key="outcome.value"
                                class="flex cursor-pointer gap-3 border-2 px-3 py-3"
                                :class="
                                    form.wanted === outcome.value
                                        ? 'border-ink ring-2 ring-inset ring-ink'
                                        : 'border-board-line hover:border-ink'
                                "
                            >
                                <input
                                    v-model="form.wanted"
                                    type="radio"
                                    name="wanted"
                                    :value="outcome.value"
                                    class="radio mt-0.5"
                                />
                                <span class="space-y-1">
                                    <span class="block font-semibold">{{
                                        outcome.label
                                    }}</span>
                                    <span
                                        class="block text-sm leading-relaxed text-board-muted"
                                        >{{ outcomeHint[outcome.value] }}</span
                                    >
                                </span>
                            </label>
                        </div>
                        <p
                            v-if="form.errors.wanted"
                            id="wanted-error"
                            class="mt-2 flex items-start gap-1.5 text-sm font-semibold text-price"
                        >
                            <CircleAlert
                                class="mt-px h-4 w-4 shrink-0"
                                aria-hidden="true"
                            />
                            {{ form.errors.wanted }}
                        </p>
                    </fieldset>

                    <fieldset v-if="!parcel.paid_online" class="space-y-4">
                        <legend class="font-semibold">
                            Where a refund should go
                        </legend>
                        <p
                            class="-mt-2 text-sm leading-relaxed text-board-muted"
                        >
                            You paid in cash, so if
                            {{ parcel.store_name }} refunds you, they send it
                            here. Only they and our team see the full number.
                        </p>
                        <div class="grid gap-2 sm:grid-cols-2">
                            <label
                                v-for="option in [
                                    {
                                        value: 'gcash',
                                        label: 'GCash',
                                        icon: Smartphone,
                                    },
                                    {
                                        value: 'bank',
                                        label: 'Bank account',
                                        icon: Landmark,
                                    },
                                ] as const"
                                :key="option.value"
                                class="flex min-h-12 cursor-pointer items-center gap-3 border-2 px-3 py-2"
                                :class="
                                    form.refund_account_type === option.value
                                        ? 'border-ink ring-2 ring-inset ring-ink'
                                        : 'border-board-line hover:border-ink'
                                "
                            >
                                <input
                                    v-model="form.refund_account_type"
                                    type="radio"
                                    name="refund_account_type"
                                    :value="option.value"
                                    class="radio"
                                />
                                <component
                                    :is="option.icon"
                                    class="h-5 w-5 shrink-0"
                                    aria-hidden="true"
                                />
                                <span class="font-semibold">{{
                                    option.label
                                }}</span>
                            </label>
                        </div>
                        <Field
                            v-if="!gcash"
                            v-slot="{ control }"
                            label="Bank"
                            hint="Like BDO, BPI or Metrobank."
                            :error="form.errors.refund_bank_name"
                        >
                            <TextInput
                                v-model="form.refund_bank_name"
                                v-bind="control"
                                list="refund-banks"
                                maxlength="60"
                                autocomplete="off"
                            />
                            <datalist id="refund-banks">
                                <option
                                    v-for="bank in banks"
                                    :key="bank"
                                    :value="bank"
                                />
                            </datalist>
                        </Field>
                        <Field
                            v-slot="{ control }"
                            label="Name on the account"
                            :error="form.errors.refund_account_name"
                        >
                            <TextInput
                                v-model="form.refund_account_name"
                                v-bind="control"
                                maxlength="100"
                                autocomplete="name"
                            />
                        </Field>
                        <Field
                            v-slot="{ control }"
                            :label="gcash ? 'GCash number' : 'Account number'"
                            :hint="
                                gcash
                                    ? 'Like 0917 123 4567.'
                                    : 'Digits only; spaces and dashes are fine.'
                            "
                            :error="form.errors.refund_account_number"
                        >
                            <TextInput
                                v-model="form.refund_account_number"
                                v-bind="control"
                                :inputmode="gcash ? 'tel' : 'numeric'"
                                autocomplete="off"
                                class="tnum"
                            />
                        </Field>
                    </fieldset>

                    <div class="space-y-4">
                        <p
                            v-if="form.hasErrors"
                            role="alert"
                            class="font-semibold text-ink"
                        >
                            Some details need fixing. They’re marked in red
                            above.
                        </p>
                        <p class="text-sm leading-relaxed text-board-muted">
                            This is a request: the stall may offer something
                            else. If you can’t agree, or they don’t reply in
                            {{ replyDays }} days, our team decides.
                        </p>
                        <Button
                            type="submit"
                            :loading="form.processing"
                            loading-label="Sending…"
                        >
                            Send to {{ parcel.store_name }}
                        </Button>
                    </div>
                </div>
            </form>
        </div>
    </StorefrontLayout>
</template>
