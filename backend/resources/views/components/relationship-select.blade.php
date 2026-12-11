{{-- The guardian's relationship to the child: a list whose last choice, "Others", opens a box to type another one. --}}
@props(['id', 'value' => null, 'other' => null])
@php
    $others = \App\Support\FormRules::OTHER_RELATIONSHIP;
    $value = filled($value) ? \App\Support\Capitalize::words($value) : null;
    // A saved relationship that isn't on the list was typed under "Others".
    $typed = $value !== null && $value !== $others && ! in_array($value, \App\Support\FormRules::RELATIONSHIPS, true);
    $choice = $typed ? $others : $value;
@endphp
<select id="{{ $id }}" name="relationship_to_child" required data-other-field="{{ $id }}Other" {{ $attributes->class('bg-white') }}>
    <option value="" disabled @selected($choice === null)>Select relationship</option>
    @foreach ([...\App\Support\FormRules::RELATIONSHIPS, $others] as $relationship)
        <option value="{{ $relationship }}" @selected($choice === $relationship)>{{ $relationship }}</option>
    @endforeach
</select>
<input type="text" id="{{ $id }}Other" name="relationship_other" value="{{ $other ?? ($typed ? $value : '') }}" maxlength="255"
       placeholder="Type the relationship, e.g. Godmother" aria-label="Other relationship to the child" autocapitalize="words"
       @required($choice === $others) @disabled($choice !== $others) {{ $attributes->class(['mt-2', 'hidden' => $choice !== $others]) }}>
