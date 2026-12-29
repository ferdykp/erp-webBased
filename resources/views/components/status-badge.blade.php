@props(['status', 'received' => false])

@php
    $config = [
        'pending' => [
            'bg' => 'bg-amber-50',
            'text' => 'text-amber-700',
            'dot' => 'bg-amber-500',
            'label' => $received ? 'Ready for Production' : 'Awaiting Goods',
        ],
        'approved' => [
            'bg' => 'bg-emerald-50',
            'text' => 'text-emerald-700',
            'dot' => 'bg-emerald-500',
            'label' => $received ? 'Ready for Production' : 'Awaiting Goods',
        ],
        'processing' => [
            'bg' => 'bg-blue-50',
            'text' => 'text-blue-700',
            'dot' => 'bg-blue-500',
            'label' => 'Processing',
        ],
        'completed' => [
            'bg' => 'bg-slate-100',
            'text' => 'text-slate-600',
            'dot' => 'bg-slate-500',
            'label' => 'Completed',
        ],
    ][$status] ?? ['bg' => 'bg-slate-100', 'text' => 'text-slate-700', 'dot' => 'bg-slate-500', 'label' => 'Unknown'];
@endphp

<span
    class="inline-flex items-center gap-1.5 whitespace-nowrap rounded-full px-2.5 py-1 text-xs font-semibold {{ $config['bg'] }} {{ $config['text'] }}">
    <span class="w-1.5 h-1.5 rounded-full {{ $config['dot'] }} {{ $status == 'pending' ? 'animate-pulse' : '' }}"></span>
    {{ __($config['label']) }}
</span>
