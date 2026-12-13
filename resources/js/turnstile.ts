/*
 * Loads Cloudflare Turnstile's script once, in the browser only (never during SSR).
 * Docs: https://developers.cloudflare.com/turnstile/get-started/client-side-rendering/
 */
export interface TurnstileOptions {
    sitekey: string;
    action?: string;
    appearance?: 'always' | 'execute' | 'interaction-only';
    size?: 'normal' | 'flexible' | 'compact';
    theme?: 'light' | 'dark' | 'auto';
    'response-field'?: boolean;
    callback?: (token: string) => void;
    'expired-callback'?: () => void;
    'error-callback'?: (code: string) => void;
    'before-interactive-callback'?: () => void;
    'after-interactive-callback'?: () => void;
}

export interface TurnstileApi {
    render: (container: HTMLElement, options: TurnstileOptions) => string;
    reset: (widgetId: string) => void;
    remove: (widgetId: string) => void;
}

declare global {
    interface Window {
        turnstile?: TurnstileApi;
    }
}

const SCRIPT_URL =
    'https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit';

let loading: Promise<TurnstileApi> | null = null;

export function loadTurnstile(): Promise<TurnstileApi> {
    if (window.turnstile) return Promise.resolve(window.turnstile);

    loading ??= new Promise<TurnstileApi>((resolve, reject) => {
        const script = document.createElement('script');
        script.src = SCRIPT_URL;
        script.async = true;
        script.defer = true;
        script.onload = () =>
            window.turnstile
                ? resolve(window.turnstile)
                : reject(new Error('Turnstile did not initialise'));
        script.onerror = () => {
            loading = null; // allow a retry on the next mount
            script.remove();
            reject(new Error('Turnstile script failed to load'));
        };
        document.head.appendChild(script);
    });

    return loading;
}
