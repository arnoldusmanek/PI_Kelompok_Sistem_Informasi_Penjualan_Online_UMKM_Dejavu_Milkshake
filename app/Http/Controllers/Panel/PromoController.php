<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Promo;
use Illuminate\Http\Request;

class PromoController extends Controller
{
    public function index()
    {
        return view('panel.promos.index', ['promos' => Promo::with('product')->orderByDesc('starts_at')->get()]);
    }

    public function create()
    {
        return view('panel.promos.form', ['promo' => new Promo(['type' => 'percent', 'is_active' => true, 'starts_at' => today(), 'ends_at' => today()->addDays(7)]), 'products' => Product::orderBy('name')->get()]);
    }

    public function store(Request $request)
    {
        Promo::create($this->validated($request));

        return redirect()->route('panel.promos.index')->with('status', 'Promo berhasil disimpan.');
    }

    public function edit(Promo $promo)
    {
        return view('panel.promos.form', ['promo' => $promo, 'products' => Product::orderBy('name')->get()]);
    }

    public function update(Request $request, Promo $promo)
    {
        $promo->update($this->validated($request));

        return redirect()->route('panel.promos.index')->with('status', 'Promo berhasil diperbarui.');
    }

    public function destroy(Promo $promo)
    {
        $promo->delete();

        return back()->with('status', 'Promo dihapus.');
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'product_id' => 'nullable|exists:products,id',
            'type' => 'required|in:percent,bundle',
            'value' => 'required_if:type,percent|nullable|numeric|min:1|max:100',
            'buy_qty' => 'required_if:type,bundle|nullable|integer|min:1|max:50',
            'free_qty' => 'required_if:type,bundle|nullable|integer|min:1|max:50',
            'starts_at' => 'required|date',
            'ends_at' => 'required|date|after_or_equal:starts_at',
        ], [
            'name.required' => 'Data promo tidak valid: nama promo wajib diisi.',
            'ends_at.after_or_equal' => 'Tanggal selesai tidak boleh sebelum tanggal mulai.',
        ]);

        $data['is_active'] = $request->boolean('is_active');
        $data['product_id'] = $data['product_id'] ?? null;
        if ($data['type'] === 'percent') {
            $data['buy_qty'] = 0;
            $data['free_qty'] = 0;
        } else {
            $data['value'] = 0;
        }

        return $data;
    }
}
