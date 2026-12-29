@extends('admin.layout.app')

@section('title', __('Team & Access'))

@section('content')
    <div class="w-full px-2 py-4 mx-auto space-y-6 sm:px-4 md:px-6 lg:py-8">

        <x-page-header eyebrow="{{ __('Settings & Master Data') }}" title="{{ __('Staff Accounts') }}" description="{{ __('Staff roles and what each account can access.') }}">
            @if (in_array(auth('admin')->user()->role, ['superadmin']))
                <x-button :href="route('admin.profile.create')" icon="fa-plus">{{ __('Add User') }}</x-button>
            @endif
        </x-page-header>

        {{-- CARD CONTAINER --}}
        <div class="bg-white border border-slate-100 shadow-sm rounded-2xl sm:rounded-2xl overflow-hidden">

            <div class="p-4 space-y-4 sm:p-6">
                <x-list-filters placeholder="{{ __('Search name or email') }}" :dates="false" :filter-keys="['role']">
                    <x-list-filter-select name="role" label="{{ __('Role') }}" all="{{ __('All roles') }}"
                        :options="['superadmin' => 'Superadmin', 'manager' => 'Manager', 'cargo_admin' => 'Cargo Admin', 'production' => 'Production']" />
                </x-list-filters>
                <div data-list-shell><div data-list-scroll>
                    <table id="datatable" class="app-data-table" data-list-table>
                        <thead class="bg-slate-50/50">
                            <tr>
                                <th class="px-4 py-4 text-xs font-bold uppercase tracking-wide text-slate-500">{{ __('User Details') }}</th>
                                <th
                                    class="px-4 py-4 text-xs font-bold uppercase tracking-wide text-slate-500 text-center">
                                    {{ __('Role') }}</th>
                                @if (in_array(auth('admin')->user()->role, ['superadmin']))
                                    <th
                                        class="px-4 py-4 text-xs font-bold uppercase tracking-wide text-slate-500 text-center rounded-r-xl">
                                        {{ __('Actions') }}</th>
                                @endif
                            </tr>
                        </thead>

                        <tbody>
                            @forelse ($admins as $index => $user)
                                <tr class="transition-all group hover:bg-slate-50">

                                    {{-- USER INFO --}}
                                    <td class="px-4 py-4 border-y border-slate-50">
                                        <div class="flex items-center gap-3">
                                            <div
                                                class="flex items-center justify-center w-10 h-10 font-bold text-blue-600 rounded-xl bg-blue-50 shrink-0">
                                                {{ substr($user->name, 0, 1) }}
                                            </div>
                                            <div class="flex flex-col min-w-0">
                                                <span
                                                    class="text-sm font-bold leading-tight uppercase truncate text-slate-800">{{ $user->name }}</span>
                                                <span
                                                    class="text-xs font-medium text-slate-500 truncate">{{ $user->email }}</span>
                                            </div>
                                        </div>
                                    </td>

                                    {{-- ROLE (Desktop Only) --}}
                                    <td class="px-4 py-4 text-center border-y border-slate-50">
                                        <span
                                            class="px-3 py-1 text-xs font-bold uppercase rounded-lg {{ $user->role === 'superadmin' ? 'bg-blue-50 text-blue-600 border border-blue-100' : 'bg-slate-50 text-slate-500 border border-slate-100' }}">
                                            {{ ucwords(str_replace('_', ' ', $user->role)) }}
                                        </span>
                                    </td>

                                    {{-- ACTION --}}
                                    @if (in_array(auth('admin')->user()->role, ['superadmin']))
                                        <td class="px-4 py-4 border-r border-y border-slate-50 rounded-r-2xl">
                                            <div class="flex items-center justify-center gap-2">
                                                <a aria-label="Edit {{ $user->name }}" href="{{ route('admin.profile.edit', $user->id) }}"
                                                    class="flex items-center justify-center text-blue-600 transition-all bg-white border shadow-sm w-9 h-9 border-slate-100 rounded-xl hover:bg-blue-600 hover:text-white hover:border-blue-600">
                                                    <i class="fa-solid fa-pen-to-square"></i>
                                                </a>

                                                <form data-record-name="{{ $user->name }}" action="{{ route('admin.profile.destroy', $user->id) }}"
                                                    method="POST">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button aria-label="Delete {{ $user->name }}" type="submit"
                                                        class="flex items-center justify-center text-red-500 transition-all bg-white border shadow-sm w-9 h-9 border-slate-100 rounded-xl hover:bg-red-500 hover:text-white hover:border-red-500">
                                                        <i class="fa-solid fa-trash-can"></i>
                                                    </button>
                                                </form>

                                            </div>
                                        </td>
                                    @endif

                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4"
                                        class="px-4 py-12 text-center border border-dashed border-slate-100 rounded-3xl">
                                        <div class="flex flex-col items-center">
                                            <i class="mb-3 text-3xl text-slate-200 fa-solid fa-user-slash"></i>
                                            <p class="text-sm font-bold tracking-wide uppercase text-slate-500">{{ __('No staff accounts found') }}</p>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div></div>
            </div>

        </div>

        {{-- INFO FOOTER --}}
        <div class="text-center">
            <p class="text-xs font-bold text-slate-500 uppercase tracking-wide">
                {{ __('Showing :count staff accounts', ['count' => count($admins)]) }}
            </p>
        </div>
    </div>
@endsection
