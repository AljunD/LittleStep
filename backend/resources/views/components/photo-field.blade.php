{{-- Chooses a child's photo to upload. resources/js/photo-field.js shows it right away and makes it small enough to send. --}}
@props(['label', 'child' => null])
<div class="space-y-4" data-photo-field>
    <label for="photoInput" class="block text-sm font-semibold text-gray-700">{{ $label }}</label>
    <div class="flex items-center gap-6">
        <div data-photo-box class="flex h-28 w-28 shrink-0 items-center justify-center overflow-hidden rounded-2xl border-2 border-dashed border-gray-300 bg-gray-50 text-4xl md:h-32 md:w-32">
            @if ($child)
                <x-child-photo :child="$child" />
            @else
                <span class="px-2 text-center text-xs text-gray-400">No photo selected</span>
            @endif
        </div>
        <div class="min-w-0 flex-1">
            <input type="file" id="photoInput" name="photo" accept="image/*"
                   class="block w-full cursor-pointer text-sm text-gray-500 file:mr-4 file:rounded-full file:border-0 file:bg-blue-50 file:px-4 file:py-2 file:text-sm file:font-semibold file:text-blue-700 hover:file:bg-blue-100">
            <p class="mt-2 text-xs text-gray-400">Choose any photo from your phone or computer. A big one is made smaller for you.</p>
            <p data-photo-error role="alert" class="mt-1 hidden text-xs text-red-500"></p>
            @error('photo') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
        </div>
    </div>
</div>
