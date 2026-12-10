<?php

namespace App\Http\Controllers;

use App\Models\CartItem;
use App\Models\Product;
use App\Models\ProductSize;
use App\Models\ProductStock;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CartController extends Controller
{
    private const MAX_QTY = 20;

    public function index(Request $request)
    {
        $items = $request->user()->cartItems()
            ->with(['product', 'size'])
            ->latest()
            ->get();

        // Pisahkan jadi dua kelompok
        [$ready, $preorder] = $items->partition(fn ($item) => $item->type === 'ready');

        return view('shop.cart.index', [
            'ready' => $ready,
            'preorder' => $preorder,
            'readyTotal' => $ready->sum(fn ($i) => $i->subtotal()),
            'preorderTotal' => $preorder->sum(fn ($i) => $i->subtotal()),
        ]);
    }

    /**
     * Dari halaman detail produk.
     * Server menentukan sendiri berapa yang ready dan berapa yang pre-order.
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            'product_id' => ['required', Rule::exists('products', 'id')->where('is_active', true)->whereNull('deleted_at')],
            'product_size_id' => ['required', Rule::exists('product_sizes', 'id')->where('is_active', true)],
            'quantity' => ['required', 'integer', 'min:1', 'max:' . self::MAX_QTY],
        ]);

        $product = Product::findOrFail($data['product_id']);
        $size = ProductSize::findOrFail($data['product_size_id']);
        $user = $request->user();

        // Stok tersedia dikurangi yang sudah ada di keranjang ready pelanggan ini
        $stock = (int) ProductStock::where('product_id', $product->id)
            ->where('product_size_id', $size->id)->value('quantity');
        $alreadyInCart = (int) $user->cartItems()->where('type', 'ready')
            ->where('product_id', $product->id)->where('product_size_id', $size->id)->sum('quantity');

        $readyQty = max(0, min($data['quantity'], $stock - $alreadyInCart));
        $preorderQty = $data['quantity'] - $readyQty;

        if ($readyQty > 0) {
            $this->addItem($user, 'ready', $product->id, $product->name, $size->id, $readyQty);
        }
        if ($preorderQty > 0) {
            $this->addItem($user, 'preorder', $product->id, $product->name, $size->id, $preorderQty);
        }

        $label = "{$product->name} {$size->size_label}";
        $message = match (true) {
            $preorderQty === 0 => "{$label} × {$readyQty} masuk keranjang.",
            $readyQty === 0 => "{$label} × {$preorderQty} masuk keranjang sebagai pre-order.",
            default => "{$label}: {$readyQty} ready, {$preorderQty} sisanya pre-order karena stok terbatas.",
        };

        return redirect()->route('cart.index')->with('success', $message);
    }

    /** Form pre-order aroma bebas. */
    public function createPreorder(Request $request)
    {
        return view('shop.preorder.create', [
            'sizes' => ProductSize::active()->get(),
            'aroma' => $request->query('aroma'),
        ]);
    }

    public function storePreorder(Request $request)
    {
        $data = $request->validate([
            'aroma_name' => ['required', 'string', 'min:2', 'max:150'],
            'product_size_id' => ['required', Rule::exists('product_sizes', 'id')->where('is_active', true)],
            'quantity' => ['required', 'integer', 'min:1', 'max:' . self::MAX_QTY],
            'notes' => ['nullable', 'string', 'max:255'],
        ], [], ['aroma_name' => 'nama aroma', 'product_size_id' => 'ukuran', 'quantity' => 'jumlah', 'notes' => 'catatan']);

        $this->addItem($request->user(), 'preorder', null, trim($data['aroma_name']),
            $data['product_size_id'], $data['quantity'], $data['notes'] ?? null);

        return redirect()->route('cart.index')
            ->with('success', "Pre-order \"{$data['aroma_name']}\" masuk keranjang. Tambah aroma lain atau lanjut checkout.");
    }

    public function update(Request $request, CartItem $item)
    {
        abort_unless($item->user_id === $request->user()->id, 403);

        $data = $request->validate(['quantity' => ['required', 'integer', 'min:1', 'max:' . self::MAX_QTY]]);

        // Item ready tidak boleh melebihi stok
        if ($item->type === 'ready' && $data['quantity'] > $item->availableStock()) {
            return back()->with('error', "Stok {$item->aroma_name} {$item->size->size_label} tinggal {$item->availableStock()}.");
        }

        $item->update($data);

        return back();
    }

    public function destroy(Request $request, CartItem $item)
    {
        abort_unless($item->user_id === $request->user()->id, 403);

        $item->delete();

        return back()->with('success', "{$item->aroma_name} dihapus dari keranjang.");
    }

    /**
     * Tambah item; jika item yang sama sudah ada, jumlahnya digabung.
     */
    private function addItem(User $user, string $type, ?int $productId, string $aroma,
                             int $sizeId, int $qty, ?string $notes = null): void
    {
        $item = $user->cartItems()->firstOrNew([
            'type' => $type,
            'product_id' => $productId,
            'aroma_name' => $aroma,
            'product_size_id' => $sizeId,
        ]);

        $item->quantity = min(self::MAX_QTY, ($item->quantity ?? 0) + $qty);
        $item->notes = $notes ?? $item->notes;
        $item->save();
    }
}