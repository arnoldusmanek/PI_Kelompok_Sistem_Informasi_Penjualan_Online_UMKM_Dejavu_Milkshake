<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Request;

class MenuController extends Controller
{
    public function home()
    {
        $featured = Product::available()->with('category')->orderByDesc('id')->take(4)->get();

        return view('home', compact('featured'));
    }

    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $categoryId = $request->query('category');

        $products = Product::available()
            ->with('category')
            ->when($q !== '', fn ($query) => $query->where('name', 'like', "%{$q}%"))
            ->when($categoryId, fn ($query) => $query->where('category_id', $categoryId))
            ->orderBy('name')
            ->get();

        $categories = Category::orderBy('name')->get();

        return view('menu.index', compact('products', 'categories', 'q', 'categoryId'));
    }

    public function show(Product $product)
    {
        abort_unless($product->is_available, 404);

        return view('menu.show', ['product' => $product->load('category'), 'promo' => $product->activePromo()]);
    }
}
