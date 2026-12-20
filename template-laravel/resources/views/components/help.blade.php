{{-- US12: contextual help. A "?" button next to a field: the text appears on mouse over and on keyboard focus.
     Use: <x-help text="Your text here" /> --}}
@props(['text'])

@php($id = 'help-' . uniqid())

<span class="relative inline-block align-middle group">
    <button type="button"
        class="ml-1 inline-flex h-5 w-5 items-center justify-center rounded-full border border-black text-xs font-bold leading-none cursor-help"
        aria-label="Help"
        aria-describedby="{{ $id }}">?</button>
    <span id="{{ $id }}" role="tooltip"
        class="pointer-events-none fixed inset-x-4 bottom-4 z-10 sm:absolute sm:inset-x-auto sm:bottom-auto sm:left-0 sm:top-full sm:mt-1 sm:w-56 rounded border border-black bg-white p-2 text-sm font-normal text-black opacity-0 transition-opacity group-hover:opacity-100 group-focus-within:opacity-100">
        {{ $text }}
    </span>
</span>