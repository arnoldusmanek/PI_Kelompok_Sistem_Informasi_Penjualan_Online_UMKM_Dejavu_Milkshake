<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Midtrans\Config;
use Midtrans\Snap;

class OrderService
{
    /**
     * Hitung harga tiap baris beserta promo yang berlaku.
     *
     * @param  array<int,int>  $lines  [product_id => qty]
     * @return array{lines: array<int,array>, subtotal: int, discount: int, total: int}
     */
    public function quote(array $lines): array
    {
        $products = Product::with('category')->whereIn('id', array_keys($lines))->get()->keyBy('id');
        $out = [];
        $subtotal = 0;
        $discount = 0;

        foreach ($lines as $productId => $qty) {
            $product = $products->get($productId);
            $qty = (int) $qty;
            if (! $product || $qty < 1) {
                continue;
            }
            $unit = (int) round((float) $product->price);
            $gross = $unit * $qty;
            $promo = $product->activePromo();
            $disc = $promo ? (int) round($promo->discountFor($unit, $qty)) : 0;
            $disc = min($disc, $gross);

            $out[] = [
                'product' => $product,
                'quantity' => $qty,
                'unit_price' => $unit,
                'gross' => $gross,
                'discount' => $disc,
                'net' => $gross - $disc,
                'promo' => $disc > 0 ? $promo : null,
            ];
            $subtotal += $gross;
            $discount += $disc;
        }

        return [
            'lines' => $out,
            'subtotal' => $subtotal,
            'discount' => $discount,
            'total' => $subtotal - $discount,
        ];
    }

    /**
     * Simpan pesanan (online / offline), kurangi stok, catat pembayaran.
     *
     * @param  array<int,int>  $lines  [product_id => qty]
     * @param  array  $data  customer_name, phone, address, notes, payment_method, cash_received
     */
    public function place(array $lines, array $data, string $type = 'online', ?User $customer = null, ?User $cashier = null): Order
    {
        return DB::transaction(function () use ($lines, $data, $type, $customer, $cashier) {
            // Kunci baris produk (urut id agar tidak deadlock) lalu cek stok.
            $ids = array_keys($lines);
            sort($ids);
            $locked = Product::whereIn('id', $ids)->lockForUpdate()->get()->keyBy('id');

            foreach ($lines as $productId => $qty) {
                $p = $locked->get($productId);
                if (! $p || ! $p->is_available) {
                    throw ValidationException::withMessages(['cart' => 'Produk tidak tersedia.']);
                }
                if ($p->stock < $qty) {
                    throw ValidationException::withMessages([
                        'cart' => "Stok {$p->name} tidak mencukupi. Stok tersedia: {$p->stock}",
                    ]);
                }
            }

            $quote = $this->quote($lines);
            if (empty($quote['lines'])) {
                throw ValidationException::withMessages(['cart' => 'Keranjang kosong.']);
            }

            $isOffline = $type === 'offline';
            $method = $data['payment_method'];
            $paidNow = $isOffline; // transaksi kasir langsung dibayar & selesai

            if ($isOffline && $method === 'cash') {
                $received = (float) ($data['cash_received'] ?? 0);
                if ($received < $quote['total']) {
                    throw ValidationException::withMessages(['cash_received' => 'Pembayaran tidak mencukupi.']);
                }
            }

            $order = Order::create([
                'order_number' => 'DJV-' . now()->format('YmdHis') . '-' . Str::upper(Str::random(6)),
                'customer_name' => $data['customer_name'] ?? 'Pelanggan Offline',
                'phone' => $data['phone'] ?? '-',
                'address' => $data['address'] ?? ($isOffline ? 'Beli di toko' : '-'),
                'total_amount' => $quote['total'],
                'discount_amount' => $quote['discount'],
                'status' => $isOffline ? 'completed' : 'pending',
                'notes' => $data['notes'] ?? null,
                'payment_method' => $method,
                'payment_status' => $paidNow ? 'paid' : 'unpaid',
                'paid_at' => $paidNow ? now() : null,
                'user_id' => $customer?->id,
                'cashier_id' => $cashier?->id,
                'transaction_type' => $type,
                'cash_received' => $isOffline && $method === 'cash' ? $data['cash_received'] : null,
            ]);

            foreach ($quote['lines'] as $l) {
                $order->items()->create([
                    'product_id' => $l['product']->id,
                    'quantity' => $l['quantity'],
                    'unit_price' => $l['unit_price'],
                    'subtotal' => $l['net'],
                    'discount_amount' => $l['discount'],
                    'promo_name' => $l['promo']?->name,
                ]);
                $locked->get($l['product']->id)->decrement('stock', $l['quantity']);
            }

            $order->payment()->create([
                'method' => $method,
                'amount' => $quote['total'],
                'status' => $paidNow ? 'paid' : 'pending',
                'paid_at' => $paidNow ? now() : null,
            ]);

            return $order->load('items.product');
        });
    }

    /** Buat transaksi Snap Midtrans. Mengembalikan redirect URL atau null (+ pesan error). */
    public function createSnap(Order $order, ?string &$error = null): ?string
    {
        $serverKey = config('midtrans.server_key');
        if (empty($serverKey)) {
            $error = 'Pesanan tersimpan, tetapi pembayaran online belum dikonfigurasi. Silakan hubungi admin.';
            return null;
        }

        Config::$serverKey = $serverKey;
        Config::$isProduction = filter_var(config('midtrans.is_production', false), FILTER_VALIDATE_BOOLEAN);
        Config::$isSanitized = true;
        Config::$is3ds = true;

        $items = $order->items()->with('product')->get()->map(fn ($i) => [
            'id' => (string) $i->product_id,
            'price' => (int) round((float) $i->subtotal),
            'quantity' => 1,
            'name' => Str::limit($i->quantity . 'x ' . ($i->product->name ?? 'Produk'), 50, ''),
        ])->all();

        try {
            $res = Snap::createTransaction([
                'transaction_details' => [
                    'order_id' => $order->order_number,
                    'gross_amount' => (int) round((float) $order->total_amount),
                ],
                'item_details' => $items,
                'customer_details' => ['first_name' => $order->customer_name, 'phone' => $order->phone],
                'enabled_payments' => $order->payment_method === 'qris' ? ['other_qris'] : ['bank_transfer'],
                'callbacks' => ['finish' => route('orders.show', $order->id, true)],
            ]);

            $order->update([
                'snap_token' => $res->token,
                'snap_redirect_url' => $res->redirect_url,
                'payment_status' => 'pending',
            ]);

            return $res->redirect_url;
        } catch (\Throwable $e) {
            Log::error('Gagal membuat checkout Midtrans.', ['order_id' => $order->id, 'message' => $e->getMessage()]);
            $error = 'Pesanan tersimpan, tetapi halaman pembayaran gagal dibuat. Silakan hubungi admin.';
            return null;
        }
    }

    /** Terapkan status pembayaran (dari Midtrans / panel). Stok dikembalikan jika gagal. */
    public function applyPaymentStatus(Order $order, string $paymentStatus, ?string $transactionId = null): void
    {
        DB::transaction(function () use ($order, $paymentStatus, $transactionId) {
            $o = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();

            if ($o->payment_status === 'paid' && $paymentStatus !== 'paid') {
                return; // jangan menurunkan pesanan yang sudah dibayar
            }

            $o->payment_status = $paymentStatus;
            if ($transactionId) {
                $o->midtrans_transaction_id = $transactionId;
            }

            if ($paymentStatus === 'paid') {
                $o->paid_at ??= now();
                if ($o->status === 'pending') {
                    $o->status = 'processing';
                }
            }

            if (in_array($paymentStatus, ['failed', 'expired', 'cancelled'], true)) {
                $this->restock($o);
                if ($o->status !== 'completed') {
                    $o->status = 'cancelled';
                }
            }

            $o->save();
            $o->payment?->update([
                'status' => $paymentStatus,
                'paid_at' => $paymentStatus === 'paid' ? ($o->paid_at ?? now()) : null,
            ]);
        });
    }

    /** Ubah status pesanan sesuai alur. */
    public function changeStatus(Order $order, string $new): void
    {
        DB::transaction(function () use ($order, $new) {
            $o = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();

            if (! in_array($new, $o->nextStatuses(), true)) {
                throw ValidationException::withMessages([
                    'status' => 'Perubahan status tidak valid (' . $o->status_label . ' ke ' . (Order::STATUS_LABELS[$new] ?? $new) . ').',
                ]);
            }

            if ($new === 'cancelled') {
                $this->restock($o);
                if ($o->payment_status !== 'paid') {
                    $o->payment_status = 'cancelled';
                    $o->payment?->update(['status' => 'cancelled']);
                }
            }

            if ($new === 'completed' && $o->payment_status !== 'paid') {
                // Hanya COD yang boleh selesai tanpa pembayaran online; dianggap dibayar saat diterima.
                if (! in_array($o->payment_method, ['cash', 'cod'], true)) {
                    throw ValidationException::withMessages(['status' => 'Pesanan belum dibayar.']);
                }
                $o->payment_status = 'paid';
                $o->paid_at = now();
                $o->payment?->update(['status' => 'paid', 'paid_at' => now()]);
            }

            $o->status = $new;
            $o->save();
        });
    }

    /** Kembalikan stok satu kali saja. */
    public function restock(Order $order): void
    {
        if ($order->stock_restored) {
            return;
        }
        foreach ($order->items as $item) {
            Product::whereKey($item->product_id)->increment('stock', $item->quantity);
        }
        $order->stock_restored = true;
    }
}
    