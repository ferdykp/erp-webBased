{{-- Verify & payment wizard logic shared by the admin and customer order forms. --}}
<script>
    /**
     * Helper: drop trailing zeros after the decimal point.
     */
    function formatNum(num, decimals = 4) {
        if (!num) return "0";
        return window.formatSmartNumber(num, decimals, '0');
    }

    document.addEventListener('DOMContentLoaded', function() {
        const existingCode = "{{ $booking->booking_code ?? '' }}";

        if (existingCode !== "") {
            // Edit mode keeps the existing code instead of generating a new one.
            if (document.getElementById('display_booking_code_input')) {
                document.getElementById('display_booking_code_input').value = existingCode;
            }
            if (document.getElementById('display_booking_code')) {
                document.getElementById('display_booking_code').innerText = existingCode;
            }
        } else {
            // Jika mode CREATE: Jalankan generator
            generateBookingCode();
        }
    });

    function generateBookingCode() {
        const now = new Date();
        const year = now.getFullYear().toString().slice(-2);
        const month = (now.getMonth() + 1).toString().padStart(2, '0');
        const day = now.getDate().toString().padStart(2, '0');
        const randomSeq = Math.floor(Math.random() * 900 + 100);
        const code = `${year}${month}${day}${randomSeq}`;

        if (document.getElementById('display_booking_code_input')) {
            document.getElementById('display_booking_code_input').value = code;
        }
        if (document.getElementById('display_booking_code')) {
            document.getElementById('display_booking_code').innerText = code;
        }
    }

    function openVerifyModal() {
        // Ambil Input Utama
        const customer = document.getElementById('in_customer_id');
        const prodName = document.getElementById('in_product_name');
        const qtyInput = document.getElementById('in_qty');

        const missing = [customer, prodName, qtyInput].find(el => !el.value);
        if (missing) {
            window.flagField(missing.type === 'hidden' ? prodName : missing, @js(__('Enter the customer, product name and quantity.')));
            return;
        }

        const val = {
            customer_id: customer.value,
            product: prodName.value,
            type: document.getElementById('in_product_type').value || '-',
            qty: parseFloat(qtyInput.value) || 0,
            unit: document.getElementById('in_unit').value,
            dmin: parseFloat(document.getElementById('in_dmin').value) || 0,
            dmax: parseFloat(document.getElementById('in_dmax').value) || 0,
            net_pcs: parseFloat(document.getElementById('in_net_pcs').value) || 0,
            gross_pcs: parseFloat(document.getElementById('in_gross_pcs').value) || 0,
            l: parseFloat(document.getElementById('in_length').value) || 0,
            w: parseFloat(document.getElementById('in_width').value) || 0,
            h: parseFloat(document.getElementById('in_height').value) || 0,
            temp: document.getElementById('in_temp').value || '-'
        };

        // Kalkulasi Fisik (DALAM CM)
        const vol_pcs = val.l * val.w * val.h;
        const vol_total = vol_pcs * val.qty;
        const net_total = val.net_pcs * val.qty;
        const gross_total = val.gross_pcs * val.qty;

        // Tampilkan Overview
        document.getElementById('check_product_name').innerText = val.product;
        document.getElementById('check_qty').innerText = formatNum(val.qty, 0);
        document.getElementById('check_unit').innerText = val.unit;
        document.getElementById('check_dmin').innerText = formatNum(val.dmin, 2);
        document.getElementById('check_dmax').innerText = formatNum(val.dmax, 2);
        document.getElementById('check_dimension').innerText = `${val.l}x${val.w}x${val.h} cm`;

        // Isi Input Review (Readonly)
        document.getElementById('mod_vol_pcs').value = formatNum(vol_pcs, 2);
        document.getElementById('mod_vol_total').value = formatNum(vol_total, 2);
        document.getElementById('mod_net_pcs').value = formatNum(val.net_pcs, 2);
        document.getElementById('mod_net_total').value = formatNum(net_total, 2);

        const dNett = vol_total > 0 ? (net_total / vol_total) : 0;
        const dGross = vol_total > 0 ? (gross_total / vol_total) : 0;
        document.getElementById('mod_density_nett').value = formatNum(dNett, 6);
        document.getElementById('mod_density_gross').value = formatNum(dGross, 6);

        // Sync to the hidden inputs that are saved.
        document.getElementById('final_customer_id').value = val.customer_id;
        document.getElementById('final_product_name').value = val.product;
        document.getElementById('final_product_type').value = val.type;
        document.getElementById('final_qty').value = val.qty;
        document.getElementById('final_unit').value = val.unit;
        document.getElementById('final_dmin').value = val.dmin;
        document.getElementById('final_dmax').value = val.dmax;
        document.getElementById('final_dim_pack').value = `${val.l}x${val.w}x${val.h}`;
        document.getElementById('final_temp').value = val.temp;
        document.getElementById('final_vol_per_pcs').value = vol_pcs;
        document.getElementById('final_vol_total').value = vol_total;
        document.getElementById('final_net_weight_pcs').value = val.net_pcs;
        document.getElementById('final_total_net_weight').value = net_total;
        document.getElementById('final_gross_pcs').value = val.gross_pcs;
        document.getElementById('final_gross_total').value = gross_total;
        document.getElementById('final_density_gross').value = dGross;
        document.getElementById('final_density_nett').value = dNett;

        calculatePrice();

        const modal = document.getElementById('orderDetailModal');
        modal.classList.remove('hidden');
        modal.classList.add('flex');
    }

    function calculatePrice() {
        const qty = parseFloat(document.getElementById('final_qty').value) || 0;
        const nettPcs = parseFloat(document.getElementById('final_net_weight_pcs').value) || 0;
        const dmin = parseFloat(document.getElementById('final_dmin').value) || 0;

        const subtotal = 500 * qty * nettPcs * dmin;
        const ppnRate = parseFloat(document.querySelector('input[name="use_ppn"]:checked').value);
        const tax = subtotal * ppnRate;
        const total = subtotal + tax;

        // UI Display
        const idr = new Intl.NumberFormat('id-ID', {
            style: 'currency',
            currency: 'IDR',
            maximumFractionDigits: 0
        });
        document.getElementById('display_subtotal').innerText = idr.format(subtotal);
        document.getElementById('display_tax').innerText = idr.format(tax);
        document.getElementById('display_total_price').innerText = idr.format(total);

        // Update Rumus
        document.getElementById('calc_qty').innerText = formatNum(qty, 0);
        document.getElementById('calc_nett').innerText = formatNum(nettPcs, 2);
        document.getElementById('calc_dmin').innerText = formatNum(dmin, 2);

        document.getElementById('final_total_price').value = total.toFixed(2);
    }

    function toStep2() {
        if (!document.getElementById('confirm_verify').checked) {
            window.flagField(document.getElementById('confirm_verify'), @js(__('Please tick the data confirmation box.')));
            return;
        }
        calculatePrice();
        document.getElementById('content_step1').classList.add('hidden');
        document.getElementById('content_step2').classList.remove('hidden');

        document.getElementById('step2_circle').classList.replace('bg-slate-100', 'bg-blue-600');
        document.getElementById('step2_circle').classList.replace('text-slate-500', 'text-white');
        document.getElementById('step2_text').classList.replace('text-slate-500', 'text-blue-600');
    }

    function toStep1() {
        document.getElementById('content_step2').classList.add('hidden');
        document.getElementById('content_step1').classList.remove('hidden');

        document.getElementById('step2_circle').classList.replace('bg-blue-600', 'bg-slate-100');
        document.getElementById('step2_circle').classList.replace('text-white', 'text-slate-500');
        document.getElementById('step2_text').classList.replace('text-blue-600', 'text-slate-500');
    }

    function closeOrderDetailModal() {
        document.getElementById('orderDetailModal').classList.add('hidden');
        document.getElementById('orderDetailModal').classList.remove('flex');
    }
</script>
