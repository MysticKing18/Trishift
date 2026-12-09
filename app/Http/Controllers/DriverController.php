<?php

namespace App\Http\Controllers;

use App\Models\AssignmentSegment;
use App\Models\RentalPayment;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DriverController extends Controller
{
    public function index(Request $request): View
    {
        $driver = $request->user()->driver;
        abort_unless($driver && $driver->status === 'active' && ! $driver->archived_at, 403);
        $segments = AssignmentSegment::query()->with(['assignment', 'unit'])
            ->where('driver_id', $driver->id)->orderByDesc('starts_at')->paginate(20);
        $payments = RentalPayment::query()->with(['collection.assignment', 'unit'])
            ->where('driver_id', $driver->id)->orderByDesc('received_at')->paginate(20, ['*'], 'payments_page');

        return view('driver.index', compact('driver', 'segments', 'payments'));
    }
}
