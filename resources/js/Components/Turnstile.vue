<script setup lang="ts">
import { loadTurnstile, type TurnstileApi } from '@/turnstile';
import { usePage } from '@inertiajs/vue3';
import { CircleAlert } from 'lucide-vue-next';
import { computed, onMounted, onUnmounted, ref, useId } from 'vue';

/*
 * Cloudflare Turnstile, managed mode. Binds the token to a form field:
 *
 *   <Turnstile ref="turnstile" v-model="form.turnstile_token"
 *       :error="form.errors.turnstile_token" action="login" />
 *
 * - appearance "interaction-only" (default) for customer-facing forms (login,
 *   sign-up, checkout): invisible unless Cloudflare needs a click, to protect
 *   conversion.
 * - appearance "always" for high-abuse endpoints (password reset, promo codes,
 *   reviews): the widget is always shown.
 *
 * Tokens work once: call reset() after a failed submit. Call whenReady() before
 * submitting so a fast submit waits for the token instead of failing.
 * Renders nothing when Turnstile is off (no site key shared).
 */
const props = withDefaults(
    defineProps<{
        action?: string;
        appearance?: 'interaction-only' | 'always';
        error?: string;
    }>(),
    { action: undefined, appearance: 'interaction-only', error: undefined },
);

const token = defineModel<string>({ required: true });

const page = usePage();
const siteKey = computed(() => page.props.turnstile.siteKey);

const container = ref<HTMLElement | null>(null);
const loadFailed = ref(false);
// interaction-only: Cloudflare is showing a challenge the visitor must click.
const interactive = ref(false);
const errorId = `turnstile-${useId()}-error`;

let api: TurnstileApi | null = null;
let widgetId: string | null = null;
let waiters: Array<() => void> = [];

function settle() {
    waiters.forEach((resolve) => resolve());
    waiters = [];
}

function setToken(value: string) {
    token.value = value;
    if (value) settle();
}

onMounted(async () => {
    if (!siteKey.value || !container.value) return;

    try {
        api = await loadTurnstile();
    } catch {
        loadFailed.value = true;
        settle();
        return;
    }

    // The page may have been left while the script loaded.
    if (!container.value) return;

    widgetId = api.render(container.value, {
        sitekey: siteKey.value,
        action: props.action,
        appearance: props.appearance,
        size: 'flexible',
        theme: 'light',
        'response-field': false,
        callback: (value) => setToken(value),
        'expired-callback': () => setToken(''),
        'before-interactive-callback': () => (interactive.value = true),
        'after-interactive-callback': () => (interactive.value = false),
        'error-callback': () => {
            setToken('');
            settle();
        },
    });
});

onUnmounted(() => {
    if (api && widgetId) api.remove(widgetId);
    settle();
});

/** Wait for a token (or give up after `timeout` ms and let the server say what's missing). */
function whenReady(timeout = 8000): Promise<void> {
    if (!siteKey.value || token.value || loadFailed.value) {
        return Promise.resolve();
    }
    return new Promise((resolve) => {
        waiters.push(resolve);
        setTimeout(resolve, timeout);
    });
}

function reset() {
    token.value = '';
    if (api && widgetId) api.reset(widgetId);
}

// An invisible widget takes no room, so it adds no gap in a stacked form.
const collapsed = computed(
    () =>
        props.appearance === 'interaction-only' &&
        !interactive.value &&
        !props.error &&
        !loadFailed.value,
);

defineExpose({ whenReady, reset });
</script>

<template>
    <div v-if="siteKey" :class="{ '!mt-0': collapsed }">
        <div ref="container" />
        <p
            v-if="loadFailed || error"
            :id="errorId"
            role="alert"
            class="mt-1.5 flex items-start gap-1.5 text-sm font-semibold text-danger"
        >
            <CircleAlert class="mt-px h-4 w-4 shrink-0" aria-hidden="true" />
            <span v-if="loadFailed"
                >The human check didn’t load. Check your connection or allow
                challenges.cloudflare.com, then reload the page.</span
            >
            <span v-else>{{ error }}</span>
        </p>
    </div>
</template>
