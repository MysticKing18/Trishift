<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function create(): View { return view('user.SignIn'); }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'username' => ['required_without:email', 'nullable', 'string', 'max:255'],
            'email' => ['required_without:username', 'nullable', 'email', 'max:255'],
            'password' => ['required', 'string'],
        ]);

        $errorField = $request->filled('username') || ! $request->filled('email') ? 'username' : 'email';
        $identifier = Str::lower(trim((string) ($data['username'] ?? $data['email'])));
        $key = $identifier.'|'.$request->ip();

        if (RateLimiter::tooManyAttempts('login:'.$key, 5)) {
            throw ValidationException::withMessages([$errorField => 'Too many login attempts. Try again in '.RateLimiter::availableIn('login:'.$key).' seconds.']);
        }

        $remember = $request->boolean('remember');
        $authenticated = Auth::attempt(['username' => $identifier, 'password' => $data['password']], $remember)
            || (str_contains($identifier, '@') && Auth::attempt(['email' => $identifier, 'password' => $data['password']], $remember));

        if (! $authenticated) {
            RateLimiter::hit('login:'.$key, 60);
            throw ValidationException::withMessages([$errorField => 'These credentials do not match our records.']);
        }

        RateLimiter::clear('login:'.$key);
        $request->session()->regenerate();

        if (! in_array($request->user()->role, ['owner', 'manager', 'admin', 'driver'], true)) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            throw ValidationException::withMessages([$errorField => 'This account is not active. Contact your system administrator.']);
        }

        if ($request->user()->role === 'driver') {
            $driver = $request->user()->driver;
            if (! $driver || $driver->status !== 'active' || $driver->archived_at) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();
                throw ValidationException::withMessages([$errorField => 'This driver account is not active. Contact your system administrator.']);
            }
        }

        return $request->user()->role === 'driver'
            ? redirect()->route('user.dashboard')
            : redirect()->route('admin.dashboard');
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
