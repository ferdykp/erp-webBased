<div data-list-scroll>
    <table class="app-data-table" data-list-table>
        <thead
            class="bg-slate-50/50 text-xs font-bold uppercase text-slate-500 tracking-wide border-b border-slate-50">
            <tr>
                <th class="px-6 py-5 md:px-8">{{ __('Company') }}</th>
                <th class="px-6 py-5">{{ __('PIC Info') }}</th>
                <th class="px-6 py-5 text-center">{{ __('Status') }}</th>
                <th class="px-6 py-5 text-right md:px-8">{{ __('Actions') }}</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-50">
            @forelse ($customers as $customer)
                <tr class="transition-colors hover:bg-slate-50/80 group">
                    <td class="px-6 py-5 md:px-8">
                        <div class="flex items-center gap-4">
                            <div
                                class="flex items-center justify-center w-10 h-10 text-xs font-bold uppercase rounded-xl bg-slate-100 text-slate-500">
                                {{ substr($customer->company_name, 0, 2) }}
                            </div>
                            <div class="flex flex-col">
                                <span class="font-bold text-slate-800">{{ $customer->company_name ?? '-' }}</span>
                                <span class="text-xs text-slate-500">{{ $customer->email }}</span>
                            </div>
                        </div>
                    </td>
                    <td class="px-6 py-5">
                        <span
                            class="text-sm font-bold text-slate-700">{{ $customer->contacts->first()->name ?? '-' }}</span>
                    </td>
                    <td class="px-6 py-5 text-center">
                        <span
                            class="px-3 py-1 rounded-lg text-xs font-bold uppercase {{ $customer->status == 'active' ? 'bg-emerald-50 text-emerald-600' : 'bg-amber-50 text-amber-600' }}">
                            {{ $customer->status }}
                        </span>
                    </td>
                    <td class="px-6 py-5 text-right md:px-8">
                        <div class="flex items-center justify-end gap-2">
                            <button type="button" @click="openProfile = true; selectedCustomer = {{ json_encode($customer) }}"
                                class="inline-flex min-h-9 items-center gap-2 whitespace-nowrap rounded-lg border border-slate-200 px-3 text-xs font-semibold text-slate-700 hover:bg-slate-100">
                                <i class="fa-solid fa-eye" aria-hidden="true"></i> {{ __('View') }}
                            </button>
                            @if (in_array(auth('admin')->user()->role, ['superadmin']))
                                <x-row-menu label="More actions for {{ $customer->company_name }}">
                                    <button type="button" role="menuitem" class="row-menu-item"
                                        @click="selectedCustomer = {{ json_encode($customer) }}; selectedCustomer.address_line = selectedCustomer.addresses?.find(address => address.type === 'office')?.address_line ?? selectedCustomer.addresses?.[0]?.address_line ?? ''; openEdit = true"><i class="fa-solid fa-pen-to-square" aria-hidden="true"></i> {{ __('Edit') }}</button>
                                    <div class="row-menu-divider"></div>
                                    <button type="button" role="menuitem" class="row-menu-item is-danger"
                                        @click="selectedCustomer = {{ json_encode($customer) }}; openDelete = true"><i class="fa-solid fa-trash-can" aria-hidden="true"></i> {{ __('Delete') }}</button>
                                </x-row-menu>
                            @endif
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="4" class="py-20 text-center text-slate-500">{{ __('No customers match these filters.') }}</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

<div data-list-footer>
    {{ $customers->links() }}
</div>
