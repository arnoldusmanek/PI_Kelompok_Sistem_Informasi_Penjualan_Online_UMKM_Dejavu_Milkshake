<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Product;

class DashboardController extends Controller
{
    public function __invoke()
    {
        $paid = Order::where('payment_status', 'paid')->where('status', '!=', 'cancelled');

        return view('panel.dashboard', [
            'todayRevenue' => (clone $paid)->whereDate('created_at', today())->sum('total_amount'),
            'todayOrders' => Order::whereDate('created_at', today())->where('status', '!=', 'cancelled')->count(),
            'activeOrders' => Order::whereIn('status', ['pending', 'processing', 'shipping'])->count(),
            'monthRevenue' => (clone $paid)->whereBetween('created_at', [now()->startOfMonth(), now()->endOfMonth()])->sum('total_amount'),
            'lowStock' => Product::orderBy('stock')->where('stock', '<=', 10)->take(8)->get(),
            'latest' => Order::with('items.product')->latest()->take(6)->get(),
        ]);
    }
}
