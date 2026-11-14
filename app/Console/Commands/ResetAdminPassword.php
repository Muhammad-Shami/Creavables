<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class ResetAdminPassword extends Command
{
    protected $signature = 'app:reset-admin-password {--email= : Email address of the admin account}';

    protected $description = 'Set a new password for an existing administrator account';

    public function handle(): int
    {
        $admins = User::query()->where('role', 'admin');
        if ($email = $this->option('email')) {
            $admins->where('email', Str::lower(trim($email)));
        }

        if (!$this->option('email') && $admins->count() > 1) {
            $this->error('More than one admin account exists. Run this command again with --email=admin@example.com.');
            return self::FAILURE;
        }

        $admin = $admins->first();
        if (!$admin) {
            $this->error('No matching admin account was found. Check the email or create an admin first.');
            return self::FAILURE;
        }

        $password = $this->secret('Enter your new admin password');
        $confirmation = $this->secret('Confirm your new admin password');

        if (!$password || strlen($password) < 8) {
            $this->error('Password must contain at least 8 characters.');
            return self::FAILURE;
        }

        if ($password !== $confirmation) {
            $this->error('Passwords do not match. No changes were made.');
            return self::FAILURE;
        }

        $admin->password = Hash::make($password);
        $admin->save();

        $this->info('Admin password updated successfully.');
        $this->line('Email: ' . $admin->email);
        $this->line('Use the password you just entered to sign in.');

        return self::SUCCESS;
    }
}
