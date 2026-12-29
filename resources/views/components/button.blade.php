@props(['href' => null, 'icon' => null, 'variant' => 'primary'])

@php
    $classes = 'inline-flex min-h-11 items-center justify-center gap-2 whitespace-nowrap rounded-xl px-4 text-sm font-semibold transition-colors '
        . match ($variant) {
            'secondary' => 'border border-slate-200 bg-white text-slate-700 hover:bg-slate-50',
            'danger' => 'bg-red-600 text-white hover:bg-red-700',
            default => 'bg-blue-600 text-white shadow-sm hover:bg-blue-700',
        };
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>
        @if ($icon)<i class="fa-solid {{ $icon }}" aria-hidden="true"></i>@endif{{ $slot }}
    </a>
@else
    <button {{ $attributes->merge(['type' => 'button', 'class' => $classes]) }}>
        @if ($icon)<i class="fa-solid {{ $icon }}" aria-hidden="true"></i>@endif{{ $slot }}
    </button>
@endif
