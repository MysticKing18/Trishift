<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class CreateAdminUser extends Command
{
    protected $signature = 'trishift:create-admin';
    protected $description = 'Create the initial TriShift owner account when no owner exists';

    public function handle(): int
    {
        if (User::where('role', 'owner')->exists()) {
            $this->error('An owner account already exists.');
            return self::FAILURE;
        }
        $name = trim((string) $this->ask('Owner name'));
        $email = Str::lower(trim((string) $this->ask('Owner email')));
        $password = (string) $this->secret('Password (minimum 12 characters)');
        $confirm = (string) $this->secret('Confirm password');
        if (! $name || ! filter_var($email, FILTER_VALIDATE_EMAIL) || User::where('email', $email)->exists() || strlen($password) < 12 || ! hash_equals($password, $confirm)) {
            $this->error('Invalid name/email, duplicate email, password mismatch, or password shorter than 12 characters. No account created.');
            return self::FAILURE;
        }
        User::create(['name' => $name, 'email' => $email, 'password' => Hash::make($password), 'role' => 'owner']);
        $this->info('Owner account created. Sign in through the application login page.');
        return self::SUCCESS;
    }
}
