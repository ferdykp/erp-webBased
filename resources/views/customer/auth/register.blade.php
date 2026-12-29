@extends('layouts.master')

@section('title', 'Customer Register')

@section('content')

    <section
        class="min-h-screen flex items-center justify-center bg-gradient-to-br from-[#0f2027] via-[#203a43] to-[#2c5364] px-4 py-10">

        <div class="w-full max-w-md p-8 bg-white shadow-2xl rounded-3xl">

            {{-- HEADER --}}
            <div class="mb-8 text-center">
                <h2 class="text-2xl font-bold text-slate-800">
                    {{ __('Create Account') }}
                </h2>
                <p class="mt-1 text-sm text-slate-500">
                    {{ __('Register to start booking services') }}
                </p>
            </div>

            {{-- ERROR MESSAGE --}}

            {{-- FORM --}}
            <form method="POST" action="{{ route('customer.register') }}" class="space-y-5">
                @csrf

                {{-- Full Name --}}
                <div>
                    <label class="block mb-2 text-sm font-medium text-slate-700">
                        {{ __('Full Name') }}
                    </label>
                    <input type="text" name="name" value="{{ old('name') }}" required
                        class="w-full px-4 py-3 transition border border-slate-300 rounded-xl focus:ring-2 focus:ring-blue-600 focus:outline-none"
                        placeholder="{{ __('Enter your full name') }}">
                </div>

                {{-- Email --}}
                <div>
                    <label class="block mb-2 text-sm font-medium text-slate-700">
                        {{ __('Email Address') }}
                    </label>
                    <input type="email" name="email" value="{{ old('email') }}" required
                        class="w-full px-4 py-3 transition border border-slate-300 rounded-xl focus:ring-2 focus:ring-blue-600 focus:outline-none"
                        placeholder="{{ __('Enter your email') }}">
                </div>

                {{-- Password --}}
                <div>
                    <label class="block mb-2 text-sm font-medium text-slate-700">
                        {{ __('Password') }}
                    </label>
                    <input type="password" name="password" required minlength="12"
                        class="w-full px-4 py-3 transition border border-slate-300 rounded-xl focus:ring-2 focus:ring-blue-600 focus:outline-none"
                        placeholder="{{ __('Minimum 12 characters') }}">
                </div>

                {{-- Confirm Password --}}
                <div>
                    <label class="block mb-2 text-sm font-medium text-slate-700">
                        {{ __('Confirm Password') }}
                    </label>
                    <input type="password" name="password_confirmation" required minlength="12"
                        class="w-full px-4 py-3 transition border border-slate-300 rounded-xl focus:ring-2 focus:ring-blue-600 focus:outline-none"
                        placeholder="{{ __('Re-enter password') }}">
                </div>

                {{-- BUTTON --}}
                <div class="pt-2">
                    <button type="submit"
                        class="w-full py-3 font-semibold text-white transition shadow-lg rounded-xl bg-gradient-to-r from-blue-600 to-blue-800 hover:from-blue-700 hover:to-blue-900">
                        {{ __('Register') }}
                    </button>
                </div>

            </form>

            {{-- FOOTER --}}
            <p class="mt-6 text-sm text-center text-slate-500">
                {{ __('Already have an account?') }}
                <a href="{{ route('customer.login') }}" class="font-semibold text-blue-600 hover:underline">
                    {{ __('Login here') }}
                </a>
            </p>

        </div>

    </section>

@endsection
