{{-- Read-only booking summary loaded into the customer dashboard modal. --}}
@php
    $progress = $booking->customerProgress();
    $reached = array_keys(array_filter($progress['steps']));
@endphp
<div class="space-y-6 text-left">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">{{ __('Booking code') }}</p>
            <p class="mt-1 font-mono text-lg font-bold text-slate-900">{{ $booking->booking_code }}</p>
        </div>
        <x-customer-status :booking="$booking" />
    </div>

    <ol class="grid grid-cols-5 gap-1" aria-label="{{ __('Order progress') }}">
        @foreach ($progress['steps'] as $step => $done)
            <li class="min-w-0">
                <div class="h-1.5 rounded-full {{ $done ? 'bg-blue-600' : 'bg-slate-200' }}"></div>
                <p class="mt-2 text-xs leading-tight {{ $done ? 'font-semibold text-slate-800' : 'text-slate-500' }}">
                    <span class="sr-only">{{ $done ? __('Done:') : __('Not yet:') }}</span>{{ __($step) }}
                </p>
            </li>
        @endforeach
    </ol>

    <dl class="grid grid-cols-2 gap-4 rounded-xl bg-slate-50 p-4 text-sm">
        <div><dt class="text-xs text-slate-500">{{ __('Booked on') }}</dt><dd class="mt-0.5 font-medium text-slate-800">{{ $booking->created_at?->translatedFormat('d M Y') ?? '—' }}</dd></div>
        <div><dt class="text-xs text-slate-500">{{ __('Goods received') }}</dt><dd class="mt-0.5 font-medium text-slate-800">{{ $booking->arrival_time?->translatedFormat('d M Y, H:i') ?? __('Not yet') }}</dd></div>
    </dl>

    <div>
        <h4 class="text-sm font-semibold text-slate-900">{{ __('Products') }}</h4>
        <div class="mt-2 divide-y divide-slate-100 rounded-xl border border-slate-200">
            @forelse ($booking->products as $product)
                <div class="grid gap-x-4 gap-y-1 p-4 text-sm sm:grid-cols-2">
                    <p class="font-semibold text-slate-900 sm:col-span-2">{{ $product->product_name }}
                        @if ($product->product_type)<span class="font-normal text-slate-500">· {{ $product->product_type }}</span>@endif
                    </p>
                    <p class="text-slate-600">{{ __('Quantity:') }} <span class="font-medium text-slate-800">{{ \App\Support\NumberFormatter::integer($product->quantity) }} {{ $product->unit }}</span></p>
                    <p class="text-slate-600">{{ __('Dose:') }} <span class="font-medium text-slate-800">{{ \App\Support\NumberFormatter::smart($product->dmin, 4) }}{{ $product->dmax !== null ? ' – '.\App\Support\NumberFormatter::smart($product->dmax, 4) : '' }} {{ __('kGy') }}</span></p>
                    @if ($product->dimension_pack)
                        <p class="text-slate-600">{{ __('Package (cm):') }} <span class="font-medium text-slate-800">{{ $product->dimension_pack }}</span></p>
                    @endif
                    @if ($product->total_gross_weight)
                        <p class="text-slate-600">{{ __('Gross weight:') }} <span class="font-medium text-slate-800">{{ \App\Support\NumberFormatter::smart($product->total_gross_weight, 2) }} {{ __('kg') }}</span></p>
                    @endif
                </div>
            @empty
                <p class="p-4 text-sm text-slate-500">{{ __('No products recorded.') }}</p>
            @endforelse
        </div>
    </div>
</div>
