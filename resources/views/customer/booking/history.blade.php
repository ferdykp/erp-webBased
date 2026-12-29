@extends('layouts.master')

@section('content')
    <div class="mx-auto w-full max-w-none space-y-6">

        <x-page-header eyebrow="{{ __('Customer Portal') }}" title="{{ __('Booking History') }}" description="{{ __('Monitoring Status and Detail Progress of the Product') }}" />

        <x-list-filters placeholder="{{ __('Search booking code or product') }}" date-label="{{ __('Booked') }}"
            :statuses="\App\Models\Booking::CUSTOMER_STATUSES" />

        <div data-list-shell>
            <div data-list-scroll>
                <table class="app-data-table" data-list-table>
                    <thead>
                        <tr class="bg-slate-50/50">
                            <th class="px-8 py-5 text-xs font-bold text-slate-500 uppercase tracking-wide">{{ __('Info Booking') }}</th>
                            <th class="px-8 py-5 text-xs font-bold text-slate-500 uppercase tracking-wide"> {{ __('PIC Name') }}
                            </th>
                            {{-- <th class="px-8 py-5 text-xs font-bold text-slate-500 uppercase tracking-wide">Jadwal
                                Sterilisasi</th> --}}
                            <th
                                class="px-8 py-5 text-xs font-bold text-slate-500 uppercase tracking-wide text-center">
                                {{ __('Item') }}</th>
                            <th
                                class="px-8 py-5 text-xs font-bold text-slate-500 uppercase tracking-wide text-center">
                                {{ __('Status') }}</th>
                            <th
                                class="px-8 py-5 text-xs font-bold text-slate-500 uppercase tracking-wide text-right">
                                {{ __('Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-50">
                        {{-- Contoh Data --}}
                        @forelse ($history as $item)
                            <tr class="transition-colors group hover:bg-blue-50/30">
                                <td class="px-8 py-6">
                                    <div class="flex flex-col">
                                        <span
                                            class="text-xs font-bold tracking-wider text-blue-600 uppercase">#{{ $item->booking_code }}</span>
                                        <span
                                            class="text-xs font-bold text-slate-500 mt-1 uppercase">{{ $item->created_at->translatedFormat('d M Y, H:i') }}</span>
                                    </div>
                                </td>
                                <td class="px-8 py-6 text-center">
                                    <div class="flex flex-col items-center">
                                        @if ($item->customer && $item->customer->contacts->isNotEmpty())
                                            {{-- Mengambil nama dari kontak pertama milik customer --}}
                                            <span class="text-sm font-bold text-slate-700">
                                                {{ $item->customer?->contacts->first()?->name ?? '-' }}
                                            </span>
                                        @else
                                            <span class="text-sm font-bold text-slate-500">{{ __('No PIC Detail') }}</span>
                                        @endif
                                    </div>
                                </td>
                                <td class="px-8 py-6">
                                    <div class="flex items-center gap-3">
                                        <div
                                            class="flex items-center justify-center w-10 h-10 text-slate-500 transition-colors bg-slate-50 rounded-xl group-hover:bg-white">
                                            <i class="text-sm fa-solid fa-box-archive"></i>
                                        </div>
                                        <div class="flex flex-col">
                                            @foreach ($item->products as $product)
                                                <span class="text-sm font-bold text-slate-700">
                                                    {{ $product->product_name }}
                                                </span>
                                            @endforeach <span
                                                class="text-sm font-bold text-slate-700">{{ $item->products->count() }}
                                                {{ __('Product') }}</span>
                                            <span
                                                class="text-xs font-bold text-slate-500 uppercase tracking-tighter">{{ __('E-Beam Sterilization') }}</span>
                                        </div>
                                    </div>
                                </td>
                                {{-- <td class="px-8 py-6">
                                    <div class="flex flex-col">
                                        <span
                                            class="text-sm font-bold text-slate-700">{{ \Carbon\Carbon::parse($item->slot->date)->translatedFormat('d M Y') }}</span>
                                        <span
                                            class="text-xs font-bold text-blue-500 uppercase italic">{{ $item->slot->start_time }}
                                            - {{ $item->slot->end_time }}</span>
                                    </div>
                                </td> --}}
                                <td class="px-8 py-6 text-center">
                                    <x-customer-status :booking="$item" progress />
                                </td>
                                <td class="px-8 py-6 text-right">
                                    <div class="flex justify-end gap-2">
                                        {{-- <a href="{{ route('customer.booking.show', $item->id) }}"
                                            class="p-2.5 text-slate-500 hover:text-blue-600 hover:bg-blue-50 rounded-xl transition-all"
                                            title="Detail" aria-label="Detail">
                                            <i class="text-lg fa-solid fa-circle-info"></i>
                                        </a> --}}
                                        <a href="{{ route('customer.booking.print', $item->id) }}"
                                            class="p-2.5 text-slate-500 hover:text-slate-900 hover:bg-slate-100 rounded-xl transition-all"
                                            title="Print Ticket" aria-label="Print Ticket">
                                            <i class="text-lg fa-solid fa-print"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="py-20 text-center">
                                    <div class="flex flex-col items-center">
                                        <div
                                            class="flex items-center justify-center w-20 h-20 mb-4 rounded-full bg-slate-50">
                                            <i class="text-3xl text-slate-200 fa-solid fa-clock-rotate-left"></i>
                                        </div>
                                        <p class="text-xs font-bold tracking-wide text-slate-500 uppercase">{{ __('No bookings yet') }}</p>
                                        {{-- <a href="{{ route('customer.booking.date') }}"
                                            class="mt-4 text-sm font-bold text-blue-600 hover:underline">Mulai Booking
                                            Sekarang &rarr;</a> --}}
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- FOOTER / PAGINATION --}}
            @if ($history->hasPages())
                <div data-list-footer>
                    {{ $history->links() }}
                </div>
            @endif
        </div>
    </div>
@endsection
