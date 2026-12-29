<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full bg-slate-50">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="color-scheme" content="light">
    <script>try { if (sessionStorage.getItem('beamCustom.navigationPending') === 'true') document.documentElement.classList.add('navigation-entering'); document.documentElement.classList.toggle('sidebar-collapsed', localStorage.getItem('beamCustom.sidebarCollapsed') === 'true'); var v = localStorage.getItem('beamCustom.listView'); document.documentElement.dataset.listView = v === 'table' || v === 'card' ? v : (matchMedia('(max-width: 767px)').matches ? 'card' : 'table'); } catch (_) {}</script>
    <title>@yield('title') · BeamCustom</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <script>
        window.formatSmartNumber = function (value, maxDecimals = 6, fallback = '-') {
            if (value === null || value === undefined || value === '') return fallback;
            const number = Number(value);
            if (!Number.isFinite(number)) return fallback;
            const decimals = Math.max(0, Math.min(Number(maxDecimals) || 0, 12));
            return new Intl.NumberFormat('en-US', {
                useGrouping: false,
                minimumFractionDigits: 0,
                maximumFractionDigits: decimals,
            }).format(number);
        };
    </script>
    <style>[x-cloak]{display:none!important}@media(max-width:1023px){[data-app-sidebar]:not(.sidebar-visible){visibility:hidden;transform:translateX(-100%)}}</style>
    <script>window.appI18n = {{ \Illuminate\Support\Js::from([
        'trashTitle' => __('Move to Trash'), 'trashButton' => __('Move to Trash'), 'confirmTitle' => __('Confirm Action'),
        'confirmButton' => __('Confirm'), 'cancel' => __('Cancel'), 'loadFailed' => __('Unable to load data. Try again or reload the page.'),
        'trashMessage' => __('Move this record to Trash? Its history will be retained. Active operational records remain protected.'),
        'receivingLoadFailed' => __('Receiving could not be loaded. Reload the page or contact an administrator.'),
        'occupied' => __('Occupied'), 'shared' => __('shared'), 'empty' => __('Empty'),
        'noLocations' => __('No warehouse locations exist. Add a line and slot first.'),
        'verifyReceiving' => __('Verify the received quantity and pallet plan.'),
        'completeReceiving' => __('Complete quantity verification, locations, staff and confirmation.'),
    ]) }};</script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('styles')
</head>
<body data-app-ui="{{ request()->routeIs('admin.bookings.create', 'admin.bookings.edit') ? 'protected' : 'standard' }}" class="min-h-[100dvh] overflow-x-hidden bg-slate-50 font-sans text-slate-900 antialiased lg:overflow-hidden" x-data="{ sidebarOpen: false, sidebarCollapsed: localStorage.getItem('beamCustom.sidebarCollapsed') === 'true' }" @keydown.escape.window="sidebarOpen = false">
    <div class="flex min-h-[100dvh] w-full print:block print:h-auto print:min-h-0 lg:h-[100dvh] lg:overflow-hidden">
        @include('admin.layout.aside')

        <div data-app-scroll class="relative flex min-w-0 flex-1 flex-col bg-slate-50 print:block print:h-auto print:overflow-visible lg:h-[100dvh] lg:overflow-y-auto lg:overscroll-contain">
            @include('admin.layout.navbar')
            <main data-page-main class="relative isolate w-full flex-1 print:p-0">
                @include('shared.page-navigation-skeleton')
                <div data-page-content class="mx-auto min-h-[calc(100dvh-8rem)] w-full max-w-none px-[clamp(1rem,2vw,2.5rem)] py-[clamp(1rem,1.5vw,2rem)] print:min-h-0 print:max-w-none print:p-0">
                    @yield('content')
                </div>
            </main>
        </div>

        <div x-cloak x-show="sidebarOpen" x-transition.opacity @click="sidebarOpen = false"
            class="fixed inset-0 z-40 bg-slate-950/55 backdrop-blur-[2px] print:hidden lg:hidden"></div>
    </div>
    @include('admin.layout.notif')
    @stack('scripts')
</body>
</html>
