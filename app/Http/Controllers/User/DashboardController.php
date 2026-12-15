<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\AssignmentSegment;
use App\Models\MaintenanceRecord;
use App\Models\RentalCollection;
use App\Models\RentalPayment;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $user = Auth::user();
        $driver = $user->driver;
        abort_unless($driver && $driver->status === 'active' && ! $driver->archived_at, 403);

        $now = CarbonImmutable::now('Asia/Manila');
        $today = $now->toDateString();
        $todayAssignment = AssignmentSegment::query()->with(['assignment', 'unit'])
            ->where('driver_id', $driver->id)
            ->where('starts_at', '<', $now->startOfDay()->addDay()->utc())
            ->where('ends_at', '>', $now->startOfDay()->utc())
            ->whereHas('assignment', fn ($query) => $query->whereIn('status', ['scheduled', 'active']))
            ->orderBy('starts_at')->first();

        $expectedRental = 0.0;
        $recordedPayment = 0.0;
        if ($todayAssignment) {
            $collectionIds = RentalCollection::query()
                ->where('assignment_id', $todayAssignment->assignment_id)
                ->whereDate('due_on', $today)->whereIn('status', ['open', 'settled'])->pluck('id');
            $expectedRental = (float) RentalCollection::query()->whereIn('id', $collectionIds)->sum('expected_amount');
            $recordedPayment = (float) RentalPayment::query()->whereIn('rental_collection_id', $collectionIds)
                ->where('status', 'recorded')->sum('amount_received');
        }
        $remainingBalance = max(0, $expectedRental - $recordedPayment);

        $latestMaintenance = MaintenanceRecord::query()->with('unit')
            ->whereIn('unit_id', $driver->segments()->select('unit_id')->distinct())
            ->latest('service_date')->first();
        $notificationCount = NotificationController::unreadCountFor($user);

        $recentPayments = RentalPayment::query()->with(['collection.assignment', 'unit'])
            ->where('status', 'recorded')
            ->where('driver_id', $driver->id)
            ->latest('received_at')->take(5)->get();

        return view('user.Dashoard', compact('user', 'todayAssignment', 'expectedRental', 'recordedPayment', 'remainingBalance', 'recentPayments', 'latestMaintenance', 'notificationCount'));
    }
}
