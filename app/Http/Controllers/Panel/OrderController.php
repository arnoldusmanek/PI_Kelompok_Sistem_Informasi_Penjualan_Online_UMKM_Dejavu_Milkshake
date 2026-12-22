<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    public function index(Request $request)
    {
        $status = $request->query('status');
        $type = $request->query('type');
        $q = trim((string) $request->query('q', ''));

        $orders = Order::with('items.product')
            ->when($status, fn ($query) => $query->where('status', $status))
            ->when($type, fn ($query) => $query->where('transaction_type', $type))
            ->when($q !== '', fn ($query) => $query->where(fn ($w) => $w
                ->where('order_number', 'like', "%{$q}%")
                ->orWhere('customer_name', 'like', "%{$q}%")))
            ->latest()->paginate(15)->withQueryString();

        return view('panel.orders.index', compact('orders', 'status', 'type', 'q'));
    }

    public function show(Order $order)
    {
        return view('panel.orders.show', ['order' => $order->load('items.product', 'payment', 'cashier', 'user')]);
    }

    public function updateStatus(Request $request, Order $order, OrderService $service)
    {
        $data = $request->validate(['status' => 'required|in:processing,shipping,completed,cancelled']);
        $service->changeStatus($order, $data['status']);

        return back()->with('status', 'Status pesanan berhasil diperbarui.');
    }

    public function markPaid(Order $order, OrderService $service)
    {
        if ($order->payment_status === 'paid') {
            return back()->with('error', 'Pesanan sudah berstatus lunas.');
        }
        if ($order->status === 'cancelled') {
            return back()->with('error', 'Pesanan sudah dibatalkan.');
        }
        $service->applyPaymentStatus($order, 'paid');

        return back()->with('status', 'Pembayaran ditandai lunas.');
    }
}
