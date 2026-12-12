@extends('components.auth')

@section('title', 'Password Changed')

@section('content')
<div class="flex flex-col items-center justify-center min-h-[70vh] px-6 text-center">

    <div class="mb-6 flex h-16 w-16 items-center justify-center rounded-full bg-emerald-100 text-emerald-700">
        <x-icon name="save" class="h-8 w-8" />
    </div>

    <h1 class="text-3xl font-bold text-gray-900 mb-2">Password Changed</h1>
    <p class="text-gray-600 text-lg max-w-md mx-auto">
        Go back to the LittleStep app and log in with your new password.
    </p>

    @if ($appLoginUrl)
        <x-button :href="$appLoginUrl" class="mt-8 w-full max-w-sm">Open LittleStep App</x-button>
        <p class="mt-3 text-xs text-gray-500 max-w-sm">
            Nothing happens? Open LittleStep yourself from your phone's home screen.
        </p>
    @endif

    <p class="mt-8 text-sm text-gray-500 max-w-sm">
        For your safety, you were signed out of LittleStep on all your devices.
    </p>

</div>
@endsection
