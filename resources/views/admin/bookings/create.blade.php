@extends('admin.layout.app')

@section('title', __('New Order'))

@section('content')
    <div class="w-full pb-10 space-y-6">
        <a href="{{ route('admin.bookings') }}" class="inline-flex items-center gap-2 text-sm font-semibold text-slate-500 hover:text-slate-900"><i class="fa-solid fa-arrow-left" aria-hidden="true"></i> {{ __('Order Management') }}</a>
        <x-page-header eyebrow="{{ __('Operations') }}" title="{{ __('New Order') }}" description="{{ __('Fill in the product details; volume, weight and density are calculated automatically.') }}" />

        {{-- NOTIFIKASI ERROR VALIDASI LARAVEL --}}
        {{-- @if ($errors->any())
            <div class="p-4 mb-4 text-sm text-red-700 bg-red-100 rounded-2xl dark:bg-slate-800 dark:text-red-400">
                <span class="font-bold">Terjadi Kesalahan:</span>
                <ul class="mt-1 list-disc list-inside">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif --}}

        <div class="bg-white shadow-sm border border-slate-100 rounded-2xl md:rounded-2xl overflow-hidden">
            <div class="p-6 md:p-10">
                <form id="mainBookingForm" class="space-y-8">
                    @csrf

                    {{-- SELECT CUSTOMER --}}
                    <div class="p-5 space-y-3 border border-blue-100 bg-blue-50/50 rounded-3xl md:p-8">
                        <label class="text-xs md:text-xs font-bold text-blue-600 uppercase tracking-wide ml-1">
                            {{ __('Customer Owner') }} <span class="text-red-500">*</span>
                        </label>
                        <select id="in_customer_id"
                            class="w-full px-4 py-3.5 bg-white border border-blue-100 rounded-2xl font-bold text-slate-700 focus:ring-4 focus:ring-blue-500/5 outline-none transition-all">
                            <option value="" disabled {{ old('customer_id') ? '' : 'selected' }}>{{ __('Choose Customer...') }}
                            </option>
                            @foreach ($customers as $customer)
                                <option value="{{ $customer->id }}"
                                    {{ old('customer_id') == $customer->id ? 'selected' : '' }}>
                                    {{ $customer->contacts->first()->name ?? 'No Name' }} ({{ $customer->email }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    {{-- BOOKING CODE --}}
                    <div class="px-2">
                        <label class="text-xs md:text-xs font-bold text-slate-500 uppercase tracking-wide ml-1">
                            {{ __('Generated Booking Code') }}
                        </label>
                        <input type="text" id="display_booking_code_input"
                            class="w-full px-4 py-3.5 bg-slate-50 border border-slate-100 rounded-2xl font-bold text-blue-600 tracking-wide mt-1"
                            readonly value="Generating...">
                    </div>

                    {{-- PRODUCT INFO GRID --}}
                    <div class="grid grid-cols-1 gap-6 md:grid-cols-2 lg:gap-8">
                        <div class="space-y-2">
                            <label
                                class="text-xs md:text-xs font-bold text-slate-700 uppercase tracking-wide ml-1">
                                {{ __('Product Name') }} <span class="text-red-500">*</span>
                            </label>
                            <input type="text" id="in_product_name" value="{{ old('product_name') }}"
                                class="w-full px-5 py-3.5 bg-slate-50 border border-slate-100 rounded-2xl font-bold focus:bg-white transition-colors">
                        </div>
                        <div class="space-y-2">
                            <label
                                class="text-xs md:text-xs font-bold text-slate-700 uppercase tracking-wide ml-1">
                                {{ __('Product Type') }} <span class="text-red-500">*</span>
                            </label>
                            <input type="text" id="in_product_type" required value="{{ old('product_type') }}"
                                class="w-full px-5 py-3.5 bg-slate-50 border border-slate-100 rounded-2xl font-bold focus:bg-white transition-colors">
                        </div>
                    </div>

                    {{-- WEIGHT GRID --}}
                    <div class="grid grid-cols-1 gap-6 md:grid-cols-2 lg:gap-8">
                        <div class="space-y-2">
                            <label
                                class="text-xs md:text-xs font-bold text-slate-700 uppercase tracking-wide ml-1">
                                {{ __('Nett Weight / Pcs (Kg)') }} <span class="text-red-500">*</span>
                            </label>
                            <input type="number" step="any" id="in_net_pcs" value="{{ old('net_weight_pcs') }}"
                                class="w-full px-5 py-3.5 bg-slate-50 border border-slate-100 rounded-2xl font-bold focus:bg-white transition-colors">
                        </div>
                        <div class="space-y-2">
                            <label
                                class="text-xs md:text-xs font-bold text-slate-700 uppercase tracking-wide ml-1">
                                {{ __('Gross Weight / Pcs (Kg)') }} <span class="text-red-500">*</span>
                            </label>
                            <input type="number" step="any" id="in_gross_pcs" value="{{ old('gross_weight_per_pcs') }}"
                                class="w-full px-5 py-3.5 bg-slate-50 border border-slate-100 rounded-2xl font-bold focus:bg-white transition-colors">
                        </div>
                    </div>

                    {{-- DOSE & DIMENSION GRID --}}
                    @php
                        // Memecah kembali string pack '20x10x10' menjadi P, L, T jika ada data old
                        $oldDim = old('dimension_pack') ? explode('x', old('dimension_pack')) : ['', '', ''];
                    @endphp
                    <div class="grid grid-cols-1 gap-6 lg:grid-cols-2 lg:gap-8">
                        <div class="space-y-2">
                            <label
                                class="text-xs md:text-xs font-bold text-slate-700 uppercase tracking-wide ml-1">
                                {{ __('Dose Range (kGy)') }} <span class="text-red-500">*</span>
                            </label>
                            <div class="flex gap-3">
                                <input type="number" step="any" id="in_dmin" placeholder="Min"
                                    value="{{ old('dmin') }}"
                                    class="w-1/2 px-5 py-3.5 bg-slate-50 border border-slate-100 rounded-2xl font-bold focus:bg-white">
                                <input type="number" step="any" id="in_dmax" placeholder="Max"
                                    value="{{ old('dmax') }}"
                                    class="w-1/2 px-5 py-3.5 bg-slate-50 border border-slate-100 rounded-2xl font-bold focus:bg-white">
                            </div>
                        </div>
                        <div class="space-y-2">
                            <label
                                class="text-xs md:text-xs font-bold text-slate-700 uppercase tracking-wide ml-1">
                                {{ __('Dimension (P x L x T) cm') }} <span class="text-red-500">*</span>
                            </label>
                            <div class="grid grid-cols-3 gap-2">
                                <input type="number" id="in_length" placeholder="P" value="{{ $oldDim[0] ?? '' }}"
                                    class="px-2 py-3.5 bg-slate-50 border border-slate-100 rounded-2xl text-center font-bold focus:bg-white">
                                <input type="number" id="in_width" placeholder="L" value="{{ $oldDim[1] ?? '' }}"
                                    class="px-2 py-3.5 bg-slate-50 border border-slate-100 rounded-2xl text-center font-bold focus:bg-white">
                                <input type="number" id="in_height" placeholder="T" value="{{ $oldDim[2] ?? '' }}"
                                    class="px-2 py-3.5 bg-slate-50 border border-slate-100 rounded-2xl text-center font-bold focus:bg-white">
                            </div>
                        </div>
                    </div>

                    {{-- QTY & UNIT GRID --}}
                    <div class="grid grid-cols-1 gap-6 md:grid-cols-3 lg:gap-8">
                        <div class="space-y-2">
                            <label
                                class="text-xs md:text-xs font-bold text-slate-700 uppercase tracking-wide ml-1">
                                {{ __('Quantity') }} <span class="text-red-500">*</span>
                            </label>
                            <input type="number" min="1" step="1" id="in_qty"
                                value="{{ old('quantity') }}"
                                class="w-full px-5 py-3.5 bg-slate-50 border border-slate-100 rounded-2xl font-bold">
                        </div>
                        <div class="space-y-2">
                            <label
                                class="text-xs md:text-xs font-bold text-slate-700 uppercase tracking-wide ml-1">
                                {{ __('Unit') }} <span class="text-red-500">*</span>
                            </label>
                            <select id="in_unit"
                                class="w-full px-5 py-3.5 bg-slate-50 border border-slate-100 rounded-2xl font-bold outline-none">
                                <option value="box" {{ old('unit') == 'box' ? 'selected' : '' }}>{{ __('BOX / DUS') }}</option>
                                <option value="sack" {{ old('unit') == 'sack' ? 'selected' : '' }}>{{ __('SACK') }}</option>
                                <option value="drum" {{ old('unit') == 'drum' ? 'selected' : '' }}>{{ __('DRUM') }}</option>
                            </select>
                        </div>
                        <div class="space-y-2">
                            <label
                                class="text-xs md:text-xs font-bold text-slate-700 uppercase tracking-wide ml-1">
                                {{ __('Temp Req.') }}
                            </label>
                            <input type="text" id="in_temp" placeholder="None" value="{{ old('expect_temp') }}"
                                class="w-full px-5 py-3.5 bg-slate-50 border border-slate-100 rounded-2xl font-bold">
                        </div>
                    </div>

                    {{-- OPTIONAL PRODUCT PHOTO --}}
                    <div class="space-y-3">
                        <label for="product_photo_file"
                            class="block ml-1 text-xs md:text-xs font-bold text-slate-700 uppercase tracking-wide">
                            {{ __('Product Photo') }}
                            <span class="ml-1 font-medium text-slate-500 normal-case">{{ __('(Optional)') }}</span>
                        </label>

                        <div class="p-5 border border-slate-200 bg-slate-50 rounded-2xl">
                            <input type="file" id="product_photo_file" name="product_photo"
                                accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                                class="block w-full text-sm text-slate-600
                   file:mr-4 file:rounded-xl file:border-0
                   file:bg-blue-100 file:px-4 file:py-2.5
                   file:font-bold file:text-blue-700
                   hover:file:bg-blue-200">

                            <p class="mt-2 text-xs text-slate-500">
                                {{ __('JPG, JPEG, PNG, or WebP. Maximum 5 MB.') }}
                            </p>

                            <div id="product_photo_preview" class="mt-3"></div>
                        </div>
                    </div>

                    {{-- LIVE CALCULATION RESULTS --}}
                    <div class="p-6 space-y-6 border border-slate-100 bg-slate-50 rounded-2xl md:p-8">
                        <div class="flex items-center gap-2">
                            <i class="text-blue-600 fa-solid fa-calculator"></i>
                            <h3 class="text-xs md:text-xs font-bold text-blue-600 uppercase tracking-wide">{{ __('Live Calculation Results') }}</h3>
                        </div>
                        <div class="grid grid-cols-1 gap-6 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-6">
                            <div class="flex flex-col p-3 bg-white border border-slate-100 rounded-2xl">
                                <span class="text-xs font-bold text-slate-500 uppercase tracking-tight">{{ __('Vol/Pcs (cm³)') }}</span>
                                <p id="res_vol_pcs" class="text-lg font-bold text-slate-800 truncate">0</p>
                            </div>
                            <div class="flex flex-col p-3 bg-white border border-slate-100 rounded-2xl">
                                <span class="text-xs font-bold text-slate-500 uppercase tracking-tight">{{ __('Total Vol (cm³)') }}</span>
                                <p id="res_vol_total" class="text-lg font-bold text-slate-800 truncate">0</p>
                            </div>
                            <div class="flex flex-col p-3 bg-white border border-slate-100 rounded-2xl">
                                <span class="text-xs font-bold text-slate-500 uppercase tracking-tight">{{ __('Nett Total (kg)') }}</span>
                                <p id="res_net_total" class="text-lg font-bold text-slate-800 truncate">0</p>
                            </div>
                            <div class="flex flex-col p-3 bg-white border border-slate-100 rounded-2xl">
                                <span class="text-xs font-bold text-slate-500 uppercase tracking-tight">{{ __('Gross Total (kg)') }}</span>
                                <p id="res_gross_total" class="text-lg font-bold text-slate-800 truncate">0</p>
                            </div>
                            <div class="flex flex-col p-3 bg-white border border-slate-100 rounded-2xl">
                                <span class="text-xs font-bold text-slate-500 uppercase tracking-tight">{{ __('Density (Nett)') }}</span>
                                <p id="res_density_nett" class="text-lg font-bold text-blue-600 truncate">0</p>
                            </div>
                            <div class="flex flex-col p-3 bg-white border border-slate-100 rounded-2xl">
                                <span class="text-xs font-bold text-slate-500 uppercase tracking-tight">{{ __('Density (Gross)') }}</span>
                                <p id="res_density_gross" class="text-lg font-bold text-blue-600 truncate">0</p>
                            </div>
                        </div>
                    </div>

                    {{-- FOOTER BUTTONS --}}
                    <div class="flex flex-col items-center justify-between gap-4 pt-8 border-t sm:flex-row">
                        <a href="{{ route('admin.bookings') }}"
                            class="w-full text-sm font-bold text-center text-slate-500 transition-colors sm:w-auto hover:text-slate-600">
                            {{ __('Cancel') }}
                        </a>
                        <button type="button" onclick="openVerifyModal()"
                            class="w-full px-12 py-4 text-sm font-bold text-white transition-all bg-blue-600 shadow-xl sm:w-auto rounded-2xl hover:bg-blue-700 active:scale-95 shadow-blue-200">
                            {{ __('Review Order') }} <i class="ml-2 fa-solid fa-magnifying-glass"></i>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- Tambahan independen: foto opsional, tidak memengaruhi spesifikasi atau perhitungan. --}}
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const input = document.getElementById('product_photo_file');
            const preview = document.getElementById('product_photo_preview');
            if (input && preview) input.addEventListener('change', function() {
                preview.replaceChildren();
                if (!input.files?.[0]) return;
                const img = document.createElement('img');
                img.src = URL.createObjectURL(input.files[0]);
                img.alt = 'Pratinjau foto produk';
                img.className = 'max-h-36 rounded-xl object-contain';
                img.onload = () => URL.revokeObjectURL(img.src);
                preview.appendChild(img);
            });
        });
    </script>
    @include('admin.bookings.partials.order-detail')

    <script>
        function formatNum(num, decimals = 2) {
            return window.formatSmartNumber(num, decimals, '0');
        }

        document.addEventListener('DOMContentLoaded', function() {
            fetchBookingCode();

            // Pasang event listener ke semua input agar kalkulasi live
            ['in_qty', 'in_length', 'in_width', 'in_height', 'in_net_pcs', 'in_gross_pcs'].forEach(id => {
                const el = document.getElementById(id);
                if (el) el.addEventListener('input', calculateSummary);
            });

            // PICU UTK KALKULASI ULANG JIKA ADA DATA OLD/KEMBALI DARI ERROR VALIDASI
            calculateSummary();
        });

        function fetchBookingCode() {
            fetch('/admin/bookings/generate-code')
                .then(res => res.json())
                .then(data => {
                    document.getElementById('display_booking_code_input').value = data.code;
                })
                .catch(err => {
                    console.error('Failed generate code:', err);
                    document.getElementById('display_booking_code_input').value = 'ERROR';
                });
        }

        function calculateSummary() {
            const qty = parseFloat(document.getElementById('in_qty').value) || 0;
            const l = parseFloat(document.getElementById('in_length').value) || 0;
            const w = parseFloat(document.getElementById('in_width').value) || 0;
            const h = parseFloat(document.getElementById('in_height').value) || 0;
            const net_pcs = parseFloat(document.getElementById('in_net_pcs').value) || 0;
            const gross_pcs = parseFloat(document.getElementById('in_gross_pcs').value) || 0;

            const vol_pcs = l * w * h;
            const vol_total = vol_pcs * qty;
            const net_total = net_pcs * qty;
            const gross_total = gross_pcs * qty;
            const dNett = vol_total > 0 ? (net_total / vol_total) : 0;
            const dGross = vol_total > 0 ? (gross_total / vol_total) : 0;

            document.getElementById('res_vol_pcs').innerText = formatNum(vol_pcs, 2);
            document.getElementById('res_vol_total').innerText = formatNum(vol_total, 2);
            document.getElementById('res_net_total').innerText = formatNum(net_total, 2);
            document.getElementById('res_gross_total').innerText = formatNum(gross_total, 2);
            document.getElementById('res_density_nett').innerText = formatNum(dNett, 6);
            document.getElementById('res_density_gross').innerText = formatNum(dGross, 6);

            return {
                vol_pcs,
                vol_total,
                net_total,
                gross_total,
                dNett,
                dGross
            };
        }

        function openVerifyModal() {
            const customer = document.getElementById('in_customer_id');
            const prodName = document.getElementById('in_product_name');
            const qtyVal = document.getElementById('in_qty').value;
            const prodType = document.getElementById('in_product_type');

            if (!customer.value || !prodName.value || !qtyVal || !prodType) {
                window.flagField(prodName, @js(__('Enter the customer, product name, product type and quantity.')));
                return;
            }

            const calc = calculateSummary();

            try {
                document.getElementById('check_product_name').innerText = prodName.value;
                document.getElementById('check_qty').innerText = formatNum(qtyVal, 0);
                document.getElementById('check_unit').innerText = document.getElementById('in_unit').value;

                const dminValue = document.getElementById('in_dmin').value;
                const dmaxValue = document.getElementById('in_dmax').value;
                const doseContainer = document.getElementById('check_dmin').parentElement;

                if (dmaxValue) {
                    doseContainer.innerHTML =
                        `<span id="check_dmin">${formatNum(dminValue, 2)}</span> - <span id="check_dmax">${formatNum(dmaxValue, 2)}</span> kGy`;
                } else {
                    doseContainer.innerHTML = `<span id="check_dmin">${formatNum(dminValue, 2)}</span> kGy`;
                }

                document.getElementById('check_dimension').innerText =
                    `${document.getElementById('in_length').value}x${document.getElementById('in_width').value}x${document.getElementById('in_height').value} cm`;

                document.getElementById('mod_vol_pcs').value = formatNum(calc.vol_pcs, 2);
                document.getElementById('mod_vol_total').value = formatNum(calc.vol_total, 2);
                document.getElementById('mod_net_pcs').value = formatNum(document.getElementById('in_net_pcs').value, 2);
                document.getElementById('mod_net_total').value = formatNum(calc.net_total, 2);
                document.getElementById('mod_density_nett').value = formatNum(calc.dNett, 6);
                document.getElementById('mod_density_gross').value = formatNum(calc.dGross, 6);

                document.getElementById('final_customer_id').value = customer.value;
                document.getElementById('final_product_name').value = prodName.value;
                document.getElementById('final_product_type').value = document.getElementById('in_product_type').value;
                document.getElementById('final_qty').value = qtyVal;
                document.getElementById('final_unit').value = document.getElementById('in_unit').value;
                document.getElementById('final_dmin').value = document.getElementById('in_dmin').value;
                document.getElementById('final_dmax').value = document.getElementById('in_dmax').value;
                document.getElementById('final_dim_pack').value =
                    `${document.getElementById('in_length').value}x${document.getElementById('in_width').value}x${document.getElementById('in_height').value}`;
                document.getElementById('final_temp').value = document.getElementById('in_temp').value;

                document.getElementById('final_vol_per_pcs').value = calc.vol_pcs;
                document.getElementById('final_vol_total').value = calc.vol_total;
                document.getElementById('final_net_weight_pcs').value = document.getElementById('in_net_pcs').value;
                document.getElementById('final_total_net_weight').value = calc.net_total;
                document.getElementById('final_gross_pcs').value = document.getElementById('in_gross_pcs').value;
                document.getElementById('final_gross_total').value = calc.gross_total;
                document.getElementById('final_density_nett').value = calc.dNett;
                document.getElementById('final_density_gross').value = calc.dGross;

                if (typeof calculatePrice === "function") calculatePrice();

                document.getElementById('display_booking_code').innerText = document.getElementById(
                    'display_booking_code_input').value;
                const modal = document.getElementById('orderDetailModal');
                modal.classList.remove('hidden');
                modal.classList.add('flex');

            } catch (error) {
                console.error("Error modal:", error);
            }
        }
    </script>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const finalForm = document.getElementById('finalForm');
            const photoInput = document.getElementById('product_photo_file');

            if (!finalForm || !photoInput) return;

            finalForm.addEventListener('submit', function() {
                // Input file awalnya berada di mainBookingForm.
                // Pindahkan ke finalForm agar file ikut terkirim.
                if (photoInput.form !== finalForm) {
                    finalForm.appendChild(photoInput);
                }
            });
        });
    </script>
@endsection
