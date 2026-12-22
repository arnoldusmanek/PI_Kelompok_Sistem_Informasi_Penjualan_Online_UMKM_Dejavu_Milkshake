<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    use HasFactory;

    protected $fillable = [
        'name', 'description', 'price', 'image', 'is_available', 'stock', 'category_id',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'is_available' => 'boolean',
            'stock' => 'integer',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function promos(): HasMany
    {
        return $this->hasMany(Promo::class);
    }

    /** Promo aktif terbaik (diskon terbesar untuk 1 pembelian) untuk produk ini. */
    public function activePromo(): ?Promo
    {
        $promos = Promo::running()
            ->where(fn ($q) => $q->whereNull('product_id')->orWhere('product_id', $this->id))
            ->get();

        return $promos->sortByDesc(fn (Promo $p) => $p->discountFor((float) $this->price, max(1, $p->buy_qty + $p->free_qty)))
            ->first();
    }

    public function orderItemsExist(): bool
    {
        return \App\Models\OrderItem::where('product_id', $this->id)->exists();
    }

    public function getImageUrlAttribute(): ?string
    {
        if (! $this->image) {
            return null;
        }

        if (str_starts_with($this->image, 'images/')) {
            return asset($this->image);
        }

        // Data lama yang disimpan di storage/app/public
        if (is_file(public_path('storage/' . $this->image))) {
            return asset('storage/' . $this->image);
        }

        return route('media', ['path' => $this->image]);
    }

    public function scopeAvailable($query)
    {
        return $query->where('is_available', true);
    }
}
