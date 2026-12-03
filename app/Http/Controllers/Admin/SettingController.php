<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ProductStock;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class SettingController extends Controller
{
    /**
     * Semua key pengaturan yang dikelola di halaman ini.
     * Disimpan di satu tempat supaya edit() dan update() selalu sama.
     */
    private const KEYS = [
        // Pembayaran
        'bank_name', 'bank_account', 'bank_holder',
        'ewallet_dana', 'ewallet_ovo', 'ewallet_gopay', 'ewallet_shopeepay', 'ewallet_holder',
        // Kontak & pengantaran
        'store_whatsapp', 'store_address', 'delivery_area',
        // Aturan pesanan
        'payment_deadline_hours', 'max_pickup_days',
        // Stok
        'default_low_stock',
    ];

    public function edit()
    {
        // Ambil semua nilai sekaligus: ['bank_name' => 'BCA', ...]
        $settings = collect(self::KEYS)->mapWithKeys(fn ($key) => [$key => Setting::get($key)]);

        $qrisUrl = Setting::get('qris_image') ? Storage::url(Setting::get('qris_image')) : null;

        return view('admin.settings.edit', compact('settings', 'qrisUrl'));
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'bank_name' => ['nullable', 'string', 'max:50'],
            'bank_account' => ['nullable', 'string', 'max:30'],
            'bank_holder' => ['nullable', 'string', 'max:100'],
            'ewallet_dana' => ['nullable', 'string', 'max:20'],
            'ewallet_ovo' => ['nullable', 'string', 'max:20'],
            'ewallet_gopay' => ['nullable', 'string', 'max:20'],
            'ewallet_shopeepay' => ['nullable', 'string', 'max:20'],
            'ewallet_holder' => ['nullable', 'string', 'max:100'],
            'store_whatsapp' => ['required', 'regex:/^(\+62|62|0)8[0-9]{7,12}$/'],
            'store_address' => ['nullable', 'string', 'max:255'],
            'delivery_area' => ['nullable', 'string', 'max:255'],
            'payment_deadline_hours' => ['required', 'integer', 'min:1', 'max:168'],
            'max_pickup_days' => ['required', 'integer', 'min:1', 'max:14'],
            'default_low_stock' => ['required', 'integer', 'min:0', 'max:100'],
            'qris_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ], [
            'store_whatsapp.regex' => 'Nomor WhatsApp toko tidak valid. Contoh: 081234567890.',
        ], [
            'store_whatsapp' => 'nomor WhatsApp toko',
            'payment_deadline_hours' => 'batas waktu bayar',
            'max_pickup_days' => 'maksimal hari ambil ke supplier',
            'default_low_stock' => 'batas stok menipis',
            'qris_image' => 'gambar QRIS',
        ]);

        // Samakan format nomor WA dengan nomor pelanggan (628xx)
        $data['store_whatsapp'] = User::normalizePhone($data['store_whatsapp']);

        // Rekening & e-wallet: buang spasi/strip supaya rapi
        foreach (['bank_account', 'ewallet_dana', 'ewallet_ovo', 'ewallet_gopay', 'ewallet_shopeepay'] as $key) {
            $data[$key] = $data[$key] ? preg_replace('/[\s\-]/', '', $data[$key]) : null;
        }

        // Simpan semua key teks
        foreach (self::KEYS as $key) {
            Setting::set($key, $data[$key] ?? null);
        }

        // Gambar QRIS: ganti file lama jika upload baru
        if ($request->hasFile('qris_image')) {
            if ($old = Setting::get('qris_image')) {
                Storage::disk('public')->delete($old);
            }
            Setting::set('qris_image', $request->file('qris_image')->store('settings', 'public'));
        } elseif ($request->boolean('remove_qris')) {
            if ($old = Setting::get('qris_image')) {
                Storage::disk('public')->delete($old);
            }
            Setting::set('qris_image', null);
        }

        // Opsional: terapkan batas menipis baru ke SEMUA stok yang sudah ada
        if ($request->boolean('apply_low_stock_all')) {
            ProductStock::query()->update(['low_stock_threshold' => $data['default_low_stock']]);
        }

        return back()->with('success', 'Pengaturan toko disimpan.');
    }
}