<x-layouts.admin title="Pengaturan Toko">
    <form method="POST" action="{{ route('admin.settings.update') }}" enctype="multipart/form-data"
          class="max-w-4xl space-y-6">
        @csrf
        @method('PUT')

        {{-- ===== 1. Pembayaran ===== --}}
        <section class="rounded-xl border border-gray-200 bg-white p-6">
            <h2 class="font-semibold text-gray-900">Pembayaran</h2>
            <p class="mb-4 text-sm text-gray-500">Ditampilkan di halaman tagihan dan pesan WhatsApp ke pelanggan. Kosongkan yang tidak dipakai.</p>

            <p class="mb-2 text-sm font-medium text-gray-700">Transfer bank</p>
            <div class="grid gap-4 sm:grid-cols-3">
                <x-admin.input label="Nama bank" name="bank_name" :value="$settings['bank_name']" placeholder="BCA" />
                <x-admin.input label="No. rekening" name="bank_account" :value="$settings['bank_account']" inputmode="numeric" />
                <x-admin.input label="Atas nama" name="bank_holder" :value="$settings['bank_holder']" />
            </div>

            <p class="mb-2 mt-6 text-sm font-medium text-gray-700">E-wallet</p>
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <x-admin.input label="DANA" name="ewallet_dana" :value="$settings['ewallet_dana']" inputmode="numeric" placeholder="08…" />
                <x-admin.input label="OVO" name="ewallet_ovo" :value="$settings['ewallet_ovo']" inputmode="numeric" placeholder="08…" />
                <x-admin.input label="GoPay" name="ewallet_gopay" :value="$settings['ewallet_gopay']" inputmode="numeric" placeholder="08…" />
                <x-admin.input label="ShopeePay" name="ewallet_shopeepay" :value="$settings['ewallet_shopeepay']" inputmode="numeric" placeholder="08…" />
            </div>
            <div class="mt-4 sm:w-1/2">
                <x-admin.input label="Atas nama (e-wallet)" name="ewallet_holder" :value="$settings['ewallet_holder']" />
            </div>

            {{-- QRIS dengan preview --}}
            <div class="mt-6 grid gap-4 sm:grid-cols-[180px_1fr]" x-data="{ preview: @js($qrisUrl) }">
                <div class="flex aspect-square items-center justify-center overflow-hidden rounded-lg border border-dashed border-gray-300 bg-gray-50">
                    <template x-if="preview"><img :src="preview" alt="QRIS" class="h-full w-full object-contain"></template>
                    <template x-if="!preview"><span class="text-xs text-gray-400">Belum ada QRIS</span></template>
                </div>
                <div>
                    <p class="mb-2 text-sm font-medium text-gray-700">Gambar QRIS</p>
                    <input type="file" name="qris_image" accept="image/jpeg,image/png,image/webp"
                           @change="preview = $event.target.files[0] ? URL.createObjectURL($event.target.files[0]) : preview"
                           class="block w-full text-sm text-gray-600 file:mr-3 file:rounded-lg file:border-0 file:bg-gold/15 file:px-3 file:py-2 file:text-sm file:font-medium file:text-gold-dark hover:file:bg-gold/25">
                    <p class="mt-1 text-xs text-gray-500">Screenshot/foto QRIS statis toko. JPG/PNG, maks 2 MB.</p>
                    @error('qris_image') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                    @if ($qrisUrl)
                        <label class="mt-3 flex items-center gap-2 text-sm text-red-600">
                            <input type="checkbox" name="remove_qris" value="1" class="rounded border-gray-300 text-red-600 focus:ring-red-500">
                            Hapus QRIS
                        </label>
                    @endif
                </div>
            </div>
        </section>

        {{-- ===== 2. Kontak & pengantaran ===== --}}
        <section class="rounded-xl border border-gray-200 bg-white p-6">
            <h2 class="font-semibold text-gray-900">Kontak & Pengantaran</h2>
            <p class="mb-4 text-sm text-gray-500">Nomor ini juga dipakai sebagai pengirim notifikasi WhatsApp (Fonnte) di Task 6.</p>

            <div class="grid gap-4 sm:grid-cols-2">
                <x-admin.input label="No. WhatsApp toko" name="store_whatsapp" :value="$settings['store_whatsapp']"
                               inputmode="numeric" required />
                <x-admin.input label="Area pengantaran" name="delivery_area" :value="$settings['delivery_area']"
                               placeholder="Sekitar kecamatan …" hint="Ditampilkan ke pelanggan saat checkout." />
            </div>
            <div class="mt-4">
                <x-admin.input label="Alamat toko (opsional)" name="store_address" :value="$settings['store_address']" />
            </div>
        </section>

        {{-- ===== 3. Aturan pesanan ===== --}}
        <section class="rounded-xl border border-gray-200 bg-white p-6">
            <h2 class="mb-4 font-semibold text-gray-900">Aturan Pesanan</h2>
            <div class="grid gap-4 sm:grid-cols-2">
                <x-admin.input label="Batas waktu bayar (jam)" name="payment_deadline_hours" type="number" min="1" max="168"
                               :value="$settings['payment_deadline_hours']" required
                               hint="Lewat batas ini, pesanan yang belum dibayar dibatalkan otomatis." />
                <x-admin.input label="Maksimal hari ambil ke supplier" name="max_pickup_days" type="number" min="1" max="14"
                               :value="$settings['max_pickup_days']" required
                               hint="Ditampilkan sebagai estimasi pesanan Pre-Order (H+…)." />
            </div>
        </section>

        {{-- ===== 4. Stok ===== --}}
        <section class="rounded-xl border border-gray-200 bg-white p-6">
            <h2 class="mb-4 font-semibold text-gray-900">Stok</h2>
            <div class="sm:w-1/2">
                <x-admin.input label="Batas stok menipis" name="default_low_stock" type="number" min="0" max="100"
                               :value="$settings['default_low_stock']" required
                               hint="Stok ≤ angka ini ditandai kuning (menipis)." />
            </div>
            <label class="mt-3 flex items-center gap-2 text-sm text-gray-700">
                <input type="checkbox" name="apply_low_stock_all" value="1" class="rounded border-gray-300 text-gold focus:ring-gold">
                Terapkan juga ke semua stok yang sudah ada
            </label>
        </section>

        <div class="flex justify-end">
            <button class="rounded-lg bg-gold px-6 py-2.5 text-sm font-semibold text-gold-ink hover:bg-gold-light">Simpan pengaturan</button>
        </div>
    </form>
</x-layouts.admin>