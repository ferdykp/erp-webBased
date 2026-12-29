@extends('admin.layout.app')
@section('title', __('Order Management'))
@section('content')
    {{-- Data Sources (Keep hidden) --}}
    <div id="bookingDataSource" class="hidden">
        @foreach ($bookings as $b)
            @php $product = $b->products->first(); @endphp
            <div data-code="{{ $b->booking_code }}" data-id="{{ $b->id }}"
                data-name="{{ $product->product_name ?? '-' }}" data-type="{{ $product->product_type ?? '-' }}"
                data-qty="{{ $product->quantity ?? 0 }}" data-unit="{{ $product->unit ?? '' }}"
                data-temp="{{ $product->expect_temp ?? '-' }}" data-dmin="{{ $product->dmin ?? 0 }}"
                data-dmax="{{ $product->dmax ?? 0 }}" data-dimension="{{ $product->dimension_pack ?? '-' }}"
                data-vol-pcs="{{ $product->vol_per_pcs ?? 0 }}" data-vol-total="{{ $product->vol_total ?? 0 }}"
                data-net-pcs="{{ $product->net_weight_pcs ?? 0 }}" data-net-total="{{ $product->total_net_weight ?? 0 }}"
                data-gross-pcs="{{ $product->gross_weight_per_pcs ?? 0 }}"
                data-gross-total="{{ $product->total_gross_weight ?? 0 }}">
            </div>
        @endforeach
    </div>

    <div id="porterDataSource" class="hidden">
        @foreach ($porters as $p)
            <div data-name="{{ $p->name }}"></div>
        @endforeach
    </div>

    <div id="palletInventoryData" class="hidden">
        @foreach ($pallets as $p)
            <div data-line="{{ $p->line }}" data-petak="{{ $p->slot_section }}" data-status="{{ $p->status }}">
            </div>
        @endforeach
    </div>

    @php
        $tabs = [
            'all' => 'All Orders',
            'incoming' => 'Awaiting Goods',
            'progress' => 'In Progress',
            'completed' => 'Completed',
        ];
        $canManage = in_array(auth('admin')->user()->role, ['superadmin', 'production']);
        $canReceive = in_array(auth('admin')->user()->role, ['superadmin', 'cargo_admin']);

        $orderDetails = $bookings->getCollection()->mapWithKeys(function ($booking) {
            $contact =
                $booking->customer?->contacts?->firstWhere('is_primary', true) ??
                $booking->customer?->contacts?->first();

            $products = $booking->products
                ->map(function ($product) {
                    return [
                        'name' => $product->product_name ?? 'Unnamed Product',
                        'type' => $product->product_type ?? null,
                        'quantity' => $product->quantity,
                        'unit' => $product->unit,
                        'temperature' => $product->expect_temp,
                        'dimension' => $product->dimension_pack,
                        'dmin' => $product->dmin,
                        'dmax' => $product->dmax,
                        'volumePcs' => $product->vol_per_pcs,
                        'volumeTotal' => $product->vol_total,
                        'netPcs' => $product->net_weight_pcs,
                        'netTotal' => $product->total_net_weight,
                        'grossPcs' => $product->gross_weight_per_pcs,
                        'grossTotal' => $product->total_gross_weight,
                        'densityNet' => $product->density_nett,
                        'densityGross' => $product->density_gross,
                    ];
                })
                ->values()
                ->all();

            $batches = $booking->batches
                ->map(function ($batch) {
                    return [
                        'id' => $batch->id,
                        'status' => $batch->status,
                        'statusLabel' => __(ucfirst(str_replace('_', ' ', $batch->status))),
                        'quantity' => $batch->quantity,
                        'frequency' => $batch->freq,
                        'beamSpeed' => $batch->beam_speed,
                        'scanGear' => $batch->scan_gear,
                        'loadingMode' => $batch->loading_mode,
                    ];
                })
                ->values()
                ->all();

            return [
                $booking->id => [
                    'id' => $booking->id,
                    'code' => $booking->booking_code,
                    'customer' => $booking->customer?->company_name ?: 'Company not specified',
                    'contact' => $contact?->name ?? __('Not registered'),
                    'email' => $booking->customer?->email,
                    'status' => $booking->status,
                    'statusLabel' => __(ucfirst(str_replace('_', ' ', $booking->status))),
                    'created' => $booking->created_at?->translatedFormat('d M Y H:i'),
                    'arrival' => $booking->arrival_time
                        ? \Carbon\Carbon::parse($booking->arrival_time)->translatedFormat('d M Y H:i')
                        : null,
                    'quantity' => $booking->products->sum('quantity'),
                    'productCount' => $booking->products->count(),
                    'products' => $products,
                    'batches' => $batches,
                    'batchCount' => $booking->batches->count(),
                    'finishedCount' => $booking->batches->where('status', 'done')->count(),
                    'received' => $booking->arrival_time !== null || $booking->placementDetails->isNotEmpty(),
                    'handedOver' => \App\Services\WorkflowState::handedOver($booking),
                    'workspace' => route('admin.workspace.show', [
                        'booking' => $booking->id,
                    ]),
                ],
            ];
        });

    @endphp

    <div class="w-full space-y-5 pb-10" x-data="{
        selectedId: null,
        activeTab: 'overview',
        details: {{ \Illuminate\Support\Js::from($orderDetails) }},

        get selected() {
            return this.selectedId ?
                this.details[this.selectedId] :
                null;
        },

        select(id) {
            this.selectedId = id;
            this.activeTab = 'overview';
        },

        number(value, decimals = 2) {
            if (value === null || value === undefined || value === '') {
                return '—';
            }

            const number = Number(value);

            if (!Number.isFinite(number)) return '—';

            return new Intl.NumberFormat('en-US', {
                maximumFractionDigits: decimals
            }).format(number);
        },

        display(value, suffix = '') {
            if (value === null || value === undefined || value === '') {
                return '—';
            }

            return String(value) + suffix;
        }
    }">

        <x-page-header eyebrow="{{ __('Operations') }}" title="{{ __('Order Management') }}" description="{{ __('Manage customer orders and operational progress in one workspace.') }}">
            @if (auth('admin')->user()->role === 'superadmin')
                <x-button :href="route('admin.bookings.create')" icon="fa-plus">{{ __('New Order') }}</x-button>
            @endif
        </x-page-header>

        <section class="grid grid-cols-2 gap-3 lg:grid-cols-4" aria-label="{{ __('Order views') }}">
            @foreach ($tabs as $key => $label)
                <a href="{{ route('admin.bookings', ['view' => $key, 'search' => $search ?: null, 'from' => request('from') ?: null, 'to' => request('to') ?: null]) }}"
                    class="rounded-2xl border p-4 transition hover:border-blue-300 {{ $view === $key ? 'border-blue-300 bg-blue-50/60' : 'border-slate-200 bg-white' }}"
                    @if ($view === $key) aria-current="page" @endif>
                    <p class="text-xs font-medium text-slate-500">{{ __($label) }}</p>
                    <p class="mt-2 text-2xl font-bold tabular-nums text-slate-900">{{ $counts[$key] }}</p>
                </a>
            @endforeach
        </section>

        <section class="bg-white border shadow-sm rounded-2xl border-slate-200">
            <div class="p-4 border-b border-slate-100">
                <x-list-filters :action="route('admin.bookings')" :keep="['view']" search-id="order-search"
                    placeholder="{{ __('Search orders, customers or products') }}" date-label="{{ __('Order date') }}" class="!border-0 !p-0 !shadow-none" />
            </div>

            <div>
                <div class="min-w-0">
                    <div class="flex items-center justify-between px-5 py-3 border-b border-slate-100">
                        <h2 class="text-sm font-semibold text-slate-800">{{ __($tabs[$view]) }}</h2>
                        <span class="text-xs text-slate-500">{{ $bookings->total() }} {{ __('results') }}</span>
                    </div>
                    <div data-list-scroll>
                        <table class="app-data-table" data-list-table>
                            <thead>
                                <tr><th>{{ __('Order') }}</th><th>{{ __('Customer') }}</th><th>{{ __('Product') }}</th><th>{{ __('Date') }}</th><th>{{ __('Status') }}</th><th class="text-right">{{ __('Actions') }}</th></tr>
                            </thead>
                            <tbody>
                        @forelse($bookings as $booking)
                            @php
                                $contact =
                                    $booking->customer?->contacts->firstWhere('is_primary', true)?->name ??
                                    $booking->customer?->contacts->first()?->name;
                                $customer = $booking->customer?->company_name ?: ($contact ?: 'Customer');
                            @endphp
                            <tr class="cursor-pointer" :class="selectedId === {{ $booking->id }} ? '!bg-blue-50' : ''"
                                @click="if (!$event.target.closest('a, button, form')) select({{ $booking->id }})">
                                <td>
                                    <button type="button" @click="select({{ $booking->id }})" data-compact
                                        class="border-0 bg-transparent p-0 text-left font-bold text-slate-900 shadow-none hover:text-blue-700 hover:underline"
                                        aria-label="Preview order {{ $booking->booking_code }}">{{ $booking->booking_code }}</button>
                                </td>
                                <td>
                                    <p class="font-medium text-slate-800">{{ $customer }}</p>
                                    <p class="text-xs text-slate-500">{{ $contact ?: __('No contact') }}</p>
                                </td>
                                <td>{{ $booking->products->first()?->product_name ?? 'No product' }}</td>
                                <td class="whitespace-nowrap">{{ $booking->created_at->translatedFormat('d M Y') }}</td>
                                <td>
                                    <div class="flex flex-col items-start gap-1.5">
                                        <x-status-badge :status="$booking->status" :received="$booking->arrival_time !== null || $booking->placementDetails->isNotEmpty()" />
                                        @if (\App\Services\WorkflowState::handedOver($booking))
                                            <span class="inline-flex items-center gap-1.5 text-xs font-medium text-emerald-700"><i class="fa-solid fa-circle-check" aria-hidden="true"></i> {{ __('Goods Handed Over') }}</span>
                                        @elseif ($booking->arrival_time !== null || $booking->placementDetails->isNotEmpty())
                                            <span class="inline-flex items-center gap-1.5 text-xs font-medium text-emerald-700"><i class="fa-solid fa-check-circle" aria-hidden="true"></i> {{ __('Goods Received') }}</span>
                                        @endif
                                    </div>
                                </td>
                                <td>
                                    @php
                                        $role = auth('admin')->user()->role;
                                        $canHandover = $booking->status === 'completed' && !\App\Services\WorkflowState::handedOver($booking) && in_array($role, ['superadmin', 'manager', 'cargo_admin']);
                                        $primary = match (true) {
                                            $canReceive && \App\Services\WorkflowState::canReceive($booking) => ['Receive Goods', 'fa-box-open', route('admin.smart.receive', $booking->id)],
                                            $canManage && \App\Services\WorkflowState::canPlan($booking) => ['Process', 'fa-gears', route('admin.smart.batch-plan', $booking)],
                                            $canHandover => ['Goods Handover', 'fa-truck-ramp-box', route('admin.dispatch.show', $booking)],
                                            default => ['Open Workflow', 'fa-arrow-up-right-from-square', route('admin.workspace.show', ['booking' => $booking->id])],
                                        };
                                    @endphp
                                    <div class="flex items-center justify-end gap-2">
                                        <a href="{{ $primary[2] }}"
                                            class="inline-flex min-h-9 items-center gap-2 whitespace-nowrap rounded-lg px-3 text-xs font-semibold {{ $primary[0] === 'Open Workflow' ? 'border border-slate-200 text-slate-700 hover:bg-slate-100' : 'bg-blue-600 text-white hover:bg-blue-700' }}">
                                            <i class="fa-solid {{ $primary[1] }}" aria-hidden="true"></i> {{ __($primary[0]) }}
                                        </a>
                                        <x-row-menu label="More actions for {{ $booking->booking_code }}">
                                                <button type="button" role="menuitem" class="row-menu-item" @click="select({{ $booking->id }})"><i class="fa-solid fa-eye" aria-hidden="true"></i> {{ __('Quick view') }}</button>
                                                @if ($primary[0] !== 'Open Workflow')
                                                    <a role="menuitem" class="row-menu-item" href="{{ route('admin.workspace.show', ['booking' => $booking->id]) }}"><i class="fa-solid fa-arrow-up-right-from-square" aria-hidden="true"></i> {{ __('Open Workflow') }}</a>
                                                @endif
                                                @if ($canHandover && $primary[0] !== 'Goods Handover')
                                                    <a role="menuitem" class="row-menu-item" href="{{ route('admin.dispatch.show', $booking) }}"><i class="fa-solid fa-truck-ramp-box" aria-hidden="true"></i> {{ __('Goods Handover') }}</a>
                                                @endif
                                                @if ($booking->status === 'completed')
                                                    <button type="button" role="menuitem" class="row-menu-item" onclick="printReport({{ $booking->id }})"><i class="fa-solid fa-print" aria-hidden="true"></i> {{ __('Print / Save PDF') }}</button>
                                                @endif
                                                @if ($booking->arrival_time && $canManage)
                                                    <a role="menuitem" class="row-menu-item" target="_blank" rel="noopener" href="{{ route('admin.bookings.invoice', $booking->id) }}"><i class="fa-solid fa-file-invoice" aria-hidden="true"></i> {{ __('Invoice') }}</a>
                                                @endif
                                                @if ($canManage && \App\Services\WorkflowState::canEdit($booking))
                                                    <a role="menuitem" class="row-menu-item" href="{{ route('admin.bookings.edit', $booking->id) }}"><i class="fa-solid fa-pen" aria-hidden="true"></i> {{ __('Edit') }}</a>
                                                @endif
                                                @if ($role === 'superadmin' && \App\Services\WorkflowState::canArchive($booking))
                                                    <div class="row-menu-divider"></div>
                                                    <button type="button" role="menuitem" class="row-menu-item is-danger"
                                                        onclick="confirmDelete({{ $booking->id }}, @js($booking->booking_code), @js($booking->palletContents->map(fn($row) => ['unit' => $row->unit, 'quantity' => (int) $row->quantity, 'line' => $row->pallet?->line, 'slot' => $row->pallet?->slot_section])->values()->all()))">
                                                        <i class="fa-solid fa-trash-can" aria-hidden="true"></i> {{ __('Move to Trash') }}
                                                    </button>
                                                @endif
                                        </x-row-menu>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="py-16 text-center">
                                <i class="text-2xl fa-solid fa-box-open text-slate-300" aria-hidden="true"></i>
                                <h3 class="mt-3 font-semibold text-slate-800">{{ __('No orders found') }}</h3>
                                <p class="mt-1 text-sm text-slate-500">{{ __('Try a different search or filter.') }}</p>
                            </td></tr>
                        @endforelse
                            </tbody>
                        </table>
                    </div>
                    @if ($bookings->hasPages())
                        <div class="px-5 py-4 border-t border-slate-100">{{ $bookings->links() }}</div>
                    @endif
                </div>

                <div x-cloak x-show="selected" x-transition.opacity @click="selectedId = null"
                    class="fixed inset-0 z-[70] bg-slate-950/40 backdrop-blur-[1px]"></div>
                <aside x-cloak x-show="selected" role="dialog" aria-modal="true" data-focus-trap aria-label="{{ __('Order details') }}"
                    x-transition:enter="transition ease-out duration-200" x-transition:enter-start="translate-x-full"
                    x-transition:leave="transition ease-in duration-150" x-transition:leave-end="translate-x-full"
                    x-effect="selected && $nextTick(() => $refs.closeDetails?.focus())"
                    @keydown.escape.window="selectedId = null"
                    class="fixed inset-y-0 right-0 z-[80] flex w-full max-w-[520px] flex-col overflow-y-auto bg-white shadow-2xl">

                    {{-- Selected order --}}
                    <div x-cloak x-show="selected">

                        {{-- Header --}}
                        <div class="px-5 py-5 border-b border-slate-100">

                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">
                                        {{ __('Order Details') }}
                                    </p>

                                    <h2 class="mt-1 text-xl font-bold tracking-tight break-all text-slate-900"
                                        x-text="selected?.code">
                                    </h2>

                                    <p class="mt-1 text-sm text-slate-500" x-text="selected?.customer">
                                    </p>
                                </div>

                                <button type="button" @click="selectedId = null" x-ref="closeDetails"
                                    class="flex items-center justify-center border rounded-lg h-9 w-9 shrink-0 border-slate-200 text-slate-500 hover:bg-slate-50"
                                    aria-label="{{ __('Close order details') }}">

                                    <i class="fa-solid fa-xmark"></i>
                                </button>
                            </div>

                            <div class="flex flex-wrap items-center gap-2 mt-4">
                                <span
                                    class="rounded-lg bg-blue-50 px-2.5 py-1 text-xs font-semibold capitalize text-blue-700"
                                    x-text="selected?.statusLabel">
                                </span>

                                <span x-show="selected?.handedOver"
                                    class="rounded-lg bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-700">
                                    {{ __('Goods Handed Over') }}
                                </span>
                            </div>

                            {{-- Summary --}}
                            <div class="grid grid-cols-2 gap-3 mt-5">
                                <div class="p-3 border rounded-xl border-slate-200">
                                    <p class="text-xs text-slate-500">{{ __('Total Quantity') }}</p>
                                    <p class="mt-1 text-xl font-bold tabular-nums text-slate-900"
                                        x-text="number(selected?.quantity, 0)">
                                    </p>
                                </div>

                                <div class="p-3 border rounded-xl border-slate-200">
                                    <p class="text-xs text-slate-500">{{ __('Production Batches') }}</p>

                                    <p class="mt-1 text-xl font-bold tabular-nums text-slate-900">
                                        <span x-text="selected?.finishedCount"></span>
                                        <span class="text-slate-300">/</span>
                                        <span x-text="selected?.batchCount"></span>
                                    </p>
                                </div>
                            </div>
                        </div>

                        {{-- Tabs --}}
                        <div class="px-4 border-b border-slate-100">
                            <nav class="flex gap-1 overflow-x-auto" aria-label="{{ __('Order detail sections') }}">

                                <template
                                    x-for="tab in [
                    {id: 'overview', label: @js(__('Overview'))},
                    {id: 'products', label: @js(__('Products'))},
                    {id: 'production', label: @js(__('Production'))}
                ]"
                                    :key="tab.id">

                                    <button type="button" @click="activeTab = tab.id"
                                        :class="activeTab === tab.id ?
                                            'border-blue-600 text-blue-700' :
                                            'border-transparent text-slate-500 hover:text-slate-900'"
                                        class="px-3 py-3 text-xs font-semibold transition border-b-2 whitespace-nowrap"
                                        x-text="tab.label">
                                    </button>
                                </template>

                            </nav>
                        </div>

                        <div class="max-h-[680px] space-y-5 overflow-y-auto p-5">

                            {{-- OVERVIEW --}}
                            <div x-show="activeTab === 'overview'" class="space-y-5">

                                <section class="space-y-3">
                                    <h3 class="text-sm font-bold text-slate-900">
                                        {{ __('Customer Information') }}
                                    </h3>

                                    <div class="p-4 border rounded-xl border-slate-200">
                                        <dl class="space-y-4 text-sm">
                                            <div>
                                                <dt class="text-xs text-slate-500">{{ __('Company') }}</dt>
                                                <dd class="mt-1 font-semibold text-slate-800" x-text="selected?.customer">
                                                </dd>
                                            </div>

                                            <div>
                                                <dt class="text-xs text-slate-500">{{ __('Contact Person') }}</dt>
                                                <dd class="mt-1 text-slate-700" x-text="selected?.contact">
                                                </dd>
                                            </div>

                                            <div>
                                                <dt class="text-xs text-slate-500">{{ __('Email') }}</dt>
                                                <dd class="mt-1 break-all text-slate-700"
                                                    x-text="display(selected?.email)">
                                                </dd>
                                            </div>
                                        </dl>
                                    </div>
                                </section>

                                <section class="space-y-3">
                                    <h3 class="text-sm font-bold text-slate-900">
                                        {{ __('Order Information') }}
                                    </h3>

                                    <div class="p-4 border rounded-xl border-slate-200">
                                        <dl class="space-y-4 text-sm">
                                            <div class="flex justify-between gap-3">
                                                <dt class="text-slate-500">{{ __('Booking Date') }}</dt>
                                                <dd class="font-medium text-right text-slate-800"
                                                    x-text="display(selected?.created)">
                                                </dd>
                                            </div>

                                            <div class="flex justify-between gap-3">
                                                <dt class="text-slate-500">{{ __('Check-in') }}</dt>
                                                <dd class="font-medium text-right text-slate-800"
                                                    x-text="display(selected?.arrival, ' ')">
                                                </dd>
                                            </div>

                                            <div class="flex justify-between gap-3">
                                                <dt class="text-slate-500">{{ __('Products') }}</dt>
                                                <dd class="font-medium text-slate-800" x-text="selected?.productCount">
                                                </dd>
                                            </div>
                                        </dl>
                                    </div>
                                </section>

                                <section class="space-y-3">
                                    <h3 class="text-sm font-bold text-slate-900">
                                        {{ __('Workflow Progress') }}
                                    </h3>

                                    <div class="p-4 border rounded-xl border-slate-200">
                                        <div class="space-y-5">

                                            <div class="flex items-start gap-3">
                                                <div class="mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-full"
                                                    :class="selected?.received ?
                                                        'bg-emerald-50 text-emerald-600' :
                                                        'bg-slate-100 text-slate-500'">

                                                    <i class="text-xs fa-solid fa-box-open"></i>
                                                </div>

                                                <div>
                                                    <p class="text-sm font-semibold text-slate-800">
                                                        {{ __('Goods Receiving') }}
                                                    </p>

                                                    <p class="mt-0.5 text-xs text-slate-500"
                                                        x-text="selected?.received
                                            ? @js(__('Goods received'))
                                            : @js(__('Awaiting goods'))">
                                                    </p>
                                                </div>
                                            </div>

                                            <div class="flex items-start gap-3">
                                                <div class="mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-full"
                                                    :class="selected?.status === 'completed' ?
                                                        'bg-emerald-50 text-emerald-600' :
                                                        'bg-blue-50 text-blue-600'">

                                                    <i class="text-xs fa-solid fa-gears"></i>
                                                </div>

                                                <div>
                                                    <p class="text-sm font-semibold text-slate-800">
                                                        {{ __('Production') }}
                                                    </p>

                                                    <p class="mt-0.5 text-xs text-slate-500">
                                                        <span x-text="selected?.finishedCount"></span>
                                                        {{ __('of') }}
                                                        <span x-text="selected?.batchCount"></span>
                                                        {{ __('batches finished') }}
                                                    </p>
                                                </div>
                                            </div>

                                            <div class="flex items-start gap-3">
                                                <div class="mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-full"
                                                    :class="selected?.handedOver ?
                                                        'bg-emerald-50 text-emerald-600' :
                                                        'bg-slate-100 text-slate-500'">

                                                    <i class="text-xs fa-solid fa-truck-ramp-box"></i>
                                                </div>

                                                <div>
                                                    <p class="text-sm font-semibold text-slate-800">
                                                        {{ __('Goods Handover') }}
                                                    </p>

                                                    <p class="mt-0.5 text-xs text-slate-500"
                                                        x-text="selected?.handedOver
                                            ? 'Goods handed over'
                                            : 'Not yet handed over'">
                                                    </p>
                                                </div>
                                            </div>

                                        </div>
                                    </div>
                                </section>
                            </div>

                            {{-- PRODUCTS --}}
                            <div x-show="activeTab === 'products'" class="space-y-4">

                                <div class="flex items-center justify-between">
                                    <h3 class="text-sm font-bold text-slate-900">
                                        {{ __('Product Specifications') }}
                                    </h3>

                                    <span class="text-xs text-slate-500" x-text="selected?.productCount + ' products'">
                                    </span>
                                </div>

                                <template x-for="(product, index) in (selected?.products || [])" :key="index">
                                    <section class="overflow-hidden border rounded-xl border-slate-200">

                                        <div class="px-4 py-3 border-b border-slate-100 bg-slate-50">
                                            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500"
                                                x-text="@js(__('Product')) + ' ' + (index + 1)">
                                            </p>

                                            <h4 class="mt-1 text-sm font-bold break-words text-slate-900"
                                                x-text="product.name">
                                            </h4>

                                            <p class="mt-1 text-xs text-slate-500" x-text="display(product.type)">
                                            </p>
                                        </div>

                                        <div class="p-4 space-y-4">

                                            <div class="grid grid-cols-2 gap-3">
                                                <div>
                                                    <p class="text-xs text-slate-500">{{ __('Quantity') }}</p>
                                                    <p class="mt-1 text-sm font-semibold text-slate-900">
                                                        <span x-text="number(product.quantity, 0)"></span>
                                                        <span x-text="product.unit || ''"></span>
                                                    </p>
                                                </div>

                                                <div>
                                                    <p class="text-xs text-slate-500">{{ __('Temperature') }}</p>
                                                    <p class="mt-1 text-sm font-semibold text-slate-900"
                                                        x-text="display(product.temperature)">
                                                    </p>
                                                </div>

                                                <div>
                                                    <p class="text-xs text-slate-500">{{ __('Minimum Dose') }}</p>
                                                    <p class="mt-1 text-sm font-semibold text-slate-900"
                                                        x-text="product.dmin == null ? '—' : number(product.dmin, 4) + ' kGy'">
                                                    </p>
                                                </div>

                                                <div>
                                                    <p class="text-xs text-slate-500">{{ __('Maximum Dose') }}</p>
                                                    <p class="mt-1 text-sm font-semibold text-slate-900"
                                                        x-text="product.dmax == null ? '—' : number(product.dmax, 4) + ' kGy'">
                                                    </p>
                                                </div>
                                            </div>

                                            <div class="pt-3 border-t border-slate-100">
                                                <p class="text-xs text-slate-500">{{ __('Dimensions') }}</p>
                                                <p class="mt-1 text-sm font-medium text-slate-800"
                                                    x-text="product.dimension ? product.dimension + ' cm' : '—'">
                                                </p>
                                            </div>

                                            <div class="pt-3 border-t border-slate-100">
                                                <h5 class="mb-3 text-xs font-semibold text-slate-700">
                                                    {{ __('Volume') }}
                                                </h5>

                                                <div class="grid grid-cols-2 gap-3">
                                                    <div>
                                                        <p class="text-xs text-slate-500">{{ __('Per Piece') }}</p>
                                                        <p class="mt-1 text-sm font-medium"
                                                            x-text="product.volumePcs == null ? '—' : number(product.volumePcs, 4) + ' cm³'">
                                                        </p>
                                                    </div>

                                                    <div>
                                                        <p class="text-xs text-slate-500">{{ __('Total') }}</p>
                                                        <p class="mt-1 text-sm font-medium"
                                                            x-text="product.volumeTotal == null ? '—' : number(product.volumeTotal, 4) + ' cm³'">
                                                        </p>
                                                    </div>
                                                </div>
                                            </div>

                                            <div class="pt-3 border-t border-slate-100">
                                                <h5 class="mb-3 text-xs font-semibold text-slate-700">
                                                    {{ __('Weight') }}
                                                </h5>

                                                <div class="grid grid-cols-2 gap-4">
                                                    <div class="space-y-3">
                                                        <p class="text-xs font-semibold text-slate-600">
                                                            {{ __('Net Weight') }}
                                                        </p>

                                                        <div>
                                                            <p class="text-xs text-slate-500">{{ __('Per Piece') }}</p>
                                                            <p class="text-sm font-medium"
                                                                x-text="product.netPcs == null ? '—' : number(product.netPcs, 4) + ' kg'">
                                                            </p>
                                                        </div>

                                                        <div>
                                                            <p class="text-xs text-slate-500">{{ __('Total') }}</p>
                                                            <p class="text-sm font-medium"
                                                                x-text="product.netTotal == null ? '—' : number(product.netTotal, 4) + ' kg'">
                                                            </p>
                                                        </div>
                                                    </div>

                                                    <div class="space-y-3">
                                                        <p class="text-xs font-semibold text-slate-600">
                                                            {{ __('Gross Weight') }}
                                                        </p>

                                                        <div>
                                                            <p class="text-xs text-slate-500">{{ __('Per Piece') }}</p>
                                                            <p class="text-sm font-medium"
                                                                x-text="product.grossPcs == null ? '—' : number(product.grossPcs, 4) + ' kg'">
                                                            </p>
                                                        </div>

                                                        <div>
                                                            <p class="text-xs text-slate-500">{{ __('Total') }}</p>
                                                            <p class="text-sm font-medium"
                                                                x-text="product.grossTotal == null ? '—' : number(product.grossTotal, 4) + ' kg'">
                                                            </p>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>

                                            <div class="pt-3 border-t border-slate-100">
                                                <h5 class="mb-3 text-xs font-semibold text-slate-700">
                                                    {{ __('Density') }}
                                                </h5>

                                                <div class="grid grid-cols-2 gap-3">
                                                    <div>
                                                        <p class="text-xs text-slate-500">{{ __('Net') }}</p>
                                                        <p class="mt-1 text-sm font-medium"
                                                            x-text="number(product.densityNet, 6)">
                                                        </p>
                                                    </div>

                                                    <div>
                                                        <p class="text-xs text-slate-500">{{ __('Gross') }}</p>
                                                        <p class="mt-1 text-sm font-medium"
                                                            x-text="number(product.densityGross, 6)">
                                                        </p>
                                                    </div>
                                                </div>
                                            </div>

                                        </div>
                                    </section>
                                </template>

                                <p x-show="!selected?.products?.length"
                                    class="p-6 text-sm text-center border border-dashed rounded-xl border-slate-200 text-slate-500">
                                    {{ __('No product specifications available.') }}
                                </p>
                            </div>

                            {{-- PRODUCTION --}}
                            <div x-show="activeTab === 'production'" class="space-y-4">

                                <div class="flex items-center justify-between">
                                    <h3 class="text-sm font-bold text-slate-900">
                                        {{ __('Production Batches') }}
                                    </h3>

                                    <span class="text-xs text-slate-500" x-text="selected?.batchCount + ' batches'">
                                    </span>
                                </div>

                                <template x-for="batch in (selected?.batches || [])" :key="batch.id">
                                    <section class="p-4 border rounded-xl border-slate-200">

                                        <div class="flex items-center justify-between gap-3">
                                            <h4 class="text-sm font-bold text-slate-900" x-text="'Batch #' + batch.id">
                                            </h4>

                                            <span
                                                class="px-2 py-1 text-xs font-semibold text-blue-700 capitalize rounded-lg bg-blue-50"
                                                x-text="batch.statusLabel">
                                            </span>
                                        </div>

                                        <div class="grid grid-cols-2 gap-4 mt-4">
                                            <div>
                                                <p class="text-xs text-slate-500">{{ __('Quantity') }}</p>
                                                <p class="mt-1 text-sm font-semibold" x-text="number(batch.quantity, 0)">
                                                </p>
                                            </div>

                                            <div>
                                                <p class="text-xs text-slate-500">{{ __('Frequency') }}</p>
                                                <p class="mt-1 text-sm font-semibold"
                                                    x-text="batch.frequency == null ? '—' : number(batch.frequency, 4) + ' Hz'">
                                                </p>
                                            </div>

                                            <div>
                                                <p class="text-xs text-slate-500">{{ __('Beam Speed') }}</p>
                                                <p class="mt-1 text-sm font-semibold"
                                                    x-text="batch.beamSpeed == null ? '—' : number(batch.beamSpeed, 4) + ' m/s'">
                                                </p>
                                            </div>

                                            <div>
                                                <p class="text-xs text-slate-500">{{ __('Scan Gear') }}</p>
                                                <p class="mt-1 text-sm font-semibold" x-text="number(batch.scanGear, 4)">
                                                </p>
                                            </div>

                                            <div class="col-span-2">
                                                <p class="text-xs text-slate-500">{{ __('Loading Mode') }}</p>
                                                <p class="mt-1 text-sm font-semibold" x-text="display(batch.loadingMode)">
                                                </p>
                                            </div>
                                        </div>
                                    </section>
                                </template>

                                <p x-show="!selected?.batches?.length"
                                    class="p-6 text-sm text-center border border-dashed rounded-xl border-slate-200 text-slate-500">
                                    {{ __('No production batches have been planned.') }}
                                </p>
                            </div>

                        </div>

                        {{-- Footer --}}
                        <div class="p-4 bg-white border-t border-slate-100">
                            <a :href="selected?.workspace"
                                class="flex items-center justify-center w-full gap-2 px-4 py-3 text-sm font-semibold text-white transition bg-blue-600 rounded-xl hover:bg-blue-700">

                                {{ __('Open Order Workspace') }}
                                <i class="text-xs fa-solid fa-arrow-up-right-from-square"></i>
                            </a>
                        </div>

                    </div>
                </aside>

            </div>
        </section>
    </div>

    {{-- DELETE MODAL --}}
    <div data-ui-modal role="dialog" aria-modal="true" aria-label="{{ __('Confirm Deletion') }}" tabindex="-1" id="deleteModal"
        class="fixed inset-0 z-[9999] flex items-center justify-center hidden px-4">
        <div class="absolute inset-0 bg-slate-900/60 backdrop-blur-sm"></div>
        <div
            class="relative w-full max-w-sm p-8 transition-all scale-95 opacity-0 bg-white shadow-2xl rounded-2xl modal-card">
            <div class="flex flex-col items-center text-center">
                <div class="flex items-center justify-center w-16 h-16 mb-6 rounded-2xl bg-rose-50 text-rose-500">
                    <i class="text-2xl fa-solid fa-triangle-exclamation"></i>
                </div>
                <h3 class="mb-2 text-xl font-bold text-slate-800">{{ __('Move Order to Trash?') }}</h3>
                <p class="mb-3 text-xs font-medium leading-relaxed text-slate-600">{{ __('Order') }} <span id="deleteBookingCode" class="font-bold text-slate-800"></span> {{ __('and its history will move to Trash.') }}</p>
                <div class="mb-8 w-full rounded-xl border border-amber-200 bg-amber-50 p-3 text-left text-xs leading-relaxed text-amber-900">
                    <p id="deleteWarehouseImpact" class="font-semibold"></p>
                    <p class="mt-2">Physical goods are not moved. This order's stock will be removed from warehouse records and slot counts recalculated; other orders' stock is kept. If the order is restored, its stock will be returned to its original location where possible.</p>
                </div>
                <div class="flex flex-col w-full gap-3">
                    <form id="deleteForm" data-delete-confirmed="true" method="POST" action="">
                        @csrf
                        @method('DELETE')
                        <button type="submit"
                            class="w-full py-4 text-xs font-bold tracking-wide text-white uppercase shadow-lg bg-rose-600 rounded-2xl active:scale-95 shadow-rose-100">{{ __('Yes, Move to Trash') }}</button>
                    </form>
                    <button type="button" data-modal-dismiss onclick="closeDeleteModal()"
                        class="w-full py-4 text-xs font-bold tracking-wide uppercase text-slate-500 bg-slate-50 rounded-2xl active:scale-95">{{ __('Cancel') }}</button>
                </div>
            </div>
        </div>
    </div>
    @foreach ($bookings as $booking)
        @include('admin.bookings.partials.preRad')
        {{-- Legacy check-in modal replaced by Assisted Receiving Workspace. --}}
    @endforeach

@endsection

@push('scripts')
    <script>
        function confirmDelete(id, code, stockRows) {
            const modal = document.getElementById('deleteModal');
            const card = modal.querySelector('.modal-card');
            const totals = {};
            const locations = new Set();
            (stockRows || []).forEach(row => {
                const unit = row.unit || @js(__('unknown unit'));
                totals[unit] = (totals[unit] || 0) + Number(row.quantity || 0);
                if (row.line && row.slot) locations.add(`L${row.line}-S${row.slot}`);
            });
            const quantityText = Object.keys(totals).length
                ? Object.entries(totals).map(([unit, quantity]) => `${quantity} ${unit}`).join(', ')
                : @js(__('No active stock recorded'));
            const locationText = locations.size ? ' ' + @js(__('Location: :list.')).replace(':list', Array.from(locations).join(', ')) : '';
            document.getElementById('deleteWarehouseImpact').textContent = @js(__('Warehouse impact: :items will be removed from active inventory.')).replace(':items', quantityText) + locationText;
            document.getElementById('deleteForm').action = @json(route('admin.bookings.destroy', ['id' => '__ID__'])).replace('__ID__',
                encodeURIComponent(id));
            document.getElementById('deleteBookingCode').innerText = code;
            modal.classList.remove('hidden');
            setTimeout(() => {
                card.classList.remove('scale-95', 'opacity-0');
                card.classList.add('scale-100', 'opacity-100');
            }, 10);
        }

        function closeDeleteModal() {
            const modal = document.getElementById('deleteModal');
            const card = modal.querySelector('.modal-card');
            card.classList.add('scale-95', 'opacity-0');
            setTimeout(() => modal.classList.add('hidden'), 300);
        }

        document.getElementById('deleteModal').addEventListener('click', function(e) {
            if (e.target === this || e.target.classList.contains('absolute')) closeDeleteModal();
        });

        function printReport(bookingId) {
            const urlTemplate = @json(route('admin.orders.report.print', ['booking' => '__ID__']));

            const url = urlTemplate.replace(
                '__ID__',
                encodeURIComponent(bookingId)
            );

            window.open(url, '_blank');
        }
    </script>
    <script src="{{ asset('js/admin/preRad.js') }}"></script>
    {{-- Legacy check-in script intentionally disabled. --}}
@endpush
