{{-- Opened by resources/js/session-guard.js instead of sending a form that would be lost. --}}
<dialog id="session-dialog" aria-label="Your work is still here"
        class="m-auto w-full max-w-md rounded-2xl border border-gray-200 bg-white p-6 text-gray-800 shadow-xl backdrop:bg-black/50">
    <div data-session-state="signed-out">
        <h2 class="text-lg font-extrabold text-gray-900">You were signed out</h2>
        <p class="mt-2 text-sm text-gray-600">
            LittleStep signs you out after {{ config('session.lifetime') }} minutes without activity, to keep the children's records private.
        </p>
        <p class="mt-2 text-sm text-gray-600">
            <strong class="text-gray-900">What you typed is still here.</strong>
            Sign in again in the new tab, then come back to this one and save.
        </p>
    </div>
    <div data-session-state="offline" hidden>
        <h2 class="text-lg font-extrabold text-gray-900">LittleStep can't be reached</h2>
        <p class="mt-2 text-sm text-gray-600">
            Nothing was saved yet, but <strong class="text-gray-900">what you typed is still here.</strong>
            Check your internet connection, then save again.
        </p>
    </div>
    <form method="dialog" class="mt-6 flex flex-wrap justify-end gap-3">
        <x-button type="submit" variant="secondary">Close</x-button>
        <x-button :href="route('login')" target="_blank" data-session-state="signed-out">Sign In Again</x-button>
    </form>
</dialog>
