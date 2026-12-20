{{--
    Date picker (flatpickr, Y-m-d) with a calendar icon and a clear button.
    Initialised by window.initFlatpickr() in resources/js/admin.js through the
    `flatpickr-only-date` class, which also re-runs after every Livewire update.

    <x-date-input wire:model="date_of_birth" />
    <x-date-input wire:model="data.test_date" :disabled="$readOnly" placeholder="Test date" />
--}}
@props([
    'disabled'    => false,
    'placeholder' => 'Select date',
])

<div class="relative">
    <i class="bx bx-calendar absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 pointer-events-none"></i>
    <input type="text" autocomplete="off" placeholder="{{ $placeholder }}" @disabled($disabled)
        {{ $attributes->merge(['class' => 'flatpickr-only-date peer w-full rounded-lg border border-gray-300 pl-9 pr-9 py-2.5 text-sm bg-white cursor-pointer focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500 disabled:bg-gray-50 disabled:text-gray-600 disabled:cursor-default']) }}>
    @unless($disabled)
        {{-- Hidden while the input is empty (placeholder showing). --}}
        <button type="button" title="Clear date"
            onclick="this.previousElementSibling._flatpickr?.clear()"
            class="peer-placeholder-shown:hidden absolute right-2 top-1/2 -translate-y-1/2 w-6 h-6 inline-flex items-center justify-center rounded-full text-gray-400 hover:bg-gray-100 hover:text-gray-600 transition">
            <i class="bx bx-x text-base"></i>
        </button>
    @endunless
</div>
