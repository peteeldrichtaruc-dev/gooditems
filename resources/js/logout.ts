import { showToast } from '@/toasts';
import { router } from '@inertiajs/vue3';
import { ref } from 'vue';

/*
 * Signing out, from any of its buttons (account menu, dashboard sidebar,
 * the "check your email" page). `signingOut` drives the LoadingOverlay each
 * layout mounts. If the request fails (no connection, an expired session
 * token), the overlay closes and an error toast says what to do; Inertia's
 * default error page is suppressed.
 */
export const signingOut = ref(false);

export function logOut() {
    if (signingOut.value) return;

    const fail = (message: string) => {
        signingOut.value = false;
        showToast({ type: 'error', message });
        return false;
    };

    router.post(
        route('logout'),
        {},
        {
            onStart: () => {
                signingOut.value = true;
            },
            onFinish: () => {
                signingOut.value = false;
            },
            onNetworkError: () =>
                fail(
                    "We couldn't sign you out: there's no connection. Check it and try again.",
                ),
            onHttpException: () =>
                fail(
                    "We couldn't sign you out. Reload the page and try again.",
                ),
        },
    );
}
