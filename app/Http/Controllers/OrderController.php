<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class OrderController extends Controller
{
    public function __construct(private OrderService $service)
    {
    }

    public function checkout(Request $request)
    {
        $items = $request->user()->cartItems()->with('product')->get();
        if ($items->isEmpty()) {
            return redirect()->route('cart.index')->with('error', 'Keranjang masih kosong.');
        }

        $quote = $this->service->quote($items->pluck('quantity', 'product_id')->all());

        return view('checkout.index', ['quote' => $quote, 'user' => $request->user()]);
    }

    public function store(Request $request)
    {
        $user = $request->user();

        $data = $request->validate([
            'customer_name' => 'required|string|max:255',
            'phone' => 'required|string|max:20',
            'address' => 'required|string|max:2000',
            'payment_method' => 'required|in:cash,qris,bank_transfer',
            'notes' => 'nullable|string|max:2000',
        ]);

        $lines = $user->cartItems()->pluck('quantity', 'product_id')->all();
        if (empty($lines)) {
            return redirect()->route('cart.index')->with('error', 'Keranjang masih kosong.');
        }

        try {
            $order = $this->service->place($lines, $data, 'online', $user);
        } catch (ValidationException $e) {
            return redirect()->route('cart.index')->with('error', collect($e->errors())->flatten()->first());
        }

        $user->cartItems()->delete();

        if ($order->payment_method === 'cash') {
            return redirect()->route('orders.show', $order)->with('status', 'Pesanan berhasil dibuat. Bayar tunai saat pesanan diterima.');
        }

        $error = null;
        $url = $this->service->createSnap($order, $error);

        return $url
            ? redirect()->away($url)
            : redirect()->route('orders.show', $order)->with('payment_error', $error);
    }

    /** Pesanan Saya: pesanan yang masih berjalan + pelacak status. */
    public function index(Request $request)
    {
        $orders = $request->user()->orders()
            ->with('items.product')
            ->whereIn('status', ['pending', 'processing', 'shipping'])
            ->latest()->get();

        return view('orders.index', compact('orders'));
    }

    public function history(Request $request)
    {
        $q = trim((string) $request->query('q', ''));

        $orders = $request->user()->orders()
            ->with('items.product')
            ->when($q !== '', fn ($query) => $query->where(function ($w) use ($q) {
                $w->where('order_number', 'like', "%{$q}%")
                    ->orWhereHas('items.product', fn ($p) => $p->where('name', 'like', "%{$q}%"));
            }))
            ->latest()->paginate(10)->withQueryString();

        return view('orders.history', compact('orders', 'q'));
    }

    public function show(Request $request, Order $order)
    {
        abort_unless($order->user_id === $request->user()->id || $request->user()->isStaff(), 403);

        return view('orders.show', ['order' => $order->load('items.product', 'payment')]);
    }

    /** Lanjutkan pembayaran Midtrans untuk pesanan yang belum dibayar. */
    public function pay(Request $request, Order $order)
    {
        abort_unless($order->user_id === $request->user()->id, 403);

        if ($order->payment_status === 'paid' || $order->payment_method === 'cash' || $order->status === 'cancelled') {
            return back()->with('error', 'Pesanan ini tidak memerlukan pembayaran online.');
        }

        if ($order->snap_redirect_url) {
            return redirect()->away($order->snap_redirect_url);
        }

        $error = null;
        $url = $this->service->createSnap($order, $error);

        return $url ? redirect()->away($url) : back()->with('payment_error', $error);
    }

    /** Webhook Midtrans. */
    public function notification(Request $request)
    {
        $payload = $request->all();
        $serverKey = config('midtrans.server_key');

        if (empty($serverKey)) {
            return response()->json(['message' => 'Payment configuration unavailable'], 500);
        }

        foreach (['order_id', 'status_code', 'gross_amount', 'signature_key', 'transaction_status'] as $field) {
            if (! isset($payload[$field])) {
                return response()->json(['message' => 'Invalid notification'], 400);
            }
        }

        $expected = hash('sha512', $payload['order_id'] . $payload['status_code'] . $payload['gross_amount'] . $serverKey);
        if (! hash_equals($expected, (string) $payload['signature_key'])) {
            return response()->json(['message' => 'Invalid signature'], 403);
        }

        $order = Order::where('order_number', $payload['order_id'])->first();
        if (! $order) {
            return response()->json(['message' => 'Order not found'], 404);
        }

        if (abs((float) $payload['gross_amount'] - (float) $order->total_amount) > 0.009) {
            return response()->json(['message' => 'Amount mismatch'], 400);
        }

        $fraud = $payload['fraud_status'] ?? null;
        $status = match ($payload['transaction_status']) {
            'settlement' => 'paid',
            'capture' => $fraud === 'accept' ? 'paid' : 'pending',
            'pending' => 'pending',
            'expire' => 'expired',
            'cancel' => 'cancelled',
            'deny' => 'failed',
            default => null,
        };

        if ($status === null) {
            return response()->json(['message' => 'Notification status ignored']);
        }

        $this->service->applyPaymentStatus($order, $status, $payload['transaction_id'] ?? null);

        return response()->json(['message' => 'OK']);
    }
}
