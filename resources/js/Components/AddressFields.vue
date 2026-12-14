<script setup lang="ts">
import Checkbox from '@/Components/Checkbox.vue';
import Field from '@/Components/Field.vue';
import SelectInput from '@/Components/SelectInput.vue';
import TextInput from '@/Components/TextInput.vue';
import type { AddressFormFields, RegionOption } from '@/types/account';
import type { InertiaForm } from '@inertiajs/vue3';

/*
 * A Philippine delivery address: who receives it and how to reach them, then
 * the address from street to region. Shared by the address book and checkout.
 * Autocomplete tokens let phones fill it in.
 */
const form = defineModel<InertiaForm<AddressFormFields>>('form', {
    required: true,
});

withDefaults(
    defineProps<{
        regions: RegionOption[];
        /** Hide "Use as my default address" (e.g. the first address, always default). */
        showDefault?: boolean;
    }>(),
    { showDefault: true },
);
</script>

<template>
    <div class="space-y-5">
        <div class="grid gap-5 sm:grid-cols-2">
            <Field
                label="Recipient’s name"
                :error="form.errors.recipient_name"
                v-slot="{ control }"
            >
                <TextInput
                    v-model="form.recipient_name"
                    v-bind="control"
                    type="text"
                    autocomplete="name"
                    required
                />
            </Field>
            <Field
                label="Mobile number"
                hint="Like 0917 123 4567. The courier calls it on delivery."
                :error="form.errors.phone"
                v-slot="{ control }"
            >
                <TextInput
                    v-model="form.phone"
                    v-bind="control"
                    type="tel"
                    inputmode="tel"
                    autocomplete="tel"
                    required
                />
            </Field>
        </div>

        <Field
            label="House or unit number and street"
            hint="Add the building or landmark if it helps the courier."
            :error="form.errors.street"
            v-slot="{ control }"
        >
            <TextInput
                v-model="form.street"
                v-bind="control"
                type="text"
                autocomplete="street-address"
                required
            />
        </Field>

        <div class="grid gap-5 sm:grid-cols-2">
            <Field
                label="Barangay"
                :error="form.errors.barangay"
                v-slot="{ control }"
            >
                <TextInput
                    v-model="form.barangay"
                    v-bind="control"
                    type="text"
                    autocomplete="address-level3"
                    required
                />
            </Field>
            <Field
                label="City or municipality"
                :error="form.errors.city"
                v-slot="{ control }"
            >
                <TextInput
                    v-model="form.city"
                    v-bind="control"
                    type="text"
                    autocomplete="address-level2"
                    required
                />
            </Field>
            <Field
                label="Province"
                hint="For Metro Manila, enter Metro Manila."
                :error="form.errors.province"
                v-slot="{ control }"
            >
                <TextInput
                    v-model="form.province"
                    v-bind="control"
                    type="text"
                    autocomplete="address-level1"
                    required
                />
            </Field>
            <Field
                label="Region"
                :error="form.errors.region"
                v-slot="{ control }"
            >
                <SelectInput
                    v-model="form.region"
                    v-bind="control"
                    :options="regions"
                    placeholder="Choose a region"
                    required
                />
            </Field>
            <Field
                label="Postal code"
                :error="form.errors.postal_code"
                v-slot="{ control }"
            >
                <TextInput
                    v-model="form.postal_code"
                    v-bind="control"
                    type="text"
                    inputmode="numeric"
                    maxlength="4"
                    autocomplete="postal-code"
                    class="sm:max-w-32"
                    required
                />
            </Field>
            <Field
                label="Label (optional)"
                hint="Like Home or Office, to tell addresses apart."
                :error="form.errors.label"
                v-slot="{ control }"
            >
                <TextInput
                    v-model="form.label"
                    v-bind="control"
                    type="text"
                    maxlength="40"
                />
            </Field>
        </div>

        <label v-if="showDefault" class="flex items-center gap-3">
            <Checkbox v-model:checked="form.is_default" />
            <span class="font-semibold">Use as my default address</span>
        </label>
    </div>
</template>
