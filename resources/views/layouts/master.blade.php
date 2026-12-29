<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full bg-slate-50">
@include('layouts.head')
@stack('head')

<body data-app-ui="{{ request()->routeIs('customer.booking.create') ? 'protected' : 'standard' }}" class="min-h-[100dvh] font-sans antialiased text-slate-900" x-data="{ sidebarOpen: false, sidebarCollapsed: localStorage.getItem('beamCustom.sidebarCollapsed') === 'true' }" @keydown.escape.window="sidebarOpen = false">
    @php $plainPage = request()->routeIs(['landing', 'customer.login', 'customer.register', 'admin.login']); @endphp

    @if($plainPage)
        <x-locale-switch class="fixed right-4 top-4 z-50 shadow-sm" />
        @yield('content')
    @else
        <div class="flex min-h-[100dvh] bg-slate-50 lg:h-[100dvh] lg:overflow-hidden">
            @include('layouts.aside')
            <div class="flex min-w-0 flex-1 flex-col lg:h-[100dvh] lg:overflow-hidden">
                @include('layouts.navbar')
                <main data-app-scroll data-page-main class="relative flex-1 overflow-y-auto">
                    @include('shared.page-navigation-skeleton')
                    <div data-page-content class="mx-auto min-h-[calc(100dvh-8rem)] w-full max-w-none px-[clamp(0.75rem,1.25vw,2rem)] py-[clamp(1rem,1.25vw,2rem)]">
                        @yield('content')
                    </div>
                    <footer class="border-t border-slate-200 bg-white py-5 text-center text-xs text-slate-500">
                        &copy; {{ date('Y') }} {{ __('BeamCustom · Customer Portal') }}
                    </footer>
                </main>
            </div>
            <div x-cloak x-show="sidebarOpen" x-transition.opacity @click="sidebarOpen = false" class="fixed inset-0 z-40 bg-slate-950/45 backdrop-blur-[2px] lg:hidden"></div>
        </div>
    @endif

    @include('layouts.notif')
    @stack('scripts')
</body>
</html>
