<?php

namespace App\Http\Controllers;

use App\Support\ListFilters;

use App\Models\EbeamWeeklyRecord;
use App\Models\ProductionLine;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class EbeamWeeklyRecordController extends Controller
{
    private const NUMERIC_FIELDS = [
        'beam_state.frequency', 'beam_state.power',
        'filament.electron_gun_current', 'filament.klystron_current',
        'beam_exit.dc_voltage', 'beam_exit.pulse_current', 'beam_exit.gun_firing',
        'beam_exit.pulsed_beam_current', 'beam_exit.average_beam_current',
        'beam_exit.frequency',
    ];

    private const COMPONENTS = [
        'klystron', 'electron_gun', 'drift_segment_1', 'drift_segment_2', 'scanning_box_1', 'scanning_box_2',
    ];

    public function index(Request $request)
    {
        $filters = $request->validate([
            'week' => ['nullable', 'date'],
            'machine' => ['nullable', 'integer', 'exists:production_lines,id'],
        ]);
        $week = !empty($filters['week'])
            ? Carbon::parse($filters['week'])->startOfWeek(Carbon::MONDAY)->toDateString()
            : null;

        $records = EbeamWeeklyRecord::with('productionLine')
            ->when($week, fn ($query) => $query->where('week_start', $week))
            ->when(!empty($filters['machine']), fn ($query) => $query->where('production_line_id', $filters['machine']))
            ->tap(fn ($query) => ListFilters::search($query, ListFilters::term($request), ['productionLine.name']))
            ->tap(fn ($query) => ListFilters::dates($query, $request, 'week_start'))
            ->orderByDesc('week_start')
            ->orderBy('production_line_id')
            ->paginate(15)
            ->withQueryString();

        $machines = ProductionLine::orderBy('name')->get();

        return view('admin.ebeam-weekly.index', compact('records', 'machines', 'week'));
    }

    public function create(Request $request)
    {
        $machines = ProductionLine::orderBy('name')->get();
        $record = new EbeamWeeklyRecord([
            'production_line_id' => $request->integer('machine') ?: null,
            'record_date' => now()->toDateString(),
            'readings' => [],
        ]);

        return view('admin.ebeam-weekly.form', compact('record', 'machines'));
    }

    public function store(Request $request)
    {
        $validated = $this->validated($request);
        $recordDate = Carbon::parse($validated['record_date']);

        try {
            $record = EbeamWeeklyRecord::create([
                'production_line_id' => $validated['production_line_id'],
                'record_date' => $recordDate->toDateString(),
                'week_start' => $recordDate->copy()->startOfWeek(Carbon::MONDAY)->toDateString(),
                'readings' => $validated['readings'] ?? [],
            ]);
        } catch (QueryException $exception) {
            if ($this->isUniqueViolation($exception)) {
                return back()->withInput()->withErrors([
                    'production_line_id' => __('A weekly record for this machine and week already exists. Open the existing record to change it.'),
                ]);
            }
            throw $exception;
        }

        return redirect()->route('admin.ebeam-weekly.index')
            ->with('success', __('Weekly record saved.'));
    }

    public function edit(EbeamWeeklyRecord $record)
    {
        $record->load('productionLine');
        $machines = ProductionLine::orderBy('name')->get();

        return view('admin.ebeam-weekly.form', compact('record', 'machines'));
    }

    public function update(Request $request, EbeamWeeklyRecord $record)
    {
        $validated = $this->validated($request, $record);
        $recordDate = Carbon::parse($validated['record_date']);

        try {
            $record->update([
                'production_line_id' => $validated['production_line_id'],
                'record_date' => $recordDate->toDateString(),
                'week_start' => $recordDate->copy()->startOfWeek(Carbon::MONDAY)->toDateString(),
                'readings' => $validated['readings'] ?? [],
            ]);
        } catch (QueryException $exception) {
            if ($this->isUniqueViolation($exception)) {
                return back()->withInput()->withErrors([
                    'production_line_id' => __('A weekly record for this machine and week already exists.'),
                ]);
            }
            throw $exception;
        }

        return redirect()->route('admin.ebeam-weekly.index')
            ->with('success', __('Weekly record updated.'));
    }

    public function download(EbeamWeeklyRecord $record)
    {
        $record->load('productionLine');
        $filename = $record->record_date->format('Ymd') . ' Weekly Report E-Beam AEET BRIN.pdf';

        return Pdf::loadView('admin.ebeam-weekly.print', compact('record'))
            ->setPaper('a4', 'portrait')
            ->download($filename);
    }

    public function preview(EbeamWeeklyRecord $record)
    {
        $record->load('productionLine');
        $filename = $record->record_date->format('Ymd') . ' Weekly Report E-Beam AEET BRIN.pdf';

        return Pdf::loadView('admin.ebeam-weekly.print', compact('record'))
            ->setPaper('a4', 'portrait')
            ->stream($filename);
    }

    public function destroy(EbeamWeeklyRecord $record)
    {
        $record->delete();

        return redirect()->route('admin.ebeam-weekly.index')
            ->with('success', __('Weekly Record moved to Trash. It can be restored by a superadmin.'));
    }

    private function validated(Request $request, ?EbeamWeeklyRecord $record = null): array
    {
        $numericOrDash = static function ($attribute, $value, $fail): void {
            if ($value === null || $value === '' || $value === '-' || is_numeric($value)) {
                return;
            }

            $fail('Enter a number, a dash (-), or leave the field blank.');
        };
        $nonNegativeOrDash = static function ($attribute, $value, $fail): void {
            if ($value === null || $value === '' || $value === '-' || (is_numeric($value) && (float) $value >= 0)) {
                return;
            }

            $fail('Enter a non-negative number, a dash (-), or leave the field blank.');
        };
        $timeOrDash = static function ($attribute, $value, $fail): void {
            if ($value === null || $value === '' || $value === '-' || preg_match('/^(?:[01]?\d|2[0-3]):[0-5]\d$/', (string) $value)) {
                return;
            }

            $fail('Enter a time in HH:MM format, a dash (-), or leave the field blank.');
        };

        $rules = [
            'production_line_id' => ['required', 'integer', Rule::exists('production_lines', 'id')->whereNull('deleted_at')],
            'record_date' => ['required', 'date'],
            'readings' => ['nullable', 'array'],
            'readings.vacuum_before' => ['nullable', 'array'],
            'readings.vacuum_after' => ['nullable', 'array'],
            'readings.beam_state' => ['nullable', 'array'],
            'readings.filament' => ['nullable', 'array'],
            'readings.beam_exit' => ['nullable', 'array'],
            'readings.equipment_time' => ['nullable', 'array'],
            'readings.remarks' => ['nullable', 'string', 'max:500'],
            'readings.equipment_time.turned_on_meter' => ['nullable', $nonNegativeOrDash],
            'readings.equipment_time.turned_on_time' => ['nullable', $timeOrDash],
            'readings.equipment_time.shut_down_meter' => ['nullable', $nonNegativeOrDash],
            'readings.equipment_time.shut_down_time' => ['nullable', $timeOrDash],
        ];

        foreach (self::NUMERIC_FIELDS as $field) {
            $rules['readings.' . $field] = ['nullable', $numericOrDash];
        }

        foreach (['vacuum_before', 'vacuum_after'] as $group) {
            foreach (['current', 'voltage'] as $metric) {
                foreach (self::COMPONENTS as $component) {
                    $rules["readings.{$group}.{$metric}.{$component}"] = ['nullable', $numericOrDash];
                }
            }
        }

        return $request->validate($rules);
    }

    private function isUniqueViolation(QueryException $exception): bool
    {
        return in_array($exception->getCode(), ['23000', '23505'], true)
            || str_contains(strtolower($exception->getMessage()), 'ebeam_weekly_machine_week_unique');
    }
}
