@extends('layouts.master')

@section('content')
    <div class="w-full rounded-2xl border border-slate-200 bg-white px-4 py-6 shadow-sm sm:px-6 sm:py-8 lg:px-8">
        <form action="{{ route('customer.profile.update') }}" method="POST">
            @csrf
            @method('PUT')

            <x-page-header class="mb-8 !border-0 !p-0 !shadow-none" eyebrow="{{ __('Account') }}" title="{{ __('Account Profile') }}" description="{{ __('Update your company information and primary contact.') }}">
                <x-button :href="route('customer.profile')" variant="secondary">{{ __('Cancel') }}</x-button>
                <x-button type="submit">{{ __('Save Changes') }}</x-button>
            </x-page-header>

            <div class="grid grid-cols-1 gap-8 lg:grid-cols-3">

                {{-- Kolom Kiri: Informasi Login & PIC --}}
                <div class="space-y-6 lg:col-span-1">
                    {{-- Section: Akun --}}
                    <div class="p-5 bg-white border border-slate-200 shadow-sm rounded-xl">
                        <h2 class="mb-4 text-xs font-bold tracking-wider text-blue-600 uppercase">{{ __('Informasi Login') }}</h2>
                        <div class="space-y-4">
                            <div class="space-y-1">
                                <label class="text-xs font-bold text-slate-500 uppercase">{{ __('Username') }}</label>
                                <input type="text" name="username" value="{{ old('username', $user->username) }}"
                                    class="w-full px-3 py-2 text-sm transition-all border border-slate-200 rounded-lg outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500">
                            </div>
                            <div class="space-y-1">
                                <label class="text-xs font-bold text-slate-500 uppercase">{{ __('Email Address') }}</label>
                                <input type="email" name="email" value="{{ old('email', $user->email) }}"
                                    class="w-full px-3 py-2 text-sm transition-all border border-slate-200 rounded-lg outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500">
                            </div>
                        </div>
                    </div>

                    {{-- Section: PIC --}}
                    <div class="p-5 bg-white border border-slate-200 shadow-sm rounded-xl">
                        <h2 class="mb-4 text-xs font-bold tracking-wider text-blue-600 uppercase">{{ __('Kontak PIC') }}</h2>
                        <div class="grid grid-cols-1 gap-4">
                            <div class="space-y-1">
                                <label class="text-xs font-bold text-slate-500 uppercase">{{ __('Nama & Jabatan') }}</label>
                                <div class="grid grid-cols-1 gap-2 min-[420px]:grid-cols-2">
                                    <input type="text" name="contact_name" placeholder="{{ __('Nama') }}"
                                        value="{{ old('contact_name', $user->customer->contacts->where('is_primary', true)->first()->name ?? '') }}"
                                        class="w-full px-3 py-2 text-sm border border-slate-200 rounded-lg outline-none focus:border-blue-500">
                                    <input type="text" name="contact_position" placeholder="{{ __('Jabatan') }}"
                                        value="{{ old('contact_position', $user->customer->contacts->where('is_primary', true)->first()->position ?? '') }}"
                                        class="w-full px-3 py-2 text-sm border border-slate-200 rounded-lg outline-none focus:border-blue-500">
                                </div>
                            </div>
                            <div class="space-y-1">
                                <label class="text-xs font-bold text-slate-500 uppercase">{{ __('Telepon / WA') }}</label>
                                <div class="grid grid-cols-1 gap-2 min-[420px]:grid-cols-2">
                                    <input type="text" name="contact_phone" placeholder="{{ __('Telepon') }}"
                                        value="{{ old('contact_phone', $user->customer->contacts->where('is_primary', true)->first()->phone ?? '') }}"
                                        class="w-full px-3 py-2 text-sm border border-slate-200 rounded-lg outline-none focus:border-blue-500">
                                    <input type="text" name="contact_whatsapp" placeholder="{{ __('WhatsApp') }}"
                                        value="{{ old('contact_whatsapp', $user->customer->contacts->where('is_primary', true)->first()->whatsapp ?? '') }}"
                                        class="w-full px-3 py-2 text-sm border border-slate-200 rounded-lg outline-none focus:border-blue-500">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Kolom Kanan: Data Company --}}
                <div class="lg:col-span-2">
                    <div class="h-full p-6 bg-white border border-slate-200 shadow-sm rounded-xl">
                        <h2 class="mb-5 text-xs font-bold tracking-wider text-blue-600 uppercase">{{ __('Data Company') }}</h2>
                        <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                            <div class="space-y-1">
                                <label class="text-xs font-bold text-slate-500 uppercase">{{ __('Nama Company') }}</label>
                                <input type="text" name="company_name"
                                    value="{{ old('company_name', $user->customer->company_name ?? '') }}"
                                    class="w-full px-3 py-2 text-sm border border-slate-200 rounded-lg outline-none focus:border-blue-500">
                            </div>
                            <div class="space-y-1">
                                <label class="text-xs font-bold text-slate-500 uppercase">{{ __('Industri') }}</label>
                                <input type="text" name="industry"
                                    value="{{ old('industry', $user->customer->industry ?? '') }}"
                                    class="w-full px-3 py-2 text-sm border border-slate-200 rounded-lg outline-none focus:border-blue-500">
                            </div>
                            <div class="space-y-1 md:col-span-2">
                                <label class="text-xs font-bold text-slate-500 uppercase">{{ __('Alamat Kantor') }}</label>
                                <textarea name="address_line" rows="3"
                                    class="w-full px-3 py-2 text-sm border border-slate-200 rounded-lg outline-none focus:border-blue-500">{{ old('address_line', $user->customer->addresses->where('type', 'office')->first()->address_line ?? '') }}</textarea>
                            </div>
                            <div class="space-y-1">
                                <label class="text-xs font-bold text-slate-500 uppercase">{{ __('Kota') }}</label>
                                <input type="text" name="city"
                                    value="{{ old('city', $user->customer->addresses->where('type', 'office')->first()->city ?? '') }}"
                                    class="w-full px-3 py-2 text-sm border border-slate-200 rounded-lg outline-none focus:border-blue-500">
                            </div>
                            <div class="space-y-1">
                                <label class="text-xs font-bold text-slate-500 uppercase">{{ __('NPWP') }}</label>
                                <input type="text" name="npwp" value="{{ old('npwp', $user->customer->npwp ?? '') }}"
                                    class="w-full px-3 py-2 text-sm border border-slate-200 rounded-lg outline-none focus:border-blue-500">
                            </div>
                        </div>

                        <div class="pt-6 mt-8 border-t border-slate-100">
                            <button type="button"
                                class="text-xs font-semibold text-red-400 transition-colors hover:text-red-600">
                                {{ __('Delete Akun?') }}
                            </button>
                        </div>
                    </div>
                </div>

            </div>
        </form>
    </div>
@endsection
