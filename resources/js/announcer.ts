import { ref } from 'vue';

/**
 * One polite live region for status messages that aren't toasts ("Saving…",
 * "Signing you out…"). Rendered by Toaster, which every layout mounts.
 */
export const announcement = ref('');

export function announce(message: string) {
    // Clear first so the same message is announced again.
    announcement.value = '';
    if (typeof window !== 'undefined') {
        window.setTimeout(() => (announcement.value = message), 50);
    }
}
