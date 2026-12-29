<?php

namespace App\Http\Controllers;

use App\Models\ProductionLine;
use App\Support\ListFilters;
use Illuminate\Http\Request;

/**
 * ==========================================================================
 * AdminProductionLineController
 * ==========================================================================
 *
 * CRUD for irradiation machines (production lines).
 * Menyediakan operasi CRUD (Create, Read, Update, Delete) sederhana.
 *
 * Route prefix : /admin/production-lines
 * Middleware   : auth:admin, role:technologist,production_engineer,admin
 * ==========================================================================
 */
class AdminProductionLineController extends Controller
{
    /**
     * ======================================================================
     * INDEX – list irradiation machines.
     * ======================================================================
     *
     * Method : GET
     * Route  : /admin/production-lines
     * Name   : admin.production-lines.index
     *
     * @return \Illuminate\View\View
     */
    public function index(Request $request)
    {
        $query = ListFilters::search(ProductionLine::latest(), ListFilters::term($request), ['name']);
        $productionLines = ListFilters::dates($query, $request)->get();

        return view('admin.production-lines.index', compact('productionLines'));
    }

    /**
     * ======================================================================
     * STORE – create a machine.
     * ======================================================================
     *
     * Method : POST
     * Route  : /admin/production-lines
     * Name   : admin.production-lines.store
     *
     * Validasi:
     * - name: required, string, max 255, unique in production_lines
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\RedirectResponse
     */
    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255|unique:production_lines,name',
        ]);

        ProductionLine::create([
            'name' => $request->name,
        ]);

        return back()->with('success', __('Production unit added.'));
    }

    /**
     * ======================================================================
     * UPDATE – rename a machine.
     * ======================================================================
     *
     * Method : PUT/PATCH
     * Route  : /admin/production-lines/{production_line}
     * Name   : admin.production-lines.update
     *
     * Validasi:
     * - name: required, string, max 255, unique except this record
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\Models\ProductionLine  $productionLine
     * @return \Illuminate\Http\RedirectResponse
     */
    public function update(Request $request, ProductionLine $productionLine)
    {
        $request->validate([
            'name' => 'required|string|max:255|unique:production_lines,name,' . $productionLine->id,
        ]);

        $productionLine->update([
            'name' => $request->name,
        ]);

        return back()->with('success', __('Production unit updated.'));
    }

    /**
     * ======================================================================
     * DESTROY – Menghapus mesin penyinaran dari database.
     * ======================================================================
     *
     * Method : DELETE
     * Route  : /admin/production-lines/{production_line}
     * Name   : admin.production-lines.destroy
     *
     * Catatan:
     * - A machine used by an active batch (status != 'done') cannot be deleted;
     *   penghapusan akan ditolak.
     * - after deletion, booking_batches.production_line_id
     *   is set to NULL (nullOnDelete in the migration).
     *
     * @param  \App\Models\ProductionLine  $productionLine
     * @return \Illuminate\Http\RedirectResponse
     */
    public function destroy(ProductionLine $productionLine)
    {
        if (\App\Services\SuperadminAccess::overriding()) {
            app(\App\Services\AdminRecordHistory::class)->delete($productionLine);
            return back()->with('success',__('Record removed; its history was captured in the audit log.'));
        }

        \Illuminate\Support\Facades\DB::transaction(function () use ($productionLine) {
            $line = ProductionLine::whereKey($productionLine->id)->lockForUpdate()->firstOrFail();
            if ($line->batches()->exists()
                || \App\Models\ProductTest::where('production_line_id', $line->id)->exists()
                || \Illuminate\Support\Facades\DB::table('production_parameter_templates')->where('production_line_id', $line->id)->exists()
                || \Illuminate\Support\Facades\DB::table('irradiation_sessions')->where('production_line_id', $line->id)->exists()) {
                throw \Illuminate\Validation\ValidationException::withMessages(['machine' => __('This production unit is referenced by operational records and cannot be deleted.')]);
            }
            $line->delete();
        }, 3);

        return back()->with('success', __('Production unit moved to Trash.'));
    }
}
