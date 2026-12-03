<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductSize;

class HomeController extends Controller
{
        public function index()
    {
        $banners = Product::active()
            ->where('is_featured_banner', true)
            ->whereNotNull('promo_image_path')
            ->orderBy('sort_order')
            ->get();

        $bestSellers = Product::active()
            ->where('is_best_seller', true)
            ->with(['category', 'stocks.size'])
            ->orderBy('sort_order')
            ->take(8)
            ->get();

        $categories = Category::whereHas('products', fn ($q) => $q->where('is_active', true))
            ->orderBy('name')
            ->get();

        // Daftar ukuran aktif + harganya, untuk baris harga di banner
        $sizes = ProductSize::active()->get();

        return view('shop.home', compact('banners', 'bestSellers', 'categories', 'sizes'));
    }
}