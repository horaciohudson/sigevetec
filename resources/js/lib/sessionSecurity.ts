import { router } from '@inertiajs/vue3';

let redirectInProgress = false;

function clearTemporaryAuthenticationState(): void {
    for (const storage of [window.localStorage, window.sessionStorage]) {
        for (const key of [
            'auth',
            'token',
            'access_token',
            'refresh_token',
            'two_factor',
        ]) {
            storage.removeItem(key);
        }
    }
}

function safeCurrentPath(): string {
    const path = `${window.location.pathname}${window.location.search}${window.location.hash}`;

    return path.startsWith('/') && !path.startsWith('//') ? path : '/';
}

function redirectToLogin(): void {
    if (redirectInProgress || window.location.pathname === '/login') {
        return;
    }

    redirectInProgress = true;
    clearTemporaryAuthenticationState();

    const params = new URLSearchParams({
        expired: '1',
        redirect: safeCurrentPath(),
    });

    window.location.assign(`/login?${params.toString()}`);
}

export function initializeSessionSecurity(): void {
    router.on('httpException', (event) => {
        const response = (event as CustomEvent).detail?.response as
            | Response
            | undefined;

        if (!response || ![401, 419].includes(response.status)) {
            return;
        }

        event.preventDefault();
        redirectToLogin();
    });
}
