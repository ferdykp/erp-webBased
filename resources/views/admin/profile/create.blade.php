@extends('admin.layout.app')

@section('content')
    <div class="w-full px-2 py-4 mx-auto space-y-6 sm:px-4 md:px-6 lg:py-8">

        <a href="{{ route('admin.profile.profileList') }}" class="inline-flex items-center gap-2 text-sm font-semibold text-slate-500 hover:text-slate-900"><i class="fa-solid fa-arrow-left" aria-hidden="true"></i> {{ __('Staff Accounts') }}</a>
        <x-page-header eyebrow="{{ __('Settings & Master Data') }}" title="{{ __('Add New Admin') }}" description="{{ __('Register a new administrator account') }}" />

        <div class="space-y-6">
            {{-- FORM TAMBAH ADMIN --}}
            <form action="{{ route('admin.profile.store') }}" method="POST"
                class="bg-white p-6 sm:p-8 md:p-10 border border-slate-100 shadow-sm rounded-2xl sm:rounded-2xl">
                @csrf

                <div class="flex items-center gap-3 mb-8">
                    <div class="flex items-center justify-center w-10 h-10 text-blue-600 bg-blue-50 rounded-xl">
                        <i class="text-sm fa-solid fa-user-plus"></i>
                    </div>
                    <h4 class="text-lg font-bold text-slate-800">{{ __('New Account Details') }}</h4>
                </div>

                <div class="grid grid-cols-1 gap-5 sm:gap-6 md:grid-cols-2">
                    {{-- Nama --}}
                    <div class="group">
                        <label
                            class="text-xs font-bold text-slate-500 uppercase tracking-wide ml-1 transition-colors group-focus-within:text-blue-600">{{ __('Full Name') }}</label>
                        <input type="text" name="name" value="{{ old('name') }}" required
                            placeholder="Enter full name"
                            class="w-full px-5 py-4 mt-2 font-bold transition-all border-2 border-transparent outline-none text-slate-700 bg-slate-50 rounded-2xl focus:bg-white focus:ring-4 focus:ring-blue-100/50 focus:border-blue-600 placeholder:text-slate-300 placeholder:font-medium">
                        @error('name')
                            <p class="flex items-center gap-1 mt-2 ml-1 text-xs font-bold text-red-500">
                                <i class="fa-solid fa-circle-exclamation"></i> {{ $message }}
                            </p>
                        @enderror
                    </div>

                    {{-- Email --}}
                    <div class="group">
                        <label
                            class="text-xs font-bold text-slate-500 uppercase tracking-wide ml-1 transition-colors group-focus-within:text-blue-600">{{ __('Email Address') }}</label>
                        <input type="email" name="email" value="{{ old('email') }}" required
                            placeholder="admin@example.com"
                            class="w-full px-5 py-4 mt-2 font-bold transition-all border-2 border-transparent outline-none text-slate-700 bg-slate-50 rounded-2xl focus:bg-white focus:ring-4 focus:ring-blue-100/50 focus:border-blue-600 placeholder:text-slate-300 placeholder:font-medium">
                        @error('email')
                            <p class="flex items-center gap-1 mt-2 ml-1 text-xs font-bold text-red-500">
                                <i class="fa-solid fa-circle-exclamation"></i> {{ $message }}
                            </p>
                        @enderror
                    </div>

                    {{-- Password --}}
                    <div class="group">
                        <label
                            class="text-xs font-bold text-slate-500 uppercase tracking-wide ml-1 transition-colors group-focus-within:text-blue-600">{{ __('Password') }}</label>
                        <input type="password" name="password" required minlength="12" placeholder="{{ __('12 characters minimum') }}"
                            class="w-full px-5 py-4 mt-2 font-bold transition-all border-2 border-transparent outline-none text-slate-700 bg-slate-50 rounded-2xl focus:bg-white focus:ring-4 focus:ring-blue-100/50 focus:border-blue-600">
                    </div>

                    {{-- Confirm Password --}}
                    <div class="group">
                        <label
                            class="text-xs font-bold text-slate-500 uppercase tracking-wide ml-1 transition-colors group-focus-within:text-blue-600">{{ __('Confirm Password') }}</label>
                        <input type="password" name="password_confirmation" required minlength="12" placeholder="{{ __('Confirm password') }}"
                            class="w-full px-5 py-4 mt-2 font-bold transition-all border-2 border-transparent outline-none text-slate-700 bg-slate-50 rounded-2xl focus:bg-white focus:ring-4 focus:ring-blue-100/50 focus:border-blue-600">
                    </div>

                    {{-- KOLOM ROLE --}}
                    <div class="md:col-span-2 group">
                        <label
                            class="text-xs font-bold text-slate-500 uppercase tracking-wide ml-1 transition-colors group-focus-within:text-blue-600">{{ __('Akses Role') }}</label>
                        <div class="relative">
                            <select name="role" required
                                class="w-full px-5 py-4 mt-2 font-bold transition-all border-2 border-transparent outline-none appearance-none text-slate-700 bg-slate-50 rounded-2xl focus:bg-white focus:ring-4 focus:ring-blue-100/50 focus:border-blue-600">
                                <option value="" disabled selected>{{ __('Select staff role') }}</option>
                                <option value="superadmin" {{ old('role') == 'superadmin' ? 'selected' : '' }}>{{ __('Superadmin (Full Access)') }}</option>
                                <option value="manager" {{ old('role') == 'manager' ? 'selected' : '' }}>{{ __('Manager (Business & Reports)') }}</option>
                                <option value="cargo_admin" {{ old('role') == 'cargo_admin' ? 'selected' : '' }}>{{ __('Admin Cargo (Order Management)') }}</option>
                                <option value="production" {{ old('role') == 'production' ? 'selected' : '' }}>{{ __('Staff Production (Operations)') }}</option>
                            </select>
                            <div class="absolute inset-y-0 flex items-center mt-2 pointer-events-none right-5">
                                <i class="text-xs fa-solid fa-chevron-down text-slate-500"></i>
                            </div>
                        </div>
                        @error('role')
                            <p class="flex items-center gap-1 mt-2 ml-1 text-xs font-bold text-red-500">
                                <i class="fa-solid fa-circle-exclamation"></i> {{ $message }}
                            </p>
                        @enderror
                    </div>
                </div>

                {{-- BUTTONS --}}
                <div class="flex flex-col-reverse gap-4 pt-10 sm:flex-row sm:items-center">
                    <a href="{{ route('admin.profile') }}"
                        class="flex items-center justify-center px-8 py-4 text-sm font-bold tracking-wide uppercase transition-all text-slate-500 hover:text-slate-600">
                        {{ __('Cancel') }}
                    </a>
                    <button type="submit"
                        class="flex-1 px-10 py-4 text-sm font-bold tracking-wide text-white uppercase transition-all bg-blue-600 shadow-xl sm:flex-none shadow-blue-100 rounded-2xl hover:bg-blue-700 active:scale-95">
                        {{ __('Daftarkan Admin') }}
                    </button>
                </div>
            </form>
        </div>

        {{-- INFO FOOTER --}}
        <div class="text-center">
            <p class="text-xs font-bold text-slate-500 uppercase tracking-wide">
                {{ __('Make sure the data is valid and follows company procedure') }}
            </p>
        </div>
    </div>
@endsection
