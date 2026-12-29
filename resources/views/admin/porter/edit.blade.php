@extends('admin.layout.app')
@section('title', __('Edit Porter'))

@section('content')
    <div class="w-full space-y-6 pb-16">

        <a href="{{ route('admin.porter.index') }}" class="inline-flex items-center gap-2 text-sm font-semibold text-slate-500 hover:text-slate-900"><i class="fa-solid fa-arrow-left" aria-hidden="true"></i> {{ __('Porters') }}</a>
        <x-page-header eyebrow="{{ __('Warehouse staff') }}" title="{{ __('Edit Porter') }}" description="{{ __('Update contact details and availability.') }}" />

        {{-- FORM CARD --}}
        <div class="p-6 overflow-hidden bg-white border shadow-sm border-slate-200/70 rounded-2xl sm:p-8">
            <form action="{{ route('admin.porter.update', $porter->id) }}" method="POST" class="grid gap-6 md:grid-cols-2">
                @csrf
                @method('PUT')

                {{-- Input: Name --}}
                <div class="space-y-1.5">
                    <label for="name" class="block text-xs font-bold text-slate-500 uppercase tracking-wider">
                        {{ __('Full Name') }} <span class="text-rose-500">*</span>
                    </label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 flex items-center pl-3.5 pointer-events-none">
                            <i class="fa-solid fa-user text-slate-500 text-xs"></i>
                        </span>
                        <input type="text" name="name" id="name" value="{{ old('name', $porter->name) }}"
                            required placeholder="{{ __('e.g., John Doe') }}"
                            class="w-full pl-9 pr-4 py-2 text-xs font-semibold border rounded-xl bg-white focus:outline-none focus:ring-2 focus:ring-blue-500/10 focus:border-blue-500 transition-all shadow-2xs @error('name') border-rose-400 bg-rose-50/10 focus:ring-rose-500/10 @else border-slate-200 @enderror">
                    </div>
                    @error('name')
                        <p class="text-xs text-rose-500 font-medium">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Input: Phone --}}
                <div class="space-y-1.5">
                    <label for="phone" class="block text-xs font-bold text-slate-500 uppercase tracking-wider">
                        {{ __('Phone Number') }}
                    </label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 flex items-center pl-3.5 pointer-events-none">
                            <i class="fa-solid fa-phone text-slate-500 text-xs"></i>
                        </span>
                        <input type="text" name="phone" id="phone" value="{{ old('phone', $porter->phone) }}"
                            placeholder="{{ __('e.g. +628123456789') }}"
                            class="w-full pl-9 pr-4 py-2 text-xs font-mono font-semibold border rounded-xl bg-white focus:outline-none focus:ring-2 focus:ring-blue-500/10 focus:border-blue-500 transition-all shadow-2xs @error('phone') border-rose-400 bg-rose-50/10 focus:ring-rose-500/10 @else border-slate-200 @enderror">
                    </div>
                    @error('phone')
                        <p class="text-xs text-rose-500 font-medium">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Checkbox Toggle: Active Status --}}
                <div class="p-4 bg-slate-50/60 border border-slate-100 rounded-xl flex items-start gap-3.5 group md:col-span-2">
                    <div class="flex items-center h-5 mt-0.5">
                        <input type="hidden" name="is_active" value="0">
                        <input id="is_active" name="is_active" type="checkbox" value="1"
                            {{ old('is_active', $porter->is_active) ? 'checked' : '' }}
                            class="w-4 h-4 text-blue-600 bg-white rounded border-slate-300 focus:ring-blue-500/20 focus:ring-offset-0">
                    </div>
                    <div>
                        <label for="is_active" class="block text-xs font-bold cursor-pointer select-none text-slate-700">
                            {{ __('Active Operational Status') }}
                        </label>
                        <p class="text-xs text-slate-500 leading-normal mt-0.5">
                            {{ __('Toggle whether this operator is actively available to accept staging manifests or temporarily blacklisted/suspended due to maintenance leave.') }}
                        </p>
                    </div>
                </div>

                {{-- FORM ACTIONS --}}
                <div class="flex items-center justify-end gap-3 pt-6 border-t border-slate-100 md:col-span-2">
                    <a href="{{ route('admin.porter.index') }}"
                        class="px-4 py-2 text-xs font-bold transition-colors bg-white border text-slate-600 border-slate-200 rounded-xl hover:bg-slate-50 shadow-2xs">
                        {{ __('Cancel') }}
                    </a>
                    <button type="submit"
                        class="px-4 py-2 text-xs font-bold text-white bg-blue-600 hover:bg-blue-700 active:scale-[0.98] rounded-xl shadow-sm transition-all">
                        {{ __('Update Ledger Record') }}
                    </button>
                </div>
            </form>
        </div>
    </div>
@endsection
