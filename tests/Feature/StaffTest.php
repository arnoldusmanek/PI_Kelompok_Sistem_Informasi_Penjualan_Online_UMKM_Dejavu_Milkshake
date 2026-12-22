<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\Promo;
use App\Services\OrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class StaffTest extends TestCase
{
    use RefreshDatabase;

    // ---------- Kasir / POS ----------
    public function test_kasir_offline_cash_transaction_with_change_and_receipt(): void
    {
        $kasir = $this->makeUser('kasir');
        $p = $this->makeProduct(['price' => 15000, 'stock' => 10]);

        $res = $this->actingAs($kasir)->post('/panel/kasir', [
            'qty' => [$p->id => 2], 'payment_method' => 'cash', 'cash_received' => 50000, 'customer_name' => '',
        ]);
        $o = Order::first();
        $res->assertRedirect(route('panel.pos.receipt', $o));

        $this->assertSame('offline', $o->transaction_type);
        $this->assertSame('completed', $o->status);
        $this->assertSame('paid', $o->payment_status);
        $this->assertSame($kasir->id, $o->cashier_id);
        $this->assertSame('Pelanggan Offline', $o->customer_name);
        $this->assertSame(8, $p->fresh()->stock);
        $this->actingAs($kasir)->get("/panel/kasir/struk/{$o->id}")->assertOk()->assertSee('Kembali')->assertSee('Rp 20.000');
    }

    public function test_pos_rejects_insufficient_payment_empty_cart_and_overstock(): void
    {
        $kasir = $this->makeUser('kasir');
        $p = $this->makeProduct(['price' => 15000, 'stock' => 3]);

        $this->actingAs($kasir)->post('/panel/kasir', ['qty' => [$p->id => 2], 'payment_method' => 'cash', 'cash_received' => 10000])
            ->assertSessionHasErrors('cash_received');
        $this->actingAs($kasir)->post('/panel/kasir', ['qty' => [$p->id => 0], 'payment_method' => 'cash'])->assertSessionHasErrors('qty');
        $this->actingAs($kasir)->post('/panel/kasir', ['qty' => [$p->id => 5], 'payment_method' => 'qris'])->assertSessionHasErrors('cart');
        $this->assertSame(0, Order::count());
        $this->assertSame(3, $p->fresh()->stock);
    }

    public function test_pos_qris_needs_no_cash_and_void_restores_stock_once(): void
    {
        $kasir = $this->makeUser('kasir');
        $p = $this->makeProduct(['price' => 10000, 'stock' => 5]);
        $this->actingAs($kasir)->post('/panel/kasir', ['qty' => [$p->id => 2], 'payment_method' => 'qris']);
        $o = Order::first();
        $this->assertSame(3, $p->fresh()->stock);

        $this->actingAs($kasir)->post("/panel/kasir/batal/{$o->id}")->assertRedirect('/panel/kasir');
        $this->assertSame(5, $p->fresh()->stock);
        $this->assertSame('cancelled', $o->fresh()->status);
        $this->actingAs($kasir)->post("/panel/kasir/batal/{$o->id}")->assertNotFound(); // tidak bisa dua kali
        $this->assertSame(5, $p->fresh()->stock);
    }

    public function test_pos_applies_promo(): void
    {
        $kasir = $this->makeUser('kasir');
        $p = $this->makeProduct(['price' => 10000, 'stock' => 9]);
        Promo::create(['product_id' => null, 'name' => 'Semua 10%', 'type' => 'percent', 'value' => 10, 'starts_at' => today(), 'ends_at' => today(), 'is_active' => true]);
        $this->actingAs($kasir)->post('/panel/kasir', ['qty' => [$p->id => 3], 'payment_method' => 'cash', 'cash_received' => 30000]);
        $this->assertEquals(27000, Order::first()->total_amount);
        $this->assertEquals(3000, Order::first()->discount_amount);
    }

    // ---------- Update status ----------
    private function onlineOrder(string $method = 'cash', int $qty = 2): array
    {
        $cust = $this->makeUser();
        $p = $this->makeProduct(['price' => 10000, 'stock' => 10]);
        $order = app(OrderService::class)->place([$p->id => $qty], ['customer_name' => 'A', 'phone' => '0811', 'address' => 'x', 'payment_method' => $method], 'online', $cust);

        return [$order, $p];
    }

    public function test_status_flow_for_cod_marks_paid_on_completion(): void
    {
        $admin = $this->makeUser('admin');
        [$o] = $this->onlineOrder('cash');

        foreach (['processing', 'shipping', 'completed'] as $s) {
            $this->actingAs($admin)->patch("/panel/pesanan/{$o->id}/status", ['status' => $s])->assertSessionHasNoErrors();
        }
        $o->refresh();
        $this->assertSame('completed', $o->status);
        $this->assertSame('paid', $o->payment_status);
        $this->assertNotNull($o->paid_at);
    }

    public function test_invalid_status_jump_is_rejected(): void
    {
        $kasir = $this->makeUser('kasir');
        [$o] = $this->onlineOrder();
        $this->actingAs($kasir)->patch("/panel/pesanan/{$o->id}/status", ['status' => 'completed'])->assertSessionHasErrors('status');
        $this->assertSame('pending', $o->fresh()->status);
    }

    public function test_noncash_order_cannot_complete_until_paid(): void
    {
        $admin = $this->makeUser('admin');
        [$o] = $this->onlineOrder('qris');
        $this->actingAs($admin)->patch("/panel/pesanan/{$o->id}/status", ['status' => 'processing']);
        $this->actingAs($admin)->patch("/panel/pesanan/{$o->id}/status", ['status' => 'shipping']);
        $this->actingAs($admin)->patch("/panel/pesanan/{$o->id}/status", ['status' => 'completed'])->assertSessionHasErrors('status');

        $this->actingAs($admin)->post("/panel/pesanan/{$o->id}/lunas")->assertSessionHas('status');
        $this->actingAs($admin)->patch("/panel/pesanan/{$o->id}/status", ['status' => 'completed'])->assertSessionHasNoErrors();
        $this->assertSame('completed', $o->fresh()->status);
    }

    public function test_cancel_restocks_once_and_finished_orders_are_locked(): void
    {
        $admin = $this->makeUser('admin');
        [$o, $p] = $this->onlineOrder('cash', 3);
        $this->assertSame(7, $p->fresh()->stock);

        $this->actingAs($admin)->patch("/panel/pesanan/{$o->id}/status", ['status' => 'cancelled']);
        $this->assertSame(10, $p->fresh()->stock);
        $this->actingAs($admin)->patch("/panel/pesanan/{$o->id}/status", ['status' => 'cancelled'])->assertSessionHasErrors('status');
        $this->assertSame(10, $p->fresh()->stock);
        $this->actingAs($admin)->patch("/panel/pesanan/{$o->id}/status", ['status' => 'processing'])->assertSessionHasErrors('status');
    }

    public function test_order_list_filters_and_detail_pages(): void
    {
        $admin = $this->makeUser('admin');
        [$o] = $this->onlineOrder();
        $this->actingAs($admin)->get('/panel/pesanan')->assertSee($o->order_number);
        $this->actingAs($admin)->get('/panel/pesanan?status=completed')->assertSee('Belum ada pesanan');
        $this->actingAs($admin)->get('/panel/pesanan?type=offline')->assertDontSee($o->order_number);
        $this->actingAs($admin)->get("/panel/pesanan/{$o->id}")->assertOk()->assertSee('Ubah Status');
    }

    // ---------- Admin master data ----------
    public function test_admin_product_crud_with_image_upload_and_stock_update(): void
    {
        Storage::fake('public');
        $admin = $this->makeUser('admin');
        $cat = Category::create(['name' => 'Baru']);

        $this->actingAs($admin)->post('/panel/produk', [
            'name' => 'Mango Cheese', 'category_id' => $cat->id, 'price' => 26000, 'stock' => 12, 'is_available' => 1,
            'image' => UploadedFile::fake()->createWithContent('m.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==')),
        ])->assertRedirect('/panel/produk');
        $p = Product::where('name', 'Mango Cheese')->firstOrFail();
        Storage::disk('public')->assertExists($p->image);

        $this->actingAs($admin)->post('/panel/produk', ['name' => '', 'price' => '', 'stock' => ''])->assertSessionHasErrors(['name', 'price', 'stock']);
        $this->actingAs($admin)->get("/panel/produk/{$p->id}/edit")->assertOk();
        $this->actingAs($admin)->put("/panel/produk/{$p->id}", ['name' => 'Mango Cheese Delight', 'price' => 27000, 'stock' => 12])->assertRedirect('/panel/produk');
        $this->assertSame('Mango Cheese Delight', $p->fresh()->name);
        $this->assertFalse($p->fresh()->is_available); // checkbox tidak dikirim => nonaktif

        $this->actingAs($admin)->patch("/panel/produk/{$p->id}/stok", ['stock' => 99])->assertSessionHas('status');
        $this->assertSame(99, $p->fresh()->stock);

        $this->actingAs($admin)->delete("/panel/produk/{$p->id}");
        $this->assertNull(Product::find($p->id));
    }

    public function test_product_with_order_history_is_deactivated_not_deleted(): void
    {
        $admin = $this->makeUser('admin');
        [$o, $p] = $this->onlineOrder();
        $this->actingAs($admin)->delete("/panel/produk/{$p->id}")->assertSessionHas('status');
        $this->assertNotNull(Product::find($p->id));
        $this->assertFalse($p->fresh()->is_available);
    }

    public function test_admin_category_and_promo_crud_and_validation(): void
    {
        $admin = $this->makeUser('admin');
        $this->actingAs($admin)->post('/panel/kategori', ['name' => 'Kopi'])->assertSessionHas('status');
        $this->actingAs($admin)->post('/panel/kategori', ['name' => 'Kopi'])->assertSessionHasErrors('name');
        $c = Category::where('name', 'Kopi')->first();
        $this->actingAs($admin)->put("/panel/kategori/{$c->id}", ['name' => 'Kopi Susu']);
        $this->assertSame('Kopi Susu', $c->fresh()->name);

        $p = $this->makeProduct(['category_id' => $c->id]);
        $this->actingAs($admin)->delete("/panel/kategori/{$c->id}");
        $this->assertNull($p->fresh()->category_id);

        $this->actingAs($admin)->post('/panel/promo', ['name' => 'P1', 'type' => 'percent', 'value' => 15, 'starts_at' => '2026-12-01', 'ends_at' => '2026-12-31', 'is_active' => 1, 'product_id' => $p->id])
            ->assertRedirect('/panel/promo');
        $promo = Promo::first();
        $this->assertSame('percent', $promo->type);
        $this->actingAs($admin)->post('/panel/promo', ['name' => 'Bad', 'type' => 'percent', 'value' => 15, 'starts_at' => '2026-12-31', 'ends_at' => '2026-12-01'])->assertSessionHasErrors('ends_at');
        $this->actingAs($admin)->post('/panel/promo', ['name' => 'B', 'type' => 'bundle', 'starts_at' => '2026-12-01', 'ends_at' => '2026-12-31'])->assertSessionHasErrors(['buy_qty', 'free_qty']);
        $this->actingAs($admin)->put("/panel/promo/{$promo->id}", ['name' => 'P1 Bundle', 'type' => 'bundle', 'buy_qty' => 2, 'free_qty' => 1, 'starts_at' => '2026-12-01', 'ends_at' => '2026-12-31'])->assertRedirect('/panel/promo');
        $this->assertSame('Beli 2 Gratis 1', $promo->fresh()->label());
        $this->actingAs($admin)->get('/panel/promo')->assertOk()->assertSee('P1 Bundle');
        $this->actingAs($admin)->delete("/panel/promo/{$promo->id}");
        $this->assertSame(0, Promo::count());
    }

    public function test_kasir_and_owner_cannot_manage_master_data(): void
    {
        foreach (['kasir', 'owner'] as $role) {
            $u = $this->makeUser($role);
            $this->actingAs($u)->post('/panel/produk', ['name' => 'x', 'price' => 1, 'stock' => 1])->assertForbidden();
            $this->actingAs($u)->post('/panel/kategori', ['name' => 'x'])->assertForbidden();
            $this->actingAs($u)->post('/panel/promo', [])->assertForbidden();
        }
    }

    // ---------- Laporan & grafik ----------
    public function test_reports_periods_csv_print_and_chart(): void
    {
        $owner = $this->makeUser('owner');
        $kasir = $this->makeUser('kasir');
        $p = $this->makeProduct(['price' => 10000, 'stock' => 50]);
        $svc = app(OrderService::class);
        $svc->place([$p->id => 2], ['payment_method' => 'cash', 'cash_received' => 20000], 'offline', null, $kasir);
        $old = $svc->place([$p->id => 1], ['payment_method' => 'qris'], 'offline', null, $kasir);
        $old->forceFill(['created_at' => now()->subDays(40)])->save();

        $this->actingAs($owner)->get('/panel/laporan?period=daily')->assertOk()->assertSee('Rp 20.000');
        $this->actingAs($owner)->get('/panel/laporan?period=monthly')->assertOk()->assertSee('Rp 20.000');
        $this->actingAs($owner)->get('/panel/laporan?period=daily&date=' . now()->subDays(40)->toDateString())->assertSee('Rp 10.000');
        $this->actingAs($owner)->get('/panel/laporan?period=daily&date=2020-01-01')->assertSee('Data penjualan tidak tersedia');
        $this->actingAs($owner)->get('/panel/laporan?period=weekly&date=garbage')->assertOk();
        $this->actingAs($owner)->get('/panel/laporan/cetak?period=daily')->assertOk()->assertSee('Laporan Penjualan');

        $csv = $this->actingAs($owner)->get('/panel/laporan/csv?period=daily');
        $csv->assertOk();
        $this->assertStringContainsString('TOTAL', $csv->streamedContent());

        foreach (['7d', '30d', '12m', 'ngawur'] as $r) {
            $this->actingAs($owner)->get("/panel/grafik?range={$r}")->assertOk();
        }
        $this->actingAs($owner)->get('/panel/grafik?range=7d')->assertSee('Produk Terlaris');
        $this->actingAs($owner)->get('/panel/grafik?range=12m')->assertSee('Rp 30.000');
    }

    public function test_cancelled_and_unpaid_orders_are_excluded_from_reports(): void
    {
        $owner = $this->makeUser('owner');
        $kasir = $this->makeUser('kasir');
        $p = $this->makeProduct(['price' => 10000, 'stock' => 50]);
        $svc = app(OrderService::class);
        $o = $svc->place([$p->id => 1], ['payment_method' => 'qris'], 'offline', null, $kasir);
        $this->actingAs($kasir)->post("/panel/kasir/batal/{$o->id}");
        $svc->place([$p->id => 1], ['customer_name' => 'A', 'phone' => '1', 'address' => 'x', 'payment_method' => 'qris'], 'online', $this->makeUser()); // belum bayar

        $this->actingAs($owner)->get('/panel/laporan?period=daily')->assertSee('Data penjualan tidak tersedia');
        $this->actingAs($owner)->get('/panel/grafik?range=7d')->assertSee('Data grafik tidak tersedia');
    }

    public function test_dashboard_renders_for_every_staff_role(): void
    {
        foreach (['admin', 'kasir', 'owner'] as $role) {
            $this->actingAs($this->makeUser($role))->get('/panel')->assertOk()->assertSee('Pendapatan hari ini');
        }
    }
}
