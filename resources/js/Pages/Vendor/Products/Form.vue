<script setup lang="ts">
import Badge from '@/Components/Badge.vue';
import Button from '@/Components/Button.vue';
import Field from '@/Components/Field.vue';
import Modal from '@/Components/Modal.vue';
import SelectInput from '@/Components/SelectInput.vue';
import TextareaInput from '@/Components/TextareaInput.vue';
import TextInput from '@/Components/TextInput.vue';
import DashboardLayout from '@/Layouts/DashboardLayout.vue';
import { manilaDate } from '@/types/admin';
import type { VendorProductForm } from '@/types/vendor';
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import {
    ArrowLeft,
    ArrowRight,
    ImagePlus,
    Star,
    Trash2,
} from 'lucide-vue-next';
import { computed, onUnmounted, ref, watch } from 'vue';

/*
 * Add or edit a product. Drafts can be saved incomplete; publishing needs a
 * category, a price and at least one photo (the server checks, too).
 *
 * Photos are an ordered list: the first is the main photo. Each can move
 * earlier or later, become the main photo, get a short description for
 * screen readers, or be removed. No dragging needed.
 */
const props = defineProps<{
    product: VendorProductForm | null;
    categoryOptions: { value: number; label: string }[];
    maxImages: number;
}>();

const p = props.product;

interface Photo {
    key: string;
    id: number | null;
    file: File | null;
    url: string;
    alt: string;
}

let nextKey = 0;
const photos = ref<Photo[]>(
    (p?.images ?? []).map((image) => ({
        key: `saved-${image.id}`,
        id: image.id,
        file: null,
        url: image.url,
        alt: image.alt,
    })),
);

const form = useForm({
    name: p?.name ?? '',
    slug: p?.slug ?? '',
    description: p?.description ?? '',
    category_id: p?.category_id ?? 0,
    price: p?.price ?? '',
    compare_at: p?.compare_at ?? '',
    stock: String(p?.stock ?? 0),
    sku: p?.sku ?? '',
    status: p?.status ?? ('draft' as 'draft' | 'published'),
    images: [] as { id?: number; file?: File; alt: string }[],
});

const slugTouched = ref(p !== null);
const slugify = (value: string) =>
    value
        .toLowerCase()
        .normalize('NFKD')
        .replace(/[̀-ͯ]/g, '')
        .replace(/&/g, ' and ')
        .replace(/[^a-z0-9]+/g, '-')
        .replace(/^-+|-+$/g, '')
        .slice(0, 130);
watch(
    () => form.name,
    (name) => {
        if (!slugTouched.value && !p?.slug_locked) form.slug = slugify(name);
    },
);

const host = computed(() =>
    usePage().props.ziggy.url.replace(/^https?:\/\//, ''),
);

/* Photos */
const picker = ref<HTMLInputElement | null>(null);
const room = computed(() => props.maxImages - photos.value.length);

function addPhotos(event: Event) {
    const input = event.target as HTMLInputElement;
    for (const file of Array.from(input.files ?? []).slice(0, room.value)) {
        photos.value.push({
            key: `new-${nextKey++}`,
            id: null,
            file,
            url: URL.createObjectURL(file),
            alt: '',
        });
    }
    input.value = '';
}

function move(index: number, to: number) {
    const list = [...photos.value];
    const [photo] = list.splice(index, 1);
    list.splice(to, 0, photo);
    photos.value = list;
}

function remove(index: number) {
    const [photo] = photos.value.splice(index, 1);
    if (photo.file) URL.revokeObjectURL(photo.url);
}

onUnmounted(() =>
    photos.value.forEach(
        (photo) => photo.file && URL.revokeObjectURL(photo.url),
    ),
);

const photoError = (index: number) =>
    (form.errors as Record<string, string | undefined>)[
        `images.${index}.file`
    ] ??
    (form.errors as Record<string, string | undefined>)[`images.${index}.id`];
const altError = (index: number) =>
    (form.errors as Record<string, string | undefined>)[`images.${index}.alt`];

/* Save */
const submitLabel = computed(() => {
    if (form.status === 'draft')
        return p?.status === 'published' ? 'Move to drafts' : 'Save draft';
    return p?.status === 'published' ? 'Save changes' : 'Publish product';
});

function save() {
    if (form.processing) return; // no double submits
    form.images = photos.value.map((photo) =>
        photo.id !== null
            ? { id: photo.id, alt: photo.alt }
            : { file: photo.file as File, alt: photo.alt },
    );

    const options = {
        preserveScroll: 'errors' as const,
        onError: () =>
            requestAnimationFrame(() =>
                document
                    .querySelector<HTMLElement>(
                        '[aria-invalid="true"], [data-error-anchor]',
                    )
                    ?.focus(),
            ),
    };

    if (p) {
        form.transform((data) => ({ ...data, _method: 'put' })).post(
            route('vendor.products.update', p.id),
            options,
        );
    } else {
        form.post(route('vendor.products.store'), options);
    }
}

const confirmingDelete = ref(false);
const deleting = ref(false);

function destroy() {
    if (!p) return;
    router.delete(route('vendor.products.destroy', p.id), {
        onStart: () => (deleting.value = true),
        onFinish: () => {
            deleting.value = false;
            confirmingDelete.value = false;
        },
    });
}

const iconButton =
    'flex h-11 w-11 items-center justify-center hover:bg-board-line disabled:cursor-not-allowed disabled:text-board-line disabled:hover:bg-transparent';
</script>

<template>
    <Head :title="`${product ? product.name : 'Add a product'} · Seller`" />

    <DashboardLayout
        area="vendor"
        :title="product ? 'Edit product' : 'Add a product'"
    >
        <template #actions>
            <Link
                :href="route('vendor.products.index')"
                class="inline-flex h-11 items-center gap-2 font-semibold underline-offset-4 hover:underline"
            >
                <ArrowLeft class="h-4 w-4" aria-hidden="true" />
                All products
            </Link>
        </template>

        <form class="max-w-3xl space-y-8" novalidate @submit.prevent="save">
            <section
                v-if="product?.unpublished_reason"
                aria-labelledby="unpublished-title"
                class="space-y-2 border-l-4 border-sun bg-sun/20 px-5 py-4"
            >
                <h2 id="unpublished-title" class="font-semibold">
                    Our team unpublished this
                    {{ manilaDate(product.unpublished_at) }}
                </h2>
                <p class="whitespace-pre-line">
                    {{ product.unpublished_reason }}
                </p>
                <p class="text-board-muted">
                    Shoppers can’t see it while it’s a draft. Fix what’s
                    described, then publish it again.
                </p>
            </section>

            <section
                aria-labelledby="product-title"
                class="space-y-5 border border-board-line p-5"
            >
                <h2 id="product-title" class="text-lg font-semibold">
                    Product
                </h2>

                <Field
                    label="Name"
                    hint="What it is, plus the detail that matters, like “Stoneware mug, ash glaze, 350 ml”."
                    :error="form.errors.name"
                    v-slot="{ control }"
                >
                    <TextInput
                        v-model="form.name"
                        v-bind="control"
                        maxlength="120"
                        autocomplete="off"
                    />
                </Field>

                <Field
                    v-if="!product?.slug_locked"
                    label="Web address"
                    :hint="`${host}/products/${form.slug || 'your-product'}. Leave blank to make one from the name. It’s fixed once you publish.`"
                    :error="form.errors.slug"
                    v-slot="{ control }"
                >
                    <TextInput
                        v-model="form.slug"
                        v-bind="control"
                        maxlength="130"
                        autocomplete="off"
                        spellcheck="false"
                        @input="slugTouched = true"
                    />
                </Field>
                <div v-else>
                    <p class="font-semibold">Web address</p>
                    <p class="mt-1.5 text-board-muted">
                        {{ host }}/products/{{ product.slug }}. It stays the
                        same now that the product has been published, so links
                        keep working.
                    </p>
                </div>

                <Field
                    label="Category"
                    hint="Needed to publish."
                    :error="form.errors.category_id"
                    v-slot="{ control }"
                >
                    <SelectInput
                        v-model="form.category_id"
                        v-bind="control"
                        :options="[
                            { value: 0, label: 'Choose a category' },
                            ...categoryOptions,
                        ]"
                    />
                </Field>

                <Field
                    label="Description"
                    hint="Optional. Materials, size, how it’s made, how to care for it."
                    :error="form.errors.description"
                    v-slot="{ control }"
                >
                    <TextareaInput
                        v-model="form.description"
                        v-bind="control"
                        :rows="6"
                        maxlength="5000"
                    />
                </Field>
            </section>

            <section
                aria-labelledby="photos-title"
                class="space-y-5 border border-board-line p-5"
            >
                <div>
                    <h2 id="photos-title" class="text-lg font-semibold">
                        Photos
                    </h2>
                    <p class="mt-1 text-board-muted">
                        Up to {{ maxImages }}. The first is the main photo
                        shoppers see in the store and in search. At least one to
                        publish. JPG, PNG or WebP, at least 600 × 600 pixels, up
                        to 5 MB each.
                    </p>
                </div>

                <p
                    v-if="form.errors.images"
                    id="photos-error"
                    data-error-anchor
                    tabindex="-1"
                    class="font-semibold text-price"
                >
                    {{ form.errors.images }}
                </p>

                <ol
                    v-if="photos.length"
                    class="grid gap-4 sm:grid-cols-2"
                    aria-label="Photos, in order"
                >
                    <li
                        v-for="(photo, index) in photos"
                        :key="photo.key"
                        class="border border-board-line"
                    >
                        <div class="relative">
                            <img
                                :src="photo.url"
                                :alt="
                                    photo.alt ||
                                    `Photo ${index + 1} of ${form.name || 'this product'}`
                                "
                                width="400"
                                height="400"
                                class="aspect-square w-full object-cover"
                            />
                            <Badge
                                v-if="index === 0"
                                tone="sun"
                                class="absolute left-2 top-2"
                                >Main photo</Badge
                            >
                        </div>
                        <div class="space-y-3 p-3">
                            <p
                                v-if="photoError(index)"
                                class="text-sm font-semibold text-price"
                                role="alert"
                            >
                                {{ photoError(index) }}
                            </p>
                            <Field
                                :label="`Description of photo ${index + 1}`"
                                hint="Optional. For people using screen readers, like “Mug from the side, showing the handle”."
                                :error="altError(index)"
                                v-slot="{ control }"
                            >
                                <TextInput
                                    v-model="photo.alt"
                                    v-bind="control"
                                    maxlength="150"
                                    autocomplete="off"
                                />
                            </Field>
                            <div class="flex flex-wrap items-center gap-1">
                                <button
                                    type="button"
                                    :class="iconButton"
                                    :disabled="index === 0"
                                    @click="move(index, index - 1)"
                                >
                                    <ArrowLeft
                                        class="h-5 w-5"
                                        aria-hidden="true"
                                    />
                                    <span class="sr-only"
                                        >Move photo
                                        {{ index + 1 }} earlier</span
                                    >
                                </button>
                                <button
                                    type="button"
                                    :class="iconButton"
                                    :disabled="index === photos.length - 1"
                                    @click="move(index, index + 1)"
                                >
                                    <ArrowRight
                                        class="h-5 w-5"
                                        aria-hidden="true"
                                    />
                                    <span class="sr-only"
                                        >Move photo {{ index + 1 }} later</span
                                    >
                                </button>
                                <button
                                    v-if="index > 0"
                                    type="button"
                                    class="inline-flex h-11 items-center gap-2 px-2 text-sm font-semibold hover:bg-board-line"
                                    @click="move(index, 0)"
                                >
                                    <Star class="h-4 w-4" aria-hidden="true" />
                                    Make main photo
                                </button>
                                <button
                                    type="button"
                                    class="ml-auto inline-flex h-11 items-center gap-2 px-2 text-sm font-semibold text-price hover:bg-board-line"
                                    @click="remove(index)"
                                >
                                    <Trash2
                                        class="h-4 w-4"
                                        aria-hidden="true"
                                    />
                                    Remove<span class="sr-only">
                                        photo {{ index + 1 }}</span
                                    >
                                </button>
                            </div>
                        </div>
                    </li>
                </ol>

                <div>
                    <input
                        ref="picker"
                        type="file"
                        accept="image/jpeg,image/png,image/webp"
                        multiple
                        class="sr-only"
                        tabindex="-1"
                        aria-hidden="true"
                        @change="addPhotos"
                    />
                    <Button
                        v-if="room > 0"
                        variant="secondary"
                        size="sm"
                        @click="picker?.click()"
                    >
                        <ImagePlus class="h-4 w-4" aria-hidden="true" />
                        {{ photos.length ? 'Add more photos' : 'Add photos' }}
                    </Button>
                    <p v-else class="text-board-muted">
                        That’s {{ maxImages }} photos, the most a product can
                        have. Remove one to add another.
                    </p>
                </div>
            </section>

            <section
                aria-labelledby="price-title"
                class="space-y-5 border border-board-line p-5"
            >
                <h2 id="price-title" class="text-lg font-semibold">
                    Price and stock
                </h2>

                <div class="grid gap-5 sm:grid-cols-2">
                    <Field
                        label="Price, in pesos"
                        hint="Needed to publish."
                        :error="form.errors.price"
                        v-slot="{ control }"
                    >
                        <div class="flex items-stretch">
                            <span
                                class="flex items-center border-2 border-r-0 border-ink bg-board-line px-3 font-semibold"
                                aria-hidden="true"
                                >₱</span
                            >
                            <TextInput
                                v-model="form.price"
                                v-bind="control"
                                inputmode="decimal"
                                placeholder="0.00"
                                class="tnum"
                            />
                        </div>
                    </Field>
                    <Field
                        label="Compare-at price"
                        hint="Optional. The old price, shown crossed out. Must be higher."
                        :error="form.errors.compare_at"
                        v-slot="{ control }"
                    >
                        <div class="flex items-stretch">
                            <span
                                class="flex items-center border-2 border-r-0 border-ink bg-board-line px-3 font-semibold"
                                aria-hidden="true"
                                >₱</span
                            >
                            <TextInput
                                v-model="form.compare_at"
                                v-bind="control"
                                inputmode="decimal"
                                placeholder="0.00"
                                class="tnum"
                            />
                        </div>
                    </Field>
                    <Field
                        label="Stock"
                        hint="How many you can ship now. 0 shows as sold out."
                        :error="form.errors.stock"
                        v-slot="{ control }"
                    >
                        <TextInput
                            v-model="form.stock"
                            v-bind="control"
                            type="number"
                            inputmode="numeric"
                            min="0"
                            max="99999"
                            class="tnum"
                        />
                    </Field>
                    <Field
                        label="SKU"
                        hint="Optional. Your own code for it."
                        :error="form.errors.sku"
                        v-slot="{ control }"
                    >
                        <TextInput
                            v-model="form.sku"
                            v-bind="control"
                            maxlength="40"
                            autocomplete="off"
                            spellcheck="false"
                        />
                    </Field>
                </div>
            </section>

            <fieldset class="space-y-3 border border-board-line p-5">
                <legend class="px-1 text-lg font-semibold">
                    Who can see it
                </legend>
                <label
                    v-for="option in [
                        {
                            value: 'draft',
                            label: 'Draft',
                            hint: 'Only you can see it. Save as often as you like.',
                        },
                        {
                            value: 'published',
                            label: 'Published',
                            hint: 'Shoppers can find it in your store and buy it.',
                        },
                    ] as const"
                    :key="option.value"
                    class="flex cursor-pointer items-start gap-3 border-2 p-4"
                    :class="
                        form.status === option.value
                            ? 'border-ink'
                            : 'border-board-line hover:border-board-muted'
                    "
                >
                    <input
                        v-model="form.status"
                        type="radio"
                        name="status"
                        :value="option.value"
                        class="radio"
                    />
                    <span>
                        <span class="block font-semibold">{{
                            option.label
                        }}</span>
                        <span class="block text-board-muted">{{
                            option.hint
                        }}</span>
                    </span>
                </label>
                <p
                    v-if="form.errors.status"
                    id="status-error"
                    data-error-anchor
                    tabindex="-1"
                    class="font-semibold text-price"
                >
                    {{ form.errors.status }}
                    <Link
                        :href="route('vendor.store.edit')"
                        class="text-link ml-1 font-semibold text-ink"
                        >Go to Store profile</Link
                    >
                </p>
            </fieldset>

            <div class="flex flex-wrap items-end justify-between gap-4">
                <div class="space-y-4">
                    <p
                        v-if="form.hasErrors"
                        role="alert"
                        class="font-semibold text-ink"
                    >
                        Some details need fixing. They’re marked in red above.
                    </p>
                    <Button
                        type="submit"
                        :loading="form.processing"
                        loading-label="Saving…"
                        >{{ submitLabel }}</Button
                    >
                </div>
                <Button
                    v-if="product"
                    variant="danger"
                    size="sm"
                    @click="confirmingDelete = true"
                >
                    Delete product
                </Button>
            </div>
        </form>

        <Modal
            v-if="product"
            :show="confirmingDelete"
            :title="`Delete ${product.name}?`"
            @close="confirmingDelete = false"
        >
            <div class="space-y-5 px-5 pb-5 pt-3 sm:px-6 sm:pb-6">
                <p class="leading-relaxed">
                    It and its photos are removed for good. To hide it for now,
                    move it to drafts instead.
                </p>
                <div class="flex flex-wrap gap-3">
                    <Button
                        variant="danger"
                        :loading="deleting"
                        @click="destroy"
                        >Delete</Button
                    >
                    <Button
                        variant="secondary"
                        @click="confirmingDelete = false"
                        >Cancel</Button
                    >
                </div>
            </div>
        </Modal>
    </DashboardLayout>
</template>
