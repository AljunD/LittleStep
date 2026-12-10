@props(['round'])

{{-- Marks a table cell with the evaluation (1st, 2nd or 3rd) whose score it holds. --}}
<span {{ $attributes->class('inline-block whitespace-nowrap rounded-full bg-[#001f5b] px-1.5 align-middle text-[10px] font-bold leading-4 text-white') }}>{{ [1 => '1st', 2 => '2nd', 3 => '3rd'][$round] ?? $round }}<span class="sr-only"> evaluation</span></span>
