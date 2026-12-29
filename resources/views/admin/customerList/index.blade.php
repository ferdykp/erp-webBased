@extends('admin.layout.app')

@section('title', __('Customers'))

@section('content')
    <div class="w-full pb-10 space-y-6 md:space-y-8" x-data="{
        openProfile: false,
        openCreate: false,
        openEdit: false,
        openDelete: false,
        selectedCustomer: {}
    }">

        <x-page-header eyebrow="{{ __('Management') }}" title="{{ __('Customers') }}" description="{{ __('Registered customer companies, their contacts and status.') }}">
            @if (in_array(auth('admin')->user()->role, ['superadmin']))
                <x-button icon="fa-plus" x-on:click="openCreate = true">{{ __('Add Customer') }}</x-button>
            @endif
        </x-page-header>

        <x-list-filters search-id="search-input" placeholder="{{ __('Search company, email or PIC') }}" date-label="{{ __('Registered') }}"
            :statuses="['active' => 'Active', 'inactive' => 'Inactive']" :filter-keys="['profile']">
            <x-list-filter-select name="profile" label="{{ __('Profile') }}" all="{{ __('Any profile') }}"
                :options="['complete' => 'Complete', 'incomplete' => 'Incomplete']" />
        </x-list-filters>

        <div id="customer-data-container" data-async-table="{{ route('admin.customerList.index') }}" data-search-input="search-input"
            data-list-shell>
            @include('admin.customerList.table')
        </div>

        {{-- MODAL CREATE (Mobile Responsive) --}}
        <div @click.self="openCreate = false" @keydown.escape.stop="openCreate = false" data-ui-modal role="dialog" aria-modal="true" tabindex="-1" x-cloak x-show="openCreate" x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100" x-data="customerWizard('openCreate')"
            class="fixed inset-0 z-50 flex items-end justify-center p-0 sm:items-center sm:p-4 bg-slate-900/60 backdrop-blur-sm"
           >

            <div x-cloak x-show="openCreate"
                x-transition:enter="transition ease-out duration-200"
                x-transition:enter-start="opacity-0 translate-y-full sm:scale-95 sm:translate-y-8"
                x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100 sm:translate-y-0"
                class="bg-white w-full max-w-2xl rounded-t-[2.5rem] sm:rounded-2xl shadow-2xl overflow-hidden max-h-[95vh] overflow-y-auto">

                {{-- STEP TRACKER --}}
                <div class="px-6 pt-10 pb-6 md:px-10 bg-slate-50/50">
                    <div class="relative flex items-center justify-between max-w-md mx-auto">
                        <div class="absolute top-5 left-0 w-full h-[2px] bg-slate-200 -z-0">
                            <div class="h-full transition-all duration-700 bg-blue-500"
                                :class="step === 1 ? 'w-0' : 'w-full'"></div>
                        </div>

                        <div class="relative z-10 flex flex-col items-center">
                            <div :class="step >= 1 ? 'bg-blue-600 border-blue-600 text-white shadow-lg shadow-blue-200' :
                                'bg-white border-slate-200 text-slate-500'"
                                class="flex items-center justify-center w-10 h-10 transition-all duration-500 border-2 rounded-2xl">
                                <template x-if="step > 1"><i class="text-xs fa-solid fa-check"></i></template>
                                <template x-if="step === 1"><span class="text-xs font-bold">01</span></template>
                            </div>
                        </div>

                        <div class="relative z-10 flex flex-col items-center">
                            <div :class="step >= 2 ? 'bg-blue-600 border-blue-600 text-white shadow-lg shadow-blue-200' :
                                'bg-white border-slate-200 text-slate-500'"
                                class="flex items-center justify-center w-10 h-10 transition-all duration-500 border-2 rounded-2xl">
                                <span class="text-xs font-bold">02</span>
                            </div>
                        </div>
                    </div>
                    <div class="mt-4 text-center">
                        <h4 class="text-lg font-bold text-slate-800"
                            x-text="step === 1 ? 'Company Information' : 'Contact Details'"></h4>
                        <p class="text-xs font-medium text-slate-500">{{ __('Please fill in the required fields') }}</p>
                    </div>
                </div>

                <form action="{{ route('admin.customerList.store') }}" method="POST" x-ref="wizardForm" novalidate @submit="validateSubmission($event)" class="px-6 pb-10 md:px-10">
                    @csrf

                    {{-- STEP 1: COMPANY --}}
                    <div x-cloak x-show="step === 1" data-wizard-step="1" id="step-1-content" x-transition:enter="transition duration-200"
                        class="mt-6 space-y-5">
                        <div class="space-y-2">
                            <label class="text-xs font-bold uppercase tracking-wide text-slate-500 ml-1">{{ __('Company Name') }}</label>
                            <input type="text" name="company_name" required placeholder="{{ __('Legal company name') }}"
                                class="w-full px-5 py-3.5 text-sm font-semibold bg-slate-50 border-transparent rounded-2xl focus:ring-4 focus:ring-blue-500/10 focus:border-blue-500 border focus:bg-white outline-none transition-all">
                        </div>
                        <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
                            <div class="space-y-2">
                                <label
                                    class="text-xs font-bold uppercase tracking-wide text-slate-500 ml-1">{{ __('Industry') }}</label>
                                <input type="text" name="industry" placeholder="{{ __('e.g. Logistics') }}"
                                    class="w-full px-5 py-3.5 text-sm font-semibold bg-slate-50 border-transparent rounded-2xl focus:ring-4 focus:ring-blue-500/10 focus:border-blue-500 border focus:bg-white outline-none transition-all">
                            </div>
                            <div class="space-y-2">
                                <label class="text-xs font-bold uppercase tracking-wide text-slate-500 ml-1">{{ __('Tax ID (NPWP)') }}</label>
                                <input type="text" name="npwp" placeholder="00.000.000.0-000.000"
                                    class="w-full px-5 py-3.5 text-sm font-semibold bg-slate-50 border-transparent rounded-2xl focus:ring-4 focus:ring-blue-500/10 focus:border-blue-500 border focus:bg-white outline-none transition-all">
                            </div>
                        </div>
                        <div class="space-y-2">
                            <label
                                class="text-xs font-bold uppercase tracking-wide text-slate-500 ml-1">{{ __('Address') }}</label>
                            <textarea name="address_line" required rows="3" placeholder="{{ __('Full company address...') }}"
                                class="w-full px-5 py-3.5 text-sm font-semibold bg-slate-50 border-transparent rounded-2xl focus:ring-4 focus:ring-blue-500/10 focus:border-blue-500 border focus:bg-white outline-none transition-all"></textarea>
                        </div>
                    </div>

                    {{-- STEP 2: PIC --}}
                    <div x-cloak x-show="step === 2" data-wizard-step="2" id="step-2-content" x-transition:enter="transition duration-200"
                        class="mt-6 space-y-5 text-left">
                        <div class="space-y-2">
                            <label class="text-xs font-bold uppercase tracking-wide text-slate-500 ml-1">{{ __('PIC Name') }}</label>
                            <input type="text" name="name" required placeholder="{{ __('Legal full name') }}"
                                class="w-full px-5 py-3.5 text-sm font-semibold bg-slate-50 border-transparent rounded-2xl focus:ring-4 focus:ring-blue-500/10 focus:border-blue-500 border focus:bg-white outline-none transition-all">
                        </div>
                        <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
                            <div class="space-y-2 text-left">
                                <label
                                    class="text-xs font-bold uppercase tracking-wide text-slate-500 ml-1">{{ __('Phone') }}</label>
                                <input type="text" name="contact_phone" required placeholder="+62..."
                                    class="w-full px-5 py-3.5 text-sm font-semibold bg-slate-50 border-transparent rounded-2xl focus:ring-4 focus:ring-blue-500/10 focus:border-blue-500 border focus:bg-white outline-none transition-all">
                            </div>
                            <div class="space-y-2 text-left">
                                <label
                                    class="text-xs font-bold uppercase tracking-wide text-slate-500 ml-1">{{ __('Email') }}</label>
                                <input type="email" name="email" required placeholder="pic@company.com"
                                    class="w-full px-5 py-3.5 text-sm font-semibold bg-slate-50 border-transparent rounded-2xl focus:ring-4 focus:ring-blue-500/10 focus:border-blue-500 border focus:bg-white outline-none transition-all">
                            </div>
                        </div>
                    </div>

                    {{-- FOOTER BUTTONS --}}
                    <div class="flex items-center justify-between pt-6 mt-10 border-t border-slate-50">
                        <button type="button" x-cloak x-show="step > 1" @click="prevStep()"
                            class="flex items-center gap-2 px-4 py-2 text-sm font-bold transition-colors text-slate-500 hover:text-slate-800">
                            <i class="fa-solid fa-arrow-left"></i> {{ __('Back') }}
                        </button>
                        <div x-cloak x-show="step === 1"></div>

                        <div class="flex items-center gap-3">
                            <button type="button" @click="openCreate = false"
                                class="px-5 py-2.5 text-sm font-bold text-slate-500 hover:text-rose-500 transition-colors">{{ __('Cancel') }}</button>

                            <button type="button" x-cloak x-show="step < totalSteps" @click="validateAndNext()"
                                class="px-8 py-3.5 text-xs font-bold tracking-wide text-white uppercase bg-slate-900 rounded-2xl hover:bg-blue-600 transition-all active:scale-95 shadow-lg shadow-slate-200">
                                {{ __('Next Step') }}
                            </button>

                            <button type="submit" x-cloak x-show="step === totalSteps"
                                class="px-8 py-3.5 text-xs font-bold tracking-wide text-white uppercase bg-blue-600 rounded-2xl hover:bg-blue-700 transition-all active:scale-95 shadow-lg shadow-blue-200">
                                {{ __('Finish Setup') }}
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        {{-- MODAL PROFILE --}}
        {{-- MODAL PROFILE (Comprehensive Detail) --}}
        <div @click.self="openProfile = false" @keydown.escape.stop="openProfile = false" data-ui-modal role="dialog" aria-modal="true" tabindex="-1" x-cloak x-show="openProfile" x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
            class="fixed inset-0 z-50 flex items-end justify-center p-0 sm:items-center sm:p-4 bg-slate-900/60 backdrop-blur-sm"
           >

            <div x-cloak x-show="openProfile"
                x-transition:enter="transition ease-out duration-200 transform"
                x-transition:enter-start="translate-y-full sm:translate-y-0 sm:scale-95"
                x-transition:enter-end="translate-y-0 sm:scale-100"
                class="bg-slate-50 w-full max-w-5xl h-[90vh] sm:h-auto max-h-[95vh] overflow-y-auto rounded-t-[2.5rem] sm:rounded-2xl shadow-2xl border-t sm:border border-white">

                {{-- MODAL HEADER --}}
                <div
                    class="sticky top-0 z-20 flex items-center justify-between p-6 border-b md:p-8 bg-white/80 backdrop-blur-md border-slate-100">
                    <div class="flex items-center gap-3 text-left md:gap-4">
                        <div
                            class="flex items-center justify-center w-10 h-10 text-white bg-blue-600 shadow-lg md:w-12 md:h-12 rounded-2xl">
                            <i class="text-lg md:text-xl fa-building fa-solid"></i>
                        </div>
                        <div>
                            <h3 class="text-lg font-bold leading-tight md:text-xl text-slate-800"
                                x-text="selectedCustomer.company_name"></h3>
                            <p class="text-xs md:text-xs font-bold text-slate-500 uppercase tracking-wide"
                                x-text="'CUSTOMER ID: #' + selectedCustomer.id"></p>
                        </div>
                    </div>
                    <button @click="openProfile = false"
                        class="flex items-center justify-center w-10 h-10 transition-all rounded-full hover:bg-rose-50 hover:text-rose-500 text-slate-300" aria-label="{{ __('Close') }}">
                        <i class="text-2xl fa-solid fa-circle-xmark"></i>
                    </button>
                </div>

                {{-- MODAL BODY --}}
                <div class="p-6 space-y-6 md:p-8 md:space-y-8">
                    <section class="grid grid-cols-1 gap-6 lg:grid-cols-3">
                        {{-- LEFT COL: BASIC INFO --}}
                        <div
                            class="lg:col-span-2 bg-white p-6 md:p-8 rounded-2xl border border-slate-100 shadow-sm space-y-6">
                            <h4
                                class="text-xs font-bold text-blue-600 uppercase tracking-wide flex items-center gap-2">
                                <span class="w-2 h-2 bg-blue-600 rounded-full"></span> {{ __('Company Profile') }}
                            </h4>
                            <div class="grid grid-cols-1 gap-6 text-left sm:grid-cols-2">
                                <div class="space-y-1">
                                    <label
                                        class="text-xs text-slate-500 font-bold uppercase block tracking-tighter">{{ __('PIC Name') }}</label>
                                    <p class="text-sm font-bold text-slate-700"
                                        x-text="selectedCustomer.contacts?.[0]?.name || '-'"></p>
                                </div>
                                <div class="space-y-1">
                                    <label
                                        class="text-xs text-slate-500 font-bold uppercase block tracking-tighter">{{ __('Email Address') }}</label>
                                    <p class="text-sm font-bold break-all text-slate-700" x-text="selectedCustomer.email">
                                    </p>
                                </div>
                                <div class="space-y-1">
                                    <label
                                        class="text-xs text-slate-500 font-bold uppercase block tracking-tighter">{{ __('Phone Number') }}</label>
                                    <p class="text-sm font-bold text-slate-700"
                                        x-text="selectedCustomer.contacts?.[0]?.phone || '-'"></p>
                                </div>
                                <div class="space-y-1">
                                    <label
                                        class="text-xs text-slate-500 font-bold uppercase block tracking-tighter">{{ __('Account Status') }}</label>
                                    <span
                                        :class="selectedCustomer.status === 'active' ? 'text-emerald-600 bg-emerald-50' :
                                            'text-amber-600 bg-amber-50'"
                                        class="inline-flex items-center gap-1.5 px-3 py-1 rounded-lg text-xs font-bold uppercase">
                                        <i :class="selectedCustomer.status === 'active' ? 'fa-circle-check' :
                                            'fa-circle-exclamation'"
                                            class="fa-solid"></i>
                                        <span x-text="selectedCustomer.status"></span>
                                    </span>
                                </div>
                            </div>
                        </div>

                        {{-- RIGHT COL: ADDRESS CARD --}}
                        <div
                            class="bg-blue-600 p-6 md:p-8 rounded-2xl shadow-xl shadow-blue-100 text-white relative overflow-hidden flex flex-col justify-between min-h-[160px]">
                            <div class="relative z-10">
                                <h4 class="text-xs font-bold text-blue-200 uppercase tracking-wide mb-4">{{ __('Registered Office') }}</h4>
                                <p class="text-sm italic font-medium leading-relaxed"
                                    x-text="selectedCustomer.addresses?.[0]?.address_line || 'No address provided yet.'">
                                </p>
                            </div>
                            <i
                                class="absolute bottom-[-10px] right-[-10px] text-6xl fa-solid fa-map-location-dot opacity-10"></i>
                        </div>
                    </section>

                    {{-- PRODUCT HISTORY TABLE --}}
                    <section class="bg-white p-6 md:p-8 rounded-2xl border border-slate-100 shadow-sm">
                        <div class="flex items-center justify-between mb-6">
                            <h4
                                class="text-xs font-bold text-emerald-500 uppercase tracking-wide flex items-center gap-2">
                                <span class="w-2 h-2 rounded-full bg-emerald-500"></span> {{ __('Product History') }}
                            </h4>
                        </div>

                        <div class="-mx-6 overflow-x-auto md:mx-0">
                            <table class="app-data-table w-full text-sm text-left min-w-[600px]">
                                <thead class="text-xs font-bold uppercase text-slate-500 border-b border-slate-50">
                                    <tr>
                                        <th class="px-6 py-4">{{ __('Product Info') }}</th>
                                        <th class="px-4 py-4 text-center">{{ __('Qty') }}</th>
                                        <th class="px-4 py-4 text-center">{{ __('Status') }}</th>
                                        <th class="px-6 py-4 text-right">{{ __('Dosage Request') }}</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-50">
                                    {{-- Loop through bookings and their products --}}
                                    <template x-if="selectedCustomer.bookings && selectedCustomer.bookings.length > 0">
                                        <template x-for="booking in selectedCustomer.bookings" :key="booking.id">
                                            <template x-for="product in booking.products" :key="product.id">
                                                <tr class="transition-colors hover:bg-slate-50/50">
                                                    <td class="px-6 py-4">
                                                        <div class="font-bold text-slate-700"
                                                            x-text="product.product_name"></div>
                                                        <div class="text-xs text-slate-500 font-medium"
                                                            x-text="'REF: ' + (booking.booking_code || 'N/A')"></div>
                                                    </td>
                                                    <td class="px-4 py-4 text-center">
                                                        <span
                                                            class="px-2.5 py-1 bg-slate-100 rounded-lg font-bold text-slate-600 text-xs"
                                                            x-text="window.formatSmartNumber(product.quantity, 0, '0') + ' ' + (product.unit || 'Box')"></span>
                                                    </td>
                                                    <td class="px-4 py-4 text-center">
                                                        <span
                                                            class="text-xs font-bold text-slate-500 uppercase tracking-tighter"
                                                            x-text="booking.status"></span>
                                                    </td>
                                                    <td class="px-6 py-4">
                                                        <div class="flex flex-col items-end gap-1.5">
                                                            <div class="flex items-center gap-2">
                                                                <span
                                                                    class="text-xs font-bold text-slate-300 uppercase italic">{{ __('Min') }}</span>
                                                                <span
                                                                    class="px-2 py-1 bg-slate-50 border border-slate-100 rounded-md text-xs font-bold text-slate-700 min-w-[55px] text-center"
                                                                    x-text="window.formatSmartNumber(product.dmin, 4, '0') + ' kGy'"></span>
                                                            </div>
                                                            <div class="flex items-center gap-2">
                                                                <span
                                                                    class="text-xs font-bold text-slate-300 uppercase italic">{{ __('Max') }}</span>
                                                                <span
                                                                    class="px-2 py-1 bg-slate-50 border border-slate-100 rounded-md text-xs font-bold text-slate-700 min-w-[55px] text-center"
                                                                    x-text="window.formatSmartNumber(product.dmax, 4, '0') + ' kGy'"></span>
                                                            </div>
                                                        </div>
                                                    </td>
                                                </tr>
                                            </template>
                                        </template>
                                    </template>

                                    {{-- Empty State for History --}}
                                    <template x-if="!selectedCustomer.bookings || selectedCustomer.bookings.length === 0">
                                        <tr>
                                            <td colspan="4" class="px-6 py-12 italic text-center text-slate-500">
                                                {{ __('No product history found for this customer.') }}
                                            </td>
                                        </tr>
                                    </template>
                                </tbody>
                            </table>
                        </div>
                    </section>
                </div>
            </div>
        </div>

        {{-- MODAL EDIT --}}
        {{-- MODAL EDIT (Step-by-Step matching Create Modal) --}}
        <div @click.self="openEdit = false" @keydown.escape.stop="openEdit = false" data-ui-modal role="dialog" aria-modal="true" tabindex="-1" x-cloak x-show="openEdit" x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100" x-data="customerWizard('openEdit')"
            class="fixed inset-0 z-50 flex items-end justify-center p-0 sm:items-center sm:p-4 bg-slate-900/60 backdrop-blur-sm"
           >

            <div x-cloak x-show="openEdit"
                x-transition:enter="transition ease-out duration-200"
                x-transition:enter-start="opacity-0 translate-y-full sm:scale-95 sm:translate-y-8"
                x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100 sm:translate-y-0"
                class="bg-white w-full max-w-2xl rounded-t-[2.5rem] sm:rounded-2xl shadow-2xl overflow-hidden max-h-[95vh] overflow-y-auto">

                {{-- STEP TRACKER --}}
                <div class="px-6 pt-10 pb-6 md:px-10 bg-slate-50/50">
                    <div class="relative flex items-center justify-between max-w-md mx-auto">
                        <div class="absolute top-5 left-0 w-full h-[2px] bg-slate-200 -z-0">
                            <div class="h-full transition-all duration-700 bg-blue-500"
                                :class="step === 1 ? 'w-0' : 'w-full'"></div>
                        </div>

                        <div class="relative z-10 flex flex-col items-center">
                            <div :class="step >= 1 ? 'bg-blue-600 border-blue-600 text-white shadow-lg shadow-blue-200' :
                                'bg-white border-slate-200 text-slate-500'"
                                class="flex items-center justify-center w-10 h-10 transition-all duration-500 border-2 rounded-2xl">
                                <template x-if="step > 1"><i class="text-xs fa-solid fa-check"></i></template>
                                <template x-if="step === 1"><span class="text-xs font-bold">01</span></template>
                            </div>
                        </div>

                        <div class="relative z-10 flex flex-col items-center">
                            <div :class="step >= 2 ? 'bg-blue-600 border-blue-600 text-white shadow-lg shadow-blue-200' :
                                'bg-white border-slate-200 text-slate-500'"
                                class="flex items-center justify-center w-10 h-10 transition-all duration-500 border-2 rounded-2xl">
                                <span class="text-xs font-bold">02</span>
                            </div>
                        </div>
                    </div>
                    <div class="mt-4 text-center">
                        <h4 class="text-lg font-bold text-slate-800"
                            x-text="step === 1 ? 'Update Company Info' : 'Update Contact Details'"></h4>
                        <p class="text-xs font-medium text-slate-500">{{ __('Modify the fields you wish to change') }}</p>
                    </div>
                </div>

                <form :action="`/admin/customerList/${selectedCustomer.id}`" method="POST" x-ref="wizardForm" novalidate @submit="validateSubmission($event)" class="px-6 pb-10 md:px-10">
                    @csrf
                    @method('PUT')

                    {{-- STEP 1: COMPANY --}}
                    <div x-cloak x-show="step === 1" data-wizard-step="1" x-transition:enter="transition duration-200" class="mt-6 space-y-5">
                        <div class="space-y-2">
                            <label class="text-xs font-bold uppercase tracking-wide text-slate-500 ml-1">{{ __('Company Name') }}</label>
                            <input type="text" name="company_name" x-model="selectedCustomer.company_name" required
                                class="w-full px-5 py-3.5 text-sm font-semibold bg-slate-50 border-transparent rounded-2xl focus:ring-4 focus:ring-blue-500/10 focus:border-blue-500 border focus:bg-white outline-none transition-all">
                        </div>
                        <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
                            <div class="space-y-2">
                                <label
                                    class="text-xs font-bold uppercase tracking-wide text-slate-500 ml-1">{{ __('Industry') }}</label>
                                <input type="text" name="industry" x-model="selectedCustomer.industry"
                                    class="w-full px-5 py-3.5 text-sm font-semibold bg-slate-50 border-transparent rounded-2xl focus:ring-4 focus:ring-blue-500/10 focus:border-blue-500 border focus:bg-white outline-none transition-all">
                            </div>
                            <div class="space-y-2">
                                <label class="text-xs font-bold uppercase tracking-wide text-slate-500 ml-1">{{ __('Tax ID (NPWP)') }}</label>
                                <input type="text" name="npwp" x-model="selectedCustomer.npwp"
                                    class="w-full px-5 py-3.5 text-sm font-semibold bg-slate-50 border-transparent rounded-2xl focus:ring-4 focus:ring-blue-500/10 focus:border-blue-500 border focus:bg-white outline-none transition-all">
                            </div>
                        </div>
                        <div class="space-y-2 text-left">
                            <label
                                class="text-xs font-bold uppercase tracking-wide text-slate-500 ml-1">{{ __('Address') }}</label>
                            <textarea name="address_line" required rows="3"
                                x-model="selectedCustomer.address_line"
                                class="w-full px-5 py-3.5 text-sm font-semibold bg-slate-50 border-transparent rounded-2xl focus:ring-4 focus:ring-blue-500/10 focus:border-blue-500 border focus:bg-white outline-none transition-all"></textarea>
                        </div>
                    </div>

                    {{-- STEP 2: PIC (Update ini agar sinkron dengan Controller updateAdmin) --}}
                    <div x-cloak x-show="step === 2" data-wizard-step="2" x-transition:enter="transition duration-200"
                        class="mt-6 space-y-5 text-left">
                        <div class="space-y-2">
                            <label class="text-xs font-bold uppercase tracking-wide text-slate-500 ml-1">{{ __('PIC Name') }}</label>

                            {{-- GANTI name="name" MENJADI name="contact_name" --}}
                            <input type="text" name="contact_name" required
                                :value="selectedCustomer.contacts && selectedCustomer.contacts.length > 0 ? selectedCustomer
                                    .contacts[0].name : ''"
                                class="w-full px-5 py-3.5 text-sm font-semibold bg-slate-50 border-transparent rounded-2xl focus:ring-4 focus:ring-blue-500/10 focus:border-blue-500 border focus:bg-white outline-none transition-all">
                        </div>

                        <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
                            <div class="space-y-2 text-left">
                                <label
                                    class="text-xs font-bold uppercase tracking-wide text-slate-500 ml-1">{{ __('Phone') }}</label>

                                {{-- PASTIKAN name="contact_phone" --}}
                                <input type="text" name="contact_phone" required
                                    :value="selectedCustomer.contacts && selectedCustomer.contacts.length > 0 ? selectedCustomer
                                        .contacts[0].phone : ''"
                                    class="w-full px-5 py-3.5 text-sm font-semibold bg-slate-50 border-transparent rounded-2xl focus:ring-4 focus:ring-blue-500/10 focus:border-blue-500 border focus:bg-white outline-none transition-all">
                            </div>

                            <div class="space-y-2 text-left">
                                <label
                                    class="text-xs font-bold uppercase tracking-wide text-slate-500 ml-1">{{ __('Email') }}</label>
                                <input type="email" name="email" required x-model="selectedCustomer.email"
                                    class="w-full px-5 py-3.5 text-sm font-semibold bg-slate-50 border-transparent rounded-2xl focus:ring-4 focus:ring-blue-500/10 focus:border-blue-500 border focus:bg-white outline-none transition-all">
                            </div>
                        </div>
                        <details class="rounded-xl border border-amber-200 p-4 text-sm"><summary class="cursor-pointer font-semibold">{{ __('Reset Customer Password (Optional)') }}</summary><p class="mt-2 text-slate-600">{{ __('Requires confirmation and a reason. Leave blank to keep the password.') }}</p><label class="mt-3 block">{{ __('New Password') }}<input name="password" type="password" autocomplete="new-password" minlength="8" class="mt-1 w-full rounded-lg border p-3"></label><label class="mt-3 block">{{ __('Confirm New Password') }}<input name="password_confirmation" type="password" autocomplete="new-password" minlength="8" class="mt-1 w-full rounded-lg border p-3"></label><div class="mt-4 space-y-3 rounded-xl border border-amber-200 p-3 text-sm"><label class="block">{{ __('Reason for account or role change') }}<input name="override_reason" maxlength="2000" class="mt-1 w-full rounded-lg border p-3"></label><label class="flex items-start gap-2"><input type="checkbox" name="confirmed" value="1" class="mt-1">{{ __('I confirm this account change.') }}</label></div></details>
                    </div>

                    {{-- FOOTER BUTTONS --}}
                    <div class="flex items-center justify-between pt-6 mt-10 border-t border-slate-50">
                        <button type="button" x-cloak x-show="step > 1" @click="prevStep()"
                            class="flex items-center gap-2 px-4 py-2 text-sm font-bold transition-colors text-slate-500 hover:text-slate-800">
                            <i class="fa-solid fa-arrow-left"></i> {{ __('Back') }}
                        </button>
                        <div x-cloak x-show="step === 1"></div>

                        <div class="flex items-center gap-3">
                            <button type="button" @click="openEdit = false"
                                class="px-5 py-2.5 text-sm font-bold text-slate-500 hover:text-rose-500 transition-colors">{{ __('Discard') }}</button>

                            <button type="button" x-cloak x-show="step < totalSteps" @click="validateAndNext()"
                                class="px-8 py-3.5 text-xs font-bold tracking-wide text-white uppercase bg-slate-900 rounded-2xl hover:bg-blue-600 transition-all active:scale-95 shadow-lg shadow-slate-200">
                                {{ __('Next Step') }}
                            </button>

                            <button type="submit" x-cloak x-show="step === totalSteps"
                                class="px-8 py-3.5 text-xs font-bold tracking-wide text-white uppercase bg-blue-600 rounded-2xl hover:bg-blue-700 transition-all active:scale-95 shadow-lg shadow-blue-200">
                                {{ __('Save Changes') }}
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        {{-- MODAL DELETE CONFIRMATION --}}
        <div @click.self="openDelete = false" @keydown.escape.stop="openDelete = false" data-ui-modal role="dialog" aria-modal="true" tabindex="-1" x-cloak x-show="openDelete" x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
            class="fixed inset-0 z-[60] flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-sm">

            <div x-cloak x-show="openDelete"
                x-transition:enter="transition ease-out duration-200 transform"
                x-transition:enter-start="opacity-0 scale-95" x-transition:enter-end="opacity-100 scale-100"
                class="bg-white w-full max-w-md rounded-2xl shadow-2xl overflow-hidden p-8 text-center">

                {{-- ICON --}}
                <div class="flex items-center justify-center w-20 h-20 mx-auto mb-6 bg-rose-50 rounded-3xl">
                    <i class="text-3xl fa-solid fa-triangle-exclamation text-rose-500"></i>
                </div>

                {{-- TEXT --}}
                <h3 class="mb-2 text-xl font-bold text-slate-800">{{ __('Delete Customer?') }}</h3>
                <p class="mb-8 text-sm font-medium leading-relaxed text-slate-500">
                    {{ __('Are you sure you want to delete') }} <span class="font-bold text-slate-800"
                        x-text="selectedCustomer.company_name"></span>{{ __('? Customers with operational history cannot be deleted.') }}
                </p>

                {{-- ACTIONS --}}
                <div class="flex flex-col gap-3 sm:flex-row">
                    <button @click="openDelete = false"
                        class="flex-1 px-6 py-4 text-sm font-bold transition-all bg-slate-100 text-slate-600 rounded-2xl hover:bg-slate-200 active:scale-95">
                        {{ __('Keep Customer') }}
                    </button>

                    <form :action="`/admin/customerList/${selectedCustomer.id}`" method="POST" class="flex-1" data-delete-confirmed="true">
                        @csrf
                        @method('DELETE')
                        <button type="submit"
                            class="w-full px-6 py-4 text-sm font-bold text-white transition-all shadow-lg bg-rose-500 rounded-2xl hover:bg-rose-600 active:scale-95 shadow-rose-200">
                            {{ __('Yes, Delete') }}
                        </button>
                    </form>
                </div>
            </div>
        </div>

    </div> {{-- AKHIR DARI DIV X-DATA UTAMA --}}

@endsection
