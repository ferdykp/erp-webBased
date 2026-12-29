<div data-list-scroll>
    <table class="app-data-table" data-list-table>
        <thead>
            <tr class="text-left border-b border-slate-50">
                <th class="px-8 py-5 text-xs font-bold text-slate-500 uppercase tracking-wide">{{ __('Ticket Information') }}
                </th>
                <th class="px-8 py-5 text-xs font-bold text-slate-500 uppercase tracking-wide">{{ __('Products & Details') }}
                </th>
                {{-- <th class="px-8 py-5 text-xs font-bold text-slate-500 uppercase tracking-wide text-center">Schedule
                </th> --}}
                <th class="px-8 py-5 text-xs font-bold text-slate-500 uppercase tracking-wide text-center">{{ __('Status') }}
                </th>
                <th class="px-8 py-5 text-xs font-bold text-slate-500 uppercase tracking-wide text-right">{{ __('Actions') }}
                </th>
            </tr>
        </thead>

        <tbody class="divide-y divide-slate-50">
            @forelse ($data as $booking)
                <tr class="transition-colors hover:bg-slate-50/50 group">
                    {{-- TICKET INFO --}}
                    <td class="px-8 py-6">
                        <div class="flex flex-col">
                            <span
                                class="inline-block px-3 py-1 mb-1 text-sm font-bold tracking-tight text-blue-600 rounded-lg bg-blue-50 w-fit">
                                #{{ $booking->booking_code }}
                            </span>
                            <span class="text-xs text-slate-500 font-bold uppercase tracking-tighter">{{ __('Order ID: 00') }}{{ $booking->id }}</span>
                        </div>
                    </td>

                    {{-- PRODUCTS --}}
                    <td class="px-8 py-6">
                        <div class="max-w-xs space-y-2">
                            @foreach ($booking->products as $product)
                                <div class="relative pl-4 border-l-2 border-blue-200">
                                    <p class="text-sm font-bold leading-tight text-slate-800">
                                        {{ $product->product_name }}</p>
                                    <p class="text-xs text-slate-500 font-medium">{{ \App\Support\NumberFormatter::integer($product->quantity) }}
                                        {{ $product->unit }} {{ __('• Min Dose:') }} {{ \App\Support\NumberFormatter::smart($product->dmin, 4) }}{{ __('• Max Dose:') }}
                                        {{ $product->dmax !== null ? \App\Support\NumberFormatter::smart($product->dmax, 4) : '-' }}</p>
                                </div>
                            @endforeach
                        </div>
                    </td>

                    {{-- SCHEDULE --}}
                    {{-- <td class="px-8 py-6">
                        @if ($booking->slot)
                            <div class="text-center">
                                <p class="text-sm font-bold text-slate-800">
                                    {{ \Carbon\Carbon::parse($booking->slot->date)->translatedFormat('d M Y') }}</p>
                                <p class="text-xs text-slate-500 font-semibold">{{ $booking->slot->start_time }} -
                                    {{ $booking->slot->end_time }}</p>
                            </div>
                        @else
                            <p class="text-xs italic text-center text-slate-300">Waiting for slot...</p>
                        @endif
                    </td> --}}

                    {{-- STATUS --}}
                    <td class="px-8 py-6">
                        <div class="flex justify-center"><x-customer-status :booking="$booking" progress /></div>
                    </td>

                    {{-- ACTION --}}
                    <td class="px-8 py-6 text-right">
                        <button onclick="openModal({{ $booking->id }})"
                            class="p-2.5 bg-white border border-slate-100 text-blue-600 rounded-xl hover:bg-blue-600 hover:text-white hover:shadow-lg hover:shadow-blue-200 transition-all active:scale-95" aria-label="View details">
                            <i class="fa-solid fa-eye"></i>
                        </button>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" class="py-20 text-center">
                        <div class="flex flex-col items-center">
                            <i class="mb-4 text-3xl text-slate-100 fa-solid fa-inbox"></i>
                            <p class="font-bold text-slate-500">{{ __('No bookings found') }}</p>
                            <a href="{{ route('customer.booking.create') }}"
                                class="mt-2 text-sm font-bold text-blue-600 hover:underline">Start your first booking
                                &rarr;</a>
                        </div>
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

<div data-list-footer>
    {{ $data->withQueryString()->links() }}
</div>

{{-- MODAL --}}
