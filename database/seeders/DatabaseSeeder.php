<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        foreach (['Cakes', 'Cupcakes', 'Brownies', 'Cookies', 'Donuts', 'Cheesecakes', 'Pastries', 'Ice Cream', 'Dessert Boxes', 'Special Combos'] as $name) {
            DB::table('Categories')->updateOrInsert(['category_name' => $name], ['category_name' => $name]);
        }

        // Seed default Admin account
        User::updateOrCreate(
            ['email' => 'admin@craveables.com'],
            [
                'name' => 'Store Admin',
                'phone' => '+92 300 1234567',
                'password' => Hash::make('admin123'),
                'role' => 'admin',
            ]
        );

        // Seed default Customer account
        User::updateOrCreate(
            ['email' => 'customer@craveables.com'],
            [
                'name' => 'Sara Khan',
                'phone' => '+92 301 7654321',
                'password' => Hash::make('customer123'),
                'role' => 'customer',
            ]
        );
    }
}
