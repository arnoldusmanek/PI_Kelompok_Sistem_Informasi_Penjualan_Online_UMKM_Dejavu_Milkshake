<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Services\OrderService;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class PosController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $products = Product::available()->where('stock', '>', 0)
            ->when($q !== '', fn ($query) => $query->where('name', 'like', "%{$q}%"))
            ->orderBy('name')->get();

        $promos = $products->mapWithKeys(fn ($p) => [$p->id => $p->activePromo()]);

        return view('panel.pos.index', [
            'products' => $products,
            'promos' => $promos,
            'categories' => Category::orderBy('name')->get(),
            'q' => $q,
        ]);
    }

    public function store(Request $request, OrderService $service)
    {
        $data = $request->validate([
            'qty' => 'required|array',
            'qty.*' => 'nullable|integer|min:0|max:100',
            'customer_name' => 'nullable|string|max:100',
            'payment_method' => 'required|in:cash,qris,bank_transfer',
            'cash_received' => 'nullable|numeric|min:0',
        ]);

        $lines = collect($data['qty'])->map(fn ($q) => (int) $q)->filter(fn ($q) => $q > 0)->all();
        if (empty($lines)) {
            throw ValidationException::withMessages(['qty' => 'Pilih minimal satu produk.']);
        }

        $order = $service->place($lines, [
            'customer_name' => ($data['customer_name'] ?? '') ?: 'Pelanggan Offline',
            'payment_method' => $data['payment_method'],
            'cash_received' => $data['cash_received'] ?? null,
        ], 'offline', null, $request->user());

        return redirect()->route('panel.pos.receipt', $order)->with('status', 'Transaksi berhasil disimpan.');
    }

    public function receipt(Order $order)
    {
        abort_unless($order->isOffline(), 404);

        return view('panel.pos.receipt', ['order' => $order->load('items.product', 'cashier')]);
    }

    /** Batalkan transaksi offline (kesalahan input) (stok dikembalikan). */
    public function void(Order $order, OrderService $service)
    {
        abort_unless($order->isOffline() && $order->status === 'completed', 404);

        \Illuminate\Support\Facades\DB::transaction(function () use ($order, $service) {
            $o = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
            $service->restock($o);
            $o->status = 'cancelled';
            $o->payment_status = 'cancelled';
            $o->save();
            $o->payment?->update(['status' => 'cancelled']);
        });

        return redirect()->route('panel.pos')->with('status', 'Transaksi dibatalkan dan stok dikembalikan.');
    }
}
