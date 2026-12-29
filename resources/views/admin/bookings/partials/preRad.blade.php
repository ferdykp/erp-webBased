<div data-ui-modal role="dialog" aria-modal="true" tabindex="-1" id="qcModal"
    class="fixed inset-0 z-[200] hidden items-start justify-center bg-slate-900/60 backdrop-blur-sm p-4 md:p-10 overflow-y-auto custom-scrollbar">

    <div
        class="bg-white w-full max-w-4xl rounded-2xl shadow-2xl overflow-hidden animate-in zoom-in duration-300 my-auto shadow-blue-900/20">

        {{-- Header: Created Sticky agar tetap terlihat saat scroll --}}
        <div class="sticky top-0 z-10 p-6 text-center border-b border-slate-100 bg-white/80 backdrop-blur-md">
            <button data-modal-dismiss type="button" onclick="closeQCModal()"
                class="absolute transition-colors right-8 top-6 text-slate-500 hover:text-slate-600" aria-label="{{ __('Close') }}">
                <i class="text-xl fa-solid fa-xmark"></i>
            </button>

            <div id="qcIcon" class="flex items-center justify-center mx-auto mb-3 shadow-sm w-14 h-14 rounded-2xl">
                <i class="text-xl fa-solid fa-shield-check"></i>
            </div>
            <h3 class="text-xl font-bold tracking-tight text-slate-800">{{ __('Final Quality Control Check') }}</h3>
            <p id="qcTargetStatus" class="text-xs font-bold uppercase tracking-[0.3em] text-blue-600 mt-1"></p>
        </div>

        <form id="qcForm" method="POST">
            @csrf @method('PUT')
            <input type="hidden" name="status" id="qcStatusInput">

            <div class="p-6 space-y-8 md:p-8">
                {{-- Customer & Summary Grid --}}
                <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                    {{-- Customer Details Card --}}
                    <div
                        class="p-5 border border-slate-100 rounded-2xl bg-white shadow-sm hover:border-blue-100 transition-colors">
                        <p class="text-xs font-bold text-slate-500 uppercase mb-4 tracking-wide">{{ __('Customer Details') }}
                        </p>
                        <div class="space-y-3">
                            <div class="flex items-center gap-4">
                                <div id="qcCustAvatar"
                                    class="flex items-center justify-center w-10 h-10 font-bold text-blue-600 rounded-xl bg-blue-50">
                                    ?</div>
                                <div>
                                    <h4 id="qcCustName" class="text-sm font-bold leading-tight text-slate-800">{{ __('Customer Name') }}</h4>
                                    <p id="qcCode" class="text-xs font-bold text-blue-500 uppercase">{{ __('#BOK-000') }}</p>
                                </div>
                            </div>
                            <div class="pt-3 space-y-2 border-t border-slate-50">
                                <div class="flex justify-between items-center text-xs">
                                    <span class="font-bold uppercase text-slate-500">{{ __('PIC Warehouse:') }}</span>
                                    <span id="qcPic" class="font-bold text-slate-700">-</span>
                                </div>
                                <div class="flex justify-between items-center text-xs">
                                    <span class="font-bold uppercase text-slate-500">{{ __('Arrival Time:') }}</span>
                                    <span id="qcArrival" class="font-bold text-slate-700">-</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Product Summary Card --}}
                    <div class="p-5 border border-slate-100 rounded-2xl bg-slate-50/50">
                        <p class="text-xs font-bold text-slate-500 uppercase mb-4 tracking-wide">{{ __('Product Summary') }}
                        </p>
                        <div class="grid grid-cols-1 gap-3 min-[420px]:grid-cols-2">
                            <div class="p-4 bg-white border shadow-sm rounded-2xl border-slate-100">
                                <p class="text-xs font-bold text-slate-500 uppercase">{{ __('Total Pallets') }}</p>
                                <p id="qcPalletCount" class="text-lg font-bold text-slate-800">0</p>
                            </div>
                            <div class="p-4 bg-white border shadow-sm rounded-2xl border-slate-100">
                                <p class="text-xs font-bold text-slate-500 uppercase">{{ __('Total Qty') }}</p>
                                <p id="qcTotalQty" class="text-lg font-bold text-emerald-600">0</p>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Production Distribution Section --}}
                <section id="qc_batch_result_section" class="space-y-4">
                    <div class="flex items-center justify-between px-2">
                        <div class="flex items-center gap-3">
                            <div
                                class="flex items-center justify-center w-9 h-9 bg-emerald-50 rounded-xl text-emerald-600">
                                <i class="text-sm fa-solid fa-layer-group"></i>
                            </div>
                            <div>
                                <p class="text-xs font-bold text-emerald-500 uppercase tracking-wide">{{ __('Production Distribution') }}</p>
                                <h4 class="text-xs font-bold tracking-tighter uppercase text-slate-800">{{ __('Detail Hasil Pembagian Batch') }}</h4>
                            </div>
                        </div>
                        <span id="qc_batch_count_badge"
                            class="px-3 py-1 bg-emerald-100 text-emerald-700 text-xs font-bold rounded-full uppercase">
                            {{ __('0 Batches') }}</span>
                    </div>

                    <div class="overflow-x-auto border border-emerald-100 rounded-2xl shadow-sm bg-white">
                        <table class="app-data-table w-full text-left border-collapse min-w-[600px]">
                            <thead class="bg-emerald-50/50 text-xs font-bold text-emerald-600 uppercase">
                                <tr>
                                    <th class="px-6 py-4">{{ __('Batch ID') }}</th>
                                    <th class="px-5 py-4">{{ __('Porter Spec') }}</th>
                                    <th class="px-5 py-4">{{ __('Product Details') }}</th>
                                    <th class="px-5 py-4 text-center">{{ __('Range Dose') }}</th>
                                    <th class="px-6 py-4 text-right">{{ __('Quantity') }}</th>
                                </tr>
                            </thead>
                            <tbody id="qc_detail_batch_table_body" class="divide-y divide-emerald-50/50">
                                {{-- Injected by JS --}}
                            </tbody>
                            <tfoot class="font-bold bg-slate-50/80 text-slate-800">
                                <tr>
                                    <td colspan="4"
                                        class="px-6 py-4 text-xs tracking-wide uppercase text-slate-500">{{ __('Total Accumulation') }}</td>
                                    <td id="qc_batch_total_sum"
                                        class="px-6 py-4 text-sm italic text-right text-emerald-700">0</td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </section>

                {{-- Validation Checkboxes --}}
                <div class="grid grid-cols-1 gap-3 pt-4 border-t md:grid-cols-2 border-slate-100">
                    <label
                        class="flex items-start gap-3 p-4 border-2 border-slate-50 rounded-2xl hover:border-blue-200 transition-all cursor-pointer group">
                        <input type="checkbox" required
                            class="w-5 h-5 mt-1 text-blue-600 transition-all rounded-md border-slate-200 focus:ring-blue-500">
                        <span
                            class="text-xs leading-relaxed font-bold text-slate-500 group-hover:text-slate-700 transition-colors italic">
                            {{ __('Distribution and quantity data match the physical goods.') }}
                        </span>
                    </label>
                    <label
                        class="flex items-start gap-3 p-4 border-2 border-slate-50 rounded-2xl hover:border-blue-200 transition-all cursor-pointer group">
                        <input type="checkbox" required
                            class="w-5 h-5 mt-1 text-blue-600 transition-all rounded-md border-slate-200 focus:ring-blue-500">
                        <span
                            class="text-xs leading-relaxed font-bold text-slate-500 group-hover:text-slate-700 transition-colors italic">
                            {{ __('Product is fit for processing in Irradiation (Rad-Room).') }}
                        </span>
                    </label>
                </div>
            </div>

            {{-- Footer: Created Sticky di Bawah --}}
            <div class="sticky bottom-0 flex gap-3 p-6 bg-white border-t border-slate-100">
                <button data-modal-dismiss type="button" onclick="closeQCModal()"
                    class="flex-1 py-4 text-xs font-bold uppercase text-slate-500 hover:text-slate-600 transition-colors">
                    {{ __('Cancel') }}
                </button>
                <button type="submit" id="qcSubmitBtn"
                    class="flex-[2] rounded-2xl bg-blue-600 py-4 text-xs font-bold uppercase text-white shadow-lg transition-all hover:bg-blue-700 active:scale-95">
                    {{ __('Confirm & Start') }}
                </button>
            </div>
        </form>
    </div>
</div>
