@props(['href' => null, 'variant' => 'dark'])

@php
    $classes = 'inline-flex items-center justify-center gap-2 rounded-md px-6 py-3 text-sm font-medium tracking-wide transition disabled:cursor-not-allowed disabled:opacity-50 '
        . match ($variant) {
            'gold' => 'bg-gold text-white hover:bg-gold-dark',
            'outline' => 'border border-ink text-ink hover:bg-ink hover:text-white',
            'outline-gold' => 'border border-gold text-gold hover:bg-gold hover:text-white',
            default => 'bg-ink text-white hover:bg-black/80',
        };
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>{{ $slot }}</a>
@else
    <button {{ $attributes->merge(['class' => $classes, 'type' => 'button']) }}>{{ $slot }}</button>
@endif