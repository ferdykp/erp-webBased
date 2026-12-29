<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="color-scheme" content="light">
    <script>try { if (sessionStorage.getItem('beamCustom.navigationPending') === 'true') document.documentElement.classList.add('navigation-entering'); document.documentElement.classList.toggle('sidebar-collapsed', localStorage.getItem('beamCustom.sidebarCollapsed') === 'true'); var v = localStorage.getItem('beamCustom.listView'); document.documentElement.dataset.listView = v === 'table' || v === 'card' ? v : (matchMedia('(max-width: 767px)').matches ? 'card' : 'table'); } catch (_) {}</script>
    <title>@hasSection('title')@yield('title') · @endif {{ __('BeamCustom Customer Portal') }}</title>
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
    ]) }};</script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="icon" href="{{ asset('img/logo.png') }}">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
</head>
