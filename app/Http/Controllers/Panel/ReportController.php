<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReportController extends Controller
{
    private const PERIODS = ['daily' => 'Harian', 'weekly' => 'Mingguan', 'monthly' => 'Bulanan'];

    public function index(Request $request)
    {
        $data = $this->build($request);

        return view('panel.reports.index', $data + ['periods' => self::PERIODS]);
    }

    public function print(Request $request)
    {
        return view('panel.reports.print', $this->build($request));
    }

    public function csv(Request $request)
    {
        $d = $this->build($request);
        $filename = 'laporan-penjualan-' . $d['from']->format('Ymd') . '-' . $d['to']->format('Ymd') . '.csv';

        return response()->streamDownload(function () use ($d) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['No. Pesanan', 'Tanggal', 'Jenis', 'Pelanggan', 'Produk', 'Metode', 'Diskon', 'Total']);
            foreach ($d['orders'] as $o) {
                fputcsv($out, [
                    $o->order_number,
                    $o->created_at->format('Y-m-d H:i'),
                    $o->transaction_type,
                    $o->customer_name,
                    $o->items->map(fn ($i) => $i->product->name . ' x' . $i->quantity)->implode('; '),
                    $o->method_label,
                    (int) $o->discount_amount,
                    (int) $o->total_amount,
                ]);
            }
            fputcsv($out, []);
            fputcsv($out, ['TOTAL', '', '', '', '', '', (int) $d['totalDiscount'], (int) $d['totalRevenue']]);
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv']);
    }

    /** Grafik penjualan: pendapatan per hari / per bulan + produk terlaris. */
    public function chart(Request $request)
    {
        $range = $request->query('range', '30d');
        $range = in_array($range, ['7d', '30d', '12m'], true) ? $range : '30d';

        $labels = [];
        $revenue = [];
        $orders = [];

        if ($range === '12m') {
            $start = now()->startOfMonth()->subMonths(11);
            $rows = $this->paid()->where('created_at', '>=', $start)->get(['created_at', 'total_amount']);
            for ($i = 0; $i < 12; $i++) {
                $m = $start->copy()->addMonths($i);
                $key = $m->format('Y-m');
                $set = $rows->filter(fn ($r) => $r->created_at->format('Y-m') === $key);
                $labels[] = $m->translatedFormat('M y');
                $revenue[] = (float) $set->sum('total_amount');
                $orders[] = $set->count();
            }
        } else {
            $days = $range === '7d' ? 7 : 30;
            $start = today()->subDays($days - 1);
            $rows = $this->paid()->where('created_at', '>=', $start)->get(['created_at', 'total_amount']);
            for ($i = 0; $i < $days; $i++) {
                $d = $start->copy()->addDays($i);
                $set = $rows->filter(fn ($r) => $r->created_at->isSameDay($d));
                $labels[] = $d->format('d/m');
                $revenue[] = (float) $set->sum('total_amount');
                $orders[] = $set->count();
            }
        }

        $top = OrderItem::select('product_id', DB::raw('SUM(quantity) as qty'), DB::raw('SUM(subtotal) as omzet'))
            ->whereHas('order', fn ($q) => $q->where('payment_status', 'paid')->where('status', '!=', 'cancelled')
                ->where('created_at', '>=', $range === '12m' ? now()->startOfMonth()->subMonths(11) : today()->subDays($range === '7d' ? 6 : 29)))
            ->with('product')->groupBy('product_id')->orderByDesc('qty')->take(5)->get();

        return view('panel.reports.chart', compact('range', 'labels', 'revenue', 'orders', 'top'));
    }

    private function paid()
    {
        return Order::where('payment_status', 'paid')->where('status', '!=', 'cancelled');
    }

    private function build(Request $request): array
    {
        $period = array_key_exists($request->query('period'), self::PERIODS) ? $request->query('period') : 'daily';
        try {
            $date = Carbon::parse($request->query('date', today()->toDateString()));
        } catch (\Throwable) {
            $date = today();
        }

        [$from, $to] = match ($period) {
            'weekly' => [$date->copy()->startOfWeek(), $date->copy()->endOfWeek()],
            'monthly' => [$date->copy()->startOfMonth(), $date->copy()->endOfMonth()],
            default => [$date->copy()->startOfDay(), $date->copy()->endOfDay()],
        };

        $orders = $this->paid()->with('items.product')
            ->whereBetween('created_at', [$from, $to])->orderBy('created_at')->get();

        return [
            'period' => $period,
            'periodLabel' => self::PERIODS[$period],
            'date' => $date,
            'from' => $from,
            'to' => $to,
            'orders' => $orders,
            'totalRevenue' => $orders->sum('total_amount'),
            'totalDiscount' => $orders->sum('discount_amount'),
            'totalItems' => $orders->flatMap->items->sum('quantity'),
            'byMethod' => $orders->groupBy('payment_method')->map(fn ($g) => ['count' => $g->count(), 'total' => $g->sum('total_amount')]),
            'byType' => $orders->groupBy('transaction_type')->map(fn ($g) => ['count' => $g->count(), 'total' => $g->sum('total_amount')]),
        ];
    }
}
