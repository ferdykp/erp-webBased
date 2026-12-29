@props(['name', 'label', 'options' => [], 'all' => 'All'])

<div class="flex-[1_1_10rem]">
    <label for="filter-{{ $name }}" class="mb-1 block text-xs font-semibold text-slate-600">{{ __($label) }}</label>
    <select id="filter-{{ $name }}" name="{{ $name }}" data-autosubmit
        class="h-11 w-full rounded-xl border border-slate-300 bg-white px-3 text-sm text-slate-800 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-100">
        <option value="">{{ __($all) }}</option>
        @foreach ($options as $value => $text)
            <option value="{{ $value }}" @selected((string) request($name) === (string) $value)>{{ __($text) }}</option>
        @endforeach
    </select>
</div>
