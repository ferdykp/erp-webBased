<?php

namespace App\Http\Controllers;

use App\Models\WarehousePic;
use App\Support\ListFilters;
use Illuminate\Http\Request;

class WarehousePicController extends Controller
{
    public function index(Request $request)
    {
        $query = ListFilters::search(WarehousePic::latest(), ListFilters::term($request), ['name', 'email', 'phone']);
        if (in_array($request->query('status'), ['active', 'inactive'], true)) {
            $query->where('is_active', $request->query('status') === 'active');
        }
        $pics = $query->paginate(10)->withQueryString();
        return view('admin.warehouse-pic.index', compact('pics'));
    }

    public function create()
    {
        return view('admin.warehouse-pic.create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:warehouse_pics,email',
            'phone' => 'nullable|string|max:20',
            'shift' => 'nullable|string|max:50',
            'is_active' => 'boolean'
        ]);

        WarehousePic::create([
            'name' => $request->name,
            'email' => $request->email,
            'phone' => $request->phone,
            'shift' => $request->shift,
            'is_active' => $request->boolean('is_active'),
        ]);

        return redirect()->route('admin.warehouse-pics.index')->with('success', __('Warehouse PIC added.'));
    }

    public function edit(WarehousePic $warehousePic)
    {
        return view('admin.warehouse-pic.edit', compact('warehousePic'));
    }

    public function update(Request $request, WarehousePic $warehousePic)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:warehouse_pics,email,' . $warehousePic->id,
            'phone' => 'nullable|string|max:20',
            'shift' => 'nullable|string|max:50',
            'is_active' => 'boolean'
        ]);

        $warehousePic->update([
            'name' => $request->name,
            'email' => $request->email,
            'phone' => $request->phone,
            'shift' => $request->shift,
            'is_active' => $request->boolean('is_active'),
        ]);

        return redirect()->route('admin.warehouse-pics.index')->with('success', __('Warehouse PIC updated.'));
    }

    public function destroy(WarehousePic $warehousePic)
    {
        if (\App\Services\SuperadminAccess::overriding()) {
            app(\App\Services\AdminRecordHistory::class)->delete($warehousePic);
            return redirect()->route('admin.warehouse-pics.index')->with('success',__('Record removed; its history was captured in the audit log.'));
        }

        \Illuminate\Support\Facades\DB::transaction(function () use ($warehousePic) {
            $warehousePic = WarehousePic::whereKey($warehousePic->id)->lockForUpdate()->firstOrFail();
            if (\App\Models\Booking::where('pic_warehouse', $warehousePic->name)->orWhere('pic_warehouse', (string) $warehousePic->id)->exists()) {
                throw \Illuminate\Validation\ValidationException::withMessages(['warehouse_pic' => __('This PIC is referenced by operational records. Deactivate the account instead.')]);
            }
            $warehousePic->delete();
        });
        return redirect()->route('admin.warehouse-pics.index')->with('success', __('Warehouse PIC moved to Trash.'));
    }
}
