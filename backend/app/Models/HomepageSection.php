<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class HomepageSection extends Model
{
    protected $fillable = ['slug', 'section_type', 'title', 'is_enabled', 'sort_order', 'item_limit'];

    protected function casts(): array
    {
        return [
            'is_enabled' => 'boolean',
            'sort_order' => 'integer',
            'item_limit' => 'integer',
        ];
    }

    public function products(): BelongsToMany
    {
        return $this->belongsToMany(Product::class, 'homepage_section_products')
            ->withPivot('position')
            ->withTimestamps();
    }

    public function banners(): HasMany
    {
        return $this->hasMany(PromotionalBanner::class);
    }
}
