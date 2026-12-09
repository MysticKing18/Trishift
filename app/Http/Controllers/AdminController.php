<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Assignment;
use App\Models\AssignmentSegment;
use App\Models\Driver;
use App\Models\MaintenanceRecord;
use App\Models\RentalCollection;
use App\Models\RentalPayment;
use App\Models\Tricycle;
use App\Models\User;
use App\Services\ActivityRecorder;
use App\Services\AssignmentService;
use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminController extends Controller
{
    public function __construct(private readonly ActivityRecorder $activity) {}

    public function index(Request $request): View
    {
        $today = now('Asia/Manila')->toDateString();
        $drivers = Driver::query()->withCount('segments')->whereNull('archived_at')->orderBy('name')->get();
        $units = Tricycle::query()->whereNull('archived_at')->orderBy('unit_number')->get();
        $filters = $request->validate([
            'assignment_date' => ['nullable', 'date_format:Y-m-d'],
            'report_start' => ['nullable', 'date_format:Y-m-d'],
            'report_end' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:report_start'],
            'report_driver' => ['nullable', 'integer', 'exists:drivers,id'],
            'report_unit' => ['nullable', 'integer', 'exists:tricycles,id'],
        ]);
        $assignmentDate = $filters['assignment_date'] ?? $today;
        $dayStart = CarbonImmutable::parse($assignmentDate, 'Asia/Manila')->startOfDay()->utc();
        $dayEnd = $dayStart->addDay();
        $assignments = Assignment::query()->with(['unit', 'originalDriver', 'segments.driver', 'segments.unit'])
            ->where('starts_at', '<', $dayEnd)->where('ends_at', '>', $dayStart)->orderBy('starts_at')->get();
        $collections = RentalCollection::query()->with(['assignment.originalDriver', 'assignment.unit', 'payments' => fn ($query) => $query->where('status', 'recorded')->orderBy('received_at')])
            ->orderByDesc('due_on')->limit(100)->get();
        $maintenance = MaintenanceRecord::query()->with('unit')->orderByDesc('service_date')->limit(100)->get();
        $activities = ActivityLog::query()->with('user')->orderByDesc('created_at')->limit(200)->get();
        $reportStart = $filters['report_start'] ?? now('Asia/Manila')->startOfMonth()->toDateString();
        $reportEnd = $filters['report_end'] ?? $today;
        $reportDriverId = $filters['report_driver'] ?? '';
        $reportUnitId = $filters['report_unit'] ?? '';
        $reportCollections = RentalCollection::query()->with(['assignment.originalDriver', 'assignment.unit', 'payments' => fn ($query) => $query->where('status', 'recorded')])
            ->whereBetween('due_on', [$reportStart, $reportEnd])
            ->when($filters['report_driver'] ?? null, fn ($query, $driverId) => $query->whereHas('assignment', fn ($assignment) => $assignment->where('original_driver_id', $driverId)))
            ->when($filters['report_unit'] ?? null, fn ($query, $unitId) => $query->whereHas('assignment', fn ($assignment) => $assignment->where('unit_id', $unitId)))
            ->get();
        $reportMaintenance = MaintenanceRecord::query()->with('unit')->whereBetween('service_date', [$reportStart, $reportEnd])
            ->when($filters['report_unit'] ?? null, fn ($query, $unitId) => $query->where('unit_id', $unitId))->get();
        $reportFrom = CarbonImmutable::parse($reportStart, 'Asia/Manila')->startOfDay()->utc();
        $reportUntil = CarbonImmutable::parse($reportEnd, 'Asia/Manila')->addDay()->startOfDay()->utc();
        $reportAssignments = Assignment::where('starts_at', '>=', $reportFrom)->where('starts_at', '<', $reportUntil)
            ->when($filters['report_driver'] ?? null, fn ($query, $driverId) => $query->where('original_driver_id', $driverId))
            ->when($filters['report_unit'] ?? null, fn ($query, $unitId) => $query->where('unit_id', $unitId))->count();
        $metrics = [
            'units' => Tricycle::whereNull('archived_at')->count(),
            'active_units' => Tricycle::where('status', 'active')->whereNull('archived_at')->count(),
            'regular_drivers' => Driver::where('driver_type', 'regular')->where('status', 'active')->whereNull('archived_at')->count(),
            'substitute_drivers' => Driver::where('driver_type', 'substitute')->where('status', 'active')->whereNull('archived_at')->count(),
            'active_drivers' => Driver::where('status', 'active')->whereNull('archived_at')->count(),
            'assigned_today' => AssignmentSegment::where('starts_at', '<', $dayEnd)->where('ends_at', '>', $dayStart)->count(),
            'collections_today' => RentalPayment::where('status', 'recorded')->where('received_at', '>=', $dayStart)->where('received_at', '<', $dayEnd)->sum('amount_received'),
            'open_collections' => RentalCollection::where('status', 'open')->count(),
            'maintenance_due' => MaintenanceRecord::whereNotNull('next_service_date')->whereDate('next_service_date', '<=', $today)->count(),
        ];
        $paymentTotal = $reportCollections->sum(fn ($collection) => $collection->payments->sum('amount_received'));
        $maintenanceTotal = $reportMaintenance->sum('cost');

        return view('admin.index', compact('drivers', 'units', 'assignments', 'collections', 'maintenance', 'activities', 'metrics', 'reportStart', 'reportEnd', 'reportDriverId', 'reportUnitId', 'reportCollections', 'reportMaintenance', 'reportAssignments', 'paymentTotal', 'maintenanceTotal'));
    }

    public function storeDriver(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'contact' => ['nullable', 'string', 'max:30', 'regex:/^[+()\d\s-]{7,30}$/'],
            'driver_type' => ['required', Rule::in(['regular', 'substitute'])],
            'email' => ['nullable', 'email', 'max:255', 'unique:users,email', 'required_with:password'],
            'password' => ['nullable', 'string', 'min:12', 'confirmed', 'required_with:email'],
        ]);
        $driver = DB::transaction(function () use ($data, $request) {
            $driver = Driver::create(['name' => $data['name'], 'contact' => $data['contact'] ?? null, 'driver_type' => $data['driver_type'], 'created_by' => $request->user()->id]);
            if (! empty($data['email'])) User::create(['name' => $data['name'], 'email' => $data['email'], 'password' => Hash::make($data['password']), 'role' => 'driver', 'driver_id' => $driver->id]);
            $this->activity->record($request->user(), 'driver.created', $driver, null, $driver->only(['name', 'contact', 'driver_type', 'status']));
            return $driver;
        });

        return back()->with('status', 'Driver profile created. '.($driver->user()->exists() ? 'Driver login created.' : 'No login account was created.'));
    }

    public function archiveDriver(Request $request, Driver $driver): RedirectResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:250']]);
        $before = $driver->only(['status', 'archived_at']);
        $driver->update(['status' => 'inactive', 'archived_at' => now()]);
        $driver->user()->update(['role' => 'suspended']);
        $this->activity->record($request->user(), 'driver.archived', $driver, $before, $driver->only(['status', 'archived_at']), $data['reason']);
        return back()->with('status', 'Driver archived; history retained.');
    }

    public function storeUnit(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'unit_number' => ['required', 'string', 'max:30', 'unique:tricycles,unit_number'],
            'plate_number' => ['required', 'string', 'max:30', 'unique:tricycles,plate_number'],
            'model' => ['required', 'string', 'max:100'],
            'daily_rate' => ['required', 'numeric', 'gt:0', 'max:999999.99'],
            'status' => ['required', Rule::in(['active', 'maintenance', 'inactive'])],
        ]);
        $unit = Tricycle::create($data + ['created_by' => $request->user()->id]);
        $this->activity->record($request->user(), 'tricycle.created', $unit, null, $unit->only(['unit_number', 'plate_number', 'model', 'daily_rate', 'status']));
        return back()->with('status', 'Tricycle created.');
    }

    public function archiveUnit(Request $request, Tricycle $tricycle): RedirectResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:250']]);
        $before = $tricycle->only(['status', 'archived_at']);
        $tricycle->update(['status' => 'inactive', 'archived_at' => now()]);
        $this->activity->record($request->user(), 'tricycle.archived', $tricycle, $before, $tricycle->only(['status', 'archived_at']), $data['reason']);
        return back()->with('status', 'Tricycle archived; history retained.');
    }

    public function storeAssignment(Request $request, AssignmentService $service): RedirectResponse
    {
        $data = $request->validate(['unit_id' => ['required', 'integer', 'exists:tricycles,id'], 'driver_id' => ['required', 'integer', 'exists:drivers,id'], 'starts_at' => ['required', 'date'], 'ends_at' => ['required', 'date', 'after:starts_at']]);
        $service->create($data, $request->user());
        return back()->with('status', 'Assignment saved.');
    }

    public function swapAssignment(Request $request, Assignment $assignment, AssignmentService $service): RedirectResponse
    {
        $data = $request->validate(['driver_id' => ['required', 'integer', 'exists:drivers,id'], 'unit_id' => ['nullable', 'integer', 'exists:tricycles,id'], 'swap_at' => ['required', 'date'], 'reason' => ['required', 'string', 'max:250']]);
        $service->swap($assignment, $data, $request->user());
        return back()->with('status', 'Replacement segment recorded; the previous operating period remains in history.');
    }

    public function storePayment(Request $request): RedirectResponse
    {
        $data = $request->validate(['rental_collection_id' => ['required', 'integer', 'exists:rental_collections,id'], 'amount_received' => ['required', 'numeric', 'gt:0', 'max:999999.99'], 'received_at' => ['required', 'date'], 'receipt_reference' => ['nullable', 'string', 'max:80']]);
        DB::transaction(function () use ($data, $request) {
            $collection = RentalCollection::query()->with('assignment.segments')->whereKey($data['rental_collection_id'])->lockForUpdate()->firstOrFail();
            abort_unless($collection->status !== 'voided', 422, 'This rental collection has been voided.');
            $paid = (float) $collection->payments()->where('status', 'recorded')->sum('amount_received');
            if ($paid + (float) $data['amount_received'] > (float) $collection->expected_amount + 0.001) throw ValidationException::withMessages(['amount_received' => 'Payment exceeds the remaining balance.']);
            $receivedAt = CarbonImmutable::parse($data['received_at'], 'Asia/Manila');
            $segment = $collection->assignment->segments()->where('starts_at', '<=', $receivedAt)->where('ends_at', '>=', $receivedAt)->first()
                ?? $collection->assignment->segments()->orderByDesc('starts_at')->firstOrFail();
            $payment = RentalPayment::create([
                'rental_collection_id' => $collection->id, 'assignment_segment_id' => $segment->id,
                'driver_id' => $segment->driver_id, 'unit_id' => $segment->unit_id,
                'amount_received' => $data['amount_received'], 'received_at' => $receivedAt,
                'receipt_reference' => $data['receipt_reference'] ?? null, 'created_by' => $request->user()->id,
            ]);
            $paid += (float) $data['amount_received'];
            $collection->update(['status' => $paid >= (float) $collection->expected_amount ? 'settled' : 'open']);
            $this->activity->record($request->user(), 'rental_payment.recorded', $payment, null, ['collection_id' => $collection->id, 'driver_id' => $segment->driver_id, 'unit_id' => $segment->unit_id, 'amount_received' => $data['amount_received']]);
        });
        return back()->with('status', 'Payment recorded against its original assignment.');
    }

    public function correctPayment(Request $request, RentalPayment $rentalPayment): RedirectResponse
    {
        $data = $request->validate(['amount_received' => ['required', 'numeric', 'gt:0', 'max:999999.99'], 'reason' => ['required', 'string', 'max:250'], 'confirm' => ['accepted']]);
        DB::transaction(function () use ($rentalPayment, $data, $request) {
            $payment = RentalPayment::query()->with('collection')->whereKey($rentalPayment->id)->lockForUpdate()->firstOrFail();
            abort_unless($payment->status === 'recorded', 422, 'Only recorded payments can be corrected.');
            $collection = RentalCollection::query()->whereKey($payment->rental_collection_id)->lockForUpdate()->firstOrFail();
            $otherRecorded = (float) $collection->payments()->where('status', 'recorded')->where('id', '!=', $payment->id)->sum('amount_received');
            if ($otherRecorded + (float) $data['amount_received'] > (float) $collection->expected_amount + 0.001) {
                throw ValidationException::withMessages(['amount_received' => 'Replacement amount exceeds the remaining obligation balance.']);
            }
            $payment->update(['status' => 'voided', 'voided_at' => now(), 'void_reason' => $data['reason'], 'voided_by' => $request->user()->id]);
            $replacement = RentalPayment::create([
                'rental_collection_id' => $payment->rental_collection_id, 'assignment_segment_id' => $payment->assignment_segment_id,
                'driver_id' => $payment->driver_id, 'unit_id' => $payment->unit_id, 'amount_received' => $data['amount_received'],
                'received_at' => $payment->received_at, 'receipt_reference' => $payment->receipt_reference,
                'replaces_payment_id' => $payment->id, 'created_by' => $request->user()->id,
            ]);
            $total = (float) $collection->payments()->where('status', 'recorded')->sum('amount_received');
            $collection->update(['status' => $total >= (float) $collection->expected_amount ? 'settled' : 'open']);
            $this->activity->record($request->user(), 'rental_payment.corrected', $replacement,
                ['voided_payment_id' => $payment->id, 'amount_received' => $payment->getOriginal('amount_received')],
                ['replacement_payment_id' => $replacement->id, 'amount_received' => $replacement->amount_received], $data['reason']);
        });
        return back()->with('status', 'Original payment retained as voided and replacement recorded.');
    }

    public function storeMaintenance(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'unit_id' => ['required', 'integer', 'exists:tricycles,id'], 'service_type' => ['required', Rule::in(['oil_change', 'repair', 'inspection', 'other'])],
            'description' => ['required', 'string', 'max:2000'], 'cost' => ['nullable', 'numeric', 'min:0', 'max:999999.99'],
            'service_date' => ['required', 'date'], 'next_service_date' => ['nullable', 'date', 'after_or_equal:service_date'],
        ]);
        $record = MaintenanceRecord::create($data + ['recorded_by' => $request->user()->id]);
        $this->activity->record($request->user(), 'maintenance.created', $record, null, $record->only(['unit_id', 'service_type', 'description', 'cost', 'service_date', 'next_service_date']));
        return back()->with('status', 'Maintenance record saved.');
    }

    public function import(Request $request): RedirectResponse
    {
        $data = $request->validate(['record_type' => ['required', Rule::in(['drivers', 'tricycles'])], 'csv_file' => ['required', 'file', 'max:1024', 'mimetypes:text/plain,text/csv,application/csv,application/vnd.ms-excel']]);
        $path = $data['csv_file']->getRealPath();
        $handle = fopen($path, 'rb');
        if (! $handle) throw ValidationException::withMessages(['csv_file' => 'The CSV file could not be read.']);
        $header = fgetcsv($handle);
        if (! $header) throw ValidationException::withMessages(['csv_file' => 'The CSV file is empty.']);
        $header[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $header[0]);
        $header = array_map(fn ($value) => Str::lower(trim((string) $value)), $header);
        $required = $data['record_type'] === 'drivers' ? ['name', 'contact', 'type'] : ['unit', 'plate', 'model', 'rate', 'status'];
        if (count($header) !== count(array_unique($header)) || array_diff($required, $header)) throw ValidationException::withMessages(['csv_file' => 'Required columns: '.implode(', ', $required).'.']);
        $rows = [];
        while (($cells = fgetcsv($handle)) !== false) {
            if (count($rows) >= 1000) throw ValidationException::withMessages(['csv_file' => 'The file may contain no more than 1,000 records.']);
            if (count($cells) !== count($header)) throw ValidationException::withMessages(['csv_file' => 'A row has a different number of columns than the header.']);
            $rows[] = array_combine($header, array_map(fn ($v) => trim((string) $v), $cells));
        }
        fclose($handle);
        if (! $rows) throw ValidationException::withMessages(['csv_file' => 'The CSV contains no records.']);

        DB::transaction(function () use ($rows, $data, $request) {
            $lastRecord = null;
            foreach ($rows as $row) {
                if ($data['record_type'] === 'drivers') {
                    validator($row, ['name' => ['required', 'string', 'max:150'], 'contact' => ['required', 'string', 'max:30', 'regex:/^[+()\d\s-]{7,30}$/'], 'type' => ['required', Rule::in(['Regular', 'Substitute', 'regular', 'substitute'])]])->validate();
                    $lastRecord = Driver::create(['name' => $row['name'], 'contact' => $row['contact'], 'driver_type' => Str::lower($row['type']), 'created_by' => $request->user()->id]);
                } else {
                    validator($row, ['unit' => ['required', 'string', 'max:30', 'unique:tricycles,unit_number'], 'plate' => ['required', 'string', 'max:30', 'unique:tricycles,plate_number'], 'model' => ['required', 'string', 'max:100'], 'rate' => ['required', 'numeric', 'gt:0', 'max:999999.99'], 'status' => ['required', Rule::in(['Available', 'Maintenance', 'active', 'maintenance'])]])->validate();
                    $lastRecord = Tricycle::create(['unit_number' => $row['unit'], 'plate_number' => $row['plate'], 'model' => $row['model'], 'daily_rate' => $row['rate'], 'status' => Str::lower($row['status']) === 'available' ? 'active' : Str::lower($row['status']), 'created_by' => $request->user()->id]);
                }
            }
            $this->activity->record($request->user(), 'csv_import.completed', $lastRecord, null, ['record_type' => $data['record_type'], 'row_count' => count($rows)]);
        });
        return back()->with('status', count($rows).' rows imported atomically.');
    }

    public function export(Request $request, string $type): StreamedResponse
    {
        abort_unless(in_array($type, ['collections', 'maintenance'], true), 404);
        $start = $request->validate([
            'start' => ['nullable', 'date_format:Y-m-d'], 'end' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:start'],
            'driver_id' => ['nullable', 'integer', 'exists:drivers,id'], 'unit_id' => ['nullable', 'integer', 'exists:tricycles,id'],
        ]);
        $filename = 'trishift-'.$type.'-'.now('Asia/Manila')->format('Ymd-His').'.csv';
        return response()->streamDownload(function () use ($type, $start) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            if ($type === 'collections') {
                fputcsv($out, ['Due date', 'Driver', 'Unit', 'Expected PHP', 'Received PHP', 'Balance PHP', 'Status']);
                RentalCollection::query()->with(['assignment.originalDriver', 'assignment.unit', 'payments' => fn ($query) => $query->where('status', 'recorded')])
                    ->when($start['driver_id'] ?? null, fn ($q, $v) => $q->whereHas('assignment', fn ($assignment) => $assignment->where('original_driver_id', $v)))
                    ->when($start['unit_id'] ?? null, fn ($q, $v) => $q->whereHas('assignment', fn ($assignment) => $assignment->where('unit_id', $v)))
                    ->when($start['start'] ?? null, fn ($q, $v) => $q->whereDate('due_on', '>=', $v))->when($start['end'] ?? null, fn ($q, $v) => $q->whereDate('due_on', '<=', $v))
                    ->orderBy('due_on')->chunk(250, function ($records) use ($out) {
                        foreach ($records as $record) {
                            $received = (float) $record->payments->sum('amount_received');
                            fputcsv($out, $this->safeCsvRow([$record->due_on->toDateString(), $record->assignment->originalDriver->name, $record->assignment->unit->unit_number, $record->expected_amount, number_format($received, 2, '.', ''), number_format(max(0, (float) $record->expected_amount - $received), 2, '.', ''), $record->status]));
                        }
                    });
            } else {
                fputcsv($out, ['Service date', 'Unit', 'Service type', 'Description', 'Cost PHP', 'Next service date']);
                MaintenanceRecord::query()->with('unit')->when($start['unit_id'] ?? null, fn ($q, $v) => $q->where('unit_id', $v))->when($start['start'] ?? null, fn ($q, $v) => $q->whereDate('service_date', '>=', $v))->when($start['end'] ?? null, fn ($q, $v) => $q->whereDate('service_date', '<=', $v))->orderBy('service_date')->chunk(250, function ($records) use ($out) {
                    foreach ($records as $record) fputcsv($out, $this->safeCsvRow([$record->service_date->toDateString(), $record->unit->unit_number, $record->service_type, $record->description, $record->cost, $record->next_service_date?->toDateString()]));
                });
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function safeCsvRow(array $values): array
    {
        return array_map(function ($value) {
            if (! is_string($value)) return $value;
            return preg_match('/^[\s]*[=+@-]/', $value) || preg_match('/^[\t\r\n]/', $value) ? "'".$value : $value;
        }, $values);
    }
}
