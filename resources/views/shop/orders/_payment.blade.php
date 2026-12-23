@php
    use App\Models\Setting;
    use Illuminate\Support\Facades\Storage;

    $bank = Setting::get('bank_account') ? [
        'name' => Setting::get('bank_name'),
        'account' => Setting::get('bank_account'),
        'holder' => Setting::get('bank_holder'),
    ] : null;

    $ewallets = collect(['DANA' => 'ewallet_dana', 'OVO' => 'ewallet_ovo', 'GoPay' => 'ewallet_gopay', 'ShopeePay' => 'ewallet_shopeepay'])
        ->map(fn ($key) => Setting::get($key))
        ->filter();

    $qris = Setting::get('qris_image') ? Storage::url(Setting::get('qris_image')) : null;

    // Metode yang tersedia, urutan tampil
    $methods = collect([
        'qris' => $qris ? 'QRIS' : null,
        'transfer' => $bank ? 'Transfer bank' : null,
        'ewallet' => $ewallets->isNotEmpty() ? 'E-wallet' : null,
        'cod' => 'Bayar di tempat',
    ])->filter();

    $rejected = $order->latestPayment?->status === 'rejected' ? $order->latestPayment : null;
@endphp

<div class="mt-12 border-t-2 border-gold pt-8" x-data="{ method: @js(old('method', $methods->keys()->first())) }">
    <h2 class="font-serif text-3xl text-ivory">Bayar {{ rupiah($order->payable()) }}</h2>
    <p class="mt-2 text-[15px] text-silver">Sebelum {{ $order->payment_deadline?->translatedFormat('d F Y, H:i') }}. Lewat dari itu, pesanan batal otomatis.</p>

    @if ($rejected)
        <p class="mt-4 border-l-2 border-red-400 py-1 pl-4 text-sm text-red-300">
            Bukti sebelumnya ditolak: {{ $rejected->rejection_reason }}. Silakan upload ulang.
        </p>
    @endif

    {{-- Pilihan metode --}}
    <div class="mt-8 flex flex-wrap gap-x-6 gap-y-3 text-[15px]" role="tablist">
        @foreach ($methods as $key => $label)
            <button type="button" @click="method = '{{ $key }}'" class="pb-1"
                    :class="method === '{{ $key }}' ? 'border-b border-gold text-ivory' : 'text-silver hover:text-ivory'">{{ $label }}</button>
        @endforeach
    </div>

    {{-- Instruksi per metode --}}
    <div class="mt-6 text-[15px] leading-relaxed text-silver">
        @if ($qris)
            <div x-show="method === 'qris'" x-cloak>
                <p>Scan QRIS ini dari aplikasi bank atau e-wallet apa pun, lalu isi nominal <span class="text-ivory">{{ rupiah($order->payable()) }}</span>.</p>
                <img src="{{ $qris }}" alt="QRIS Lucky Store" class="mt-4 w-full max-w-[260px] rounded-xl bg-white p-2">
            </div>
        @endif

        @if ($bank)
            <div x-show="method === 'transfer'" x-cloak>
                <p>Transfer ke rekening berikut:</p>
                <p class="mt-3 font-serif text-2xl text-ivory">{{ $bank['name'] }} {{ $bank['account'] }}</p>
                <p>atas nama {{ $bank['holder'] }}</p>
            </div>
        @endif

        @if ($ewallets->isNotEmpty())
            <div x-show="method === 'ewallet'" x-cloak>
                <p>Kirim ke salah satu nomor ini{{ Setting::get('ewallet_holder') ? ', atas nama ' . Setting::get('ewallet_holder') : '' }}:</p>
                <dl class="mt-3 space-y-1">
                    @foreach ($ewallets as $name => $number)
                        <div class="flex gap-4"><dt class="w-24 text-muted">{{ $name }}</dt><dd class="text-ivory">{{ $number }}</dd></div>
                    @endforeach
                </dl>
            </div>
        @endif

        <div x-show="method === 'cod'" x-cloak>
            <p>Bayar tunai saat barang diantar. Pesanan langsung diproses.</p>
        </div>
    </div>

    {{-- Form: upload bukti (non-COD) atau konfirmasi COD --}}
    <form method="POST" action="{{ route('orders.pay', $order) }}" enctype="multipart/form-data" class="mt-8 space-y-4">
        @csrf
        <input type="hidden" name="method" :value="method">

        <div x-show="method !== 'cod'">
            <label for="proof" class="block text-[15px] text-ivory">Bukti pembayaran</label>
            <p class="text-sm text-muted">Screenshot atau foto struk. JPG, PNG, atau PDF, maks 2 MB.</p>
            <input id="proof" type="file" name="proof" accept="image/jpeg,image/png,image/webp,application/pdf"
                   class="mt-3 block w-full text-sm text-silver file:mr-4 file:border file:border-gold file:bg-transparent file:px-4 file:py-2 file:text-ivory hover:file:bg-gold hover:file:text-gold-ink">
            @error('proof') <p class="mt-2 text-sm text-red-300">{{ $message }}</p> @enderror
        </div>

        <button class="bg-gold px-8 py-3 text-[15px] font-medium text-gold-ink hover:bg-gold-light"
                x-text="method === 'cod' ? 'Pilih bayar di tempat' : 'Kirim bukti pembayaran'"></button>
    </form>
</div>