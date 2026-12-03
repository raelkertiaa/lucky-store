@php $editing = $product->exists; @endphp

<x-layouts.admin :title="$editing ? 'Edit Produk' : 'Tambah Produk'">
    <a href="{{ route('admin.products.index') }}" class="text-sm text-gray-500 hover:text-gray-700">← Kembali</a>

    {{-- enctype WAJIB untuk upload file. Tanpa ini, file tidak ikut terkirim --}}
    <form method="POST" enctype="multipart/form-data"
          action="{{ $editing ? route('admin.products.update', $product) : route('admin.products.store') }}"
          class="mt-4 grid gap-6 lg:grid-cols-3">
        @csrf
        @if ($editing) @method('PUT') @endif

        {{-- ===== Kolom kiri: data utama ===== --}}
        <div class="space-y-4 rounded-xl border border-gray-200 bg-white p-6 lg:col-span-2">
            <x-admin.input label="Nama aroma" name="name" :value="$product->name"
                           placeholder="Black Emotion" required maxlength="150" />

            <div>
                <label for="category_id" class="mb-1 block text-sm font-medium text-gray-700">Kategori</label>
                <select id="category_id" name="category_id" required
                        class="block w-full rounded-lg border-gray-300 text-sm focus:border-gold focus:ring-gold">
                    <option value="">Pilih kategori</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected(old('category_id', $product->category_id) == $category->id)>
                            {{ $category->name }}
                        </option>
                    @endforeach
                </select>
                @error('category_id') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="description" class="mb-1 block text-sm font-medium text-gray-700">Deskripsi aroma</label>
                <textarea id="description" name="description" rows="5"
                          placeholder="Perpaduan woody, leather, dan spicy yang maskulin dan tahan lama."
                          class="block w-full rounded-lg border-gray-300 text-sm focus:border-gold focus:ring-gold">{{ old('description', $product->description) }}</textarea>
                @error('description') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <x-admin.input label="Urutan tampil" name="sort_order" type="number" min="0"
                               :value="$product->sort_order" hint="Angka kecil tampil lebih dulu di katalog." />
            </div>

            <div class="space-y-2 border-t border-gray-100 pt-4">
                <label class="flex items-center gap-2 text-sm text-gray-700">
                    <input type="checkbox" name="is_active" value="1" class="rounded border-gray-300 text-gold focus:ring-gold"
                           @checked(old('is_active', $product->is_active))>
                    Aktif (tampil di katalog)
                </label>
                <label class="flex items-center gap-2 text-sm text-gray-700">
                    <input type="checkbox" name="is_best_seller" value="1" class="rounded border-gray-300 text-gold focus:ring-gold"
                           @checked(old('is_best_seller', $product->is_best_seller))>
                    Best Seller (badge emas + tampil di beranda)
                </label>
            </div>
        </div>

        {{-- ===== Kolom kanan: gambar ===== --}}
        <div class="space-y-4">

            {{-- Foto produk. x-data menyimpan URL preview --}}
            <div class="rounded-xl border border-gray-200 bg-white p-6"
                 x-data="{ preview: @js($product->image_path ? $product->image_url : null) }">
                <p class="mb-2 text-sm font-medium text-gray-700">Foto botol (katalog)</p>

                <div class="mb-3 flex aspect-square items-center justify-center overflow-hidden rounded-lg bg-charcoal">
                    <template x-if="preview">
                        <img :src="preview" alt="" class="h-full w-full object-cover">
                    </template>
                    <template x-if="!preview">
                        <span class="text-xs text-silver">Belum ada foto</span>
                    </template>
                </div>

                {{-- Saat file dipilih: buat URL sementara di browser untuk preview --}}
                <input type="file" name="image" accept="image/jpeg,image/png,image/webp"
                       @change="preview = $event.target.files[0] ? URL.createObjectURL($event.target.files[0]) : preview"
                       class="block w-full text-sm text-gray-600 file:mr-3 file:rounded-lg file:border-0 file:bg-gold/15 file:px-3 file:py-2 file:text-sm file:font-medium file:text-gold-dark hover:file:bg-gold/25">
                <p class="mt-1 text-xs text-gray-500">Persegi (1:1), JPG/PNG/WebP, maks 2 MB.</p>
                @error('image') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>

            {{-- Poster promo (opsional) --}}
            <div class="rounded-xl border border-gray-200 bg-white p-6"
                 x-data="{ preview: @js($product->promo_image_url) }">
                <p class="mb-2 text-sm font-medium text-gray-700">Poster promo <span class="font-normal text-gray-400">(opsional)</span></p>

                <template x-if="preview">
                    <img :src="preview" alt="" class="mb-3 w-full rounded-lg">
                </template>

                <input type="file" name="promo_image" accept="image/jpeg,image/png,image/webp"
                       @change="preview = $event.target.files[0] ? URL.createObjectURL($event.target.files[0]) : preview"
                       class="block w-full text-sm text-gray-600 file:mr-3 file:rounded-lg file:border-0 file:bg-gold/15 file:px-3 file:py-2 file:text-sm file:font-medium file:text-gold-dark hover:file:bg-gold/25">
                <p class="mt-1 text-xs text-gray-500">Tampil di halaman detail & banner beranda. Maks 4 MB.</p>
                @error('promo_image') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror

                <div class="mt-3 space-y-2">
                    <label class="flex items-center gap-2 text-sm text-gray-700">
                        <input type="checkbox" name="is_featured_banner" value="1" class="rounded border-gray-300 text-gold focus:ring-gold"
                               @checked(old('is_featured_banner', $product->is_featured_banner))>
                        Tampilkan di slider beranda
                    </label>
                    @if ($product->promo_image_path)
                        <label class="flex items-center gap-2 text-sm text-red-600">
                            <input type="checkbox" name="remove_promo_image" value="1" class="rounded border-gray-300 text-red-600 focus:ring-red-500">
                            Hapus poster
                        </label>
                    @endif
                </div>
            </div>

            <div class="flex gap-2">
                <a href="{{ route('admin.products.index') }}" class="flex-1 rounded-lg border border-gray-300 px-4 py-2 text-center text-sm hover:bg-gray-50">Batal</a>
                <button class="flex-1 rounded-lg bg-gold px-4 py-2 text-sm font-semibold text-gold-ink hover:bg-gold-light">
                    {{ $editing ? 'Simpan perubahan' : 'Simpan' }}
                </button>
            </div>
        </div>
    </form>
</x-layouts.admin>