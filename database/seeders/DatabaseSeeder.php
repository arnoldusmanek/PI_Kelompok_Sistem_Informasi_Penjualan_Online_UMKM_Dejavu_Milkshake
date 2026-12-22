<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\Promo;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // ---- Akun demo (password semua: password123) ----
        $accounts = [
            ['Admin Dejavu', 'admin@dejavumilkshake.com', '081200000001', 'admin'],
            ['Kasir Dejavu', 'kasir@dejavumilkshake.com', '081200000002', 'kasir'],
            ['Owner Dejavu', 'owner@dejavumilkshake.com', '081200000003', 'owner'],
            ['Customer Demo', 'customer@dejavumilkshake.com', '081200000004', 'customer'],
        ];
        foreach ($accounts as [$name, $email, $phone, $role]) {
            User::updateOrCreate(['email' => $email], [
                'name' => $name,
                'phone' => $phone,
                'address' => 'Jl. Paingan No. 1, Yogyakarta',
                'password' => Hash::make('password123'),
                'role' => $role,
            ]);
        }

        // ---- Kategori ----
        $milkshake = Category::firstOrCreate(['name' => 'Milkshake']);
        $blend = Category::firstOrCreate(['name' => 'Ice Blend & Frappe']);
        $boba = Category::firstOrCreate(['name' => 'Boba & Float']);

        // ---- Produk ----
        $products = [
            ['Chocolate Oreo', 'Milkshake cokelat dengan remah Oreo.', 18000, 'images/products/choco-oreo.jpg', 100, $milkshake],
            ['Strawberry Milkshake', 'Stroberi segar dengan whipped cream.', 18000, 'images/products/strawberry.jpg', 60, $milkshake],
            ['Vanilla Milkshake', 'Klasik, lembut, dan creamy.', 16000, 'images/products/vanilla.jpg', 60, $milkshake],
            ['Taro Milkshake', 'Taro manis dengan tekstur halus.', 18000, 'images/products/taro.jpg', 60, $milkshake],
            ['Matcha Latte Ice Blend', 'Matcha premium diblend dengan es.', 23000, null, 40, $blend],
            ['Choco Caramel Frappe', 'Cokelat dan saus karamel.', 25000, null, 40, $blend],
            ['Taro Boba Milk', 'Susu taro dengan boba kenyal.', 24000, null, 40, $boba],
            ['Strawberry Matcha Float', 'Matcha float dengan stroberi.', 27000, null, 30, $boba],
        ];
        foreach ($products as [$name, $desc, $price, $img, $stock, $cat]) {
            Product::updateOrCreate(['name' => $name], [
                'description' => $desc, 'price' => $price, 'image' => $img,
                'stock' => $stock, 'is_available' => true, 'category_id' => $cat->id,
            ]);
        }

        // ---- Promo (berlaku sekitar tanggal seed dijalankan) ----
        Promo::updateOrCreate(['name' => 'Diskon Akhir Tahun'], [
            'product_id' => Product::where('name', 'Taro Milkshake')->value('id'),
            'type' => 'percent', 'value' => 20, 'buy_qty' => 0, 'free_qty' => 0,
            'starts_at' => today()->startOfMonth(), 'ends_at' => today()->endOfMonth(), 'is_active' => true,
        ]);
        Promo::updateOrCreate(['name' => 'Beli 2 Gratis 1'], [
            'product_id' => Product::where('name', 'Vanilla Milkshake')->value('id'),
            'type' => 'bundle', 'value' => 0, 'buy_qty' => 2, 'free_qty' => 1,
            'starts_at' => today()->startOfMonth(), 'ends_at' => today()->endOfMonth(), 'is_active' => true,
        ]);

        $this->seedHistory();
    }

    /** Data transaksi contoh (30 hari terakhir) agar laporan & grafik terisi. Hanya jika belum ada. */
    private function seedHistory(): void
    {
        if (Order::where('order_number', 'like', 'DEMO-%')->exists()) {
            return;
        }

        mt_srand(2026);
        $customer = User::where('email', 'customer@dejavumilkshake.com')->first();
        $kasir = User::where('email', 'kasir@dejavumilkshake.com')->first();
        $products = Product::all();
        $methods = ['cash', 'qris', 'bank_transfer'];

        for ($i = 0; $i < 70; $i++) {
            $when = now()->subDays(mt_rand(1, 29))->setTime(mt_rand(9, 20), mt_rand(0, 59));
            $offline = mt_rand(0, 1) === 1;
            $method = $methods[mt_rand(0, 2)];
            $picked = $products->random(mt_rand(1, 3));
            $total = 0;
            $lines = [];
            foreach ($picked as $p) {
                $qty = mt_rand(1, 3);
                $sub = (int) $p->price * $qty;
                $total += $sub;
                $lines[] = [$p->id, $qty, (int) $p->price, $sub];
            }

            $order = Order::create([
                'order_number' => 'DEMO-' . $when->format('Ymd') . '-' . str_pad((string) $i, 3, '0', STR_PAD_LEFT),
                'customer_name' => $offline ? 'Pelanggan Offline' : $customer->name,
                'phone' => $offline ? '-' : $customer->phone,
                'address' => $offline ? 'Beli di toko' : $customer->address,
                'total_amount' => $total, 'discount_amount' => 0, 'status' => 'completed',
                'payment_method' => $method, 'payment_status' => 'paid', 'paid_at' => $when,
                'user_id' => $offline ? null : $customer->id, 'cashier_id' => $offline ? $kasir->id : null,
                'transaction_type' => $offline ? 'offline' : 'online', 'stock_restored' => false,
            ]);
            $order->forceFill(['created_at' => $when, 'updated_at' => $when])->saveQuietly();

            foreach ($lines as [$pid, $qty, $unit, $sub]) {
                $order->items()->create(['product_id' => $pid, 'quantity' => $qty, 'unit_price' => $unit, 'subtotal' => $sub]);
            }
            $order->payment()->create(['method' => $method, 'amount' => $total, 'status' => 'paid', 'paid_at' => $when]);
        }
    }
}
