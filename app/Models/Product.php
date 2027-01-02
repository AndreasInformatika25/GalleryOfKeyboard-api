<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    protected $fillable = [
        'product_category_id',
        'image',
        'name',
        'description',
        'price',
        'stock',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'stock' => 'integer',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(ProductCategory::class, 'product_category_id');
    }

    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class, 'product_id')
            ->orderByDesc('is_primary')
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    public function scopeSearch($query, $search)
    {
        return $query->when($search, function ($query, $search) {
            $query->where('name', 'like', "%{$search}%");
        });
    }

    public function syncPrimaryImage(): void
    {
        $images = $this->images()->get();

        if ($images->isEmpty()) {
            $this->update(['image' => null]);
            return;
        }

        $primary = $images->firstWhere('is_primary', true) ?? $images->first();

        $this->images()->whereKeyNot($primary->id)->update(['is_primary' => false]);
        if (!$primary->is_primary) {
            $primary->update(['is_primary' => true]);
        }

        if ($this->image !== $primary->image_path) {
            $this->update(['image' => $primary->image_path]);
        }
    }

    public function transactionItems(): HasMany
    {
        return $this->hasMany(TransactionItem::class, 'product_id');
    }
}
