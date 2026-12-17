<x-layouts.shop title="Profil">
    @php $user = auth()->user(); @endphp

    <section class="mx-auto max-w-2xl px-5 pt-12">
        <h1 class="font-serif text-5xl text-ivory">Profil</h1>

        {{-- ===== DATA DIRI ===== --}}
        <form method="POST" action="{{ route('profile.update') }}" class="mt-10 space-y-8">
            @csrf
            @method('PATCH')

            @if (session('status') === 'profile-updated')
                <p class="border-l-2 border-gold py-1 pl-4 text-sm text-gold-light">Profil disimpan.</p>
            @endif

            <x-field label="Nama lengkap" name="name" :value="$user->name" required autocomplete="name" />
            <x-field label="Email" name="email" type="email" :value="$user->email" required autocomplete="email"
                     hint="Notifikasi pesanan dikirim ke email ini." />
            {{-- Tampilkan dalam format 08xx supaya lebih familiar; disimpan lagi sebagai 628xx --}}
            <x-field label="No. WhatsApp" name="phone" type="tel" inputmode="numeric" required
                     :value="preg_replace('/^62/', '0', $user->phone)"
                     hint="Tagihan dan status pesanan dikirim ke nomor ini." />

            <div>
                <label for="address" class="mb-1 block text-sm font-medium text-silver">Alamat antar utama</label>
                <textarea id="address" name="address" rows="3" placeholder="Nama jalan, nomor rumah, patokan"
                          class="block w-full rounded-lg border-charcoal-line bg-charcoal-light text-ivory placeholder:text-silver/40 focus:border-gold focus:ring-gold">{{ old('address', $user->address) }}</textarea>
                <p class="mt-1 text-xs text-silver/70">Otomatis terisi saat checkout.</p>
                @error('address') <p class="mt-1 text-sm text-red-400">{{ $message }}</p> @enderror
            </div>

            <button class="bg-gold px-6 py-3 text-[15px] font-medium text-gold-ink hover:bg-gold-light">Simpan profil</button>
        </form>

        {{-- ===== GANTI PASSWORD ===== --}}
        {{-- Route password.update milik Breeze. Error-nya disimpan di "bag" terpisah bernama updatePassword --}}
        <form method="POST" action="{{ route('password.update') }}" class="mt-16 space-y-6 border-t border-charcoal-line pt-10">
            @csrf
            @method('PUT')

            <h2 class="font-serif text-2xl italic text-ivory">Ganti password</h2>

            @if (session('status') === 'password-updated')
                <p class="border-l-2 border-gold py-1 pl-4 text-sm text-gold-light">Password diganti.</p>
            @endif

            @foreach ([
                'current_password' => ['Password sekarang', 'current-password'],
                'password' => ['Password baru', 'new-password'],
                'password_confirmation' => ['Ulangi password baru', 'new-password'],
            ] as $field => [$label, $auto])
                <div>
                    <label for="{{ $field }}" class="mb-1 block text-sm font-medium text-silver">{{ $label }}</label>
                    <input id="{{ $field }}" name="{{ $field }}" type="password" autocomplete="{{ $auto }}"
                           class="block w-full rounded-lg border-charcoal-line bg-charcoal-light text-ivory focus:border-gold focus:ring-gold">
                    @if ($errors->updatePassword->has($field))
                        <p class="mt-1 text-sm text-red-400">{{ $errors->updatePassword->first($field) }}</p>
                    @endif
                </div>
            @endforeach

            <button class="border border-gold px-6 py-3 text-[15px] text-ivory hover:bg-gold hover:text-gold-ink">Ganti password</button>
        </form>
    </section>
</x-layouts.shop>