<script setup lang="ts">
import Badge from '@/Components/Badge.vue';
import Button from '@/Components/Button.vue';
import Field from '@/Components/Field.vue';
import Modal from '@/Components/Modal.vue';
import SelectInput from '@/Components/SelectInput.vue';
import TextareaInput from '@/Components/TextareaInput.vue';
import DashboardLayout from '@/Layouts/DashboardLayout.vue';
import { manilaDate, type ModerationEntry } from '@/types/admin';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ArrowLeft, History } from 'lucide-vue-next';
import { nextTick, ref } from 'vue';

/*
 * One account, admins only: its role and standing. Nobody changes their own
 * account here, and the last active admin can't be demoted or suspended; the
 * page says why instead of showing a control that would fail.
 */
type Role = 'user' | 'moderator' | 'admin';

const props = defineProps<{
    account: {
        id: number;
        name: string;
        email: string;
        email_verified: boolean;
        role: Role;
        role_label: string;
        joined_at: string;
        orders: number;
        store: { id: number; name: string; status_label: string } | null;
        suspended_at: string | null;
        suspension_reason: string | null;
        is_you: boolean;
        is_last_admin: boolean;
    };
    roles: { value: Role; label: string }[];
    history: ModerationEntry[];
    can: { changeRole: boolean; suspend: boolean; reinstate: boolean };
}>();

const roleForm = useForm({ role: props.account.role });
function saveRole() {
    if (roleForm.processing) return;
    roleForm.put(route('admin.users.role', props.account.id), {
        preserveScroll: true,
    });
}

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
    suspendForm.post(route('admin.users.suspend', props.account.id), {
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
    reinstateForm.post(route('admin.users.reinstate', props.account.id), {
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
</script>

<template>
    <Head :title="`${account.name} · Users · Admin`" />

    <DashboardLayout area="admin" :title="account.name">
        <template #actions>
            <Link
                :href="route('admin.users.index')"
                class="inline-flex items-center gap-2 font-semibold"
            >
                <ArrowLeft class="h-4 w-4" aria-hidden="true" />
                All users
            </Link>
        </template>

        <div class="max-w-3xl space-y-8">
            <p class="flex flex-wrap items-center gap-x-3 gap-y-2">
                <Badge :tone="account.role === 'user' ? 'neutral' : 'tarp'">{{
                    account.role_label
                }}</Badge>
                <Badge v-if="account.suspended_at" tone="ink">Suspended</Badge>
                <span class="text-board-muted"
                    >Joined {{ manilaDate(account.joined_at) }}</span
                >
            </p>

            <dl class="grid gap-x-8 gap-y-5 sm:grid-cols-2">
                <div>
                    <dt class="font-semibold">Email</dt>
                    <dd class="break-all">{{ account.email }}</dd>
                    <dd class="text-sm text-board-muted">
                        {{
                            account.email_verified
                                ? 'Confirmed'
                                : 'Not confirmed yet'
                        }}
                    </dd>
                </div>
                <div>
                    <dt class="font-semibold">Orders placed</dt>
                    <dd class="tnum">{{ account.orders }}</dd>
                </div>
                <div>
                    <dt class="font-semibold">Store</dt>
                    <dd v-if="account.store">
                        <Link
                            :href="route('admin.stores.show', account.store.id)"
                            class="text-link font-semibold"
                            >{{ account.store.name }}</Link
                        >
                        <span class="text-board-muted">
                            · {{ account.store.status_label }}</span
                        >
                    </dd>
                    <dd v-else class="text-board-muted">None</dd>
                </div>
            </dl>

            <p
                v-if="account.is_you"
                class="border-l-4 border-ink bg-board-line/50 px-4 py-3"
                role="note"
            >
                This is your account. Another admin has to change your role or
                suspend it.
            </p>

            <form
                v-if="can.changeRole"
                class="space-y-4 border border-board-line p-5"
                aria-labelledby="role-heading"
                novalidate
                @submit.prevent="saveRole"
            >
                <div class="space-y-1">
                    <h2 id="role-heading" class="text-lg font-semibold">
                        Role
                    </h2>
                    <p class="max-w-prose text-board-muted">
                        Moderators review stores, products and reviews and read
                        orders. Admins can do everything, including money,
                        settings and accounts.
                    </p>
                </div>
                <Field
                    label="Role"
                    :error="roleForm.errors.role"
                    v-slot="{ control }"
                    class="max-w-xs"
                >
                    <SelectInput
                        v-model="roleForm.role"
                        v-bind="control"
                        :options="roles"
                    />
                </Field>
                <p
                    v-if="account.is_last_admin"
                    class="text-sm text-board-muted"
                >
                    {{ account.name }} is the only admin, so they stay an admin
                    until someone else is one.
                </p>
                <Button
                    type="submit"
                    variant="secondary"
                    :loading="roleForm.processing"
                    :disabled="roleForm.role === account.role"
                    loading-label="Saving…"
                    >Save role</Button
                >
            </form>

            <section
                v-if="can.reinstate"
                aria-labelledby="standing-heading"
                class="space-y-3 border border-l-4 border-board-line border-l-ink p-5"
            >
                <h2 id="standing-heading" class="text-lg font-semibold">
                    Suspended
                </h2>
                <p class="text-sm text-board-muted">
                    Since {{ manilaDate(account.suspended_at, true) }}. They
                    can’t sign in. Reason sent to them:
                </p>
                <p class="max-w-prose whitespace-pre-line leading-relaxed">
                    {{ account.suspension_reason }}
                </p>
                <p
                    v-if="account.store"
                    class="max-w-prose text-sm text-board-muted"
                >
                    Reinstating the account doesn’t reopen
                    {{ account.store.name }}; do that from the store’s page.
                </p>
                <div class="pt-1">
                    <Button @click="reinstating = true">Reinstate</Button>
                </div>
            </section>

            <section
                v-else-if="can.suspend"
                aria-labelledby="standing-heading"
                class="space-y-3 border border-board-line p-5"
            >
                <h2 id="standing-heading" class="text-lg font-semibold">
                    Account access
                </h2>
                <p class="max-w-prose text-board-muted">
                    Suspending signs {{ account.name }} out everywhere and stops
                    them signing in<template v-if="account.store"
                        >. {{ account.store.name }} is suspended too</template
                    >. They’re emailed your reason.
                </p>
                <div class="pt-1">
                    <Button variant="secondary" @click="suspending = true"
                        >Suspend this account</Button
                    >
                </div>
            </section>

            <p
                v-else-if="account.is_last_admin && !account.is_you"
                class="text-sm text-board-muted"
            >
                The only admin can’t be suspended.
            </p>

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
                            ·
                            {{ entry.action_label.charAt(0).toLowerCase()
                            }}{{ entry.action_label.slice(1) }}
                        </p>
                        <p class="text-sm text-board-muted">
                            {{ manilaDate(entry.at, true) }}
                        </p>
                        <p
                            v-if="entry.reason"
                            class="mt-1 max-w-prose whitespace-pre-line"
                        >
                            {{ entry.reason }}
                        </p>
                    </li>
                </ol>
                <p v-else class="flex items-center gap-2 text-board-muted">
                    <History class="h-5 w-5" aria-hidden="true" />
                    No staff decisions about this account yet.
                </p>
            </section>
        </div>

        <Modal
            :show="suspending"
            :title="`Suspend ${account.name}`"
            max-width="xl"
            @close="closeSuspend"
        >
            <form
                class="space-y-5 px-5 pb-5 pt-3 sm:px-6 sm:pb-6"
                novalidate
                @submit.prevent="suspend"
            >
                <p class="leading-relaxed">
                    They’re signed out at once and can’t sign in again<template
                        v-if="account.store"
                        >, and {{ account.store.name }} leaves the
                        market</template
                    >. They read your reason in an email.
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
                        >Suspend</Button
                    >
                    <Button variant="secondary" @click="closeSuspend"
                        >Cancel</Button
                    >
                </div>
            </form>
        </Modal>

        <Modal
            :show="reinstating"
            :title="`Reinstate ${account.name}?`"
            max-width="xl"
            @close="closeReinstate"
        >
            <form
                class="space-y-5 px-5 pb-5 pt-3 sm:px-6 sm:pb-6"
                novalidate
                @submit.prevent="reinstate"
            >
                <p class="leading-relaxed">
                    They can sign in again straight away.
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
                    <Button type="submit" :loading="reinstateForm.processing"
                        >Reinstate</Button
                    >
                    <Button variant="secondary" @click="closeReinstate"
                        >Cancel</Button
                    >
                </div>
            </form>
        </Modal>
    </DashboardLayout>
</template>
