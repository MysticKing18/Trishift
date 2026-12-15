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
        $drivers = Driver::query()->with(['user', 'segments.unit', 'segments.assignment'])->withCount('segments')->whereNull('archived_at')->orderBy('name')->get();
        $archivedDrivers = Driver::query()->with('user')->whereNotNull('archived_at')->orderByDesc('archived_at')->get();
        $units = Tricycle::query()->whereNull('archived_at')->orderBy('unit_number')->get();
        $filters = $request->validate([
            'assignment_date' => ['nullable', 'date_format:Y-m-d'],
            'payment_query' => ['nullable', 'string', 'max:150'],
            'payment_date' => ['nullable', 'date_format:Y-m-d'],
            'report_start' => ['nullable', 'date_format:Y-m-d'],
            'report_end' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:report_start'],
            'report_driver' => ['nullable', 'integer', 'exists:drivers,id'],
            'report_unit' => ['nullable', 'integer', 'exists:tricycles,id'],
        ]);
        $assignmentDate = $filters['assignment_date'] ?? null;
        $todayStart = CarbonImmutable::parse($today, 'Asia/Manila')->startOfDay()->utc();
        $todayEnd = $todayStart->addDay();
        $assignmentQuery = Assignment::query()->with(['unit', 'originalDriver', 'segments.driver', 'segments.unit', 'collections.payments'])
            ->orderByDesc('starts_at');
        if ($assignmentDate) {
            $dayStart = CarbonImmutable::parse($assignmentDate, 'Asia/Manila')->startOfDay()->utc();
            $dayEnd = $dayStart->addDay();
            $assignments = (clone $assignmentQuery)->where('starts_at', '<', $dayEnd)->where('ends_at', '>', $dayStart)->get();
        } else {
            $assignments = (clone $assignmentQuery)->get();
        }
        $todayAssignments = (clone $assignmentQuery)->where('starts_at', '<', $todayEnd)->where('ends_at', '>', $todayStart)->get();
        $openCollections = RentalCollection::query()->with(['assignment.originalDriver', 'assignment.unit'])
            ->withSum(['payments as paid' => fn ($query) => $query->where('status', 'recorded')], 'amount_received')
            ->where('status', 'open')->orderByDesc('due_on')->get();
        $paymentHistory = RentalPayment::query()
            ->with(['driver', 'unit', 'collection.assignment.originalDriver', 'collection.assignment.unit'])
            ->when(isset($filters['payment_query']), function ($query) use ($filters) {
                $term = '%'.$filters['payment_query'].'%';
                $query->where(function ($match) use ($term) {
                    $driver = fn ($q) => $q->whereLike('name', $term);
                    $unit = fn ($q) => $q->whereLike('unit_number', $term);
                    $match->whereHas('driver', $driver)->orWhereHas('unit', $unit)
                        ->orWhere(fn ($q) => $q->whereNull('driver_id')->whereHas('collection.assignment.originalDriver', $driver))
                        ->orWhere(fn ($q) => $q->whereNull('unit_id')->whereHas('collection.assignment.unit', $unit));
                });
            })
            ->when($filters['payment_date'] ?? null, function ($query, $date) {
                $from = CarbonImmutable::parse($date, 'Asia/Manila')->startOfDay()->utc();
                $query->where('received_at', '>=', $from)->where('received_at', '<', $from->addDay());
            })
            ->where('status', 'recorded')->orderByDesc('received_at')->orderByDesc('id')
            ->simplePaginate(30, ['*'], 'payments_page')->withQueryString()->fragment('collections');
        $maintenance = MaintenanceRecord::query()->with('unit')->orderByDesc('service_date')->limit(100)->get();
        $activities = ActivityLog::query()->with('user')->orderByDesc('created_at')->limit(200)->get();
        $reportStart = $filters['report_start'] ?? now('Asia/Manila')->startOfMonth()->toDateString();
        $reportEnd = $filters['report_end'] ?? $today;
        $reportDriverId = $filters['report_driver'] ?? '';
        $reportUnitId = $filters['report_unit'] ?? '';
        $exclusiveEnd = CarbonImmutable::parse($reportEnd)->addDay()->toDateString();
        $reportCollections = RentalCollection::query()
            ->where('due_on', '>=', $reportStart)->where('due_on', '<', $exclusiveEnd)
            ->when($filters['report_driver'] ?? null, fn ($query, $driverId) => $query->whereHas('assignment', fn ($assignment) => $assignment->where('original_driver_id', $driverId)))
            ->when($filters['report_unit'] ?? null, fn ($query, $unitId) => $query->whereHas('assignment', fn ($assignment) => $assignment->where('unit_id', $unitId)));
        $reportMaintenance = MaintenanceRecord::query()->where('service_date', '>=', $reportStart)->where('service_date', '<', $exclusiveEnd)
            ->when($filters['report_unit'] ?? null, fn ($query, $unitId) => $query->where('unit_id', $unitId));
        $reportFrom = CarbonImmutable::parse($reportStart, 'Asia/Manila')->startOfDay()->utc();
        $reportUntil = CarbonImmutable::parse($reportEnd, 'Asia/Manila')->addDay()->startOfDay()->utc();
        $reportAssignments = Assignment::where('starts_at', '>=', $reportFrom)->where('starts_at', '<', $reportUntil)
            ->when($filters['report_driver'] ?? null, fn ($query, $driverId) => $query->where('original_driver_id', $driverId))
            ->when($filters['report_unit'] ?? null, fn ($query, $unitId) => $query->where('unit_id', $unitId))->count();
        $monthStart = now('Asia/Manila')->startOfMonth()->utc();
        $monthPaymentAgg = RentalPayment::where('status', 'recorded')
            ->where('received_at', '>=', $monthStart)
            ->where('received_at', '<', $todayEnd)
            ->toBase()
            ->selectRaw('COUNT(*) as total_count, COALESCE(SUM(amount_received), 0) as total_amount')
            ->first();
        $activeDrivers = $drivers->where('status', 'active');
        $metrics = [
            'units' => $units->count(),
            'active_units' => $units->where('status', 'active')->count(),
            'regular_drivers' => $activeDrivers->where('driver_type', 'regular')->count(),
            'substitute_drivers' => $activeDrivers->where('driver_type', 'substitute')->count(),
            'active_drivers' => $activeDrivers->count(),
            'assigned_today' => $todayAssignments->sum(fn ($assignment) => $assignment->segments->count()),
            'collections_today' => RentalPayment::where('status', 'recorded')->where('received_at', '>=', $todayStart)->where('received_at', '<', $todayEnd)->sum('amount_received'),
            'collections_month' => (float) ($monthPaymentAgg->total_amount ?? 0),
            'payments_month' => (int) ($monthPaymentAgg->total_count ?? 0),
            'open_collections' => $openCollections->count(),
            'maintenance_due' => MaintenanceRecord::whereNotNull('next_service_date')->whereDate('next_service_date', '<=', $today)->count(),
        ];
        $paymentTotal = RentalPayment::where('status', 'recorded')
            ->whereIn('rental_collection_id', (clone $reportCollections)->select('id'))->sum('amount_received');
        $maintenanceAgg = $reportMaintenance->toBase()
            ->selectRaw('COUNT(*) as total_count, COALESCE(SUM(cost), 0) as total_cost')
            ->first();
        $maintenanceTotal = $maintenanceAgg->total_cost ?? 0;

        $reportCollectionCount = $reportCollections->count();
        $reportMaintenanceCount = (int) ($maintenanceAgg->total_count ?? 0);

        return view('admin.index', compact('drivers', 'archivedDrivers', 'units', 'assignments', 'todayAssignments', 'openCollections', 'paymentHistory', 'maintenance', 'activities', 'metrics', 'reportStart', 'reportEnd', 'reportDriverId', 'reportUnitId', 'reportCollectionCount', 'reportMaintenanceCount', 'reportAssignments', 'paymentTotal', 'maintenanceTotal'));
    }

    public function storeDriver(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'contact' => ['nullable', 'string', 'max:30', 'regex:/^[+()\d\s-]{7,30}$/'],
            'driver_type' => ['required', Rule::in(['regular', 'substitute'])],
            'username' => ['nullable', 'string', 'max:255', 'unique:users,username'],
            'email' => ['nullable', 'email', 'max:255', 'unique:users,email', 'required_with:password'],
            'password' => ['nullable', 'string', 'min:12', 'confirmed', 'required_with:email'],
        ]);
        $driver = DB::transaction(function () use ($data, $request) {
            $driver = Driver::create(['name' => $data['name'], 'contact' => $data['contact'] ?? null, 'driver_type' => $data['driver_type'], 'created_by' => $request->user()->id]);
            if (! empty($data['email'])) {
                User::create([
                    'name' => $data['name'],
                    'username' => ! empty($data['username']) ? Str::lower(trim($data['username'])) : null,
                    'email' => Str::lower(trim($data['email'])),
                    'password' => Hash::make($data['password']),
                    'role' => 'driver',
                    'driver_id' => $driver->id,
                ]);
            }
            $this->activity->record($request->user(), 'driver.created', $driver, null, $driver->only(['name', 'contact', 'driver_type', 'status']));
            return $driver;
        });

        return redirect()->to(route('admin.dashboard').'#drivers')->with('status', 'Driver profile created. '.($driver->user()->exists() ? 'Driver login created.' : 'No login account was created.'));
    }

    public function updateDriver(Request $request, Driver $driver): RedirectResponse
    {
        $existingUser = $driver->user()->first();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'contact' => ['nullable', 'string', 'max:30', 'regex:/^[+()\d\s-]{7,30}$/'],
            'driver_type' => ['required', Rule::in(['regular', 'substitute'])],
            'username' => ['nullable', 'string', 'max:255', Rule::unique('users', 'username')->ignore($existingUser?->id)],
            'email' => ['nullable', 'email', 'max:255', Rule::unique('users', 'email')->ignore($existingUser?->id)],
            'password' => ['nullable', 'string', 'min:12', 'confirmed'],
            'version' => ['required', 'string'],
        ]);

        DB::transaction(function () use ($request, $driver, $data) {
            $current = Driver::whereNull('archived_at')->lockForUpdate()->findOrFail($driver->id);
            $before = $current->only(['name', 'contact', 'driver_type']);
            if (! hash_equals(hash('sha256', serialize($before)), $data['version'])) {
                throw ValidationException::withMessages(['version' => 'This profile changed. Reopen it to review the latest details.']);
            }
            $current->update([
                'name' => $data['name'],
                'contact' => $data['contact'] ?? null,
                'driver_type' => $data['driver_type'],
            ]);
            $linkedUser = $current->user()->lockForUpdate()->first();
            if ($linkedUser) {
                $userUpdates = ['name' => $current->name];
                if (array_key_exists('username', $data)) {
                    $userUpdates['username'] = ! empty($data['username']) ? Str::lower(trim($data['username'])) : null;
                }
                if (! empty($data['email'])) {
                    $userUpdates['email'] = Str::lower(trim($data['email']));
                }
                if (! empty($data['password'])) {
                    $userUpdates['password'] = Hash::make($data['password']);
                }
                $linkedUser->update($userUpdates);
            } elseif (! empty($data['email']) && ! empty($data['password'])) {
                User::create([
                    'name' => $current->name,
                    'username' => ! empty($data['username']) ? Str::lower(trim($data['username'])) : null,
                    'email' => Str::lower(trim($data['email'])),
                    'password' => Hash::make($data['password']),
                    'role' => $current->status === 'active' ? 'driver' : 'suspended',
                    'driver_id' => $current->id,
                ]);
            }
            $this->activity->record($request->user(), 'driver.updated', $current, $before, $current->only(array_keys($before)));
        });

        return redirect()->to(route('admin.dashboard').'#drivers')->with('status', 'Driver profile updated.');
    }

    public function archiveDriver(Request $request, Driver $driver): RedirectResponse
    {
        $data = $request->validate(['reason' => ['nullable', 'string', 'max:250']]);
        $reason = trim((string) ($data['reason'] ?? '')) ?: 'Archived by administrator';
        DB::transaction(function () use ($request, $reason, $driver) {
            $driver = Driver::whereNull('archived_at')->lockForUpdate()->findOrFail($driver->id);
            $before = $driver->only(['status', 'archived_at']);
            $driver->update(['status' => 'inactive', 'archived_at' => now()]);
            $driver->user()->update(['role' => 'suspended']);
            $this->activity->record($request->user(), 'driver.archived', $driver, $before, $driver->only(['status', 'archived_at']), $reason);
        });
        return redirect()->to(route('admin.dashboard').'#drivers')->with('status', 'Driver archived; history retained.');
    }

    public function toggleDriverStatus(Request $request, Driver $driver): RedirectResponse
    {
        $nextStatus = DB::transaction(function () use ($request, $driver) {
            $current = Driver::whereNull('archived_at')->lockForUpdate()->findOrFail($driver->id);
            $before = $current->only(['status']);
            $nextStatus = $current->status === 'active' ? 'inactive' : 'active';
            $current->update(['status' => $nextStatus]);
            $current->user()->update(['role' => $nextStatus === 'active' ? 'driver' : 'suspended']);
            $this->activity->record($request->user(), 'driver.status_updated', $current, $before, ['status' => $nextStatus]);
            return $nextStatus;
        });
        return redirect()->to(route('admin.dashboard').'#drivers')->with('status', 'Driver status updated to '.ucfirst($nextStatus).'.');
    }

    public function restoreDriver(Request $request, Driver $driver): RedirectResponse
    {
        DB::transaction(function () use ($request, $driver) {
            $current = Driver::whereNotNull('archived_at')->lockForUpdate()->findOrFail($driver->id);
            $before = $current->only(['status', 'archived_at']);
            $current->update(['status' => 'active', 'archived_at' => null]);
            $current->user()->update(['role' => 'driver']);
            $this->activity->record($request->user(), 'driver.restored', $current, $before, $current->only(['status', 'archived_at']));
        });
        return redirect()->to(route('admin.dashboard').'#drivers')->with('status', 'Driver restored to active directory.');
    }

    public function storeUnit(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'unit_number' => ['required', 'string', 'max:30', 'unique:tricycles,unit_number'],
            'plate_number' => ['required', 'string', 'max:30', 'unique:tricycles,plate_number'],
            'model' => ['required', 'string', 'max:100'],
            'daily_rate' => ['required', 'numeric', 'decimal:0,2', 'gt:0', 'max:999999.99'],
            'status' => ['required', Rule::in(['active', 'maintenance', 'inactive'])],
        ]);
        DB::transaction(function () use ($request, $data) {
            $unit = Tricycle::create($data + ['created_by' => $request->user()->id]);
            $this->activity->record($request->user(), 'tricycle.created', $unit, null, $unit->only(['unit_number', 'plate_number', 'model', 'daily_rate', 'status']));
        });
        return redirect()->to(route('admin.dashboard').'#tricycles')->with('status', 'Tricycle created.');
    }

    public function updateUnit(Request $request, Tricycle $tricycle): RedirectResponse
    {
        $data = $request->validate([
            'unit_number' => ['required', 'string', 'max:30', Rule::unique('tricycles', 'unit_number')->ignore($tricycle->id)],
            'plate_number' => ['required', 'string', 'max:30', Rule::unique('tricycles', 'plate_number')->ignore($tricycle->id)],
            'model' => ['required', 'string', 'max:100'],
            'daily_rate' => ['required', 'numeric', 'decimal:0,2', 'gt:0', 'max:999999.99'],
            'status' => ['required', Rule::in(['active', 'maintenance', 'inactive'])],
        ]);
        DB::transaction(function () use ($request, $tricycle, $data) {
            $current = Tricycle::whereNull('archived_at')->lockForUpdate()->findOrFail($tricycle->id);
            $before = $current->only(['unit_number', 'plate_number', 'model', 'daily_rate', 'status']);
            $current->update($data);
            $this->activity->record($request->user(), 'tricycle.updated', $current, $before, $current->only(array_keys($before)));
        });
        return redirect()->to(route('admin.dashboard').'#tricycles')->with('status', 'Tricycle updated.');
    }

    public function archiveUnit(Request $request, Tricycle $tricycle): RedirectResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:250']]);
        DB::transaction(function () use ($request, $data, $tricycle) {
            $tricycle = Tricycle::whereNull('archived_at')->lockForUpdate()->findOrFail($tricycle->id);
            $before = $tricycle->only(['status', 'archived_at']);
            $tricycle->update(['status' => 'inactive', 'archived_at' => now()]);
            $this->activity->record($request->user(), 'tricycle.archived', $tricycle, $before, $tricycle->only(['status', 'archived_at']), $data['reason']);
        });
        return redirect()->to(route('admin.dashboard').'#tricycles')->with('status', 'Tricycle archived; history retained.');
    }

    public function storeAssignment(Request $request, AssignmentService $service): RedirectResponse
    {
        $data = $request->validate([
            'unit_id' => ['required', 'integer', 'exists:tricycles,id'],
            'driver_id' => ['required', 'integer', 'exists:drivers,id'],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['required', 'date', 'after_or_equal:starts_at'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $data['starts_at'])) {
            $data['starts_at'] .= ' 06:00';
        }
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $data['ends_at'])) {
            $data['ends_at'] .= ' 17:00';
        }
        $service->create($data, $request->user());
        return redirect()->to(route('admin.dashboard').'#assignments')->with('status', 'Assignment saved.');
    }

    public function swapAssignment(Request $request, Assignment $assignment, AssignmentService $service): RedirectResponse
    {
        $data = $request->validate(['driver_id' => ['required', 'integer', 'exists:drivers,id'], 'unit_id' => ['nullable', 'integer', 'exists:tricycles,id'], 'swap_at' => ['required', 'date'], 'reason' => ['required', 'string', 'max:250']]);
        $service->swap($assignment, $data, $request->user());
        return redirect()->to(route('admin.dashboard').'#assignments')->with('status', 'Replacement segment recorded; the previous operating period remains in history.');
    }

    public function completeAssignment(Request $request, Assignment $assignment): RedirectResponse
    {
        DB::transaction(function () use ($assignment, $request) {
            $locked = Assignment::query()->with('collections.payments')->whereKey($assignment->id)->lockForUpdate()->firstOrFail();
            abort_unless($locked->status !== 'completed', 422, 'Assignment is already completed.');
            $remainingBalance = round((float) $locked->collections
                ->where('status', '!=', 'voided')
                ->sum(function ($collection) {
                    $paid = (float) $collection->payments->where('status', 'recorded')->sum('amount_received');
                    return max(0, (float) $collection->expected_amount - $paid);
                }), 2);
            if ($remainingBalance > 0) {
                throw ValidationException::withMessages([
                    'assignment' => 'Cannot complete assignment. Remaining balance of ₱'.number_format($remainingBalance, 2).' must be paid first.',
                ]);
            }
            $before = ['status' => $locked->status];
            $locked->update(['status' => 'completed', 'updated_by' => $request->user()->id]);
            $this->activity->record($request->user(), 'assignment.completed', $locked, $before, ['status' => 'completed']);
        });

        return redirect()->to(route('admin.dashboard').'#assignments')->with('status', 'Assignment marked as completed.');
    }

    public function storePayment(Request $request): RedirectResponse
    {
        $data = $request->validate(['submission_key' => ['nullable', 'uuid'], 'rental_collection_id' => ['required', 'integer', 'exists:rental_collections,id'], 'amount_received' => ['required', 'numeric', 'decimal:0,2', 'gt:0', 'max:999999.99'], 'received_at' => ['required', 'date'], 'receipt_reference' => ['nullable', 'string', 'max:80']]);
        DB::transaction(function () use ($data, $request) {
            $collection = RentalCollection::query()->with('assignment.segments')->whereKey($data['rental_collection_id'])->lockForUpdate()->firstOrFail();
            abort_unless($collection->status !== 'voided', 422, 'This rental collection has been voided.');
            if (isset($data['submission_key']) && $collection->payments()->where('submission_key', $data['submission_key'])->exists()) {
                throw ValidationException::withMessages(['amount_received' => 'This payment was already submitted. Check payment history.']);
            }
            $paid = (float) $collection->payments()->where('status', 'recorded')->sum('amount_received');
            if ($paid + (float) $data['amount_received'] > (float) $collection->expected_amount + 0.001) throw ValidationException::withMessages(['amount_received' => 'Payment exceeds the remaining balance.']);
            $receivedAt = CarbonImmutable::parse($data['received_at'], 'Asia/Manila')->utc();
            $segment = $collection->assignment->segments()->where('starts_at', '<=', $receivedAt)->where('ends_at', '>', $receivedAt)->first()
                ?? $collection->assignment->segments()->orderByDesc('starts_at')->firstOrFail();
            $payment = RentalPayment::create([
                'rental_collection_id' => $collection->id, 'assignment_segment_id' => $segment->id,
                'driver_id' => $segment->driver_id, 'unit_id' => $segment->unit_id,
                'amount_received' => $data['amount_received'], 'received_at' => $receivedAt,
                'submission_key' => $data['submission_key'] ?? null,
                'receipt_reference' => $data['receipt_reference'] ?? null, 'created_by' => $request->user()->id,
            ]);
            $paid += (float) $data['amount_received'];
            $collection->update(['status' => round($paid, 2) >= (float) $collection->expected_amount ? 'settled' : 'open']);
            $this->activity->record($request->user(), 'rental_payment.recorded', $payment, null, ['collection_id' => $collection->id, 'driver_id' => $segment->driver_id, 'unit_id' => $segment->unit_id, 'amount_received' => $data['amount_received']]);
        });
        return redirect()->to(route('admin.dashboard').'#collections')->with('status', 'Payment recorded against its original assignment.');
    }

    public function correctPayment(Request $request, RentalPayment $rentalPayment): RedirectResponse
    {
        $data = $request->validate(['amount_received' => ['required', 'numeric', 'decimal:0,2', 'gt:0', 'max:999999.99'], 'reason' => ['required', 'string', 'max:250'], 'confirm' => ['accepted']]);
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
            $collection->update(['status' => round($total, 2) >= (float) $collection->expected_amount ? 'settled' : 'open']);
            $this->activity->record($request->user(), 'rental_payment.corrected', $replacement,
                ['voided_payment_id' => $payment->id, 'amount_received' => $payment->getOriginal('amount_received')],
                ['replacement_payment_id' => $replacement->id, 'amount_received' => $replacement->amount_received], $data['reason']);
        });
        return redirect()->to(route('admin.dashboard').'#collections')->with('status', 'Original payment retained as voided and replacement recorded.');
    }

    public function storeMaintenance(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'unit_id' => ['required', 'integer', 'exists:tricycles,id'],
            'service_type' => ['required', Rule::in(['oil_change', 'repair', 'inspection', 'other'])],
            'other_reason' => ['nullable', 'required_if:service_type,other', 'string', 'max:250'],
            'maintenance_action' => ['nullable', Rule::in(['schedule', 'start_now'])],
            'description' => ['nullable', 'string', 'max:2000'],
            'cost' => ['nullable', 'numeric', 'decimal:0,2', 'min:0', 'max:999999.99'],
            'service_date' => ['required', 'date'],
            'next_service_date' => ['nullable', 'date', 'after_or_equal:service_date'],
        ]);
        $action = $data['maintenance_action'] ?? 'schedule';
        $otherReason = trim((string) ($data['other_reason'] ?? ''));
        unset($data['maintenance_action'], $data['other_reason']);
        $notes = trim((string) ($data['description'] ?? ''));
        if ($data['service_type'] === 'other' && $otherReason !== '') {
            $data['description'] = $notes !== '' ? "{$otherReason} — {$notes}" : $otherReason;
        } else {
            $data['description'] = $notes !== '' ? $notes : 'Scheduled service';
        }
        DB::transaction(function () use ($request, $data, $action) {
            $unit = Tricycle::whereNull('archived_at')->lockForUpdate()->findOrFail($data['unit_id']);
            if ($action === 'start_now') {
                $unit->update(['status' => 'maintenance']);
            }
            $record = MaintenanceRecord::create($data + ['status' => 'in_progress', 'recorded_by' => $request->user()->id]);
            $this->activity->record($request->user(), 'maintenance.created', $record, null, $record->only(['unit_id', 'service_type', 'description', 'cost', 'service_date', 'next_service_date', 'status']) + ['maintenance_action' => $action]);
        });
        return redirect()->to(route('admin.dashboard').'#maintenance')->with('status', 'Maintenance record saved.');
    }

    public function completeMaintenance(Request $request, MaintenanceRecord $maintenanceRecord): RedirectResponse
    {
        DB::transaction(function () use ($request, $maintenanceRecord) {
            $record = MaintenanceRecord::query()->whereKey($maintenanceRecord->id)->lockForUpdate()->firstOrFail();
            abort_unless($record->status !== 'completed', 422, 'Maintenance record is already completed.');
            $before = ['status' => $record->status];
            $record->update(['status' => 'completed', 'completed_at' => now()]);
            $unit = Tricycle::query()->whereKey($record->unit_id)->lockForUpdate()->first();
            if ($unit && $unit->status === 'maintenance') {
                $stillInProgress = MaintenanceRecord::where('unit_id', $unit->id)
                    ->where('id', '!=', $record->id)
                    ->where('status', 'in_progress')
                    ->exists();
                if (! $stillInProgress) {
                    $unit->update(['status' => 'active']);
                }
            }
            $this->activity->record($request->user(), 'maintenance.completed', $record, $before, ['status' => 'completed']);
        });

        return redirect()->to(route('admin.dashboard').'#maintenance')->with('status', 'Maintenance marked as completed and moved to history.');
    }

    public function import(Request $request): RedirectResponse
    {
        $data = $request->validate(['record_type' => ['required', Rule::in(['drivers', 'tricycles'])], 'csv_file' => ['required', 'file', 'max:1024', 'mimetypes:text/plain,text/csv,application/csv,application/vnd.ms-excel']]);
        $path = $data['csv_file']->getRealPath();
        $contents = file_get_contents($path);
        if ($contents === false || ! mb_check_encoding($contents, 'UTF-8') || str_contains($contents, "\0")) {
            throw ValidationException::withMessages(['csv_file' => 'Choose a UTF-8 CSV without binary data.']);
        }
        unset($contents);
        $handle = fopen($path, 'rb');
        if (! $handle) throw ValidationException::withMessages(['csv_file' => 'The CSV file could not be read.']);
        $header = fgetcsv($handle, escape: '');
        if (! $header) throw ValidationException::withMessages(['csv_file' => 'The CSV file is empty.']);
        $header[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $header[0]);
        $header = array_map(fn ($value) => Str::lower(trim((string) $value)), $header);
        $required = $data['record_type'] === 'drivers' ? ['name', 'contact', 'type'] : ['unit', 'plate', 'model', 'rate', 'status'];
        if (count($header) !== count(array_unique($header)) || array_diff($required, $header)) throw ValidationException::withMessages(['csv_file' => 'Required columns: '.implode(', ', $required).'.']);
        $rows = [];
        $seen = [];
        while (($cells = fgetcsv($handle, escape: '')) !== false) {
            if (count($rows) >= 1000) throw ValidationException::withMessages(['csv_file' => 'The file may contain no more than 1,000 records.']);
            if (count($cells) !== count($header)) throw ValidationException::withMessages(['csv_file' => 'A row has a different number of columns than the header.']);
            $row = array_combine($header, array_map(fn ($v) => trim((string) $v), $cells));
            $identifiers = $data['record_type'] === 'drivers' ? ['name'] : ['unit', 'plate'];
            foreach ($identifiers as $field) {
                $key = $field.':'.Str::lower($row[$field]);
                if (isset($seen[$key])) {
                    throw ValidationException::withMessages(['csv_file' => 'Duplicate '.$field.' in row '.(count($rows) + 2).'.']);
                }
                $seen[$key] = true;
            }
            $rows[] = $row;
        }
        fclose($handle);
        if (! $rows) throw ValidationException::withMessages(['csv_file' => 'The CSV contains no records.']);

        DB::transaction(function () use ($rows, $data, $request) {
            $lastRecord = null;
            foreach ($rows as $row) {
                if ($data['record_type'] === 'drivers') {
                    $row['type'] = Str::lower($row['type']);
                    validator($row, [
                        'name' => ['required', 'string', 'max:150'],
                        'contact' => ['required', 'string', 'max:30', 'regex:/^[+()\d\s-]{7,30}$/'],
                        'type' => ['required', Rule::in(['Regular', 'Substitute', 'regular', 'substitute'])],
                        'username' => ['nullable', 'string', 'max:255', 'unique:users,username'],
                        'email' => ['nullable', 'email', 'max:255', 'unique:users,email'],
                    ])->validate();
                    $lastRecord = Driver::create(['name' => $row['name'], 'contact' => $row['contact'], 'driver_type' => Str::lower($row['type']), 'created_by' => $request->user()->id]);
                    if (! empty($row['email'])) {
                        User::create([
                            'name' => $row['name'],
                            'username' => ! empty($row['username']) ? Str::lower($row['username']) : null,
                            'email' => Str::lower($row['email']),
                            'password' => Hash::make(Str::random(16)),
                            'role' => 'driver',
                            'driver_id' => $lastRecord->id,
                        ]);
                    }
                } else {
                    $row['status'] = Str::lower($row['status']);
                    validator($row, ['unit' => ['required', 'string', 'max:30', 'unique:tricycles,unit_number'], 'plate' => ['required', 'string', 'max:30', 'unique:tricycles,plate_number'], 'model' => ['required', 'string', 'max:100'], 'rate' => ['required', 'numeric', 'decimal:0,2', 'gt:0', 'max:999999.99'], 'status' => ['required', Rule::in(['available', 'active', 'maintenance'])]])->validate();
                    $lastRecord = Tricycle::create(['unit_number' => $row['unit'], 'plate_number' => $row['plate'], 'model' => $row['model'], 'daily_rate' => $row['rate'], 'status' => Str::lower($row['status']) === 'available' ? 'active' : Str::lower($row['status']), 'created_by' => $request->user()->id]);
                }
            }
            $this->activity->record($request->user(), 'csv_import.completed', $lastRecord, null, ['record_type' => $data['record_type'], 'row_count' => count($rows)]);
        });
        return redirect()->to(route('admin.dashboard').'#import')->with('status', count($rows).' rows imported atomically.');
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
                fputcsv($out, ['Payment Date', 'Driver', 'Tricycle Unit', 'Amount (PHP)', 'Receipt Reference', 'Status'], escape: '');
                $fromUtc = isset($start['start']) ? CarbonImmutable::parse($start['start'], 'Asia/Manila')->startOfDay()->utc() : null;
                $untilUtc = isset($start['end']) ? CarbonImmutable::parse($start['end'], 'Asia/Manila')->addDay()->startOfDay()->utc() : null;
                RentalPayment::query()
                    ->with(['driver', 'unit', 'collection.assignment.originalDriver', 'collection.assignment.unit'])
                    ->where('status', 'recorded')
                    ->when($start['driver_id'] ?? null, function ($q, $v) {
                        $q->where(fn ($sub) => $sub->where('driver_id', $v)
                            ->orWhere(fn ($fallback) => $fallback->whereNull('driver_id')->whereHas('collection.assignment', fn ($a) => $a->where('original_driver_id', $v))));
                    })
                    ->when($start['unit_id'] ?? null, function ($q, $v) {
                        $q->where(fn ($sub) => $sub->where('unit_id', $v)
                            ->orWhere(fn ($fallback) => $fallback->whereNull('unit_id')->whereHas('collection.assignment', fn ($a) => $a->where('unit_id', $v))));
                    })
                    ->when($fromUtc, fn ($q, $v) => $q->where('received_at', '>=', $v))
                    ->when($untilUtc, fn ($q, $v) => $q->where('received_at', '<', $v))
                    ->orderBy('received_at')->orderBy('id')
                    ->chunk(250, function ($payments) use ($out) {
                        foreach ($payments as $payment) {
                            $driverName = $payment->driver?->name ?? $payment->collection?->assignment?->originalDriver?->name ?? '';
                            $unitNumber = $payment->unit?->unit_number ?? $payment->collection?->assignment?->unit?->unit_number ?? '';
                            fputcsv($out, $this->safeCsvRow([
                                $payment->received_at->timezone('Asia/Manila')->format('d/m/Y'),
                                $driverName,
                                $unitNumber,
                                number_format((float) $payment->amount_received, 2, '.', ''),
                                $payment->receipt_reference ?? '',
                                $payment->status,
                            ]), escape: '');
                        }
                    });
            } else {
                fputcsv($out, ['Service date', 'Unit', 'Service type', 'Description', 'Cost PHP', 'Next service date'], escape: '');
                MaintenanceRecord::query()->with('unit')->when($start['unit_id'] ?? null, fn ($q, $v) => $q->where('unit_id', $v))->when($start['start'] ?? null, fn ($q, $v) => $q->whereDate('service_date', '>=', $v))->when($start['end'] ?? null, fn ($q, $v) => $q->whereDate('service_date', '<=', $v))->orderBy('service_date')->chunk(250, function ($records) use ($out) {
                    foreach ($records as $record) fputcsv($out, $this->safeCsvRow([$record->service_date->toDateString(), $record->unit->unit_number, $record->service_type, $record->description, $record->cost, $record->next_service_date?->toDateString()]), escape: '');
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
