<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\RentalPayment;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class PaymentController extends Controller
{
    public function index(): View
    {
        $driver = Auth::user()->driver;
        abort_unless($driver && $driver->status === 'active' && ! $driver->archived_at, 403);
        $payments = RentalPayment::query()->with(['collection.assignment', 'unit'])
            ->where('status', 'recorded')
            ->where('driver_id', $driver->id)
            ->latest('received_at')->get();

        return view('user.Payment', compact('payments'));
    }
}
