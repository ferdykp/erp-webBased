@extends('admin.layout.app')
@section('title', __('Porters'))

@section('content')
    <div class="w-full pb-20 space-y-6">

        <x-page-header eyebrow="{{ __('Warehouse staff') }}" title="{{ __('Porters') }}" description="{{ __('Goods-handling staff available for receiving and dispatch.') }}">
            <x-button :href="route('admin.porter.create')" icon="fa-plus">{{ __('New Porter') }}</x-button>
        </x-page-header>

        <x-list-filters placeholder="{{ __('Search name or phone') }}" :dates="false"
            :statuses="['active' => 'Active', 'inactive' => 'Inactive']" />

        <div data-list-shell>
            <div data-list-scroll>
                <table class="app-data-table" data-list-table>
                    <thead>
                        <tr
                            class="text-xs font-bold text-slate-500 uppercase tracking-wider bg-slate-50/70 border-b border-slate-100">
                            <th class="py-3.5 px-6">{{ __('Personnel Information') }}</th>
                            <th class="py-3.5 px-6">{{ __('Contact / Phone') }}</th>
                            <th class="py-3.5 px-6">{{ __('Deployment Status') }}</th>
                            <th class="py-3.5 px-6 text-center">{{ __('Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($porters as $porter)
                            <tr class="transition-colors hover:bg-slate-50/40 group">
                                {{-- Avatar & Name --}}
                                <td class="px-6 py-4">
                                    <div class="flex items-center gap-3">
                                        <div
                                            class="w-8 h-8 rounded-full bg-slate-100 border border-slate-200/60 flex items-center justify-center font-bold text-slate-600 text-xs uppercase group-hover:bg-blue-50 group-hover:text-blue-600 group-hover:border-blue-100 transition-colors">
                                            {{ substr($porter->name, 0, 2) }}
                                        </div>
                                        <div>
                                            <p class="font-bold tracking-tight uppercase text-slate-800">{{ $porter->name }}
                                            </p>
                                            <p class="text-xs text-slate-500 mt-0.5">{{ __('ID: PTR-') }}{{ str_pad($porter->id, 4, '0', STR_PAD_LEFT) }}</p>
                                        </div>
                                    </div>
                                </td>

                                {{-- Phone --}}
                                <td class="px-6 py-4 font-mono font-medium text-slate-500">
                                    {{ $porter->phone ?? '—' }}
                                </td>

                                {{-- Status Badges --}}
                                <td class="px-6 py-4">
                                    @if ($porter->is_active)
                                        <span
                                            class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-md text-xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-200/60 uppercase tracking-wide">
                                            <span class="w-1 h-1 rounded-full bg-emerald-500 animate-pulse"></span> {{ __('Active') }}
                                        </span>
                                    @else
                                        <span
                                            class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-md text-xs font-bold bg-slate-100 text-slate-500 border border-slate-200 uppercase tracking-wide">
                                            <span class="w-1 h-1 rounded-full bg-slate-400"></span> {{ __('Inactive') }}
                                        </span>
                                    @endif
                                </td>

                                {{-- Action Controls --}}
                                <td class="px-6 py-4 text-center">
                                    <div class="flex items-center justify-center gap-1.5">
                                        <a href="{{ route('admin.porter.edit', $porter->id) }}"
                                            class="flex items-center justify-center transition-all bg-white border rounded-lg w-7 h-7 text-slate-500 border-slate-200 hover:text-blue-600 hover:border-blue-200 hover:bg-blue-50/50 shadow-2xs"
                                            title="{{ __('Edit Profile') }}" aria-label="{{ __('Edit Profile') }}">
                                            <i class="fa-solid fa-pen text-xs"></i>
                                        </a>

                                        <form action="{{ route('admin.porter.destroy', $porter->id) }}" method="POST">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit"
                                                class="flex items-center justify-center transition-all bg-white border rounded-lg w-7 h-7 text-slate-500 border-slate-200 hover:text-rose-600 hover:border-rose-200 hover:bg-rose-50/50 shadow-2xs"
                                                title="{{ __('Delete Profile') }}" aria-label="{{ __('Delete Profile') }}">
                                                <i class="fa-solid fa-trash-can text-xs"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="py-16 text-center">
                                    <div
                                        class="flex items-center justify-center w-12 h-12 mx-auto mb-3 border rounded-full bg-slate-50 border-slate-200/60 text-slate-300">
                                        <i class="text-base fa-solid fa-user-gear"></i>
                                    </div>
                                    <h4 class="text-xs font-bold tracking-wider uppercase text-slate-800">{{ __('No Porters Available') }}</h4>
                                    <p class="text-xs text-slate-500 mt-1">{{ __('Please register new personnel to assign ground handling jobs.') }}</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- ═══ FOOTER & PAGINATION ═══ --}}
            @if ($porters->hasPages())
                <div data-list-footer>
                    {{ $porters->links() }}
                </div>
            @endif
        </div>
    </div>
@endsection
