<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Request;

class CatalogController extends Controller
{
    /**
     * /katalog?kategori=3&q=rose&ready=1
     */
    public function index(Request $request)
    {
        $products = Product::active()
            ->with(['category', 'stocks.size'])
            ->when($request->q, fn ($q, $term) => $q->where('name', 'like', "%{$term}%"))
            ->when($request->kategori, fn ($q, $id) => $q->where('category_id', $id))
            // Hanya yang ready: punya minimal satu ukuran AKTIF dengan stok > 0
            ->when($request->boolean('ready'), fn ($q) => $q->whereHas('stocks', fn ($s) => $s
                ->where('quantity', '>', 0)
                ->whereHas('size', fn ($z) => $z->where('is_active', true))))
            ->orderByDesc('is_best_seller')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->paginate(12)
            ->withQueryString();

        $categories = Category::whereHas('products', fn ($q) => $q->where('is_active', true))
            ->orderBy('name')
            ->get();

        $activeCategory = $categories->firstWhere('id', (int) $request->kategori);

        return view('shop.catalog.index', compact('products', 'categories', 'activeCategory'));
    }

    /**
     * /produk/black-emotion
     */
    public function show(Product $product)
    {
        // Produk nonaktif tidak boleh dibuka pelanggan
        abort_unless($product->is_active, 404);

        $product->load('category');

        // Stok per ukuran aktif, urut sesuai sort_order ukuran
        $stocks = $product->stocks()
            ->with('size')
            ->whereHas('size', fn ($q) => $q->where('is_active', true))
            ->get()
            ->sortBy('size.sort_order')
            ->values();

        // Aroma lain dari kategori yang sama
        $related = Product::active()
            ->where('category_id', $product->category_id)
            ->whereKeyNot($product->id)
            ->with(['category', 'stocks.size'])
            ->inRandomOrder()
            ->take(4)
            ->get();

        return view('shop.catalog.show', compact('product', 'stocks', 'related'));
    }
}