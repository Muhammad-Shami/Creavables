<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    // Only products whose own name says "Sugar-Free" are tagged. Eggless and
    // Nut Free are left for the admin to tick after checking each recipe.
    public function up(): void
    {
        $tagId = DB::table('dietary_tags')->where('tag_name', 'Sugar Free')->value('tag_id');

        if (!$tagId) {
            return;
        }

        foreach (DB::table('products')->where('name', 'like', '%Sugar-Free%')->pluck('product_id') as $productId) {
            DB::table('dietary_tag_product')->insertOrIgnore(['product_id' => $productId, 'tag_id' => $tagId]);
        }
    }

    public function down(): void
    {
        // Tags may since have been edited by the admin, so nothing is removed.
    }
};
