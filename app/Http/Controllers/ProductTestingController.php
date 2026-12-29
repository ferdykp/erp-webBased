<?php

namespace App\Http\Controllers;

use App\Support\ListFilters;

use App\Services\SuperadminAccess;

use App\Models\ProductTest;
use App\Models\ProductTestDosimeter;
use App\Models\ProductionLine;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ProductTestingController extends Controller
{
    public function index(Request $request)
    {
        $search = trim((string) $request->query('search', ''));
        $status = trim((string) $request->query('status', ''));

        $tests = ProductTest::with(['productionLine', 'dosimeters'])
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($inner) use ($search) {
                    $inner->where('test_code', 'like', "%{$search}%")
                        ->orWhere('sample_name', 'like', "%{$search}%")
                        ->orWhere('requester_name', 'like', "%{$search}%")
                        ->orWhere('requester_organization', 'like', "%{$search}%");
                });
            })
            ->when(in_array($status, ['parameter_pending', 'completed'], true), fn($query) => $query->where('status', $status))
            ->tap(fn ($query) => ListFilters::exact($query, $request->query('line'), ProductionLine::pluck('id')->all(), 'production_line_id'))
            ->tap(fn ($query) => ListFilters::dates($query, $request))
            ->latest()
            ->paginate(12)
            ->withQueryString();

        $stats = [
            'total' => ProductTest::count(),
            'pending' => ProductTest::where('status', 'parameter_pending')->count(),
            'completed' => ProductTest::where('status', 'completed')->count(),
        ];

        $lines = ProductionLine::orderBy('name')->pluck('name', 'id')->all();

        return view('admin.testing.index', compact('tests', 'search', 'status', 'stats', 'lines'));
    }

    public function create()
    {
        return view('admin.testing.form', ['test' => null]);
    }

    public function store(Request $request)
    {
        $validated = $this->validateTestData($request);

        if ($request->hasFile('image')) {
            $validated['image'] = $request->file('image')->store('product-tests', 'local');
        }

        $test = DB::transaction(function () use ($validated) {
            return ProductTest::create([
                ...$validated,
                'test_code' => $this->nextCode(),
                'status' => 'parameter_pending',
            ]);
        });

        return redirect()
            ->route('admin.testing.parameters', $test)
            ->with('success', __('Product test saved. Continue with the process parameters.'));
    }

    public function edit(ProductTest $test)
    {
        if ($test->status === 'completed' && !SuperadminAccess::isSuperadmin()) {
            return redirect()->route('admin.testing.report', $test);
        }
        return view('admin.testing.form', compact('test'));
    }

    public function update(Request $request, ProductTest $test)
    {
        $validated = $this->validateTestData($request);

        if ($request->hasFile('image')) {
            // Keep previous evidence files so retained history remains usable.
            $validated['image'] = $request->file('image')->store('product-tests', 'local');
        }

        $test->update($validated);

        $nextRoute = $test->status === 'completed'
            ? route('admin.testing.report', $test)
            : route('admin.testing.parameters', $test);

        return redirect($nextRoute)->with('success', __('Product test updated.'));
    }

    public function parameters(ProductTest $test)
    {
        if ($test->status === 'completed' && !SuperadminAccess::isSuperadmin()) {
            return redirect()->route('admin.testing.report', $test);
        }
        $productionLines = ProductionLine::orderBy('name')->get();
        return view('admin.testing.parameters', compact('test', 'productionLines'));
    }

    public function storeParameters(Request $request, ProductTest $test)
    {
        $validated = $request->validate([
            'production_line_id' => 'required|exists:production_lines,id,deleted_at,NULL',
            'target_dose' => 'nullable|numeric|min:0',
            'beam_speed' => 'required|numeric|min:0.0001',
            'loading_mode' => 'required|string|in:single-side,double-side,custom',
            'custom_loading_mode' => 'nullable|required_if:loading_mode,custom|string|max:100',
            'freq' => 'required|numeric|min:0',
            'scan_gear' => 'required|numeric|min:0',
            'process_notes' => 'nullable|string|max:4000',
        ]);

        $loadingMode = $validated['loading_mode'] === 'custom'
            ? trim((string) $validated['custom_loading_mode'])
            : $validated['loading_mode'];

        $test->update([
            'production_line_id' => $validated['production_line_id'],
            'target_dose' => $validated['target_dose'] ?? null,
            'beam_speed' => $validated['beam_speed'],
            'loading_mode' => $loadingMode,
            'freq' => $validated['freq'] ?? null,
            'scan_gear' => $validated['scan_gear'] ?? null,
            'process_notes' => $validated['process_notes'] ?? null,
            'status' => 'completed',
            'processed_at' => $test->processed_at ?? now(),
        ]);

        return redirect()
            ->route('admin.testing.report', $test)
            ->with('success', __('Process parameters saved. The product test is complete and the report is ready.'));
    }

    public function report(ProductTest $test)
    {
        if ($test->status !== 'completed' && !(request()->isMethod('GET') ? SuperadminAccess::isSuperadmin() : SuperadminAccess::overriding())) {
            return redirect()->route('admin.testing.parameters', $test)
                ->with('error', __('Complete the process parameters before opening the report.'));
        }

        $test->load(['productionLine', 'dosimeters']);

        $doseValues = $test->dosimeters->pluck('dose_kgy')->filter(fn($value) => $value !== null)->map(fn($value) => (float) $value);
        $doseStats = [
            'min' => $doseValues->isNotEmpty() ? $doseValues->min() : null,
            'max' => $doseValues->isNotEmpty() ? $doseValues->max() : null,
            'avg' => $doseValues->isNotEmpty() ? $doseValues->avg() : null,
        ];

        return view('admin.testing.report', compact('test', 'doseStats'));
    }

    public function image(ProductTest $test)
    {
        abort_unless($test->image && Storage::disk('local')->exists($test->image), 404);

        return response()->file(Storage::disk('local')->path($test->image), [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function storeDosimeters(Request $request, ProductTest $test)
    {
        if ($test->status !== 'completed' && !(request()->isMethod('GET') ? SuperadminAccess::isSuperadmin() : SuperadminAccess::overriding())) {
            return redirect()->route('admin.testing.parameters', $test)
                ->with('error', __('Complete the process parameters before entering dosimeter data.'));
        }

        $validated = $request->validate([
            'readings' => 'nullable|array|max:50',
            'readings.*.dosimeter_number' => 'nullable|string|max:100',
            'readings.*.position' => 'nullable|string|max:100',
            'readings.*.absorbance' => 'nullable|numeric|min:0|max:5',
        ]);

        $rows = collect($validated['readings'] ?? [])
            ->map(fn($row) => [
                'dosimeter_number' => trim((string) ($row['dosimeter_number'] ?? '')) ?: null,
                'position' => trim((string) ($row['position'] ?? '')) ?: null,
                'absorbance' => array_key_exists('absorbance', $row) && $row['absorbance'] !== null && $row['absorbance'] !== ''
                    ? (float) $row['absorbance']
                    : null,
            ])
            ->filter(fn($row) => $row['dosimeter_number'] !== null || $row['position'] !== null || $row['absorbance'] !== null)
            ->values();

        DB::transaction(function () use ($test, $rows) {
            $test = ProductTest::whereKey($test->id)->lockForUpdate()->firstOrFail();
            $before = $test->dosimeters()->get()->toArray();
            $tail = $test->dosimeters()->where('sequence', '>', $rows->count())->get();
            if (($tail->contains(fn($row) => $row->absorbance !== null || filled($row->dosimeter_number))) && !SuperadminAccess::isSuperadmin()) {
                throw \Illuminate\Validation\ValidationException::withMessages(['readings' => __('Recorded dosimetry rows cannot be removed. Keep them and record a correction.')]);
            }
            foreach ($tail as $row) $row->delete();

            foreach ($rows as $index => $row) {
                $absorbance = $row['absorbance'];
                $dose = $absorbance === null ? null : $this->calculateDose($absorbance);

                ProductTestDosimeter::updateOrCreate(['product_test_id' => $test->id, 'sequence' => $index + 1], [
                    'product_test_id' => $test->id,
                    'sequence' => $index + 1,
                    'dosimeter_number' => $row['dosimeter_number'],
                    'position' => $row['position'],
                    'absorbance' => $absorbance,
                    'dose_kgy' => $dose,
                ]);
            }
            \App\Services\WarehouseInventory::audit('product_test.dosimetry_saved', 'product_test', $test->id, ['before' => $before, 'after' => $test->dosimeters()->get()->toArray()]);
        });

        return redirect()
            ->route('admin.testing.report', $test)
            ->with('success', __('Dosimeter and absorbance data saved.'));
    }

    public function destroy(ProductTest $test)
    {
        if (\App\Services\SuperadminAccess::overriding()) {
            app(\App\Services\AdminRecordHistory::class)->delete($test);
            return redirect()->route('admin.testing.index')->with('success',__('Record removed; its history was captured in the audit log.'));
        }

        if (!in_array($test->status,['parameter_pending','completed'],true)) {
            throw \Illuminate\Validation\ValidationException::withMessages(['test' => __('Processed product tests and dosimetry evidence cannot be deleted.')]);
        }
        $test->delete();
        return redirect()->route('admin.testing.index')->with('success', __('Product test moved to Trash.'));
    }

    private function validateTestData(Request $request): array
    {
        return $request->validate([
            'requester_name' => 'nullable|string|max:255',
            'requester_organization' => 'nullable|string|max:255',
            'requester_contact' => 'nullable|string|max:255',
            'sample_name' => 'required|string|max:255',
            'quantity' => 'nullable|integer|min:1',
            'unit' => 'nullable|string|max:50',
            'dmin' => 'nullable|numeric|min:0',
            'dmax' => 'nullable|numeric|min:0|gte:dmin',
            'expected_temperature' => 'nullable|string|max:100',
            'length_cm' => 'nullable|numeric|min:0',
            'width_cm' => 'nullable|numeric|min:0',
            'height_cm' => 'nullable|numeric|min:0',
            'net_weight_kg' => 'nullable|numeric|min:0',
            'gross_weight_kg' => 'nullable|numeric|min:0',
            'notes' => 'nullable|string|max:4000',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:5120', // Diubah jadi 5MB (5120 KB)
        ], [
            'image.max' => 'Ukuran file gambar terlalu besar. Maksimal ukuran gambar adalah 5 MB.',
            'image.image' => 'File yang diunggah harus berupa gambar (jpeg, png, jpg, webp).',
            'image.mimes' => 'Format gambar harus berjenis: jpeg, png, jpg, atau webp.',
        ]);
    }

    private function nextCode(): string
    {
        $prefix = 'PT-' . now()->format('ymd') . '-';
        $lastCode = ProductTest::withTrashed()->where('test_code', 'like', $prefix . '%')
            ->lockForUpdate()
            ->orderByDesc('test_code')
            ->value('test_code');

        $lastSequence = $lastCode ? (int) substr($lastCode, strlen($prefix)) : 0;
        return $prefix . str_pad((string) ($lastSequence + 1), 3, '0', STR_PAD_LEFT);
    }

    private function calculateDose(float $absorbance): float
    {
        return round((13.099 * pow($absorbance, 3)) + (8.7891 * pow($absorbance, 2)) + (57.786 * $absorbance) - 2.423, 4);
    }
}
