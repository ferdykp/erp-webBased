@extends('admin.layout.app')
@section('title', __('Operational Audit Trail'))
@section('content')
<div class="mx-auto max-w-6xl space-y-6 p-2"><a href="{{ route('admin.unified.settings') }}" class="inline-block text-sm font-semibold text-slate-500 hover:text-slate-900">{{ __('← Settings') }}</a>
<x-page-header eyebrow="{{ __('Records') }}" title="{{ __('Operational Audit Trail') }}" />
<p class="text-sm text-slate-600">{{ __('Recorded actions include the actor, reason and available data snapshots. Actions before audit logging was introduced are not retroactively included.') }}</p>
<x-list-filters placeholder="{{ __('Search action, subject or reason') }}" date-label="{{ __('Recorded') }}" :filter-keys="['subject']">
    <x-list-filter-select name="subject" label="{{ __('Subject') }}" all="{{ __('All subjects') }}" :options="$subjects" />
</x-list-filters>
<div data-list-shell>
    <div data-list-scroll>
        <table class="app-data-table" data-list-table>
            <thead><tr><th>{{ __('Action') }}</th><th>{{ __('Subject') }}</th><th>{{ __('Admin') }}</th><th>{{ __('Recorded') }}</th><th>{{ __('Details') }}</th></tr></thead>
            <tbody>
            @forelse($events as $e)
                @php($details = json_decode($e->details ?? '{}', true))
                <tr class="align-top">
                    <td>
                        <strong class="break-all text-slate-950">{{ $e->action }}</strong>
                        @if(!empty($details['route']))<p class="mt-1 break-all text-xs font-normal text-slate-500">{{ $details['method'] ?? '' }} {{ $details['route'] }}</p>@endif
                    </td>
                    <td class="break-words">{{ $e->subject_type }} #{{ $e->subject_id }}</td>
                    <td class="whitespace-nowrap">{{ __('Admin #') }}{{ $e->admin_id }}</td>
                    <td class="whitespace-nowrap"><time>{{ \Illuminate\Support\Carbon::parse($e->created_at)->translatedFormat('d M Y H:i') }}</time></td>
                    <td class="min-w-[16rem]">
                        <div class="text-left">
                            @if(!empty($details['reason']))<p class="rounded-lg bg-amber-50 px-3 py-2 text-amber-950"><span class="font-semibold">{{ __('Reason:') }}</span> {{ $details['reason'] }}</p>@endif
                            <details class="mt-2 rounded-lg border border-slate-200">
                                <summary class="cursor-pointer px-3 py-2 text-xs font-medium text-blue-700">{{ __('View recorded data') }}</summary>
                                <pre class="max-h-96 overflow-auto whitespace-pre-wrap break-all border-t bg-slate-50 p-3 text-xs leading-relaxed text-slate-700">{{ $details === null ? $e->details : json_encode($details, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}</pre>
                            </details>
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="py-12 text-center text-slate-500">{{ request()->hasAny(['search', 'subject', 'from', 'to']) ? 'No events match these filters.' : 'No events recorded.' }}</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if($events->hasPages())<div data-list-footer>{{ $events->links() }}</div>@endif
</div>
</div>
@endsection
