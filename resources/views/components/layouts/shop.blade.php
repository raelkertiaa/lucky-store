@props(['title' => null])

@php
    use App\Models\Setting;

    $waNumber = Setting::get('store_whatsapp');
    $links = [
        ['Katalog', 'catalog.index'],
        ['Pre-order', 'preorder.create'],
    ];
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ? $title . ' – ' : '' }}{{ config('app.name') }}</title>
    <meta name="description" content="Parfum berkualitas, harga bersahabat. Pesan yang ready, atau pre-order aroma yang kamu cari.">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Jost:wght@400;500&family=Bodoni+Moda:ital,opsz,wght@0,6..96,400;0,6..96,500;1,6..96,400&display=swap" rel="stylesheet">
    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-screen flex-col bg-onyx font-sans text-ivory antialiased" x-data="{ menuOpen: false }">

    <header class="border-b border-charcoal-line">
        <div class="mx-auto flex h-16 max-w-6xl items-center gap-8 px-5">
            <a href="{{ route('home') }}" class="shrink-0" aria-label="Lucky Store, ke beranda">
                <img src="{{ asset('images/logo-luckystore-dark.png') }}" alt="Lucky Store" class="h-8 w-auto">
            </a>

            <nav class="hidden items-center gap-7 text-[15px] md:flex">
                @foreach ($links as [$label, $route])
                    @if (Route::has($route))
                        <a href="{{ route($route) }}"
                           class="{{ request()->routeIs($route) ? 'text-gold' : 'text-silver hover:text-ivory' }}">{{ $label }}</a>
                    @endif
                @endforeach
            </nav>

            <div class="ml-auto flex items-center gap-6 text-[15px]">
               @if (Route::has('cart.index'))
                @php $cartCount = auth()->check() ? auth()->user()->cartItems()->sum('quantity') : 0; @endphp
                  <a href="{{ route('cart.index') }}" class="text-silver hover:text-ivory">
                     Keranjang @if ($cartCount) <span class="text-gold">({{ $cartCount }})</span> @endif
                     </a>
                @endif

                @auth
                    <div class="relative hidden md:block" x-data="{ open: false }">
                        <button @click="open = !open" class="text-silver hover:text-ivory">
                            {{ str(auth()->user()->name)->words(1, '') }}
                        </button>
                        <div x-show="open" x-cloak @click.outside="open = false"
                             class="absolute right-0 z-50 mt-3 w-48 border border-charcoal-line bg-charcoal py-2 text-sm">
                            @if (auth()->user()->isAdmin())
                                <a href="{{ route('admin.dashboard') }}" class="block px-4 py-2 text-gold hover:bg-charcoal-light">Panel admin</a>
                            @endif
                            @if (Route::has('orders.index'))
                                <a href="{{ route('orders.index') }}" class="block px-4 py-2 hover:bg-charcoal-light">Pesanan saya</a>
                            @endif
                            <a href="{{ route('profile.edit') }}" class="block px-4 py-2 hover:bg-charcoal-light">Profil</a>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button class="block w-full px-4 py-2 text-left text-silver hover:bg-charcoal-light">Keluar</button>
                            </form>
                        </div>
                    </div>
                @else
                    <a href="{{ route('login') }}" class="hidden text-silver hover:text-ivory md:inline">Masuk</a>
                @endauth

                <button @click="menuOpen = !menuOpen" class="text-silver md:hidden" :aria-expanded="menuOpen">Menu</button>
            </div>
        </div>

        {{-- Menu HP --}}
        <div x-show="menuOpen" x-cloak class="border-t border-charcoal-line px-5 py-4 text-[15px] md:hidden">
            @foreach ($links as [$label, $route])
                @if (Route::has($route))
                    <a href="{{ route($route) }}" class="block py-2 text-silver">{{ $label }}</a>
                @endif
            @endforeach
            @auth
                @if (auth()->user()->isAdmin())
                    <a href="{{ route('admin.dashboard') }}" class="block py-2 text-gold">Panel admin</a>
                @endif
                <a href="{{ route('profile.edit') }}" class="block py-2 text-silver">Profil</a>
                <form method="POST" action="{{ route('logout') }}">@csrf<button class="py-2 text-silver">Keluar</button></form>
            @else
                <a href="{{ route('login') }}" class="block py-2 text-silver">Masuk</a>
                <a href="{{ route('register') }}" class="block py-2 text-gold">Daftar</a>
            @endauth
        </div>
    </header>

    @if (session('success') || session('error'))
        <div class="mx-auto mt-6 w-full max-w-6xl px-5">
            <p class="border-l-2 py-2 pl-4 text-sm {{ session('success') ? 'border-gold text-gold-light' : 'border-red-400 text-red-300' }}">
                {{ session('success') ?? session('error') }}
            </p>
        </div>
    @endif

    <main class="flex-1">{{ $slot }}</main>

    <footer class="mt-24 border-t border-charcoal-line">
        <div class="mx-auto flex max-w-6xl flex-col gap-8 px-5 py-12 sm:flex-row sm:justify-between">
            <div>
                <img src="{{ asset('images/logo-luckystore-dark.png') }}" alt="Lucky Store" class="h-9 w-auto">
                <p class="mt-4 max-w-xs font-serif text-lg italic text-silver">Parfum berkualitas, harga bersahabat.</p>
            </div>
            <div class="max-w-xs text-sm leading-relaxed text-silver">
                <p>Diantar langsung oleh owner, tanpa ongkir, untuk area {{ Setting::get('delivery_area') ?: 'sekitar toko' }}.</p>
                @if ($waNumber)
                    <a href="https://wa.me/{{ $waNumber }}" target="_blank" rel="noopener"
                       class="mt-4 inline-block border-b border-gold pb-0.5 text-ivory hover:text-gold">Tanya lewat WhatsApp</a>
                @endif
            </div>
        </div>
        <p class="border-t border-charcoal-line py-5 text-center text-xs text-muted">&copy; {{ date('Y') }} Lucky Official Store</p>
    </footer>
</body>
</html>