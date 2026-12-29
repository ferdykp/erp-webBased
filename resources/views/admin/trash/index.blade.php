@extends('admin.layout.app')
@section('title', __('Trash'))
@section('content')
<div class="mx-auto max-w-6xl space-y-6">
    <x-page-header eyebrow="{{ __('Data retention') }}" title="{{ __('Trash') }}" description="{{ __('Deleted records stay recoverable with their workflow stage, relationships and evidence. Order stock is restored with the order when its original locations are free. Restoring a completed order does not reopen receiving or production. Permanent deletion is disabled.') }}" />
    <x-list-filters placeholder="{{ __('Search record name') }}" date-label="{{ __('Deleted') }}" :filter-keys="['type']">
        <x-list-filter-select name="type" label="{{ __('Record type') }}" all="{{ __('All types') }}" :options="$types" />
    </x-list-filters>

    <div data-list-shell>
        <div data-list-scroll>
            <table class="app-data-table" data-list-table>
                <thead><tr><th>{{ __('Record') }}</th><th>{{ __('Type') }}</th><th>{{ __('Deleted') }}</th><th>{{ __('Deleted by') }}</th><th class="text-right">{{ __('Actions') }}</th></tr></thead>
                <tbody>
                @forelse($entries as $entry)
                    <tr>
                        <td><span class="break-words font-semibold text-slate-950">{{ $entry->label }}</span></td>
                        <td>{{ \Illuminate\Support\Str::headline(class_basename($entry->model_type)) }} #{{ $entry->record_id }}</td>
                        <td class="whitespace-nowrap">{{ \Illuminate\Support\Carbon::parse($entry->created_at)->translatedFormat('d M Y H:i') }}</td>
                        <td>{{ $entry->deleted_by ? 'Admin #'.$entry->deleted_by : 'Customer / system' }}</td>
                        <td><div class="flex justify-end"><form method="POST" action="{{ route('admin.trash.restore',$entry->id) }}" data-confirm-action="{{ __('Restore this record to its original workflow stage?') }}" data-record-name="{{ $entry->label }}">@csrf<button class="whitespace-nowrap rounded-lg border border-blue-200 bg-blue-50 px-3 py-2 text-xs font-semibold text-blue-800 hover:bg-blue-100">{{ __('Restore Record') }}</button></form></div></td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="py-12 text-center"><h2 class="font-semibold text-slate-900">{{ request()->hasAny(['search', 'type', 'from', 'to']) ? 'No records match these filters' : 'Trash is empty' }}</h2><p class="mt-2 text-sm text-slate-500">{{ __('Records moved to Trash will appear here.') }}</p></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        @if($entries->hasPages())<div data-list-footer>{{ $entries->links() }}</div>@endif
    </div>
</div>
@endsection
