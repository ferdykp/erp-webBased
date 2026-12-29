<div {{ $attributes->merge(['class' => 'inline-flex shrink-0 rounded-xl border border-slate-200 bg-slate-50 p-1']) }} role="group" aria-label="{{ __('Display as') }}">
    @foreach (['table' => ['fa-table-list', 'Table'], 'card' => ['fa-grip', 'Cards']] as $view => [$icon, $label])
        <button type="button" data-list-view-toggle="{{ $view }}" aria-pressed="false" data-compact
            class="inline-flex min-h-9 items-center gap-2 rounded-lg px-3 text-xs font-semibold text-slate-600 transition-colors hover:text-slate-900 aria-pressed:bg-white aria-pressed:text-blue-700 aria-pressed:shadow-sm">
            <i class="fa-solid {{ $icon }}" aria-hidden="true"></i><span>{{ __($label) }}</span>
        </button>
    @endforeach
</div>
