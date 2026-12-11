<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class DietaryTag extends Model
{
    protected $table = 'dietary_tags';
    protected $primaryKey = 'tag_id';
    public $timestamps = false;

    protected $fillable = ['tag_name'];

    public function products(): BelongsToMany
    {
        return $this->belongsToMany(Product::class, 'dietary_tag_product', 'tag_id', 'product_id');
    }

    // Used by the shop filter, e.g. "Sugar Free" becomes "sugar-free".
    public function getSlugAttribute(): string
    {
        return \Illuminate\Support\Str::slug($this->tag_name);
    }
}
