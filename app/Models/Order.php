<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Order extends Model
{
    use HasFactory;

    public const STATUS_LABELS = [
        'pending' => 'Pesanan Diterima',
        'processing' => 'Diproses',
        'shipping' => 'Pengiriman',
        'completed' => 'Selesai',
        'cancelled' => 'Dibatalkan',
    ];

    /** Alur status yang valid. */
    public const FLOW = [
        'pending' => ['processing', 'cancelled'],
        'processing' => ['shipping', 'cancelled'],
        'shipping' => ['completed'],
        'completed' => [],
        'cancelled' => [],
    ];

    public const METHOD_LABELS = [
        'cash' => 'Cash',
        'qris' => 'QRIS',
        'bank_transfer' => 'Transfer Bank',
        'cod' => 'Cash (COD)',      // data lama
        'ewallet' => 'E-Wallet',    // data lama
    ];

    protected $fillable = [
        'order_number', 'customer_name', 'phone', 'address', 'total_amount', 'status', 'notes',
        'payment_method', 'payment_status', 'midtrans_transaction_id', 'snap_token',
        'snap_redirect_url', 'paid_at', 'user_id', 'cashier_id', 'transaction_type',
        'discount_amount', 'cash_received', 'stock_restored',
    ];

    protected function casts(): array
    {
        return [
            'total_amount' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'cash_received' => 'decimal:2',
            'paid_at' => 'datetime',
            'stock_restored' => 'boolean',
        ];
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function cashier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cashier_id');
    }

    public function payment(): HasOne
    {
        return $this->hasOne(Payment::class);
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUS_LABELS[$this->status] ?? ucfirst($this->status);
    }

    public function getMethodLabelAttribute(): string
    {
        return self::METHOD_LABELS[$this->payment_method] ?? '-';
    }

    public function isOffline(): bool
    {
        return $this->transaction_type === 'offline';
    }

    public function nextStatuses(): array
    {
        $next = self::FLOW[$this->status] ?? [];

        // Pesanan offline/ambil di tempat tidak melewati tahap pengiriman.
        if ($this->isOffline()) {
            $next = array_values(array_diff($next, ['shipping']));
            if ($this->status === 'processing') {
                $next[] = 'completed';
            }
        }

        return array_values(array_unique($next));
    }
}
