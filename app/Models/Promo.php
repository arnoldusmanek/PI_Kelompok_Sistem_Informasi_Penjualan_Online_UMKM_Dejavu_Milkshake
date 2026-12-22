<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Promo extends Model
{
    public const PERCENT = 'percent';
    public const BUNDLE = 'bundle';

    protected $fillable = [
        'product_id', 'name', 'type', 'value', 'buy_qty', 'free_qty',
        'starts_at', 'ends_at', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'value' => 'decimal:2',
            'starts_at' => 'date',
            'ends_at' => 'date',
            'is_active' => 'boolean',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function scopeRunning($query)
    {
        $today = today()->toDateString();

        return $query->where('is_active', true)
            ->whereDate('starts_at', '<=', $today)
            ->whereDate('ends_at', '>=', $today);
    }

    public function isRunning(): bool
    {
        return $this->is_active
            && $this->starts_at->lte(today())
            && $this->ends_at->gte(today());
    }

    /** Hitung potongan harga (rupiah) untuk qty & harga satuan tertentu. */
    public function discountFor(float $unitPrice, int $qty): float
    {
        if ($this->type === self::BUNDLE) {
            $group = $this->buy_qty + $this->free_qty;
            if ($group <= 0 || $this->free_qty <= 0) {
                return 0;
            }
            return intdiv($qty, $group) * $this->free_qty * $unitPrice;
        }

        return round($unitPrice * $qty * ((float) $this->value) / 100, 2);
    }

    public function label(): string
    {
        return $this->type === self::BUNDLE
            ? "Beli {$this->buy_qty} Gratis {$this->free_qty}"
            : rtrim(rtrim(number_format((float) $this->value, 2, '.', ''), '0'), '.') . '%';
    }
}
