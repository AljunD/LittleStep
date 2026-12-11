// Teachers are signed out after 30 minutes without a request (SESSION_LIFETIME). Typing and clicking on an open page make
// no request, so this makes one now and then while the page is being used. And before a form is sent from a page that was
// left open, it checks that the teacher is still signed in: if not, a dialog (components/session-dialog.blade.php) asks
// them to sign in again in another tab, and what they typed stays on this one.
const MINUTE = 60 * 1000;
const sessionUrl = document.body.dataset.sessionUrl;

if (sessionUrl) {
    const dialog = document.getElementById('session-dialog');
    let lastContact = Date.now();
    let lastActivity = 0;
    let signedOut = false;
    let checking = false;

    const checkSession = async () => {
        try {
            const response = await fetch(sessionUrl, {
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                cache: 'no-store',
            });
            if (response.status === 401) {
                signedOut = true;
                return 'signed-out';
            }
            if (!response.ok) return 'offline';

            // Signing in again changes the token that forms are sent with.
            const { token } = await response.json();
            document.querySelectorAll('input[name="_token"]').forEach((input) => { input.value = token; });
            lastContact = Date.now();
            signedOut = false;
            return 'signed-in';
        } catch {
            return 'offline';
        }
    };

    const showDialog = (state) => {
        dialog.querySelectorAll('[data-session-state]').forEach((part) => { part.hidden = part.dataset.sessionState !== state; });
        if (!dialog.open) dialog.showModal();
    };

    ['pointerdown', 'keydown', 'input', 'scroll'].forEach((type) => {
        document.addEventListener(type, () => { lastActivity = Date.now(); }, { capture: true, passive: true });
    });

    setInterval(async () => {
        if (signedOut || lastActivity <= lastContact || Date.now() - lastContact < 5 * MINUTE) return;
        if (await checkSession() === 'signed-out') showDialog('signed-out');
    }, MINUTE);

    // Back from signing in again in the other tab.
    window.addEventListener('focus', async () => {
        if (signedOut && await checkSession() === 'signed-in') dialog.close();
    });

    // Captured, so it comes before the layout's confirmation and double-submit lock.
    document.addEventListener('submit', async (event) => {
        const form = event.target;
        const justInContact = !signedOut && navigator.onLine && Date.now() - lastContact < 10 * MINUTE;
        if (form.method !== 'post' || justInContact) return;

        event.preventDefault();
        event.stopImmediatePropagation();
        if (checking) return;

        checking = true;
        const state = await checkSession();
        checking = false;

        if (state === 'signed-in') form.requestSubmit(event.submitter);
        else showDialog(state);
    }, true);
}
