@extends('admin.layout.app')

@section('title', __('Dosimeter Queue List'))

@section('content')
    <div class="w-full space-y-6">
        <x-page-header eyebrow="{{ __('Production') }}" title="{{ __('Dosimeter Task List') }}" description="{{ __('Select an order to input or update absorbance data.') }}" />

        <x-list-filters search-id="search-input" placeholder="{{ __('Search booking, customer or product') }}" date-label="{{ __('Created') }}"
            :statuses="['pending' => 'Pending', 'approved' => 'Approved', 'processing' => 'Processing', 'completed' => 'Completed']" />

        {{-- Refreshed by async-table.js while typing --}}
        <div id="dosimeter-table-container" data-async-table="{{ route('admin.dosimeter.index') }}"
            data-search-input="search-input" data-list-shell>
            @include('admin.dosimeter.table')
        </div>
    </div>

@endsection
