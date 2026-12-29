@extends('admin.layout.app')

@section('title', __(isset($category) ? ($pageTitle ?? 'Report') : 'Document Center'))

@section('content')
    @php
        $adminRole = auth('admin')->user()?->role;
        $canNuctech = in_array($adminRole, ['superadmin', 'manager', 'production']);
        $canJts = in_array($adminRole, ['superadmin', 'manager', 'cargo_admin']);
    @endphp

    <div class="w-full space-y-6 pb-10 sm:space-y-8">
        <section class="page-heading-card flex flex-col gap-5 xl:flex-row xl:items-end xl:justify-between">
            <div class="min-w-0">
                <div class="mb-3 flex flex-wrap items-center gap-2">
                    <span class="inline-flex items-center gap-2 rounded-full border border-blue-100 bg-blue-50 px-3 py-1.5 text-xs font-extrabold uppercase tracking-wide text-blue-700">
                        <i class="fa-solid fa-file-lines"></i>
                        {{ __('Reporting') }}
                    </span>
                    @if($category !== null)
                        <span class="inline-flex rounded-full border border-slate-200 bg-white px-3 py-1.5 text-xs font-bold uppercase tracking-wide text-slate-500">
                            {{ __($category === 'nuctech' ? 'Technical · Nuctech' : 'Logistics · JTS') }}
                        </span>
                    @endif
                </div>

                <h1 class="text-2xl font-bold tracking-tight text-slate-950 sm:text-3xl lg:text-3xl">
                    {{ __($pageTitle ?? 'Document Center') }}
                </h1>
                <p class="mt-2 max-w-3xl text-sm leading-6 text-slate-500">
                    @if($category !== null)
                        {{ __('Select an order and download the required operational document in Excel format.') }}
                    @else
                        {{ __('Select a document type below to generate operational records from existing orders.') }}
                    @endif
                </p>
            </div>

            @if($category !== null)
                <a href="{{ route('admin.report.index') }}"
                    class="inline-flex min-h-11 items-center justify-center gap-2 self-start rounded-xl border border-slate-200 bg-white px-4 text-xs font-bold text-slate-600 shadow-sm transition hover:border-slate-300 hover:bg-slate-50 xl:self-auto">
                    <i class="fa-solid fa-arrow-left"></i>
                    {{ __('Documents') }}
                </a>
            @endif
        </section>

        @if($category === null)
            <section class="grid gap-3 sm:grid-cols-3">
                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                    <div class="flex items-center justify-between gap-4">
                        <div>
                            <p class="text-xs font-extrabold uppercase tracking-wide text-slate-500">{{ __('Regular Orders') }}</p>
                            <p class="mt-2 text-3xl font-bold tracking-tight text-slate-950">{{ number_format($totalBookings ?? 0) }}</p>
                        </div>
                        <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-blue-50 text-blue-600">
                            <i class="fa-solid fa-box"></i>
                        </div>
                    </div>
                </div>

                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                    <div class="flex items-center justify-between gap-4">
                        <div>
                            <p class="text-xs font-extrabold uppercase tracking-wide text-slate-500">{{ __('Completed') }}</p>
                            <p class="mt-2 text-3xl font-bold tracking-tight text-slate-950">{{ number_format($completedBookings ?? 0) }}</p>
                        </div>
                        <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600">
                            <i class="fa-solid fa-circle-check"></i>
                        </div>
                    </div>
                </div>

                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                    <div class="flex items-center justify-between gap-4">
                        <div>
                            <p class="text-xs font-extrabold uppercase tracking-wide text-slate-500">{{ __('Customers') }}</p>
                            <p class="mt-2 text-3xl font-bold tracking-tight text-slate-950">{{ number_format($totalCustomers ?? 0) }}</p>
                        </div>
                        <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-blue-50 text-blue-600">
                            <i class="fa-solid fa-building-user"></i>
                        </div>
                    </div>
                </div>
            </section>

            <section class="grid gap-5 xl:grid-cols-2">
                @if($canNuctech)
                    <article class="overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-sm">
                        <div class="border-b border-slate-100 p-5 sm:p-6">
                            <div class="flex items-start gap-4">
                                <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-blue-50 text-blue-600">
                                    <i class="fa-solid fa-file-shield text-lg"></i>
                                </div>
                                <div>
                                    <p class="text-xs font-extrabold uppercase tracking-wide text-blue-500">{{ __('Technical') }}</p>
                                    <h2 class="mt-1 text-lg font-bold text-slate-900">{{ __('Nuctech Operational Reports') }}</h2>
                                    <p class="mt-1 text-xs leading-5 text-slate-500">{{ __('Processing, scheduling, delivery, and equipment-operation records.') }}</p>
                                </div>
                            </div>
                        </div>

                        <div class="divide-y divide-slate-100">
                            @foreach($nuctechReports as $slug => $definition)
                                <a href="{{ route('admin.report.index', ['family'=>'nuctech','type'=>$slug]) }}"
                                    class="group flex items-center gap-4 px-5 py-4 transition hover:bg-slate-50 sm:px-6">
                                    <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl border border-slate-200 bg-white text-xs font-bold text-slate-500 transition group-hover:border-blue-200 group-hover:text-blue-600">
                                        {{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}
                                    </div>
                                    <div class="min-w-0 flex-1">
                                        <p class="text-sm font-bold text-slate-800">{{ __($definition['short']) }}</p>
                                        <p class="mt-0.5 text-xs leading-4 text-slate-500">{{ __($definition['description']) }}</p>
                                    </div>
                                    <i class="fa-solid fa-arrow-right text-xs text-slate-300 transition group-hover:translate-x-1 group-hover:text-blue-500"></i>
                                </a>
                            @endforeach
                        </div>
                    </article>
                @endif

                @if($canJts)
                    <article class="overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-sm">
                        <div class="border-b border-slate-100 p-5 sm:p-6">
                            <div class="flex items-start gap-4">
                                <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-emerald-50 text-emerald-600">
                                    <i class="fa-solid fa-truck-ramp-box text-lg"></i>
                                </div>
                                <div>
                                    <p class="text-xs font-extrabold uppercase tracking-wide text-emerald-600">{{ __('Logistics') }}</p>
                                    <h2 class="mt-1 text-lg font-bold text-slate-900">{{ __('JTS Logistics Reports') }}</h2>
                                    <p class="mt-1 text-xs leading-5 text-slate-500">{{ __('Dokumen identifikasi material serta inbound dan outbound delivery.') }}</p>
                                </div>
                            </div>
                        </div>

                        <div class="divide-y divide-slate-100">
                            @foreach($jtsReports as $slug => $definition)
                                <a href="{{ route('admin.report.index', ['family'=>'jts','type'=>$slug]) }}"
                                    class="group flex items-center gap-4 px-5 py-4 transition hover:bg-slate-50 sm:px-6">
                                    <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl border border-slate-200 bg-white text-xs font-bold text-slate-500 transition group-hover:border-emerald-200 group-hover:text-emerald-600">
                                        {{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}
                                    </div>
                                    <div class="min-w-0 flex-1">
                                        <p class="text-sm font-bold text-slate-800">{{ __($definition['short']) }}</p>
                                        <p class="mt-0.5 text-xs leading-4 text-slate-500">{{ __($definition['description']) }}</p>
                                    </div>
                                    <i class="fa-solid fa-arrow-right text-xs text-slate-300 transition group-hover:translate-x-1 group-hover:text-emerald-500"></i>
                                </a>
                            @endforeach
                        </div>
                    </article>
                @endif
            </section>
        @else
            <section class="overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-sm">
                <div class="flex flex-col gap-3 border-b border-slate-100 px-5 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                    <div>
                        <p class="text-sm font-bold text-slate-900">{{ __('Available Orders') }}</p>
                        <p class="mt-1 text-xs text-slate-500">{{ __(':count regular order(s) available for this report.', ['count' => number_format($reports->total())]) }}</p>
                    </div>
                    <span class="inline-flex w-fit items-center gap-2 rounded-full bg-slate-100 px-3 py-1.5 text-xs font-extrabold uppercase tracking-wide text-slate-500">
                        <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                        {{ __('Excel Export') }}
                    </span>
                </div>

                <form method="GET" action="{{ route('admin.report.index') }}" class="flex flex-wrap gap-3 border-b border-slate-100 px-5 py-4">
                    <input type="hidden" name="family" value="{{ $category }}"><input type="hidden" name="type" value="{{ $activeType }}">
                    <input name="search" value="{{ request('search') }}" class="min-w-0 flex-1 rounded-xl border border-slate-200 px-4 py-2 text-sm" placeholder="{{ __('Search order or customer...') }}" aria-label="{{ __('Search documents by order') }}">
                    <button class="rounded-xl bg-slate-900 px-4 py-2 text-sm font-semibold text-white">{{ __('Search') }}</button>
                </form>
                <div class="overflow-x-auto">
                    <table class="app-data-table w-full min-w-[860px] text-left">
                        <thead>
                            <tr class="border-b border-slate-100 bg-slate-50/70 text-xs font-extrabold uppercase tracking-wide text-slate-500">
                                <th class="px-6 py-3.5">{{ __('Order') }}</th>
                                <th class="px-5 py-3.5">{{ __('Customer') }}</th>
                                <th class="px-5 py-3.5">{{ __('Product') }}</th>
                                <th class="px-5 py-3.5">{{ __('Created') }}</th>
                                <th class="px-5 py-3.5">{{ __('Status') }}</th>
                                <th class="px-6 py-3.5 text-right">{{ __('Action') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse($reports as $report)
                                <tr class="transition hover:bg-slate-50/70">
                                    <td class="px-6 py-4">
                                        <p class="text-sm font-bold text-slate-900">{{ $report->booking_code }}</p>
                                        <p class="mt-1 text-xs font-medium text-slate-500">{{ __('ID #') }}{{ $report->id }}</p>
                                    </td>
                                    <td class="px-5 py-4">
                                        <p class="max-w-[220px] truncate text-xs font-bold text-slate-700">{{ $report->customer?->company_name ?? 'Unnamed Customer' }}</p>
                                        <p class="mt-1 max-w-[220px] truncate text-xs text-slate-500">{{ $report->customer?->contacts?->first()?->name ?? 'No contact' }}</p>
                                    </td>
                                    <td class="px-5 py-4">
                                        <p class="max-w-[220px] truncate text-xs font-semibold text-slate-600">{{ $report->products->first()?->product_name ?? 'N/A' }}</p>
                                    </td>
                                    <td class="px-5 py-4">
                                        <p class="text-xs font-bold text-slate-600">{{ $report->created_at?->translatedFormat('d M Y') }}</p>
                                        <p class="mt-1 text-xs text-slate-500">{{ $report->created_at?->format('H:i') }}</p>
                                    </td>
                                    <td class="px-5 py-4">
                                        <x-status-badge :status="$report->status" />
                                    </td>
                                    <td class="px-6 py-4 text-right">
                                        <a href="{{ route('admin.report.export-excel', ['id' => $report->id, 'type' => $activeExportType]) }}" data-no-page-transition
                                            class="inline-flex min-h-10 items-center justify-center gap-2 rounded-xl bg-slate-950 px-4 text-xs font-extrabold uppercase tracking-[0.08em] text-white transition hover:bg-blue-600">
                                            <i class="fa-solid fa-file-excel text-emerald-400"></i>
                                            {{ __('Download') }}
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-6 py-16 text-center">
                                        <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-slate-100 text-slate-500">
                                            <i class="fa-solid fa-inbox"></i>
                                        </div>
                                        <p class="mt-4 text-sm font-bold text-slate-700">{{ __('No order data available') }}</p>
                                        <p class="mt-1 text-xs text-slate-500">{{ __('Regular orders appear here once they are created.') }}</p>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if($reports->hasPages())
                    <div class="border-t border-slate-100 px-5 py-4 sm:px-6">
                        {{ $reports->links() }}
                    </div>
                @endif
            </section>
        @endif
    </div>
@endsection
