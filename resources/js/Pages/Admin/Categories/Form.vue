<script setup lang="ts">
import Button from '@/Components/Button.vue';
import Field from '@/Components/Field.vue';
import ImageInput from '@/Components/ImageInput.vue';
import Modal from '@/Components/Modal.vue';
import SelectInput from '@/Components/SelectInput.vue';
import TextInput from '@/Components/TextInput.vue';
import DashboardLayout from '@/Layouts/DashboardLayout.vue';
import type { AdminCategory } from '@/types/admin';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { ArrowLeft } from 'lucide-vue-next';
import { ref, watch } from 'vue';

/*
 * Add or edit a category. Categories go one level deep: a subcategory's parent
 * is a top-level category, and a category with subcategories stays top-level.
 */
const props = defineProps<{
    category:
        | (AdminCategory & { image_url: string | null; children_count: number })
        | null;
    parentOptions: { value: number; label: string }[];
    iconOptions: { value: string; label: string }[];
    defaultParentId: number | null;
}>();

const c = props.category;

const form = useForm({
    name: c?.name ?? '',
    slug: c?.slug ?? '',
    // 0 and '' mean none; the server stores them as null.
    parent_id: (c ? c.parent_id : props.defaultParentId) ?? 0,
    blurb: c?.blurb ?? '',
    icon: c?.icon ?? '',
    image: null as File | null,
});

// New categories get a web address from the name until it's typed by hand.
const slugTouched = ref(c !== null);
const slugify = (value: string) =>
    value
        .toLowerCase()
        .normalize('NFKD')
        .replace(/[̀-ͯ]/g, '')
        .replace(/&/g, ' and ')
        .replace(/[^a-z0-9]+/g, '-')
        .replace(/^-+|-+$/g, '')
        .slice(0, 60);
watch(
    () => form.name,
    (name) => {
        if (!slugTouched.value) form.slug = slugify(name);
    },
);

const focusFirstError = () =>
    requestAnimationFrame(() =>
        document.querySelector<HTMLElement>('[aria-invalid="true"]')?.focus(),
    );

function save() {
    if (form.processing) return; // no double submits
    const options = {
        preserveScroll: 'errors' as const,
        onError: focusFirstError,
    };

    if (c) {
        form.transform((data) => ({ ...data, _method: 'put' })).post(
            route('admin.categories.update', c.id),
            options,
        );
    } else {
        form.post(route('admin.categories.store'), options);
    }
}

const confirmingDelete = ref(false);
const deleting = ref(false);

function destroy() {
    if (!c) return;
    router.delete(route('admin.categories.destroy', c.id), {
        onStart: () => (deleting.value = true),
        onFinish: () => {
            deleting.value = false;
            confirmingDelete.value = false;
        },
    });
}
</script>

<template>
    <Head
        :title="`${category ? `Edit ${category.name}` : 'Add a category'} · Admin`"
    />

    <DashboardLayout
        area="admin"
        :title="category ? `Edit ${category.name}` : 'Add a category'"
    >
        <template #actions>
            <Link
                :href="route('admin.categories.index')"
                class="inline-flex h-11 items-center gap-2 font-semibold underline-offset-4 hover:underline"
            >
                <ArrowLeft class="h-4 w-4" aria-hidden="true" />
                All categories
            </Link>
        </template>

        <form class="max-w-2xl space-y-8" novalidate @submit.prevent="save">
            <section
                aria-labelledby="details-title"
                class="space-y-5 border border-board-line p-5"
            >
                <h2 id="details-title" class="text-lg font-semibold">
                    Details
                </h2>

                <Field
                    label="Name"
                    :error="form.errors.name"
                    v-slot="{ control }"
                >
                    <TextInput
                        v-model="form.name"
                        v-bind="control"
                        maxlength="60"
                        autocomplete="off"
                    />
                </Field>

                <Field
                    label="Web address"
                    :hint="`Shown in links, like /categories/${form.slug || 'coffee-pantry'}. Changing it breaks old links.`"
                    :error="form.errors.slug"
                    v-slot="{ control }"
                >
                    <TextInput
                        v-model="form.slug"
                        v-bind="control"
                        maxlength="60"
                        autocomplete="off"
                        spellcheck="false"
                        @input="slugTouched = true"
                    />
                </Field>

                <Field
                    label="Goes under"
                    :hint="
                        category && category.children_count > 0
                            ? `It has ${category.children_count} ${category.children_count === 1 ? 'subcategory' : 'subcategories'}, so it stays top-level.`
                            : 'Leave as top-level for an aisle shoppers see in the storefront.'
                    "
                    :error="form.errors.parent_id"
                    v-slot="{ control }"
                >
                    <SelectInput
                        v-model="form.parent_id"
                        v-bind="control"
                        :options="[
                            { value: 0, label: 'Nothing (top-level)' },
                            ...parentOptions,
                        ]"
                        :disabled="!!category && category.children_count > 0"
                    />
                </Field>
            </section>

            <section
                aria-labelledby="look-title"
                class="space-y-5 border border-board-line p-5"
            >
                <div>
                    <h2 id="look-title" class="text-lg font-semibold">
                        How it shows in the storefront
                    </h2>
                    <p class="mt-1 text-board-muted">
                        Top-level categories show their icon and short
                        description on the home page and in the aisle row.
                    </p>
                </div>

                <Field
                    label="Short description"
                    hint="Optional. A few examples, like “Beans, tablea, jams”."
                    :error="form.errors.blurb"
                    v-slot="{ control }"
                >
                    <TextInput
                        v-model="form.blurb"
                        v-bind="control"
                        maxlength="80"
                        autocomplete="off"
                    />
                </Field>

                <Field
                    label="Icon"
                    hint="Optional."
                    :error="form.errors.icon"
                    v-slot="{ control }"
                >
                    <SelectInput
                        v-model="form.icon"
                        v-bind="control"
                        :options="[
                            { value: '', label: 'No icon (a stall)' },
                            ...iconOptions,
                        ]"
                    />
                </Field>

                <Field
                    label="Image"
                    hint="Optional. JPG, PNG or WebP, at least 400 × 400 pixels, up to 2 MB."
                    :error="form.errors.image"
                    v-slot="{ control }"
                >
                    <ImageInput
                        v-model="form.image"
                        v-bind="control"
                        :current-url="category?.image_url"
                        shape="square"
                        :alt="`Image for ${form.name || 'this category'}`"
                    />
                </Field>
            </section>

            <div class="flex flex-wrap items-center justify-between gap-4">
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
                    >
                        {{ category ? 'Save category' : 'Add category' }}
                    </Button>
                </div>
                <Button
                    v-if="category"
                    variant="danger"
                    size="sm"
                    @click="confirmingDelete = true"
                >
                    Delete category
                </Button>
            </div>
        </form>

        <Modal
            v-if="category"
            :show="confirmingDelete"
            :title="`Delete ${category.name}?`"
            @close="confirmingDelete = false"
        >
            <div class="space-y-5 px-5 pb-5 pt-3 sm:px-6 sm:pb-6">
                <p class="leading-relaxed">
                    It disappears from the storefront. A category that still has
                    subcategories or products can’t be deleted.
                </p>
                <div class="flex flex-wrap gap-3">
                    <Button
                        variant="danger"
                        :loading="deleting"
                        loading-label="Deleting…"
                        @click="destroy"
                    >
                        Delete
                    </Button>
                    <Button
                        variant="secondary"
                        @click="confirmingDelete = false"
                    >
                        Cancel
                    </Button>
                </div>
            </div>
        </Modal>
    </DashboardLayout>
</template>
