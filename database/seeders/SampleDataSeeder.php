<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use App\Models\User;
use App\Models\Category;
use App\Models\Product;
use App\Models\Order;
use App\Models\OrderDetail;
use App\Models\ContactMessage;

class SampleDataSeeder extends Seeder {
    public function run(): void {
        // 1. Seed Admin & Customer Users
        if (User::where('email', 'admin@craveables.com')->doesntExist()) {
            User::create([
                'name' => 'Admin Manager',
                'email' => 'admin@craveables.com',
                'phone' => '+92 300 1112233',
                'password' => Hash::make('admin123'),
                'role' => 'admin',
                'created_at' => now()->subMonths(3),
            ]);
        }

        $customer = User::where('email', 'customer@craveables.com')->first();
        if (!$customer) {
            $customer = User::create([
                'name' => 'Sarah Khan',
                'email' => 'customer@craveables.com',
                'phone' => '+92 321 9876543',
                'password' => Hash::make('customer123'),
                'role' => 'customer',
                'created_at' => now()->subMonths(2),
            ]);
        }

        $customer2 = User::where('email', 'ali.ahmed@example.com')->first();
        if (!$customer2) {
            $customer2 = User::create([
                'name' => 'Ali Ahmed',
                'email' => 'ali.ahmed@example.com',
                'phone' => '+92 333 4567890',
                'password' => Hash::make('password123'),
                'role' => 'customer',
                'created_at' => now()->subMonth(),
            ]);
        }

        // 2. Seed Categories and Products
        $catalog = require app_path('Support/catalog.php');
        $sampleImages = [
            'https://images.unsplash.com/photo-1578985545062-69928b1d9587?w=700&q=85',
            'https://images.unsplash.com/photo-1486427944299-d1955d23e34d?w=700&q=85',
            'https://images.unsplash.com/photo-1533134242443-d4fd215305ad?w=700&q=85',
            'https://images.unsplash.com/photo-1550617931-e17a7b70dce2?w=700&q=85',
            'https://images.unsplash.com/photo-1551024709-8f23befc6f87?w=700&q=85'
        ];

        $imageIndex = 0;
        foreach ($catalog as $catData) {
            $catName = $catData[0];
            $items = $catData[1];

            $category = Category::firstOrCreate(['category_name' => $catName]);

            foreach ($items as $item) {
                $pName = $item[0];
                $pPrice = $item[1];

                Product::firstOrCreate(
                    ['name' => $pName, 'category_id' => $category->category_id],
                    [
                        'description' => "A handcrafted, freshly baked {$pName} prepared using authentic, premium ingredients for your sweetest cravings.",
                        'price' => $pPrice,
                        'stock' => 45,
                        'image' => $sampleImages[$imageIndex % count($sampleImages)],
                        'created_at' => now()->subDays(rand(10, 60)),
                    ]
                );
                $imageIndex++;
            }
        }

        // 3. Seed Sample Orders if empty
        if (Order::count() === 0) {
            $sampleProducts = Product::take(6)->get();

            if ($sampleProducts->count() >= 2) {
                // Order 1: Delivered
                $order1 = Order::create([
                    'user_id' => $customer->user_id,
                    'customer_name' => 'Sarah Khan',
                    'phone' => '+92 321 9876543',
                    'address' => 'House 45, Street 12, F-8/2',
                    'city' => 'Islamabad',
                    'instructions' => 'Please deliver before 5 PM. Knock gently.',
                    'total' => $sampleProducts[0]->price * 2 + $sampleProducts[1]->price,
                    'payment_method' => 'Cash on Delivery',
                    'status' => 'Delivered',
                    'order_date' => now()->subDays(5),
                ]);

                OrderDetail::create([
                    'order_id' => $order1->order_id,
                    'product_id' => $sampleProducts[0]->product_id,
                    'quantity' => 2,
                    'unit_price' => $sampleProducts[0]->price,
                    'subtotal' => $sampleProducts[0]->price * 2,
                ]);

                OrderDetail::create([
                    'order_id' => $order1->order_id,
                    'product_id' => $sampleProducts[1]->product_id,
                    'quantity' => 1,
                    'unit_price' => $sampleProducts[1]->price,
                    'subtotal' => $sampleProducts[1]->price,
                ]);

                // Order 2: Pending
                $order2 = Order::create([
                    'user_id' => $customer2->user_id,
                    'customer_name' => 'Ali Ahmed',
                    'phone' => '+92 333 4567890',
                    'address' => 'Flat 302, Green Avenue, Gulberg III',
                    'city' => 'Lahore',
                    'instructions' => 'Call on arrival.',
                    'total' => $sampleProducts[2]->price,
                    'payment_method' => 'Cash on Delivery',
                    'status' => 'Pending',
                    'order_date' => now()->subHours(3),
                ]);

                OrderDetail::create([
                    'order_id' => $order2->order_id,
                    'product_id' => $sampleProducts[2]->product_id,
                    'quantity' => 1,
                    'unit_price' => $sampleProducts[2]->price,
                    'subtotal' => $sampleProducts[2]->price,
                ]);

                // Order 3: Preparing (Guest)
                $order3 = Order::create([
                    'user_id' => null,
                    'customer_name' => 'Zainab Bibi',
                    'phone' => '+92 300 7891234',
                    'address' => 'Plot 18, Block B, DHA Phase 5',
                    'city' => 'Karachi',
                    'instructions' => 'Happy Birthday note on the box please!',
                    'total' => $sampleProducts[1]->price * 3,
                    'payment_method' => 'Cash on Delivery',
                    'status' => 'Preparing',
                    'order_date' => now()->subDays(1),
                ]);

                OrderDetail::create([
                    'order_id' => $order3->order_id,
                    'product_id' => $sampleProducts[1]->product_id,
                    'quantity' => 3,
                    'unit_price' => $sampleProducts[1]->price,
                    'subtotal' => $sampleProducts[1]->price * 3,
                ]);
            }
        }

        // 4. Seed Sample Contact Messages if empty
        if (ContactMessage::count() === 0) {
            ContactMessage::create([
                'name' => 'Hassan Tariq',
                'email' => 'hassan@example.com',
                'phone' => '+92 301 2345678',
                'subject' => 'Custom Wedding Cake Inquiry',
                'message' => 'Hello Craveables team, I would love to order a 3-tier custom chocolate velvet cake for my wedding reception next month. Do you do customized decorative toppers?',
                'is_read' => false,
                'created_at' => now()->subHours(2),
            ]);

            ContactMessage::create([
                'name' => 'Ayesha Malik',
                'email' => 'ayesha.m@example.com',
                'phone' => '+92 322 8765432',
                'subject' => 'Corporate Dessert Box Delivery',
                'message' => 'Hi! We are looking to order 50 dessert boxes for an upcoming office celebration on Friday. Could you share corporate rates and delivery options for Islamabad?',
                'is_read' => false,
                'created_at' => now()->subDay(),
            ]);

            ContactMessage::create([
                'name' => 'Bilal Sheikh',
                'email' => 'bilal.s@example.com',
                'phone' => '+92 345 6789012',
                'subject' => 'Lotus Biscoff Cheesecake Feedback',
                'message' => 'Just wanted to say the Lotus Biscoff Cheesecake we ordered yesterday was out of this world! Exceptional texture and taste. Thank you!',
                'is_read' => true,
                'created_at' => now()->subDays(3),
            ]);
        }
    }
}
