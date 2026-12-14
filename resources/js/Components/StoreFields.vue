<script setup lang="ts">
import Field from '@/Components/Field.vue';
import ImageInput from '@/Components/ImageInput.vue';
import { useRegister } from '@/Components/register';
import TextareaInput from '@/Components/TextareaInput.vue';
import TextInput from '@/Components/TextInput.vue';
import type { InertiaForm } from '@inertiajs/vue3';
import { computed } from 'vue';

/*
 * A store's details in four sections (the store, logo and banner, contact,
 * pickup address), shared by the seller application (storefront, boards) and
 * the seller dashboard's store profile (product register, quiet panels).
 */
export interface StoreDetailsForm {
    name: string;
    slug: string;
    tagline: string;
    description: string;
    logo: File | null;
    banner: File | null;
    contact_email: string;
    contact_phone: string;
    address_street: string;
    address_barangay: string;
    address_city: string;
    address_province: string;
    address_region: string;
    address_postal_code: string;
}

const form = defineModel<InertiaForm<StoreDetailsForm>>('form', {
    required: true,
});

withDefaults(
    defineProps<{
        host: string;
        /** The web address can change only before the store opens. */
        slugEditable?: boolean;
        logoUrl?: string | null;
        bannerUrl?: string | null;
    }>(),
    { slugEditable: true, logoUrl: null, bannerUrl: null },
);

const emit = defineEmits<{ slugEdited: [] }>();

const register = useRegister();
const sectionClass = computed(() =>
    register === 'brand'
        ? 'board space-y-5 p-5 sm:p-6'
        : 'space-y-5 border border-board-line p-5',
);
const headingClass = computed(() =>
    register === 'brand' ? 'sign text-3xl' : 'text-lg font-semibold',
);
</script>

<template>
    <div class="space-y-8">
        <section aria-labelledby="store-title" :class="sectionClass">
            <h2 id="store-title" :class="headingClass">Your store</h2>

            <Field
                label="Store name"
                :error="form.errors.name"
                v-slot="{ control }"
            >
                <TextInput
                    v-model="form.name"
                    v-bind="control"
                    type="text"
                    maxlength="60"
                    autocomplete="organization"
                    required
                />
            </Field>

            <Field
                v-if="slugEditable"
                label="Web address"
                :hint="`Your store page will be ${host}/stores/${form.slug || 'your-store'}. Lowercase letters, numbers and hyphens.`"
                :error="form.errors.slug"
                v-slot="{ control }"
            >
                <TextInput
                    v-model="form.slug"
                    v-bind="control"
                    type="text"
                    maxlength="60"
                    autocapitalize="none"
                    spellcheck="false"
                    required
                    @input="emit('slugEdited')"
                />
            </Field>
            <div v-else>
                <p class="font-semibold">Web address</p>
                <p class="mt-1.5 text-board-muted">
                    {{ host }}/stores/{{ form.slug }}. It stays the same once
                    your store is open, so links to it keep working.
                </p>
            </div>

            <Field
                label="Tagline"
                hint="One line about what you sell, like “Small-lot arabica roasted every Monday”."
                :error="form.errors.tagline"
                v-slot="{ control }"
            >
                <TextInput
                    v-model="form.tagline"
                    v-bind="control"
                    type="text"
                    maxlength="100"
                    required
                />
            </Field>

            <Field
                label="About your store"
                hint="What you sell, how it’s made or sourced, and where. At least 40 characters."
                :error="form.errors.description"
                v-slot="{ control }"
            >
                <TextareaInput
                    v-model="form.description"
                    v-bind="control"
                    :rows="6"
                    maxlength="2000"
                    required
                />
            </Field>
        </section>

        <section aria-labelledby="look-title" :class="sectionClass">
            <div>
                <h2 id="look-title" :class="headingClass">Logo and banner</h2>
                <p class="mt-1 text-board-muted">
                    Optional. You can add or change them later.
                </p>
            </div>

            <Field
                label="Logo"
                hint="Square works best. JPG, PNG or WebP, at least 200 × 200 pixels, up to 2 MB."
                optional
                :error="form.errors.logo"
                v-slot="{ control }"
            >
                <ImageInput
                    v-model="form.logo"
                    v-bind="control"
                    :current-url="logoUrl"
                    alt="Your store logo"
                />
            </Field>

            <Field
                label="Banner"
                hint="Wide, at least 1200 × 300 pixels. JPG, PNG or WebP, up to 5 MB."
                optional
                :error="form.errors.banner"
                v-slot="{ control }"
            >
                <ImageInput
                    v-model="form.banner"
                    v-bind="control"
                    :current-url="bannerUrl"
                    shape="banner"
                    alt="Your store banner"
                />
            </Field>
        </section>

        <section aria-labelledby="contact-title" :class="sectionClass">
            <div>
                <h2 id="contact-title" :class="headingClass">
                    How we reach you
                </h2>
                <p class="mt-1 text-board-muted">
                    For our team and, later, for your orders. Give us at least
                    one.
                </p>
            </div>

            <Field
                label="Email"
                :error="form.errors.contact_email"
                v-slot="{ control }"
            >
                <TextInput
                    v-model="form.contact_email"
                    v-bind="control"
                    type="email"
                    autocomplete="email"
                />
            </Field>

            <Field
                label="Phone"
                hint="A Philippine number, like 0917 123 4567."
                :error="form.errors.contact_phone"
                v-slot="{ control }"
            >
                <TextInput
                    v-model="form.contact_phone"
                    v-bind="control"
                    type="tel"
                    autocomplete="tel"
                    inputmode="tel"
                />
            </Field>
        </section>

        <section aria-labelledby="pickup-title" :class="sectionClass">
            <div>
                <h2 id="pickup-title" :class="headingClass">Pickup address</h2>
                <p class="mt-1 text-board-muted">
                    Where couriers collect your orders. Shoppers only see your
                    town and province.
                </p>
            </div>

            <Field
                label="Street, house or unit number"
                :error="form.errors.address_street"
                v-slot="{ control }"
            >
                <TextInput
                    v-model="form.address_street"
                    v-bind="control"
                    type="text"
                    autocomplete="address-line1"
                    required
                />
            </Field>

            <div class="grid gap-5 sm:grid-cols-2">
                <Field
                    label="Barangay"
                    :error="form.errors.address_barangay"
                    v-slot="{ control }"
                >
                    <TextInput
                        v-model="form.address_barangay"
                        v-bind="control"
                        type="text"
                        autocomplete="address-line2"
                        required
                    />
                </Field>

                <Field
                    label="City or municipality"
                    :error="form.errors.address_city"
                    v-slot="{ control }"
                >
                    <TextInput
                        v-model="form.address_city"
                        v-bind="control"
                        type="text"
                        autocomplete="address-level2"
                        required
                    />
                </Field>

                <Field
                    label="Province"
                    :error="form.errors.address_province"
                    v-slot="{ control }"
                >
                    <TextInput
                        v-model="form.address_province"
                        v-bind="control"
                        type="text"
                        autocomplete="address-level1"
                        required
                    />
                </Field>

                <Field
                    label="Region"
                    hint="Like NCR, Region IV-A or CAR."
                    :error="form.errors.address_region"
                    v-slot="{ control }"
                >
                    <TextInput
                        v-model="form.address_region"
                        v-bind="control"
                        type="text"
                        required
                    />
                </Field>

                <Field
                    label="Postal code"
                    :error="form.errors.address_postal_code"
                    v-slot="{ control }"
                >
                    <TextInput
                        v-model="form.address_postal_code"
                        v-bind="control"
                        type="text"
                        inputmode="numeric"
                        maxlength="4"
                        autocomplete="postal-code"
                        class="sm:max-w-32"
                        required
                    />
                </Field>
            </div>
        </section>
    </div>
</template>
