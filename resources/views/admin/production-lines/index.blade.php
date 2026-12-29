@extends('admin.layout.app')

@section('title', __('Production Units'))

@section('content')

    <div class="w-full pb-10 space-y-8">

        <x-page-header eyebrow="{{ __('Settings & Master Data') }}" title="{{ __('Production Units') }}" description="{{ __('Irradiation machines available when setting batch parameters.') }}">
            <x-button icon="fa-plus" onclick="document.getElementById('createModal').classList.replace('hidden','flex')">{{ __('Add Unit') }}</x-button>
        </x-page-header>

        {{-- TABLE --}}
        <x-list-filters placeholder="{{ __('Search unit name') }}" date-label="{{ __('Created') }}" />

        <div data-list-shell>
            <div data-list-scroll>
                <table class="app-data-table" data-list-table>
                    <thead>
                        <tr class="text-xs font-bold tracking-wide text-slate-600 uppercase">
                            <th class="px-6 py-4">{{ __('Unit Name') }}</th>
                            <th class="px-6 py-4 text-center">{{ __('Created') }}</th>
                            <th class="px-8 py-4 text-right">{{ __('Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($productionLines as $index => $line)
                            <tr class="transition-all duration-300 bg-white group hover:bg-slate-50/50">
                                <td class="px-6 py-6 border-transparent border-y group-hover:border-slate-100">
                                    <div class="flex items-center gap-3">
                                        <div
                                            class="flex items-center justify-center w-10 h-10 font-bold text-blue-700 bg-blue-50 rounded-xl">
                                            <i class="fa-solid fa-gear"></i>
                                        </div>
                                        <span class="text-sm font-bold text-slate-800">{{ $line->name }}</span>
                                    </div>
                                </td>
                                <td class="px-6 py-6 text-center border-transparent border-y group-hover:border-slate-100">
                                    <span
                                        class="text-sm font-bold text-slate-500">{{ $line->created_at->translatedFormat('d M Y') }}</span>
                                </td>
                                <td
                                    class="px-8 py-6 rounded-r-[2rem] border-y border-r border-transparent group-hover:border-slate-100">
                                    <div class="flex items-center justify-end gap-2">
                                        {{-- Edit Button --}}
                                        <button aria-label="Edit {{ $line->name }}" onclick="openEditModal({{ $line->id }}, @js($line->name))"
                                            class="flex items-center justify-center w-9 h-9 text-amber-600 bg-amber-50 rounded-xl hover:bg-amber-600 hover:text-white transition-all">
                                            <i class="text-xs fa-solid fa-pen"></i>
                                        </button>

                                        {{-- Delete Button --}}
                                        <form action="{{ route('admin.production-lines.destroy', $line) }}" method="POST">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit"
                                                class="flex items-center justify-center w-9 h-9 text-red-600 bg-red-50 rounded-xl hover:bg-red-600 hover:text-white transition-all" aria-label="{{ __('Delete') }}">
                                                <i class="text-xs fa-solid fa-trash"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" class="py-16 text-center">
                                    <div class="flex flex-col items-center gap-4">
                                        <div class="flex items-center justify-center w-16 h-16 rounded-full bg-slate-100">
                                            <i class="text-2xl fa-solid fa-gear text-slate-300"></i>
                                        </div>
                                        <p class="text-sm font-bold text-slate-500">{{ request()->hasAny(['search', 'from', 'to']) ? 'No units match these filters.' : 'No production units yet.' }}</p>
                                        <p class="text-xs text-slate-500">{{ __('Click "Add Unit" to get started.') }}</p>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- ═══ CREATE MODAL ═══ --}}
    <div data-ui-modal role="dialog" aria-modal="true" tabindex="-1" id="createModal"
        class="fixed inset-0 z-[150] hidden items-center justify-center bg-slate-900/60 backdrop-blur-sm p-6">
        <div class="bg-white w-full max-w-lg rounded-2xl shadow-2xl p-10">
            <h3 class="mb-6 text-2xl font-bold text-slate-800">{{ __('Add Production Unit') }}</h3>
            <form action="{{ route('admin.production-lines.store') }}" method="POST">
                @csrf
                <div class="mb-6">
                    <label for="createUnitName" class="block mb-2 text-xs font-bold text-slate-500 uppercase">{{ __('Unit Name') }}</label>
                    <input id="createUnitName" type="text" name="name" required placeholder='Example: "Unit 1"'
                        class="w-full px-6 py-4 text-sm font-bold border-none bg-slate-50 rounded-2xl focus:ring-2 focus:ring-blue-500">
                </div>
                <div class="flex gap-3">
                    <button data-modal-dismiss type="button"
                        onclick="document.getElementById('createModal').classList.replace('flex','hidden')"
                        class="flex-1 py-4 text-sm font-bold bg-slate-100 text-slate-600 rounded-2xl hover:bg-slate-200 transition-all">
                        {{ __('Cancel') }}
                    </button>
                    <button type="submit"
                        class="flex-1 py-4 text-sm font-bold text-white bg-blue-600 rounded-2xl hover:bg-blue-700 transition-all shadow-lg shadow-blue-100">
                        {{ __('Save') }}
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- ═══ EDIT MODAL ═══ --}}
    <div data-ui-modal role="dialog" aria-modal="true" tabindex="-1" id="editModal"
        class="fixed inset-0 z-[150] hidden items-center justify-center bg-slate-900/60 backdrop-blur-sm p-6">
        <div class="bg-white w-full max-w-lg rounded-2xl shadow-2xl p-10">
            <h3 class="mb-6 text-2xl font-bold text-slate-800">{{ __('Edit Production Unit') }}</h3>
            <form id="editForm" method="POST">
                @csrf
                @method('PUT')
                <div class="mb-6">
                    <label for="editName" class="block mb-2 text-xs font-bold text-slate-500 uppercase">{{ __('Unit Name') }}</label>
                    <input type="text" name="name" id="editName" required
                        class="w-full px-6 py-4 text-sm font-bold border-none bg-slate-50 rounded-2xl focus:ring-2 focus:ring-blue-500">
                </div>
                <div class="flex gap-3">
                    <button data-modal-dismiss type="button" onclick="document.getElementById('editModal').classList.replace('flex','hidden')"
                        class="flex-1 py-4 text-sm font-bold bg-slate-100 text-slate-600 rounded-2xl hover:bg-slate-200 transition-all">
                        {{ __('Cancel') }}
                    </button>
                    <button type="submit"
                        class="flex-1 py-4 text-sm font-bold text-white bg-blue-600 rounded-2xl hover:bg-blue-700 transition-all shadow-lg shadow-blue-100">
                        {{ __('Update') }}
                    </button>
                </div>
            </form>
        </div>
    </div>

@endsection

@push('scripts')
    <script>
        function openEditModal(id, name) {
            document.getElementById('editName').value = name;
            document.getElementById('editForm').action = `/admin/production-lines/${id}`;
            document.getElementById('editModal').classList.replace('hidden', 'flex');
        }
    </script>
@endpush