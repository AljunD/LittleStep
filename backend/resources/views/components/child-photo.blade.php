{{-- Fills its box with the child's photo, or with their initials (in the box's text size) when they have none. --}}
@props(['child'])
@if ($child->photo_path)
    <img src="{{ route('children.photo', $child->id) }}" alt="{{ $child->first_name }}'s photo" class="h-full w-full object-cover">
@else
    <x-initials :name="$child->first_name.' '.$child->middle_name.' '.$child->last_name" class="h-full w-full" />
@endif
