@extends('admin.layout.app')

@section('title', __('Profile'))

@section('title', __('My Account'))

@section('content')
    <div class="w-full px-2 py-4 mx-auto space-y-6 sm:px-4 md:px-6 lg:py-8">

        <x-page-header eyebrow="{{ __('Account') }}" title="{{ __('My Profile') }}" description="{{ __('Update your profile and password.') }}" />

        {{-- HEADER PROFILE CARD --}}
        <div class="bg-white border border-slate-100 shadow-sm rounded-2xl sm:rounded-2xl overflow-hidden">

            <div class="px-4 py-6 sm:px-8 sm:py-8">
                <div class="relative flex flex-col items-center justify-between mb-6 sm:flex-row sm:items-end">
                    {{-- Profile Picture --}}
                    <div class="relative group">
                        <div
                            class="w-24 h-24 bg-white p-1.5 sm:p-2 rounded-2xl sm:w-32 sm:h-32 sm:rounded-2xl shadow-xl">
                            <div
                                class="w-full h-full bg-blue-100 rounded-[1rem] sm:rounded-2xl flex items-center justify-center text-3xl sm:text-3xl font-bold text-blue-600 uppercase">
                                {{ substr(auth('admin')->user()->name, 0, 1) }}
                            </div>
                        </div>
                        {{-- Online Status Indicator --}}
                        <div
                            class="absolute w-5 h-5 bg-green-500 border-4 border-white rounded-full bottom-2 right-1 sm:bottom-2 sm:right-2">
                        </div>
                    </div>

                    {{-- Action Buttons --}}
                    @if (in_array(auth('admin')->user()->role, ['superadmin', 'manager']))
                        <div class="flex flex-col w-full gap-3 mt-6 sm:mt-0 sm:w-auto sm:flex-row">
                            <a href="{{ route('admin.profile.profileList') }}"
                                class="flex items-center justify-center px-6 py-3 text-sm font-bold transition-all border text-slate-700 border-slate-100 bg-slate-50 rounded-xl sm:rounded-2xl hover:bg-slate-100 hover:shadow-md">
                                <i class="mr-2 fa-solid fa-list-ul"></i> {{ __('Profile List') }}
                            </a>
                        </div>
                    @endif
                </div>

                {{-- User Basic Info --}}
                <div class="text-center sm:text-left">
                    <h2 class="text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">
                        {{ auth('admin')->user()->name }}</h2>
                    <div class="flex flex-col items-center gap-1 sm:flex-row sm:gap-2">
                        <span
                            class="px-3 py-1 mt-1 text-xs font-bold tracking-wide text-blue-600 uppercase bg-blue-50 rounded-full w-fit">{{ __('Administrator') }}</span>
                        <p class="text-xs italic font-medium text-slate-500">{{ __('ID: #') }}{{ str_pad(auth('admin')->id(), 5, '0', STR_PAD_LEFT) }}</p>
                    </div>
                </div>
            </div>
        </div>

        {{-- ACCOUNT DETAILS GRID --}}
        <div class="grid grid-cols-1 gap-4 sm:gap-6 lg:grid-cols-2">

            {{-- Personal Information Card --}}
            <div
                class="bg-white p-6 sm:p-8 border border-slate-100 shadow-sm rounded-2xl sm:rounded-2xl space-y-6 hover:shadow-md transition-shadow">
                <div class="flex items-center gap-3">
                    <div class="flex items-center justify-center w-10 h-10 bg-blue-50 rounded-xl">
                        <i class="text-blue-600 fa-solid fa-user"></i>
                    </div>
                    <h3 class="text-lg font-bold text-slate-900">{{ __('Informasi Pribadi') }}</h3>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:gap-6">
                    <div class="pb-4 border-b border-slate-50">
                        <label class="text-xs font-bold text-slate-500 uppercase tracking-wide">{{ __('Email Address') }}</label>
                        <p class="mt-1 font-bold break-all text-slate-800">{{ auth('admin')->user()->email }}</p>
                    </div>
                    <div>
                        <label class="text-xs font-bold text-slate-500 uppercase tracking-wide">{{ __('Phone Number') }}</label>
                        <p class="mt-1 font-bold text-slate-800">{{ auth('admin')->user()->phone ?? '+62 812-3456-7890' }}
                        </p>
                    </div>
                </div>
            </div>

            {{-- Security Card --}}
            <div
                class="bg-white p-6 sm:p-8 border border-slate-100 shadow-sm rounded-2xl sm:rounded-2xl space-y-6 hover:shadow-md transition-shadow">
                <div class="flex items-center gap-3">
                    <div class="flex items-center justify-center w-10 h-10 bg-amber-50 rounded-xl">
                        <i class="text-amber-600 fa-solid fa-shield-halved"></i>
                    </div>
                    <h3 class="text-lg font-bold text-slate-900">{{ __('Keamanan') }}</h3>
                </div>

                <div class="space-y-4">
                    <div class="pb-4 border-b border-slate-50">
                        <label class="text-xs font-bold text-slate-500 uppercase tracking-wide">{{ __('Password') }}</label>
                        <div class="flex items-center justify-between mt-1">
                            <p class="font-bold tracking-wide text-slate-800">••••••••••••</p>
                            <span
                                class="text-xs font-bold text-emerald-600 bg-emerald-50 px-2 py-0.5 rounded">{{ __('Secure') }}</span>
                        </div>
                    </div>

                    <div class="pt-2">
                        <a class="inline-flex items-center text-sm font-bold text-blue-600 transition-all hover:text-blue-700 group"
                            href="{{ route('admin.profile.edit', $user->id) }}">
                            {{ __('Edit Profile') }}
                            <i class="ml-2 transition-transform fa-solid fa-arrow-right group-hover:translate-x-1"></i>
                        </a>
                    </div>
                </div>
            </div>

        </div>

        {{-- FOOTER / SYSTEM INFO (Optional) --}}
        <div class="text-center">
            <p class="text-xs font-bold text-slate-300 uppercase tracking-wide">
                {{ __('Last login:') }} {{ now()->translatedFormat('d M Y, H:i') }} {{ __('• Server Time (WIB)') }}
            </p>
        </div>
    </div>
@endsection
