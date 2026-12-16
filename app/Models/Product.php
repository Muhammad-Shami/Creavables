<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    protected $table = 'products';
    protected $primaryKey = 'product_id';
    public $timestamps = false;

    protected $fillable = [
        'category_id',
        'name',
        'description',
        'price',
        'image',
        'created_at',
        'stock',
        'availability_status',
        'allergen_info',
        'pairs_well',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'category_id', 'category_id');
    }

    public function options(): HasMany
    {
        return $this->hasMany(ProductOption::class, 'product_id', 'product_id');
    }

    public function orderDetails(): HasMany
    {
        return $this->hasMany(OrderDetail::class, 'product_id', 'product_id');
    }

    public function dietaryTags(): BelongsToMany
    {
        return $this->belongsToMany(DietaryTag::class, 'dietary_tag_product', 'product_id', 'tag_id');
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(ProductReview::class, 'product_id', 'product_id');
    }

    // Picture address: a web link, a bundled file in public/assets, or an admin upload.
    public static function imageUrl(string $image): string
    {
        if (preg_match('/^https?:\/\//i', $image)) {
            return $image;
        }

        return str_starts_with($image, 'assets/')
            ? asset($image)
            : \Illuminate\Support\Facades\Storage::disk('public')->url($image);
    }
}
