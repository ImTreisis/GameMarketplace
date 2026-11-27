<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

class Product extends Model
{
    use HasFactory;

    protected $fillable = [
        'category_id', 'name', 'slug', 'description', 'image_url', 'rating',
        'rating_count', 'popularity_score', 'is_preorder', 'release_date', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'rating' => 'decimal:2',
            'is_preorder' => 'boolean',
            'release_date' => 'date',
            'is_active' => 'boolean',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function platforms(): BelongsToMany
    {
        return $this->belongsToMany(Platform::class, 'product_platform');
    }

    public function offers(): HasMany
    {
        return $this->hasMany(SellerOffer::class);
    }

    public function regions(): HasManyThrough
    {
        return $this->hasManyThrough(Region::class, SellerOffer::class, 'product_id', 'id', 'id', 'region_id')
            ->distinct();
    }
}
