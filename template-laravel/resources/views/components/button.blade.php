@props(['variant' => 'primary', 'href' => null, 'type' => 'button'])

@php
    $base = 'inline-flex items-center justify-center gap-2  px-4 py-2 font-bold';

    $variants = [
        'primary'   => 'border border-black hover:bg-indigo-700 hover:text-white',
        'secondary' => 'border border-black bg-white text-gray-700 hover:bg-gray-50 hover:text-black',
        'danger'    => 'border-2 border-black bg-red-600 text-white hover:bg-red-700',
    ];

    $classes = $base . ' ' . ($variants[$variant] ?? $variants['primary']);
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>{{ $slot }}</a>
@else
    <button type="{{ $type }}" {{ $attributes->merge(['class' => $classes]) }}>{{ $slot }}</button>
@endif