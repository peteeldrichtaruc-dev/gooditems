import { ref } from 'vue';

/**
 * Busy state for a router visit that isn't a useForm (filters, reordering):
 *   const { busy, track } = useBusy();
 *   router.get(url, data, { ...track });
 * `busy` is true from the request's start to its finish (success or not).
 */
export function useBusy() {
    const busy = ref(false);
    const track = {
        onStart: () => {
            busy.value = true;
        },
        onFinish: () => {
            busy.value = false;
        },
    };
    return { busy, track };
}
