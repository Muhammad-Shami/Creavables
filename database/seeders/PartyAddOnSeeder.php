<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Party items suggested in the cart under "Pairs Well With".
 * Run once: php artisan db:seed --class=PartyAddOnSeeder
 * Prices and stock are starting values; change them in the admin panel.
 */
class PartyAddOnSeeder extends Seeder
{
    public function run(): void
    {
        $categoryId = DB::table('categories')->where('category_name', 'Party Add-ons')->value('category_id')
            ?? DB::table('categories')->insertGetId(['category_name' => 'Party Add-ons'], 'category_id');

        $items = [
            ['Birthday Candles', 150, 'https://images.unsplash.com/photo-1600566209579-dd9691ed2ff0?w=700&h=525&fit=crop&q=80', 'A set of colourful candles for your cake.'],
            ['Sparkler Candles', 250, 'https://images.unsplash.com/photo-1577998474517-7eeeed4e448a?w=700&h=525&fit=crop&q=80', 'Sparkling candles for a bright celebration. Light with adult supervision.'],
            ['Birthday Greeting Card', 150, 'https://images.unsplash.com/photo-1727323853481-a2aebdf3ff6b?w=700&h=525&fit=crop&q=80&crop=top', 'A Happy Birthday card to send with your treats.'],
            ['Thank You Greeting Card', 150, 'https://images.unsplash.com/photo-1549032305-e816fabf0dd2?w=700&h=525&fit=crop&q=80', 'A thank you card to send with your treats.'],
            ['Happy Birthday Cake Topper', 300, 'https://images.unsplash.com/photo-1558999959-895934733d6f?w=700&h=525&fit=crop&q=80', 'A topper that says Happy Birthday.'],
            ['Balloon Bunch', 400, 'https://images.unsplash.com/photo-1550850395-c17a8e90ad0a?w=700&h=525&fit=crop&q=80', 'Colourful balloons for the party.'],
            ['Party Hats', 350, 'https://images.unsplash.com/photo-1531956531700-dc0ee0f1f9a5?w=700&h=525&fit=crop&q=80', 'Cheerful hats for your guests.'],
            ['Plates and Forks Set', 300, 'https://images.unsplash.com/photo-1624819107687-15524ecf555a?w=700&h=525&fit=crop&q=80', 'Disposable plates and forks for serving.'],
            ['Gift Wrapping', 200, 'https://images.unsplash.com/photo-1513201099705-a9746e1e201f?w=700&h=525&fit=crop&q=80', 'Gift wrapping with a ribbon.'],
            ['Cake Knife', 100, 'https://images.unsplash.com/photo-1711995559220-1fafa7aa31d5?w=700&h=525&fit=crop&q=80', 'A serving knife for cutting your cake.'],
        ];

        foreach ($items as [$name, $price, $picture, $description]) {
            // Existing items are left alone so admin edits are never overwritten.
            if (DB::table('products')->where('name', $name)->exists()) {
                continue;
            }

            DB::table('products')->insert([
                'category_id' => $categoryId,
                'name' => $name,
                'description' => $description,
                'price' => $price,
                'image' => $picture,
                'stock' => 50,
                'availability_status' => 'available',
                'pairs_well' => true,
                'created_at' => now()->subYear(),
            ]);
        }
    }
}
