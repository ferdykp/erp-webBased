@props(['booking', 'progress' => false])
@php
    $state = $booking->customerProgress();
    $label = $state['label'];
    $tone = [
        'Awaiting Goods' => 'bg-amber-50 text-amber-700',
        'Goods Received' => 'bg-sky-50 text-sky-700',
        'In Production' => 'bg-blue-50 text-blue-700',
        'Completed' => 'bg-emerald-50 text-emerald-700',
        'Handed Over' => 'bg-slate-100 text-slate-700',
    ][$label] ?? 'bg-slate-100 text-slate-700';
@endphp
<span class="inline-flex flex-col items-center gap-1.5">
    <span {{ $attributes->merge(['class' => "inline-flex items-center gap-1.5 whitespace-nowrap rounded-full px-2.5 py-1 text-xs font-semibold $tone"]) }}>
        <span class="h-1.5 w-1.5 rounded-full bg-current" aria-hidden="true"></span>{{ __($label) }}
    </span>
    @if ($progress)
        {{-- 5-step mini progress; full stepper is in the booking summary --}}
        <span class="flex gap-0.5" title="{{ implode(' → ', array_keys($state['steps'])) }}" aria-hidden="true">
            @foreach ($state['steps'] as $done)
                <span class="h-1 w-5 rounded-full {{ $done ? 'bg-blue-600' : 'bg-slate-200' }}"></span>
            @endforeach
        </span>
    @endif
</span>
