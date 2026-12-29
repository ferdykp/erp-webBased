@extends('layouts.master')

@section('content')
    <div class="mx-auto w-full max-w-7xl space-y-6 3xl:max-w-[1600px]">
        <x-page-header eyebrow="{{ __('Account') }}" title="{{ __('My Profile') }}" description="{{ __('Your login details and company information.') }}">
            <x-button :href="route('customer.profile.edit')" icon="fa-pen-to-square" variant="secondary">{{ __('Edit Profile') }}</x-button>
        </x-page-header>

        {{-- HEADER PROFILE --}}
        <div class="bg-white border border-slate-100 shadow-sm rounded-2xl overflow-hidden">
            <div class="px-8 py-8">
                <div class="relative flex items-end justify-between mb-6">
                    <div class="relative">
                        <div class="w-32 h-32 bg-white p-2 rounded-2xl shadow-xl">
                            <div
                                class="w-full h-full bg-blue-100 rounded-2xl flex items-center justify-center text-3xl font-bold text-blue-600">
                                {{-- Perbaikan: Delete ('customer') dan gunakan null-safe operator --}}
                                {{ substr(auth('customer')->user()->username ?? 'U', 0, 1) }}
                                {{-- {{ auth('customer')->user()->username ?? '-' }} --}}
                            </div>
                        </div>
                        <div class="absolute w-6 h-6 bg-green-500 border-4 border-white rounded-full bottom-2 right-2"></div>
                    </div>
                </div>

                <div>
                    {{-- Perbaikan: Delete ('customer') --}}
                    <h2 class="text-3xl font-bold tracking-tight text-slate-900">{{ auth('customer')->user()->username ?? '-' }}</h2>
                    <p class="italic font-medium text-slate-500">{{ __('Customer ID: #') }}{{ str_pad(auth('customer')->id(), 5, '0', STR_PAD_LEFT) }}</p>
                </div>
            </div>
        </div>

        {{-- ACCOUNT DETAILS --}}
        <div class="grid grid-cols-1 gap-5 md:grid-cols-2 2xl:gap-6">
            <div class="bg-white p-8 border border-slate-100 shadow-sm rounded-2xl space-y-6">
                <h3 class="flex items-center gap-2 text-lg font-bold text-slate-900">
                    <i class="text-blue-600 fa-solid fa-user"></i> {{ __('Informasi Pribadi') }}
                </h3>
                <div class="space-y-4">
                    <div>
                        <label class="text-xs font-bold text-slate-500 uppercase tracking-wide">{{ __('Email Address') }}</label>
                        {{-- Perbaikan: Delete ('customer') --}}
                        <p class="mt-1 font-bold text-slate-800">{{ auth('customer')->user()->email ?? '-' }}</p>
                    </div>
                    <div>
                        <label class="text-xs font-bold text-slate-500 uppercase tracking-wide">{{ __('Phone Number') }}</label>
                        {{-- Perbaikan: Delete ('customer') --}}
                        <p class="mt-1 font-bold text-slate-800">{{ auth('customer')->user()->phone ?? '+62 812-3456-7890' }}
                        </p>
                    </div>
                </div>
            </div>

            <div class="bg-white p-8 border border-slate-100 shadow-sm rounded-2xl space-y-6">
                <h3 class="flex items-center gap-2 text-lg font-bold text-slate-900">
                    <i class="text-blue-600 fa-solid fa-shield-halved"></i> {{ __('Keamanan') }}
                </h3>
                <div class="space-y-4">
                    <div>
                        <label class="text-xs font-bold text-slate-500 uppercase tracking-wide">{{ __('Password') }}</label>
                        <p class="mt-1 font-bold text-slate-800">••••••••••••</p>
                    </div>
                    <button class="text-sm font-bold text-blue-600 hover:text-blue-700">Ganti Password &rarr;</button>
                </div>
            </div>
        </div>
    </div>
@endsection
