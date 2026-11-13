<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class CreateAdminUser extends Command
{
    protected $signature = 'app:create-admin';

    protected $description = 'Create an administrator account';

    public function handle(): int
    {
        $email = 'admin@creavables.test';

        $existingUser = User::where('email', $email)->first();

        if ($existingUser) {
            $this->error('An account with this email already exists.');
            return self::FAILURE;
        }

        $name = $this->ask('Enter admin name', 'Creavables Admin');
        $phone = $this->ask('Enter admin phone number (optional)');

        $password = $this->secret('Set your admin password');
        $confirmPassword = $this->secret('Confirm your admin password');

        if (!$password || $password !== $confirmPassword) {
            $this->error('Password is empty or passwords do not match.');
            return self::FAILURE;
        }

        if (strlen($password) < 8) {
            $this->error('Password must contain at least 8 characters.');
            return self::FAILURE;
        }

        User::create([
            'name' => $name,
            'email' => $email,
            'phone' => $phone ?: null,
            'password' => Hash::make($password),
            'role' => 'admin',
        ]);

        $this->info('Admin account created successfully!');
        $this->line('Email: ' . $email);

        return self::SUCCESS;
    }
}
