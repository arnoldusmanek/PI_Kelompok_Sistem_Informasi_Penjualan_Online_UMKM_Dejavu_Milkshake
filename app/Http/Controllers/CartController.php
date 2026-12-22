<?php

namespace App\Http\Controllers;

use App\Models\CartItem;
use App\Models\Product;
use App\Services\OrderService;
use Illuminate\Http\Request;

class CartController extends Controller
{
    public function index(Request $request, OrderService $service)
    {
        $items = $request->user()->cartItems()->with('product')->get();
        $quote = $service->quote($items->pluck('quantity', 'product_id')->all());

        return view('cart.index', compact('items', 'quote'));
    }

    public function add(Request $request, Product $product)
    {
        if (! $product->is_available || $product->stock < 1) {
            return back()->with('error', 'Produk tidak tersedia.');
        }

        $qty = max(1, (int) $request->input('quantity', 1));
        $item = CartItem::firstOrNew(['user_id' => $request->user()->id, 'product_id' => $product->id]);
        $newQty = ($item->exists ? $item->quantity : 0) + $qty;

        if ($newQty > $product->stock) {
            return back()->with('error', "Jumlah melebihi stok. Stok {$product->name}: {$product->stock}.");
        }

        $item->quantity = $newQty;
        $item->save();

        return back()->with('status', "{$product->name} ditambahkan ke keranjang.");
    }

    public function update(Request $request, CartItem $item)
    {
        abort_unless($item->user_id === $request->user()->id, 403);
        $qty = (int) $request->validate(['quantity' => 'required|integer|min:1|max:100'])['quantity'];

        if ($qty > $item->product->stock) {
            return back()->with('error', "Jumlah melebihi stok. Stok tersedia: {$item->product->stock}.");
        }

        $item->update(['quantity' => $qty]);

        return back();
    }

    public function remove(Request $request, CartItem $item)
    {
        abort_unless($item->user_id === $request->user()->id, 403);
        $item->delete();

        return back()->with('status', 'Produk dihapus dari keranjang.');
    }
}
