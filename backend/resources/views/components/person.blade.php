@props(['name', 'subtitle' => null])
@php
    $name = trim(preg_replace('/\s+/', ' ', (string) $name));
@endphp
<div {{ $attributes->class('flex items-center gap-3') }}>
    <x-initials :name="$name" class="h-9 w-9 rounded-full text-xs" />
    <div class="min-w-0">
        <p class="truncate font-bold text-gray-900">{{ $name }}</p>
        @if (filled($subtitle))
            <p class="truncate text-xs text-gray-500">{{ $subtitle }}</p>
        @endif
    </div>
</div>
