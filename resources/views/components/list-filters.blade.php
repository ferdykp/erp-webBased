@props([
    'placeholder' => 'Search...',
    'statuses' => [],          // [value => label]; empty hides the status filter
    'dates' => true,           // show From/To date range
    'dateLabel' => 'Date',
    'keep' => [],              // query keys to carry over (e.g. a tab)
    'action' => null,
    'searchId' => 'list-search',
    'toggle' => true,
    'filterKeys' => [],        // extra page-specific filter names, counted for Reset
])

@php
    $action ??= url()->current();
    $filterKeys = array_merge(['search', 'status', 'from', 'to'], $filterKeys);
    $activeCount = collect(request()->only($filterKeys))->filter(fn ($v) => filled($v))->count();
    $control = 'h-11 rounded-xl border border-slate-300 bg-white px-3 text-sm text-slate-800 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-100';
@endphp

<form method="GET" action="{{ $action }}" role="search" data-list-filters
    {{ $attributes->merge(['class' => 'flex flex-wrap items-end gap-3 rounded-2xl border border-slate-200 bg-white p-3 shadow-sm']) }}>
    @foreach ($keep as $key)
        @if (filled(request($key)))
            <input type="hidden" name="{{ $key }}" value="{{ request($key) }}">
        @endif
    @endforeach

    <div class="min-w-[min(100%,16rem)] flex-[2_1_16rem]">
        <label for="{{ $searchId }}" class="mb-1 block text-xs font-semibold text-slate-600">{{ __('Search') }}</label>
        <div class="relative">
            <i class="fa-solid fa-magnifying-glass pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-xs text-slate-500" aria-hidden="true"></i>
            <input id="{{ $searchId }}" name="search" type="search" value="{{ request('search') }}" placeholder="{{ __($placeholder) }}"
                maxlength="100" class="{{ $control }} w-full !pl-10">
        </div>
    </div>

    @if ($statuses)
        <x-list-filter-select name="status" label="{{ __('Status') }}" :options="$statuses" all="{{ __('All statuses') }}" />
    @endif

    {{ $slot }}

    @if ($dates)
        <fieldset class="flex min-w-0 flex-[1_1_18rem] gap-2">
            <legend class="sr-only">{{ __($dateLabel) }} {{ __('range') }}</legend>
            <div class="min-w-0 flex-1">
                <label for="{{ $searchId }}-from" class="mb-1 block text-xs font-semibold text-slate-600">{{ __($dateLabel) }} {{ __('from') }}</label>
                <input id="{{ $searchId }}-from" type="date" name="from" value="{{ request('from') }}" class="{{ $control }} w-full" data-autosubmit>
            </div>
            <div class="min-w-0 flex-1">
                <label for="{{ $searchId }}-to" class="mb-1 block text-xs font-semibold text-slate-600">{{ __('to') }}</label>
                <input id="{{ $searchId }}-to" type="date" name="to" value="{{ request('to') }}" class="{{ $control }} w-full" data-autosubmit>
            </div>
        </fieldset>
    @endif

    <div class="flex items-center gap-2">
        <button type="submit" class="h-11 rounded-xl bg-slate-900 px-5 text-sm font-semibold text-white hover:bg-slate-800">{{ __('Apply') }}</button>
        @if ($activeCount)
            <a href="{{ $action }}{{ collect(request()->only($keep))->filter()->isNotEmpty() ? '?'.http_build_query(request()->only($keep)) : '' }}"
                class="inline-flex h-11 items-center gap-1.5 rounded-xl border border-slate-200 px-4 text-sm font-medium text-slate-600 hover:bg-slate-50">
                <i class="fa-solid fa-xmark" aria-hidden="true"></i> {{ __('Reset') }} <span class="rounded-md bg-blue-50 px-1.5 text-xs font-bold text-blue-700">{{ $activeCount }}</span>
            </a>
        @endif
    </div>

    @if ($toggle)
        <x-view-toggle class="ml-auto" />
    @endif
</form>
