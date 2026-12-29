@extends('admin.layout.app')

@section('title', __('Process Parameter'))

@section('content')
    <div class="w-full space-y-5 sm:space-y-6">
        <div class="page-heading-card flex flex-col gap-4 sm:flex-row sm:justify-between">
            <div>
                <a href="{{ route('admin.testing.index') }}"
                    class="inline-flex items-center gap-2 text-xs font-semibold transition-colors text-slate-500 hover:text-blue-600"><i
                        class="fa-solid fa-arrow-left"></i> {{ __('Product Testing') }}</a>
                <div class="flex items-start gap-4 mt-3">
                    <div
                        class="items-center justify-center hidden w-12 h-12 text-lg text-blue-600 border border-blue-100 shrink-0 rounded-xl bg-blue-50 sm:flex">
                        <i class="fa-solid fa-sliders"></i>
                    </div>
                    <div>
                        <p class="text-xs font-extrabold uppercase tracking-wide text-blue-600">
                            {{ $test->test_code }}</p>
                        <h1 class="mt-1 text-2xl font-extrabold tracking-tight text-slate-950 sm:text-3xl">{{ __('Process Parameter') }}
                        </h1>
                        <p class="max-w-3xl mt-2 text-sm leading-6 text-slate-500">{{ __('Enter the actual irradiation setup for this test. No check-in, pallet, porter or warehouse placement.') }}</p>
                    </div>
                </div>
            </div>
        </div>

        <div
            class="flex items-center px-4 py-3 overflow-x-auto bg-white border shadow-sm rounded-2xl border-slate-200 sm:px-5">
            <div class="flex shrink-0 items-center gap-2.5 text-slate-700">
                <span
                    class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full border border-emerald-500 bg-emerald-500 text-xs font-bold text-white"><i
                        class="fa-solid fa-check"></i></span>
                <div><b class="block text-xs font-bold text-slate-700">{{ __('Test Data') }}</b><small
                        class="mt-0.5 hidden text-xs text-slate-500 sm:block">{{ __('Saved') }}</small></div>
            </div>
            <div class="flex-1 h-px mx-3 min-w-8 bg-emerald-300 sm:mx-5"></div>
            <div class="flex shrink-0 items-center gap-2.5 text-slate-900">
                <span
                    class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full border border-blue-600 bg-blue-600 text-xs font-bold text-white">2</span>
                <div><b class="block text-xs font-bold text-slate-900">{{ __('Process Parameter') }}</b><small
                        class="mt-0.5 hidden text-xs text-slate-500 sm:block">{{ __('Irradiation setting') }}</small></div>
            </div>
            <div class="flex-1 h-px mx-3 min-w-8 bg-slate-200 sm:mx-5"></div>
            <div class="flex shrink-0 items-center gap-2.5 text-slate-500">
                <span
                    class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full border border-slate-200 bg-slate-50 text-xs font-bold">3</span>
                <div><b class="block text-xs font-bold text-slate-500">{{ __('Report') }}</b><small
                        class="mt-0.5 hidden text-xs text-slate-500 sm:block">{{ __('Absorbance & result') }}</small></div>
            </div>
        </div>

        <div
            class="grid grid-cols-1 gap-5 xl:grid-cols-[320px_minmax(0,1fr)] 2xl:grid-cols-[360px_minmax(0,1fr)] 3xl:grid-cols-[380px_minmax(0,1fr)] 3xl:gap-7">
            <aside
                class="p-5 bg-white border shadow-sm h-fit rounded-2xl border-slate-200/80 shadow-slate-200/30 sm:p-6 xl:sticky xl:top-24">
                <div class="flex items-start justify-between gap-4 mb-4">
                    <div>
                        <p class="text-xs font-extrabold uppercase tracking-wide text-blue-600">{{ __('Test Summary') }}</p>
                        <h2 class="mt-1 text-base font-bold tracking-tight text-slate-900 sm:text-lg">
                            {{ $test->sample_name }}</h2>
                    </div>
                </div>
                <dl class="divide-y divide-slate-100">
                    <div class="flex items-start justify-between gap-4 py-3">
                        <dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('Requester') }}</dt>
                        <dd class="max-w-[58%] text-right text-xs font-semibold text-slate-700">
                            {{ $test->requester_name ?: 'Internal / not specified' }}</dd>
                    </div>
                    <div class="flex items-start justify-between gap-4 py-3">
                        <dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('Institution') }}</dt>
                        <dd class="max-w-[58%] text-right text-xs font-semibold text-slate-700">
                            {{ $test->requester_organization ?: '-' }}</dd>
                    </div>
                    <div class="flex items-start justify-between gap-4 py-3">
                        <dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('Quantity') }}</dt>
                        <dd class="max-w-[58%] text-right text-xs font-semibold text-slate-700">
                            {{ $test->quantity !== null ? \App\Support\NumberFormatter::integer($test->quantity) . ' ' . ($test->unit ?: '') : '-' }}
                        </dd>
                    </div>
                    <div class="flex items-start justify-between gap-4 py-3">
                        <dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('Reference Dose') }}</dt>
                        <dd class="max-w-[58%] text-right text-xs font-semibold text-slate-700">
                            {{ $test->dmin !== null ? \App\Support\NumberFormatter::smart($test->dmin, 4) : '-' }}{{ $test->dmax !== null ? ' – ' . \App\Support\NumberFormatter::smart($test->dmax, 4) : '' }}{{ $test->dmin !== null || $test->dmax !== null ? ' kGy' : '' }}
                        </dd>
                    </div>
                    <div class="flex items-start justify-between gap-4 py-3">
                        <dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('Dimension') }}</dt>
                        <dd class="max-w-[58%] text-right text-xs font-semibold text-slate-700">
                            {{ $test->dimension_label }}</dd>
                    </div>
                </dl>
                <a href="{{ route('admin.testing.edit', $test) }}"
                    class="mt-5 inline-flex min-h-11 w-full items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-xs font-bold text-slate-700 transition hover:border-slate-300 hover:bg-slate-50 active:scale-[0.99]"><i
                        class="fa-solid fa-pen"></i> {{ __('Edit Test Data') }}</a>
            </aside>

            <form method="POST" action="{{ route('admin.testing.parameters.update', $test) }}" class="space-y-5"
                x-data="{ loadingMode: @js(old('loading_mode', in_array($test->loading_mode, ['single-side', 'double-side']) ? $test->loading_mode : ($test->loading_mode ? 'custom' : ''))) }">
                @csrf
                @method('PUT')

                <section class="p-5 bg-white border shadow-sm rounded-2xl border-slate-200/80 shadow-slate-200/30 sm:p-6">
                    <div class="flex items-start justify-between gap-4 mb-5">
                        <div>
                            <p class="text-xs font-extrabold uppercase tracking-wide text-blue-600">{{ __('Machine Setup') }}</p>
                            <h2 class="mt-1 text-base font-bold tracking-tight text-slate-900 sm:text-lg">{{ __('Irradiation Process Parameter') }}</h2>
                            <p class="mt-1.5 max-w-3xl text-xs leading-5 text-slate-500">{{ __('Production unit, beam speed and loading mode are required. Target dose may be left empty when the test aims to find the dose.') }}</p>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 gap-4 md:grid-cols-2 md:gap-5 2xl:grid-cols-3">
                        <label class="block min-w-0 md:col-span-2 2xl:col-span-3">
                            <span class="mb-2 block text-xs font-bold uppercase tracking-[0.11em] text-slate-500">{{ __('E-Beam Unit / Production Line') }} <em class="not-italic text-rose-500">*</em></span>
                            <select name="production_line_id" required
                                class="w-full min-w-0 cursor-pointer rounded-xl border border-slate-200 bg-white px-3.5 py-3 pr-9 text-base font-medium text-slate-800 outline-none hover:border-slate-300 focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10 sm:text-sm">
                                <option value="">{{ __('Select unit / machine') }}</option>
                                @foreach ($productionLines as $line)
                                    <option value="{{ $line->id }}" @selected(old('production_line_id', $test->production_line_id) == $line->id)>{{ $line->name }}
                                    </option>
                                @endforeach
                            </select>
                        </label>

                        <label class="block min-w-0">
                            <span class="mb-2 block text-xs font-bold uppercase tracking-[0.11em] text-slate-500">{{ __('Beam Speed (m/s)') }} <em class="not-italic text-rose-500">*</em></span>
                            <input type="number" min="0.0001" step="0.0001" name="beam_speed" required
                                value="{{ old('beam_speed', $test->beam_speed !== null ? \App\Support\NumberFormatter::smart($test->beam_speed, 4) : '') }}"
                                class="w-full min-w-0 rounded-xl border border-slate-200 bg-white px-3.5 py-3 text-base font-medium text-slate-800 outline-none placeholder:text-slate-300 hover:border-slate-300 focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10 sm:text-sm"
                                placeholder="e.g. 0.3500">
                        </label>

                        <label class="block min-w-0">
                            <span class="mb-2 block text-xs font-bold uppercase tracking-[0.11em] text-slate-500">{{ __('Target Dose (kGy)') }}</span>
                            <input type="number" min="0" step="0.0001" name="target_dose"
                                value="{{ old('target_dose', $test->target_dose !== null ? \App\Support\NumberFormatter::smart($test->target_dose, 4) : '') }}"
                                class="w-full min-w-0 rounded-xl border border-slate-200 bg-white px-3.5 py-3 text-base font-medium text-slate-800 outline-none placeholder:text-slate-300 hover:border-slate-300 focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10 sm:text-sm"
                                placeholder="{{ __('Optional for dose finding test') }}">
                        </label>

                        <label class="block min-w-0">
                            <span
                                class="mb-2 block text-xs font-bold uppercase tracking-[0.11em] text-slate-500">{{ __('Loading Mode') }} <em class="not-italic text-rose-500">*</em></span>
                            <select name="loading_mode" x-model="loadingMode" required
                                class="w-full min-w-0 cursor-pointer rounded-xl border border-slate-200 bg-white px-3.5 py-3 pr-9 text-base font-medium text-slate-800 outline-none hover:border-slate-300 focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10 sm:text-sm">
                                <option value="">{{ __('Select loading mode') }}</option>
                                <option value="single-side">{{ __('Single Side') }}</option>
                                <option value="double-side">{{ __('Double Side') }}</option>
                                <option value="custom">{{ __('Custom') }}</option>
                            </select>
                        </label>

                        <label class="block min-w-0" x-cloak x-show="loadingMode === 'custom'" x-transition.opacity>
                            <span
                                class="mb-2 block text-xs font-bold uppercase tracking-[0.11em] text-slate-500">{{ __('Custom Loading Mode') }} <em class="not-italic text-rose-500">*</em></span>
                            <input name="custom_loading_mode"
                                value="{{ old('custom_loading_mode', !in_array($test->loading_mode, ['single-side', 'double-side']) ? $test->loading_mode : '') }}"
                                class="w-full min-w-0 rounded-xl border border-slate-200 bg-white px-3.5 py-3 text-base font-medium text-slate-800 outline-none placeholder:text-slate-300 hover:border-slate-300 focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10 sm:text-sm"
                                placeholder="{{ __('Describe loading mode') }}">
                        </label>

                        <label class="block min-w-0">
                            <span
                                class="mb-2 block text-xs font-bold uppercase tracking-[0.11em] text-slate-500">{{ __('Frequency (Hz)') }} <em class="not-italic text-rose-500">*</em></span>
                            <input type="number" min="0" step="0.0001" name="freq" required
                                value="{{ old('freq', $test->freq !== null ? \App\Support\NumberFormatter::smart($test->freq, 4) : '') }}"
                                class="w-full min-w-0 rounded-xl border border-slate-200 bg-white px-3.5 py-3 text-base font-medium text-slate-800 outline-none placeholder:text-slate-300 hover:border-slate-300 focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10 sm:text-sm"
                                placeholder="e.g. 20">
                        </label>

                        <label class="block min-w-0">
                            <span class="mb-2 block text-xs font-bold uppercase tracking-[0.11em] text-slate-500">{{ __('Scan Gear') }} <em class="not-italic text-rose-500">*</em></span>
                            <input type="number" min="0" step="0.0001" name="scan_gear" required
                                value="{{ old('scan_gear', $test->scan_gear !== null ? \App\Support\NumberFormatter::smart($test->scan_gear, 4) : '') }}"
                                class="w-full min-w-0 rounded-xl border border-slate-200 bg-white px-3.5 py-3 text-base font-medium text-slate-800 outline-none placeholder:text-slate-300 hover:border-slate-300 focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10 sm:text-sm"
                                placeholder="e.g. 1">
                        </label>
                    </div>
                </section>

                <section class="p-5 bg-white border shadow-sm rounded-2xl border-slate-200/80 shadow-slate-200/30 sm:p-6">
                    <div class="flex items-start justify-between gap-4 mb-5">
                        <div>
                            <p class="text-xs font-extrabold uppercase tracking-wide text-blue-600">{{ __('Process Notes') }}
                            </p>
                            <h2 class="mt-1 text-base font-bold tracking-tight text-slate-900 sm:text-lg">{{ __('Run Notes') }}</h2>
                            <p class="mt-1.5 max-w-3xl text-xs leading-5 text-slate-500">{{ __('Optional notes for setup deviations, observations, or special conditions during the test.') }}</p>
                        </div>
                    </div>
                    <textarea name="process_notes" rows="5"
                        class="w-full min-w-0 resize-y rounded-xl border border-slate-200 bg-white px-3.5 py-3 text-base font-medium text-slate-800 outline-none placeholder:text-slate-300 hover:border-slate-300 focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10 sm:text-sm"
                        placeholder="{{ __('Optional process notes...') }}">{{ old('process_notes', $test->process_notes) }}</textarea>
                </section>

                <div
                    class="flex flex-col gap-4 p-4 bg-white border shadow-sm rounded-2xl border-slate-200 sm:flex-row sm:items-center sm:justify-between">
                    <div class="text-xs text-slate-500"><i
                            class="fa-solid fa-circle-check mr-1.5 text-emerald-500"></i>{{ __('Saving this step marks the product test as completed and opens the report.') }}</div>
                    <div class="flex w-full flex-col-reverse gap-2.5 sm:w-auto sm:flex-row">
                        <a href="{{ route('admin.testing.edit', $test) }}"
                            class="inline-flex min-h-11 items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-xs font-bold text-slate-700 transition hover:border-slate-300 hover:bg-slate-50 active:scale-[0.99]"><i
                                class="fa-solid fa-arrow-left"></i> {{ __('Back') }}</a>
                        <button
                            class="inline-flex min-h-11 items-center justify-center gap-2 rounded-xl bg-blue-600 px-4 py-2.5 text-xs font-bold text-white shadow-sm shadow-blue-200 transition hover:bg-blue-700 active:scale-[0.99]">{{ __('Finish Test & Open Report') }} <i class="fa-solid fa-arrow-right"></i></button>
                    </div>
                </div>
            </form>
        </div>
    </div>
@endsection
