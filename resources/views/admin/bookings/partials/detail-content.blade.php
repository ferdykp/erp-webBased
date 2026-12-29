{{-- The product photo does not change data or technical reports. --}}
@foreach($booking->products as $photoProduct)
    @if($photoProduct->photo_path)
        <div class="rounded-xl border border-slate-200 bg-white p-4 mb-4">
            <p class="mb-2 text-sm font-semibold">{{ __('Foto produk:') }} {{ $photoProduct->product_name }}</p>
            <img class="max-h-64 max-w-full rounded-lg object-contain" alt="{{ __('Foto produk') }}"
                 src="{{ route('admin.products.photo', $photoProduct->id) }}">
        </div>
    @endif
@endforeach
@php
    $product = $booking->products->first();
    $contact = $booking->customer?->contacts?->first();
@endphp

<div class="space-y-5">
    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">
        <div class="p-4 bg-slate-50 rounded-2xl">
            <p class="text-xs font-bold tracking-wide uppercase text-slate-500">{{ __('Booking Code') }}</p>
            <p class="mt-1 text-sm font-bold text-slate-800">#{{ $booking->booking_code }}</p>
        </div>
        <div class="p-4 bg-slate-50 rounded-2xl">
            <p class="text-xs font-bold tracking-wide uppercase text-slate-500">{{ __('Type') }}</p>
            <p class="mt-1 text-sm font-bold text-slate-800">{{ $booking->booking_type === 'test' ? 'Product Test' : 'Regular Order' }}</p>
        </div>
        <div class="p-4 bg-slate-50 rounded-2xl">
            <p class="text-xs font-bold tracking-wide uppercase text-slate-500">{{ __('Status') }}</p>
            <p class="mt-1 text-sm font-bold capitalize text-slate-800">{{ $booking->status }}</p>
        </div>
        <div class="p-4 bg-slate-50 rounded-2xl">
            <p class="text-xs font-bold tracking-wide uppercase text-slate-500">{{ __('Arrival') }}</p>
            <p class="mt-1 text-sm font-bold text-slate-800">{{ $booking->arrival_time?->translatedFormat('d M Y H:i') ?? '-' }}</p>
        </div>
    </div>

    <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
        <section class="p-5 border border-slate-100 rounded-2xl">
            <h3 class="text-xs font-bold tracking-wide uppercase text-slate-500">{{ __('Customer') }}</h3>
            <p class="mt-3 font-bold text-slate-800">{{ $booking->customer?->company_name ?? '-' }}</p>
            <p class="mt-1 text-xs text-slate-500">{{ $contact?->name ?? '-' }} · {{ $contact?->phone ?? '-' }}</p>
        </section>
        <section class="p-5 border border-slate-100 rounded-2xl">
            <h3 class="text-xs font-bold tracking-wide uppercase text-slate-500">{{ __('Product') }}</h3>
            <p class="mt-3 font-bold text-slate-800">{{ $product?->product_name ?? '-' }}</p>
            <p class="mt-1 text-xs text-slate-500">{{ \App\Support\NumberFormatter::integer($product?->quantity ?? 0) }} {{ $product?->unit ?? '' }} · {{ $product?->dmin !== null ? \App\Support\NumberFormatter::smart($product->dmin, 4) : '-' }}–{{ $product?->dmax !== null ? \App\Support\NumberFormatter::smart($product->dmax, 4) : '-' }} {{ __('kGy') }}</p>
        </section>
    </div>

    @if($booking->booking_type === 'test')
        <section class="p-5 border border-blue-100 bg-blue-50/50 rounded-2xl">
            <h3 class="text-xs font-bold tracking-wide uppercase text-blue-600">{{ __('Test Objective') }}</h3>
            <p class="mt-2 text-sm leading-6 text-slate-700">{{ $booking->test_objective ?: '-' }}</p>
            @if($booking->test_notes)
                <p class="mt-3 text-xs leading-5 text-slate-500">{{ $booking->test_notes }}</p>
            @endif
        </section>
    @endif
</div>
