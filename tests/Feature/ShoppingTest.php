<?php

namespace Tests\Feature;

use App\Models\CartItem;
use App\Models\Order;
use App\Models\Promo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ShoppingTest extends TestCase
{
    use RefreshDatabase;

    public function test_add_update_remove_cart_and_stock_limit(): void
    {
        $u = $this->makeUser();
        $p = $this->makeProduct(['stock' => 3]);

        $this->actingAs($u)->post("/keranjang/{$p->id}", ['quantity' => 2])->assertSessionHas('status');
        $this->assertSame(2, CartItem::first()->quantity);

        $this->actingAs($u)->post("/keranjang/{$p->id}", ['quantity' => 2])->assertSessionHas('error'); // 4 > stok 3
        $this->assertSame(2, CartItem::first()->quantity);

        $item = CartItem::first();
        $this->actingAs($u)->patch("/keranjang/item/{$item->id}", ['quantity' => 3])->assertSessionMissing('error');
        $this->assertSame(3, $item->fresh()->quantity);
        $this->actingAs($u)->patch("/keranjang/item/{$item->id}", ['quantity' => 9])->assertSessionHas('error');

        $this->actingAs($u)->get('/keranjang')->assertOk()->assertSee($p->name);
        $this->actingAs($u)->delete("/keranjang/item/{$item->id}");
        $this->assertSame(0, CartItem::count());
        $this->actingAs($u)->get('/keranjang')->assertSee('Keranjang masih kosong');
    }

    public function test_cannot_touch_other_users_cart_item(): void
    {
        $a = $this->makeUser();
        $b = $this->makeUser();
        $p = $this->makeProduct();
        $item = CartItem::create(['user_id' => $a->id, 'product_id' => $p->id, 'quantity' => 1]);

        $this->actingAs($b)->patch("/keranjang/item/{$item->id}", ['quantity' => 2])->assertForbidden();
        $this->actingAs($b)->delete("/keranjang/item/{$item->id}")->assertForbidden();
    }

    public function test_unavailable_or_empty_stock_product_cannot_be_added(): void
    {
        $u = $this->makeUser();
        $off = $this->makeProduct(['is_available' => false]);
        $none = $this->makeProduct(['stock' => 0]);
        $this->actingAs($u)->post("/keranjang/{$off->id}")->assertSessionHas('error');
        $this->actingAs($u)->post("/keranjang/{$none->id}")->assertSessionHas('error');
        $this->assertSame(0, CartItem::count());
    }

    public function test_cash_checkout_creates_order_payment_reduces_stock_and_clears_cart(): void
    {
        $u = $this->makeUser();
        $p = $this->makeProduct(['price' => 22000, 'stock' => 10]);
        CartItem::create(['user_id' => $u->id, 'product_id' => $p->id, 'quantity' => 2]);

        $this->actingAs($u)->get('/checkout')->assertOk()->assertSee('Rp 44.000');

        $res = $this->actingAs($u)->post('/checkout', [
            'customer_name' => 'Ani', 'phone' => '081200000099', 'address' => 'Jl. Ani 5', 'payment_method' => 'cash',
        ]);
        $order = Order::first();
        $res->assertRedirect(route('orders.show', $order));

        $this->assertSame('pending', $order->status);
        $this->assertSame('online', $order->transaction_type);
        $this->assertEquals(44000, $order->total_amount);
        $this->assertSame($u->id, $order->user_id);
        $this->assertSame(8, $p->fresh()->stock);
        $this->assertSame(0, CartItem::count());
        $this->assertDatabaseHas('payments', ['order_id' => $order->id, 'method' => 'cash', 'status' => 'pending']);

        $this->actingAs($u)->get("/pesanan/{$order->id}")->assertOk()->assertSee($order->order_number);
        $this->actingAs($u)->get('/pesanan')->assertOk()->assertSee($order->order_number);
        $this->actingAs($u)->get('/riwayat')->assertOk()->assertSee($order->order_number);
    }

    public function test_checkout_rejects_when_stock_became_insufficient(): void
    {
        $u = $this->makeUser();
        $p = $this->makeProduct(['stock' => 5]);
        CartItem::create(['user_id' => $u->id, 'product_id' => $p->id, 'quantity' => 4]);
        $p->update(['stock' => 2]);

        $this->actingAs($u)->post('/checkout', ['customer_name' => 'A', 'phone' => '0811', 'address' => 'x', 'payment_method' => 'cash'])
            ->assertRedirect('/keranjang')->assertSessionHas('error');
        $this->assertSame(0, Order::count());
        $this->assertSame(2, $p->fresh()->stock);
    }

    public function test_empty_cart_checkout_redirects(): void
    {
        $u = $this->makeUser();
        $this->actingAs($u)->get('/checkout')->assertRedirect('/keranjang');
        $this->actingAs($u)->post('/checkout', ['customer_name' => 'A', 'phone' => '0811', 'address' => 'x', 'payment_method' => 'cash'])->assertRedirect('/keranjang');
    }

    public function test_percent_and_bundle_promos_are_applied(): void
    {
        $u = $this->makeUser();
        $a = $this->makeProduct(['price' => 20000]);
        $b = $this->makeProduct(['price' => 10000]);
        Promo::create(['product_id' => $a->id, 'name' => 'Diskon 50', 'type' => 'percent', 'value' => 50, 'starts_at' => today(), 'ends_at' => today(), 'is_active' => true]);
        Promo::create(['product_id' => $b->id, 'name' => 'B2G1', 'type' => 'bundle', 'buy_qty' => 2, 'free_qty' => 1, 'starts_at' => today()->subDay(), 'ends_at' => today()->addDay(), 'is_active' => true]);
        // promo kedaluwarsa & nonaktif tidak boleh berlaku
        Promo::create(['product_id' => $a->id, 'name' => 'Lama', 'type' => 'percent', 'value' => 90, 'starts_at' => today()->subDays(9), 'ends_at' => today()->subDay(), 'is_active' => true]);
        Promo::create(['product_id' => $b->id, 'name' => 'Off', 'type' => 'percent', 'value' => 90, 'starts_at' => today(), 'ends_at' => today(), 'is_active' => false]);

        CartItem::create(['user_id' => $u->id, 'product_id' => $a->id, 'quantity' => 2]); // 40.000 - 20.000
        CartItem::create(['user_id' => $u->id, 'product_id' => $b->id, 'quantity' => 3]); // 30.000 - 10.000

        $this->actingAs($u)->post('/checkout', ['customer_name' => 'A', 'phone' => '0811', 'address' => 'x', 'payment_method' => 'cash']);
        $o = Order::first();
        $this->assertEquals(40000, $o->total_amount);
        $this->assertEquals(30000, $o->discount_amount);
        $this->assertDatabaseHas('order_items', ['order_id' => $o->id, 'product_id' => $b->id, 'promo_name' => 'B2G1', 'discount_amount' => 10000]);
    }

    public function test_online_payment_without_midtrans_key_keeps_order_and_shows_error(): void
    {
        $u = $this->makeUser();
        $p = $this->makeProduct();
        CartItem::create(['user_id' => $u->id, 'product_id' => $p->id, 'quantity' => 1]);

        $this->actingAs($u)->post('/checkout', ['customer_name' => 'A', 'phone' => '0811', 'address' => 'x', 'payment_method' => 'qris'])
            ->assertSessionHas('payment_error');
        $this->assertSame('unpaid', Order::first()->payment_status);
    }

    public function test_customer_cannot_see_other_customers_order(): void
    {
        $a = $this->makeUser();
        $b = $this->makeUser();
        $p = $this->makeProduct();
        CartItem::create(['user_id' => $a->id, 'product_id' => $p->id, 'quantity' => 1]);
        $this->actingAs($a)->post('/checkout', ['customer_name' => 'A', 'phone' => '0811', 'address' => 'x', 'payment_method' => 'cash']);
        $o = Order::first();

        $this->actingAs($b)->get("/pesanan/{$o->id}")->assertForbidden();
        $this->actingAs($this->makeUser('admin'))->get("/pesanan/{$o->id}")->assertOk();
    }

    public function test_empty_states_for_orders_and_history(): void
    {
        $u = $this->makeUser();
        $this->actingAs($u)->get('/pesanan')->assertSee('BELUM ADA PESANAN');
        $this->actingAs($u)->get('/riwayat')->assertSee('Riwayat pesanan belum tersedia');
    }

    public function test_midtrans_notification_flow(): void
    {
        config(['midtrans.server_key' => 'SB-KEY']);
        $u = $this->makeUser();
        $p = $this->makeProduct(['stock' => 10, 'price' => 25000]);
        CartItem::create(['user_id' => $u->id, 'product_id' => $p->id, 'quantity' => 2]);
        $this->actingAs($u)->post('/checkout', ['customer_name' => 'A', 'phone' => '0811', 'address' => 'x', 'payment_method' => 'bank_transfer']);
        $o = Order::first();
        $sig = fn ($status, $amount) => hash('sha512', $o->order_number . $status . $amount . 'SB-KEY');

        $payload = fn (array $o2) => $o2 + ['order_id' => $o->order_number, 'status_code' => '200', 'gross_amount' => '50000.00', 'transaction_id' => 'trx-1'];

        // signature salah
        $this->postJson('/midtrans/notification', $payload(['transaction_status' => 'settlement', 'signature_key' => 'bad']))->assertStatus(403);
        // nominal tidak cocok
        $this->postJson('/midtrans/notification', $payload(['transaction_status' => 'settlement', 'gross_amount' => '1000.00', 'signature_key' => $sig('200', '1000.00')]))->assertStatus(400);
        // settlement -> paid + processing
        $this->postJson('/midtrans/notification', $payload(['transaction_status' => 'settlement', 'signature_key' => $sig('200', '50000.00')]))->assertOk();
        $o->refresh();
        $this->assertSame('paid', $o->payment_status);
        $this->assertSame('processing', $o->status);
        $this->assertDatabaseHas('payments', ['order_id' => $o->id, 'status' => 'paid']);
        // expire tidak menurunkan pesanan yang sudah dibayar
        $this->postJson('/midtrans/notification', $payload(['transaction_status' => 'expire', 'signature_key' => $sig('200', '50000.00')]))->assertOk();
        $this->assertSame('paid', $o->fresh()->payment_status);
        $this->assertSame(8, $p->fresh()->stock);
    }

    public function test_failed_payment_restores_stock_once(): void
    {
        config(['midtrans.server_key' => 'SB-KEY']);
        $u = $this->makeUser();
        $p = $this->makeProduct(['stock' => 10, 'price' => 10000]);
        CartItem::create(['user_id' => $u->id, 'product_id' => $p->id, 'quantity' => 3]);
        $this->actingAs($u)->post('/checkout', ['customer_name' => 'A', 'phone' => '0811', 'address' => 'x', 'payment_method' => 'qris']);
        $o = Order::first();
        $this->assertSame(7, $p->fresh()->stock);

        $body = ['order_id' => $o->order_number, 'status_code' => '202', 'gross_amount' => '30000.00', 'transaction_status' => 'expire',
            'signature_key' => hash('sha512', $o->order_number . '202' . '30000.00' . 'SB-KEY')];
        $this->postJson('/midtrans/notification', $body)->assertOk();
        $this->postJson('/midtrans/notification', $body)->assertOk(); // duplikat webhook
        $this->assertSame(10, $p->fresh()->stock);
        $this->assertSame('cancelled', $o->fresh()->status);
    }
}
