<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\InsufficientStockException;
use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\ProductSize;
use App\Models\ProductStock;
use App\Models\StockMovement;
use App\Services\StockService;
use Illuminate\Http\Request;

class StockController extends Controller
{
    /**
     * Tabel stok: baris = produk, kolom = ukuran.
     */
    public function index(Request $request)
    {
        $sizes = ProductSize::orderBy('sort_order')->get();

        $products = Product::query()
            ->with(['stocks.size'])
            ->when($request->q, fn ($q, $term) => $q->where('name', 'like', "%{$term}%"))
            // Filter "menipis/habis": produk yang punya minimal satu ukuran di bawah batas
            ->when($request->filter === 'menipis', fn ($q) => $q->whereHas('stocks',
                fn ($s) => $s->whereColumn('quantity', '<=', 'low_stock_threshold')))
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('admin.stocks.index', compact('products', 'sizes'));
    }

    /**
     * Tambah stok. StockService di-"inject" otomatis oleh Laravel
     * (cukup ditulis sebagai parameter method).
     */
    public function restock(Request $request, ProductStock $stock, StockService $service)
    {
        $data = $request->validate([
            'quantity' => ['required', 'integer', 'min:1', 'max:1000'],
            'notes' => ['nullable', 'string', 'max:255'],
        ], [], ['quantity' => 'jumlah']);

        $service->restock($stock, $data['quantity'], $data['notes'] ?? null, $request->user()->id);

        return back()->with('success', $this->label($stock) . " +{$data['quantity']}. Stok sekarang {$stock->quantity}.");
    }

    /**
     * Koreksi: set stok ke angka hasil hitung fisik. Alasan wajib diisi.
     */
    public function adjust(Request $request, ProductStock $stock, StockService $service)
    {
        $data = $request->validate([
            'actual_quantity' => ['required', 'integer', 'min:0', 'max:10000'],
            'notes' => ['required', 'string', 'max:255'],
        ], [], ['actual_quantity' => 'stok sebenarnya', 'notes' => 'alasan']);

        try {
            $movement = $service->adjustTo($stock, $data['actual_quantity'], $data['notes'], $request->user()->id);
        } catch (InsufficientStockException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', $movement
            ? $this->label($stock) . " dikoreksi menjadi {$stock->quantity}."
            : 'Stok sudah sesuai, tidak ada perubahan.');
    }

    /**
     * Riwayat keluar-masuk stok, terbaru di atas.
     */
    public function history(Request $request)
    {
        $movements = StockMovement::query()
            ->with(['productStock.product', 'productStock.size', 'creator'])
            ->when($request->produk, fn ($q, $id) => $q->whereHas('productStock', fn ($s) => $s->where('product_id', $id)))
            ->when($request->jenis, fn ($q, $type) => $q->where('type', $type))
            ->latest('created_at')
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        $products = Product::withTrashed()->orderBy('name')->get(['id', 'name']);

        return view('admin.stocks.history', compact('movements', 'products'));
    }

    private function label(ProductStock $stock): string
    {
        $stock->loadMissing('product', 'size');

        return "{$stock->product->name} {$stock->size->size_label}";
    }
}