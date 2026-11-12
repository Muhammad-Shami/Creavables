<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder {
    public function run(): void {
        foreach (['Cakes', 'Cupcakes', 'Brownies', 'Cookies', 'Donuts', 'Cheesecakes', 'Pastries', 'Ice Cream', 'Dessert Boxes', 'Special Combos'] as $name) {
            DB::table('Categories')->updateOrInsert(['category_name' => $name], ['category_name' => $name]);
        }

        $this->call(SampleDataSeeder::class);
    }
}
