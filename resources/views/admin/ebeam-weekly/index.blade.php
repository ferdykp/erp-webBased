@extends('admin.layout.app')

@section('title', __('Weekly Monitoring'))

@section('content')
@php
    $canEdit = in_array(auth('admin')->user()?->role, ['superadmin', 'production'], true);
    $canTrash = auth('admin')->user()?->role === 'superadmin';
@endphp
<div class="mx-auto max-w-7xl space-y-6">
    <x-page-header eyebrow="{{ __('E-Beam Operations') }}" title="{{ __('Weekly Monitoring') }}" description="{{ __('One weekly record per machine for each week.') }}">
        @if($canEdit)
            <x-button :href="route('admin.ebeam-weekly.create')" icon="fa-plus">{{ __('New Weekly Record') }}</x-button>
        @endif
    </x-page-header>

    <x-list-filters placeholder="{{ __('Search machine') }}" date-label="{{ __('Week') }}" :filter-keys="['machine', 'week']">
        <x-list-filter-select name="machine" label="{{ __('Machine') }}" all="{{ __('All machines') }}"
            :options="$machines->pluck('name', 'id')->all()" />
    </x-list-filters>

    <div data-list-shell>
        <div data-list-scroll>
            <table class="app-data-table" data-list-table>
                <thead class="bg-slate-50 text-xs font-extrabold uppercase tracking-wide text-slate-500">
                    <tr><th class="px-5 py-3">{{ __('Machine') }}</th><th class="px-5 py-3">{{ __('Week') }}</th><th class="px-5 py-3">{{ __('Weekly Record Date') }}</th><th class="px-5 py-3 text-right">{{ __('Actions') }}</th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($records as $record)
                        <tr class="hover:bg-slate-50/70">
                            <td class="px-5 py-4 font-bold text-slate-800">{{ $record->productionLine?->name ?? 'Archived machine' }}</td>
                            <td class="px-5 py-4 text-slate-600">{{ $record->week_start->format('Y-m-d') }} – {{ $record->week_start->copy()->addDays(6)->format('Y-m-d') }}</td>
                            <td class="px-5 py-4 text-slate-600">{{ $record->record_date->format('Y-m-d') }}</td>
                            <td class="px-5 py-4">
                                <div class="flex items-center justify-end gap-2">
                                    @if($canEdit)
                                        <a href="{{ route('admin.ebeam-weekly.edit', $record) }}" class="inline-flex min-h-9 items-center gap-2 whitespace-nowrap rounded-lg bg-blue-600 px-3 text-xs font-semibold text-white hover:bg-blue-700"><i class="fa-solid fa-pen" aria-hidden="true"></i> {{ __('Open / Edit') }}</a>
                                    @else
                                        <a href="{{ route('admin.ebeam-weekly.preview', $record) }}" target="_blank" rel="noopener" data-no-page-transition class="inline-flex min-h-9 items-center gap-2 whitespace-nowrap rounded-lg border border-slate-200 px-3 text-xs font-semibold text-slate-700 hover:bg-slate-100"><i class="fa-solid fa-eye" aria-hidden="true"></i> {{ __('Preview / Print') }}</a>
                                    @endif
                                    <x-row-menu label="More actions for {{ $record->productionLine?->name }} {{ $record->week_start->format('Y-m-d') }}">
                                        @if($canEdit)
                                            <a role="menuitem" class="row-menu-item" href="{{ route('admin.ebeam-weekly.preview', $record) }}" target="_blank" rel="noopener" data-no-page-transition><i class="fa-solid fa-eye" aria-hidden="true"></i> {{ __('Preview / Print') }}</a>
                                        @endif
                                        <a role="menuitem" class="row-menu-item" href="{{ route('admin.ebeam-weekly.download', $record) }}" data-no-page-transition><i class="fa-solid fa-download" aria-hidden="true"></i> {{ __('Download PDF') }}</a>
                                        @if($canTrash)
                                            <div class="row-menu-divider"></div>
                                            <form method="POST" action="{{ route('admin.ebeam-weekly.destroy', $record) }}" data-confirm-action="{{ __('Move this Weekly Record to Trash? It can be restored later.') }}" data-record-name="{{ $record->getTrashLabel() }}">@csrf @method('DELETE')
                                                <button type="submit" role="menuitem" class="row-menu-item is-danger"><i class="fa-solid fa-trash-can" aria-hidden="true"></i> {{ __('Move to Trash') }}</button>
                                            </form>
                                        @endif
                                    </x-row-menu>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="px-5 py-12 text-center text-sm text-slate-500">{{ __('No weekly records match this filter.') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($records->hasPages())<div data-list-footer>{{ $records->links() }}</div>@endif
    </div>
</div>
@endsection
