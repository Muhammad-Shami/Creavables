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
        // Keep every category already included by the team.
        $categoryNames = [
            'Cakes', 'Cupcakes', 'Brownies', 'Cookies', 'Donuts',
            'Cheesecakes', 'Pastries', 'Ice Cream', 'Dessert Boxes',
            'Special Combos',
            'Chocolate-Coated & Stuffed Dates and Dry Fruits',
            'Chocolate Collection',
        ];

        foreach ($categoryNames as $name) {
            DB::table('Categories')->updateOrInsert(
                ['category_name' => $name],
                ['category_name' => $name]
            );
        }

        // Preserve the default accounts added by the main branch.
        User::updateOrCreate(
            ['email' => 'admin@craveables.com'],
            [
                'name' => 'Store Admin',
                'phone' => '+92 300 1234567',
                'password' => Hash::make('admin123'),
                'role' => 'admin',
            ]
        );

        User::updateOrCreate(
            ['email' => 'customer@craveables.com'],
            [
                'name' => 'Sara Khan',
                'phone' => '+92 301 7654321',
                'password' => Hash::make('customer123'),
                'role' => 'customer',
            ]
        );

        DB::transaction(function () {
            $products = [
                'Cakes' => [
                    'Chocolate Fudge Cake' => 1200,
                    'Red Velvet Cake' => 1200,
                    'Vanilla Dream Cake' => 1100,
                    'Black Forest Cake' => 1300,
                    'Lotus Biscoff Cake' => 1500,
                    'Pistachio Cake' => 1600,
                    'Customized Cake' => 1500,
                    'Sugar-Free Cake (Stevia)' => 1400,
                    'Coconut Base Cake - Chocolate' => 1400,
                    'Coconut Base Cake - Vanilla' => 1300,
                    'Coconut Base Cake - Strawberry' => 1400,
                ],
                'Cupcakes' => [
                    'Chocolate Swirl Cupcake' => 270,
                    'Red Velvet Cupcake' => 270,
                    'Vanilla Sprinkle Cupcake' => 250,
                    'Oreo Cupcake' => 270,
                    'Lotus Biscoff Cupcake' => 300,
                    'Strawberry Cupcake' => 270,
                ],
                'Brownies' => [
                    'Classic Chocolate Brownie' => 250,
                    'Walnut Brownie' => 275,
                    'Oreo Brownie' => 275,
                    'Fudge Brownie' => 275,
                    'Triple Chocolate Brownie' => 300,
                    'Lotus Brownie' => 300,
                    'Mixed Dry Fruit Brownie' => 300,
                    'Sugar-Free Brownie (Stevia)' => 300,
                ],
                'Cookies' => [
                    'Chocolate Chip Cookies' => 300,
                    'Double Chocolate Cookies' => 350,
                    'Nutty Cookies' => 350,
                    'Red Velvet Cookies' => 350,
                    'Butter Cookies' => 300,
                    'Pistachio Cookies' => 370,
                ],
                'Cheesecakes' => [
                    'New York Cheesecake' => 450,
                    'Blueberry Cheesecake' => 450,
                    'Lotus Biscoff Cheesecake' => 450,
                ],
                'Pastries' => [
                    'Chocolate Pastry' => 300,
                    'Pineapple Pastry' => 250,
                ],
                'Dessert Boxes' => [
                    'Chocolate Lover Box' => 1200,
                    'Mini Dessert Box' => 800,
                    'Celebration Dessert Box' => 1800,
                    'Brownie Box' => 1000,
                    'Cookie Box' => 1000,
                    'Mixed Dessert Box' => 1500,
                ],
                'Special Combos' => [
                    'Sweet Duo Combo' => 900,
                    'Chocolate Party Combo' => 1800,
                    'Family Dessert Combo' => 2500,
                    'Cake and Cupcake Combo' => 1800,
                    'Brownie and Cookie Combo' => 1200,
                    'Premium Dessert Combo' => 2500,
                ],
                'Chocolate-Coated & Stuffed Dates and Dry Fruits' => [
                    'Milk Chocolate Dates' => 100,
                    'Dark Chocolate Dates' => 100,
                    'White Chocolate Dates' => 100,
                    'Chocolate-Coated Almonds' => 100,
                    'Chocolate-Coated Cashews' => 100,
                    'Chocolate-Coated Pistachios' => 100,
                    'Chocolate-Coated Walnuts' => 100,
                    'Chocolate-Coated Raisins' => 100,
                    'Mixed Chocolate-Coated Dates and Nuts' => 100,
                ],
                'Chocolate Collection' => [
                    'Milk Chocolate' => 100,
                    'Dark Chocolate' => 100,
                    'White Chocolate' => 100,
                    'Hazelnut Chocolate' => 100,
                    'Caramel Chocolate' => 100,
                ],
            ];

            foreach ($products as $categoryName => $items) {
                $categoryId = DB::table('Categories')
                    ->where('category_name', $categoryName)
                    ->value('category_id');

                foreach ($items as $productName => $price) {
                    $existingProduct = DB::table('Products')
                        ->where('category_id', $categoryId)
                        ->where('name', $productName)
                        ->first();

                    if (!$existingProduct) {
                        $description = $categoryName === 'Cheesecakes'
                            ? 'Coming Soon - This cheesecake will be available soon.'
                            : 'Freshly prepared with love by Craveables.';

                        $productId = DB::table('Products')->insertGetId([
                            'category_id' => $categoryId,
                            'name' => $productName,
                            'description' => $description,
                            'price' => $price,
                            'image' => null,
                            'created_at' => now(),
                        ]);
                    } else {
                        $productId = $existingProduct->product_id;
                    }

                    if ($categoryName === 'Cakes') {
                        $cakeSizes = [
                            '1 LB' => 1200,
                            '2 LB' => 2200,
                            '3 LB' => 3200,
                        ];

                        foreach ($cakeSizes as $size => $sizePrice) {
                            $optionExists = DB::table('productoptions')
                                ->where('product_id', $productId)
                                ->where('option_name', $size)
                                ->exists();

                            if (!$optionExists) {
                                DB::table('productoptions')->insert([
                                    'product_id' => $productId,
                                    'option_name' => $size,
                                    'price' => $sizePrice,
                                    'is_available' => 1,
                                ]);
                            }
                        }
                    }
                }
            }

            $datesCategoryId = DB::table('Categories')
                ->where('category_name', 'Chocolate-Coated & Stuffed Dates and Dry Fruits')
                ->value('category_id');

            $chocolateCategoryId = DB::table('Categories')
                ->where('category_name', 'Chocolate Collection')
                ->value('category_id');

            DB::table('productorderrules')->updateOrInsert(
                ['category_id' => $datesCategoryId],
                ['minimum_quantity' => 12]
            );

            DB::table('productorderrules')->updateOrInsert(
                ['category_id' => $chocolateCategoryId],
                ['minimum_quantity' => 12]
            );
        });

        $total = DB::table('Products')->count();
        $this->command->info("Product seeding completed. Total products: {$total}");
    }
}
