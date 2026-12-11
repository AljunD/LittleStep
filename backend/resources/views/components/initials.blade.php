@props(['name'])
@php
    $name = trim(preg_replace('/\s+/', ' ', (string) $name));
    $initials = collect(explode(' ', $name))->filter()->take(2)->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))->implode('');
    $palette = ['bg-sky-100 text-sky-700', 'bg-violet-100 text-violet-700', 'bg-amber-100 text-amber-700', 'bg-emerald-100 text-emerald-700', 'bg-rose-100 text-rose-700'];
    // Masked to 31 bits: crc32() is negative for some names on 32-bit PHP (Wasmer Edge), which gave index -1.
    $color = $palette[(crc32($name) & 0x7FFFFFFF) % count($palette)];
@endphp
<span {{ $attributes->class('flex shrink-0 items-center justify-center font-bold '.$color) }} aria-hidden="true">{{ $initials ?: '?' }}</span>
