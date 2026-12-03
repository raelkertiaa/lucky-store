<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ProductController extends Controller
{
    /**
     * GET /admin/produk : daftar produk + pencarian + filter.
     * Contoh URL: /admin/produk?q=black&kategori=3&status=aktif
     */
    public function index(Request $request)
    {
        $products = Product::query()
            ->with('category')                    // ambil kategori sekalian (hindari query berulang)
            ->withSum('stocks', 'quantity')       // total stok semua ukuran → kolom stocks_sum_quantity
            // when(kondisi, fungsi): filter hanya dipasang jika parameternya diisi
            ->when($request->q, fn ($query, $q) => $query->where('name', 'like', "%{$q}%"))
            ->when($request->kategori, fn ($query, $id) => $query->where('category_id', $id))
            ->when($request->status === 'aktif', fn ($query) => $query->where('is_active', true))
            ->when($request->status === 'nonaktif', fn ($query) => $query->where('is_active', false))
            ->orderBy('sort_order')
            ->orderBy('name')
            ->paginate(10)                        // 10 produk per halaman
            ->withQueryString();                  // filter tetap terbawa saat pindah halaman

        $categories = Category::orderBy('name')->get();

        return view('admin.products.index', compact('products', 'categories'));
    }

    public function create()
    {
        return view('admin.products.form', [
            'product' => new Product(['is_active' => true]),
            'categories' => Category::orderBy('name')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);

        // Simpan file jika di-upload. store() mengembalikan path, misal "products/abc123.jpg"
        if ($request->hasFile('image')) {
            $data['image_path'] = $request->file('image')->store('products', 'public');
        }
        if ($request->hasFile('promo_image')) {
            $data['promo_image_path'] = $request->file('promo_image')->store('promos', 'public');
        }

        $product = Product::create($data);   // stok 0 untuk tiap ukuran dibuat otomatis (event di Model)

        return redirect()->route('admin.products.index')
            ->with('success', "Produk \"{$product->name}\" ditambahkan. Atur stoknya di menu Stok.");
    }

    public function edit(Product $product)
    {
        return view('admin.products.form', [
            'product' => $product,
            'categories' => Category::orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, Product $product)
    {
        $data = $this->validated($request, $product);

        // Ganti foto: hapus file lama supaya storage tidak penuh file sampah
        if ($request->hasFile('image')) {
            $this->deleteFile($product->image_path);
            $data['image_path'] = $request->file('image')->store('products', 'public');
        }

        if ($request->hasFile('promo_image')) {
            $this->deleteFile($product->promo_image_path);
            $data['promo_image_path'] = $request->file('promo_image')->store('promos', 'public');
        } elseif ($request->boolean('remove_promo_image')) {
            // Centang "hapus poster" tanpa upload baru
            $this->deleteFile($product->promo_image_path);
            $data['promo_image_path'] = null;
            $data['is_featured_banner'] = false;   // tanpa poster tidak bisa jadi banner
        }

        $product->update($data);

        return redirect()->route('admin.products.index')->with('success', 'Produk diperbarui.');
    }

    /**
     * DELETE: soft delete. Gambar TIDAK dihapus, karena produk masih
     * bisa muncul di riwayat pesanan lama.
     */
    public function destroy(Product $product)
    {
        $product->delete();

        return back()->with('success', "Produk \"{$product->name}\" dihapus.");
    }

    // PATCH /admin/produk/{id}/toggle : aktif ⇄ nonaktif
    public function toggle(Product $product)
    {
        $product->update(['is_active' => ! $product->is_active]);

        return back()->with('success', $product->name . ($product->is_active ? ' diaktifkan.' : ' dinonaktifkan.'));
    }

    // ===== Fungsi bantu (private = hanya dipakai di controller ini) =====

    private function validated(Request $request, ?Product $product = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'category_id' => ['required', 'exists:categories,id'],
            'description' => ['nullable', 'string', 'max:2000'],
            // image = harus gambar; max dalam KB (2048 KB = 2 MB)
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'promo_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ], [], [
            'name' => 'nama produk',
            'category_id' => 'kategori',
            'image' => 'foto produk',
            'promo_image' => 'poster promo',
        ]);

        // File tidak disimpan lewat $data (ditangani terpisah di store/update)
        unset($data['image'], $data['promo_image']);

        $data['is_best_seller'] = $request->boolean('is_best_seller');
        $data['is_active'] = $request->boolean('is_active');
        $data['sort_order'] ??= 0;

        // Banner hanya boleh jika ada poster (baru di-upload atau sudah ada sebelumnya)
        $hasPoster = $request->hasFile('promo_image') || ($product?->promo_image_path && ! $request->boolean('remove_promo_image'));
        $data['is_featured_banner'] = $request->boolean('is_featured_banner') && $hasPoster;

        return $data;
    }

    private function deleteFile(?string $path): void
    {
        if ($path && Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
        }
    }
}