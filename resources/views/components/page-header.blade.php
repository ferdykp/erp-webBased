@props(['title', 'eyebrow' => null, 'description' => null])

{{-- Standard page title block; put page actions (x-button) in the slot. --}}
<header {{ $attributes->merge(['class' => 'page-heading-card flex flex-wrap items-start justify-between gap-4']) }}>
    <div class="min-w-0">
        @if ($eyebrow)
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">{{ $eyebrow }}</p>
        @endif
        <h1 class="mt-1 text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">{{ $title }}</h1>
        @if ($description)
            <p class="mt-1 max-w-3xl text-sm text-slate-500">{{ $description }}</p>
        @endif
    </div>
    @if ($slot->isNotEmpty())
        <div class="flex flex-wrap items-center gap-2">{{ $slot }}</div>
    @endif
</header>
