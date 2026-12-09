<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\AssignmentSegment;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AssignmentController extends Controller
{
    public function index(): View
    {
        $driver = Auth::user()->driver;
        abort_unless($driver && $driver->status === 'active' && ! $driver->archived_at, 403);
        $segments = AssignmentSegment::query()->with(['assignment', 'unit'])
            ->where('driver_id', $driver->id)->orderByDesc('starts_at')->get();

        return view('user.Assignment', compact('segments'));
    }
}
