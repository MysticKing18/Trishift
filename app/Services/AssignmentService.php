<?php

namespace App\Services;

use App\Models\Assignment;
use App\Models\AssignmentSegment;
use App\Models\Driver;
use App\Models\RentalCollection;
use App\Models\Tricycle;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AssignmentService
{
    public function __construct(private readonly ActivityRecorder $activity) {}

    public function create(array $data, User $actor): Assignment
    {
        return DB::transaction(function () use ($data, $actor) {
            $unit = Tricycle::query()->whereKey($data['unit_id'])->lockForUpdate()->firstOrFail();
            $driver = Driver::query()->whereKey($data['driver_id'])->lockForUpdate()->firstOrFail();
            $start = CarbonImmutable::parse($data['starts_at'], 'Asia/Manila');
            $end = CarbonImmutable::parse($data['ends_at'], 'Asia/Manila');
            $this->validatePeriod($start, $end);
            $days = max(1, (int) $start->startOfDay()->diffInDays($end->startOfDay()));
            $dueDate = $start->toDateString();
            $start = $start->utc();
            $end = $end->utc();
            $this->lockResources([$unit->id], [$driver->id]);
            $this->assertAvailable($unit->id, $driver->id, $start, $end);
            abort_unless($unit->status === 'active' && ! $unit->archived_at, 422, 'The tricycle is not active.');
            abort_unless($driver->status === 'active' && ! $driver->archived_at, 422, 'The driver is not active.');

            $assignment = Assignment::create([
                'unit_id' => $unit->id,
                'original_driver_id' => $driver->id,
                'starts_at' => $start,
                'ends_at' => $end,
                'status' => 'scheduled',
                'created_by' => $actor->id,
                'updated_by' => $actor->id,
            ]);
            $segment = $assignment->segments()->create([
                'unit_id' => $unit->id,
                'driver_id' => $driver->id,
                'starts_at' => $start,
                'ends_at' => $end,
                'is_initial' => true,
                'recorded_by' => $actor->id,
            ]);
            RentalCollection::create([
                'assignment_id' => $assignment->id,
                'due_on' => $dueDate,
                'expected_amount' => round((float) $unit->daily_rate * $days, 2),
                'status' => 'open',
                'created_by' => $actor->id,
            ]);
            $this->activity->record($actor, 'assignment.created', $assignment, null, [
                'unit_id' => $unit->id, 'driver_id' => $driver->id,
                'starts_at' => $start->toIso8601String(), 'ends_at' => $end->toIso8601String(),
                'initial_segment_id' => $segment->id,
                'notes' => $data['notes'] ?? null,
            ]);

            return $assignment;
        });
    }

    public function swap(Assignment $assignment, array $data, User $actor): AssignmentSegment
    {
        return DB::transaction(function () use ($assignment, $data, $actor) {
            $assignment = Assignment::query()->whereKey($assignment->id)->lockForUpdate()->firstOrFail();
            if ($assignment->status === 'completed') {
                throw ValidationException::withMessages(['swap_at' => 'Completed assignments cannot be swapped.']);
            }
            $swapAt = CarbonImmutable::parse($data['swap_at'], 'Asia/Manila')->utc();
            $current = $assignment->segments()->where('starts_at', '<=', $swapAt)->where('ends_at', '>', $swapAt)->lockForUpdate()->first();
            if (! $current) {
                throw ValidationException::withMessages(['swap_at' => 'Swap time must fall inside an active assignment segment.']);
            }
            $newUnitId = (int) ($data['unit_id'] ?: $current->unit_id);
            $newDriverId = (int) $data['driver_id'];
            if ($newUnitId === (int) $current->unit_id && $newDriverId === (int) $current->driver_id) {
                throw ValidationException::withMessages(['driver_id' => 'Choose a different driver or tricycle for the replacement period.']);
            }
            $newUnit = Tricycle::query()->whereKey($newUnitId)->lockForUpdate()->firstOrFail();
            $newDriver = Driver::query()->whereKey($newDriverId)->lockForUpdate()->firstOrFail();
            $this->lockResources([$current->unit_id, $newUnitId], [$current->driver_id, $newDriverId]);
            abort_unless($newUnit->status === 'active' && ! $newUnit->archived_at, 422, 'The replacement tricycle is not active.');
            abort_unless($newDriver->status === 'active' && ! $newDriver->archived_at, 422, 'The replacement driver is not active.');
            $this->assertAvailable($newUnitId, $newDriverId, $swapAt, $current->ends_at, $current->id);

            $oldEnd = $current->ends_at;
            $current->update(['ends_at' => $swapAt, 'change_reason' => $data['reason']]);
            $replacement = $assignment->segments()->create([
                'unit_id' => $newUnitId,
                'driver_id' => $newDriverId,
                'starts_at' => $swapAt,
                'ends_at' => $oldEnd,
                'is_initial' => false,
                'change_reason' => $data['reason'],
                'recorded_by' => $actor->id,
            ]);
            $assignment->update(['updated_by' => $actor->id]);
            $this->activity->record($actor, 'assignment.segment_replaced', $assignment,
                ['segment_id' => $current->id, 'driver_id' => $current->driver_id, 'unit_id' => $current->unit_id, 'ends_at' => $oldEnd->toIso8601String()],
                ['segment_id' => $replacement->id, 'driver_id' => $newDriverId, 'unit_id' => $newUnitId, 'starts_at' => $swapAt->toIso8601String(), 'ends_at' => $oldEnd->toIso8601String()],
                $data['reason']);

            return $replacement;
        });
    }

    private function validatePeriod(CarbonImmutable $start, CarbonImmutable $end): void
    {
        if ($end <= $start) throw ValidationException::withMessages(['ends_at' => 'End time must be later than start time.']);
    }

    private function assertAvailable(int $unitId, int $driverId, CarbonImmutable $start, CarbonImmutable $end, ?int $ignoreSegmentId = null): void
    {
        $conflict = AssignmentSegment::query()->where(function ($query) use ($unitId, $driverId) {
            $query->where('unit_id', $unitId)->orWhere('driver_id', $driverId);
        })->where('starts_at', '<', $end)->where('ends_at', '>', $start)
            ->when($ignoreSegmentId, fn ($query) => $query->where('id', '!=', $ignoreSegmentId))
            ->with(['unit', 'driver'])->first();

        if ($conflict) {
            throw ValidationException::withMessages(['starts_at' => 'The selected driver or tricycle already has an overlapping assignment.']);
        }
    }

    private function lockResources(array $unitIds, array $driverIds): void
    {
        // SQLite serializes writes and has no PostgreSQL advisory locks.
        if (DB::connection()->getDriverName() === 'sqlite') {
            return;
        }

        sort($unitIds); sort($driverIds);
        foreach (array_unique($unitIds) as $id) DB::select('select pg_advisory_xact_lock(hashtext(?), ?)', ['trishift:unit', $id]);
        foreach (array_unique($driverIds) as $id) DB::select('select pg_advisory_xact_lock(hashtext(?), ?)', ['trishift:driver', $id]);
    }
}
