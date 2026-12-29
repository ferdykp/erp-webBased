@extends('admin.layout.app')

@section('title', __('Product Testing'))

@section('content')
    <div class="space-y-5 sm:space-y-6">
        <x-page-header eyebrow="{{ __('Independent technical workflow') }}" title="{{ __('Product Testing') }}"
            description="{{ __('Trial, research, dose finding and Operational Qualification. Separate from customer orders, so no booking slots, warehouse check-in, pallets or porters.') }}">
            <x-button :href="route('admin.testing.create')" icon="fa-plus">{{ __('New Product Test') }}</x-button>
        </x-page-header>

        <section class="grid grid-cols-1 gap-3 sm:grid-cols-3 sm:gap-4">
            <div
                class="flex items-center gap-4 p-4 bg-white border shadow-sm min-h-24 rounded-2xl border-slate-200/80 shadow-slate-200/30 sm:p-5">
                <div class="flex items-center justify-center text-blue-600 h-11 w-11 shrink-0 rounded-xl bg-blue-50"><i
                        class="fa-solid fa-flask-vial"></i></div>
                <div><span class="block text-xs font-bold uppercase tracking-wider text-slate-500">{{ __('Total Test') }}</span><strong
                        class="block mt-1 text-xl font-extrabold tracking-tight text-slate-900">{{ number_format($stats['total']) }}</strong>
                </div>
            </div>
            <div
                class="flex items-center gap-4 p-4 bg-white border shadow-sm min-h-24 rounded-2xl border-slate-200/80 shadow-slate-200/30 sm:p-5">
                <div class="flex items-center justify-center h-11 w-11 shrink-0 rounded-xl bg-amber-50 text-amber-600"><i
                        class="fa-solid fa-sliders"></i></div>
                <div><span class="block text-xs font-bold uppercase tracking-wider text-slate-500">{{ __('Need Process Parameter') }}</span><strong
                        class="block mt-1 text-xl font-extrabold tracking-tight text-slate-900">{{ number_format($stats['pending']) }}</strong>
                </div>
            </div>
            <div
                class="flex items-center gap-4 p-4 bg-white border shadow-sm min-h-24 rounded-2xl border-slate-200/80 shadow-slate-200/30 sm:p-5">
                <div class="flex items-center justify-center h-11 w-11 shrink-0 rounded-xl bg-emerald-50 text-emerald-600">
                    <i class="fa-solid fa-circle-check"></i>
                </div>
                <div><span
                        class="block text-xs font-bold uppercase tracking-wider text-slate-500">{{ __('Completed') }}</span><strong
                        class="block mt-1 text-xl font-extrabold tracking-tight text-slate-900">{{ number_format($stats['completed']) }}</strong>
                </div>
            </div>
        </section>

        <x-list-filters placeholder="{{ __('Search code, sample, requester or institution') }}" date-label="{{ __('Created') }}"
            :statuses="['parameter_pending' => 'Need Process Parameter', 'completed' => 'Completed']" :filter-keys="['line']">
            <x-list-filter-select name="line" label="{{ __('Production unit') }}" all="{{ __('All units') }}" :options="$lines" />
        </x-list-filters>

        <div data-list-shell>
            <div data-list-scroll>
                <table class="app-data-table" data-list-table>
                    <thead>
                        <tr>
                            <th>{{ __('Test') }}</th>
                            <th>{{ __('Quantity') }}</th>
                            <th>{{ __('Reference Dose') }}</th>
                            <th>{{ __('Production Unit') }}</th>
                            <th>{{ __('Dosimeter') }}</th>
                            <th>{{ __('Status') }}</th>
                            <th>{{ __('Created') }}</th>
                            <th class="text-right">{{ __('Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($tests as $test)
                            @php
                                $isComplete = $test->status === 'completed';
                                $requester = $test->requester_name ?: ($test->requester_organization ?: 'Internal / not specified');
                            @endphp
                            <tr>
                                <td>
                                    <div class="min-w-0">
                                        <span class="rounded-md bg-blue-50 px-2 py-0.5 text-xs font-bold text-blue-700">{{ $test->test_code }}</span>
                                        <p class="mt-1 font-semibold text-slate-900">{{ $test->sample_name }}</p>
                                        <p class="text-xs font-normal text-slate-500">{{ $requester }}</p>
                                    </div>
                                </td>
                                <td>{{ $test->quantity !== null ? \App\Support\NumberFormatter::integer($test->quantity) . ' ' . ($test->unit ?: '') : 'Not specified' }}</td>
                                <td class="whitespace-nowrap">{{ $test->dmin !== null ? \App\Support\NumberFormatter::smart($test->dmin, 4) : '-' }}{{ $test->dmax !== null ? ' – ' . \App\Support\NumberFormatter::smart($test->dmax, 4) : '' }}{{ $test->dmin !== null || $test->dmax !== null ? ' kGy' : '' }}</td>
                                <td>{{ $test->productionLine?->name ?: 'Not set' }}</td>
                                <td>{{ $test->dosimeters->count() ? $test->dosimeters->count() . ' reading(s)' : 'No data' }}</td>
                                <td>
                                    <span class="inline-flex items-center gap-1.5 whitespace-nowrap rounded-full px-2.5 py-1 text-xs font-bold {{ $isComplete ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700' }}">
                                        <i class="fa-solid {{ $isComplete ? 'fa-circle-check' : 'fa-clock' }}" aria-hidden="true"></i>
                                        {{ $isComplete ? 'Completed' : 'Need Parameter' }}
                                    </span>
                                </td>
                                <td class="whitespace-nowrap">{{ $test->created_at?->translatedFormat('d M Y') }}</td>
                                <td>
                                    <div class="flex items-center justify-end gap-2">
                                        @if (!$isComplete)
                                            <a href="{{ route('admin.testing.parameters', $test) }}"
                                                class="inline-flex min-h-9 items-center gap-2 whitespace-nowrap rounded-lg bg-blue-600 px-3 text-xs font-semibold text-white hover:bg-blue-700"><i
                                                    class="fa-solid fa-sliders" aria-hidden="true"></i> {{ __('Process Parameter') }}</a>
                                        @else
                                            <a href="{{ route('admin.testing.report', $test) }}"
                                                class="inline-flex min-h-9 items-center gap-2 whitespace-nowrap rounded-lg bg-blue-600 px-3 text-xs font-semibold text-white hover:bg-blue-700"><i
                                                    class="fa-solid fa-file-lines" aria-hidden="true"></i> {{ __('Open Report') }}</a>
                                        @endif
                                        @php($canEditTest = !$isComplete || \App\Services\SuperadminAccess::isSuperadmin())
                                        @php($canTrashTest = auth('admin')->user()?->role === 'superadmin')
                                        @if ($canEditTest || $canTrashTest)
                                            <x-row-menu label="More actions for {{ $test->test_code }}">
                                                @if ($canEditTest)
                                                    <a role="menuitem" class="row-menu-item" href="{{ route('admin.testing.edit', $test) }}"><i class="fa-solid fa-pen" aria-hidden="true"></i> {{ __('Edit test data') }}</a>
                                                @endif
                                                @if ($canTrashTest)
                                                    <div class="row-menu-divider"></div>
                                                    <form method="POST" action="{{ route('admin.testing.destroy', $test) }}">@csrf @method('DELETE')
                                                        <button type="submit" role="menuitem" class="row-menu-item is-danger"><i class="fa-solid fa-trash" aria-hidden="true"></i> {{ __('Move to Trash') }}</button>
                                                    </form>
                                                @endif
                                            </x-row-menu>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="py-16 text-center">
                                    <i class="fa-solid fa-flask-vial text-2xl text-slate-300" aria-hidden="true"></i>
                                    @if (request()->hasAny(['search', 'status', 'from', 'to', 'line']))
                                        <h3 class="mt-3 text-sm font-bold text-slate-800">{{ __('No tests match these filters') }}</h3>
                                    @else
                                        <h3 class="mt-3 text-sm font-bold text-slate-800">{{ __('No product test yet') }}</h3>
                                        <p class="mx-auto mt-1 max-w-md text-xs leading-5 text-slate-500">{{ __('Create a technical test record for trial, research, dose finding, or Operational Qualification.') }}</p>
                                        <a href="{{ route('admin.testing.create') }}"
                                            class="mt-4 inline-flex min-h-11 items-center gap-2 rounded-xl bg-blue-600 px-4 text-xs font-bold text-white hover:bg-blue-700"><i
                                                class="fa-solid fa-plus" aria-hidden="true"></i> {{ __('Create First Test') }}</a>
                                    @endif
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($tests->hasPages())
                <div data-list-footer>{{ $tests->links() }}</div>
            @endif
        </div>
    </div>
@endsection
