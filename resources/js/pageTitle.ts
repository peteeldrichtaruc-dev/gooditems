/**
 * Browser tab title: "Page · App name", or just the app name. The app name is
 * the shared `appName` prop (APP_NAME), so SSR and the client always agree.
 */
export function pageTitle(title: string, appName: string): string {
    return title ? `${title} · ${appName}` : appName;
}
