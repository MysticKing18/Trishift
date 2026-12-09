<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function index(): View
    {
        $user = Auth::user()->load('driver');
        abort_unless($user->driver && $user->driver->status === 'active' && ! $user->driver->archived_at, 403);
        return view('user.Profile', compact('user'));
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'fullName' => ['required', 'string', 'max:150'],
            'contact' => ['required', 'string', 'max:30', 'regex:/^[+()\d\s-]{7,30}$/'],
        ]);
        $user = Auth::user()->load('driver');
        abort_unless($user->driver && $user->driver->status === 'active' && ! $user->driver->archived_at, 403);

        DB::transaction(function () use ($user, $data) {
            $user->update(['name' => $data['fullName']]);
            $user->driver->update(['name' => $data['fullName'], 'contact' => $data['contact']]);
        });

        return redirect()->route('user.profile')->with('status', 'Your profile information has been updated.');
    }
}
