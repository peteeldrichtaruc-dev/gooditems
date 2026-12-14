import type { Toast } from '@/types';
import { router } from '@inertiajs/vue3';
import { ref } from 'vue';

/*
 * Toast store. Lives outside components so a message survives the page swap
 * that follows a form redirect. Fed by Inertia flash data:
 *   Inertia::flash('toast', ['type' => 'success', 'message' => 'Store saved.']);
 * Browser only: listenForToasts() runs in app.ts, never in ssr.ts, so the
 * server never holds toast state between requests.
 */
export interface ShownToast extends Toast {
    id: number;
}

export const toasts = ref<ShownToast[]>([]);

const LIFETIME = 6000;
const timers = new Map<number, ReturnType<typeof setTimeout>>();
let nextId = 1;

export function dismissToast(id: number): void {
    clearTimeout(timers.get(id));
    timers.delete(id);
    toasts.value = toasts.value.filter((toast) => toast.id !== id);
}

/** Success and info toasts leave after 6 seconds; errors stay until dismissed. */
export function scheduleToast(toast: ShownToast): void {
    if (toast.type === 'error') return;
    clearTimeout(timers.get(toast.id));
    timers.set(
        toast.id,
        setTimeout(() => dismissToast(toast.id), LIFETIME),
    );
}

export function pauseToast(toast: ShownToast): void {
    clearTimeout(timers.get(toast.id));
}

export function showToast(toast: Toast): void {
    const shown = { ...toast, id: nextId++ };
    // Keep the stack short: the newest three.
    const kept = [...toasts.value, shown];
    kept.slice(0, -3).forEach((old) => clearTimeout(timers.get(old.id)));
    toasts.value = kept.slice(-3);
    scheduleToast(shown);
}

/**
 * Call once in the browser. Inertia fires `flash` for the first page too
 * (after it mounts), so the first page's toast arrives here like any other.
 */
export function listenForToasts(): void {
    router.on('flash', (event) => {
        const toast = event.detail.flash.toast;
        if (toast) showToast(toast);
    });
}
