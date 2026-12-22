<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Baby Corner - Pakaian Bayi Katun Organik')</title>
    
    <!-- Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200" rel="stylesheet">
    
    <!-- Tailwind CSS Script -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script id="tailwind-config">
        tailwind.config = {
            darkMode: "class",
            theme: {
                extend: {
                    colors: {
                        "secondary-fixed-dim": "#97d4ae",
                        "background": "#f9f9ff",
                        "surface-tint": "#216586",
                        "on-error-container": "#93000a",
                        "on-secondary-fixed": "#002111",
                        "on-background": "#111c2c",
                        "outline-variant": "#c0c7ce",
                        "outline": "#71787e",
                        "surface-container-lowest": "#ffffff",
                        "on-secondary-container": "#356f50",
                        "on-tertiary-fixed-variant": "#6b3a25",
                        "surface-container-high": "#dee8ff",
                        "secondary": "#2f694a",
                        "surface-variant": "#d8e3fa",
                        "secondary-fixed": "#b2f1c8",
                        "primary-fixed-dim": "#92cef3",
                        "on-tertiary": "#ffffff",
                        "secondary-container": "#b2f1c8",
                        "on-secondary": "#ffffff",
                        "on-surface-variant": "#40484d",
                        "inverse-primary": "#92cef3",
                        "surface-container": "#e7eeff",
                        "on-primary-fixed-variant": "#004c6a",
                        "error": "#ba1a1a",
                        "on-surface": "#111c2c",
                        "on-secondary-fixed-variant": "#125134",
                        "inverse-surface": "#263142",
                        "surface-bright": "#f9f9ff",
                        "primary": "#216586",
                        "on-error": "#ffffff",
                        "surface": "#f9f9ff",
                        "tertiary-container": "#d18f75",
                        "tertiary-fixed": "#ffdbce",
                        "on-tertiary-fixed": "#351001",
                        "on-primary-container": "#003a52",
                        "surface-container-low": "#f0f3ff",
                        "surface-dim": "#cfdaf1",
                        "surface-container-highest": "#d8e3fa",
                        "primary-fixed": "#c5e7ff",
                        "inverse-on-surface": "#ebf1ff",
                        "on-tertiary-container": "#562916",
                        "tertiary": "#87503a",
                        "tertiary-fixed-dim": "#feb69a",
                        "error-container": "#ffdad6",
                        "primary-container": "#6aa6ca",
                        "on-primary": "#ffffff",
                        "on-primary-fixed": "#001e2d"
                    },
                    fontFamily: {
                        "body-md": ["Plus Jakarta Sans"],
                        "headline-md": ["Plus Jakarta Sans"],
                        "headline-lg": ["Plus Jakarta Sans"],
                        "title-md": ["Plus Jakarta Sans"],
                        "label-md": ["Plus Jakarta Sans"],
                        "label-sm": ["Plus Jakarta Sans"]
                    }
                }
            }
        }
    </script>
    
    <!-- Alpine.js -->
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.3/dist/cdn.min.js"></script>

    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; overscroll-behavior: none; }
        ::-webkit-scrollbar { display: none; }
    </style>
    @stack('styles')
</head>
<body class="bg-background text-on-surface antialiased min-h-screen flex flex-col justify-between">

    <!-- HEADER / NAVBAR -->
    <header class="fixed top-0 left-0 right-0 z-50 bg-surface/90 backdrop-blur-xl shadow-[0_1px_8px_rgba(0,0,0,0.04)]">
        <div class="h-20 max-w-[1280px] mx-auto px-4 lg:px-8 flex items-center justify-between gap-4">
            
            <!-- Left: Brand Logo & Links -->
            <div class="flex items-center gap-6 sm:gap-8">
                <a class="flex items-center gap-2 shrink-0" href="{{ route('dashboard') }}">
                    <span class="font-bold text-lg text-on-surface tracking-tight">Baby Corner</span>
                </a>
                <nav class="hidden md:flex items-center gap-6">
                    <a href="{{ route('dashboard') }}" class="text-xs font-semibold {{ request()->routeIs('dashboard') ? 'text-primary' : 'text-on-surface-variant hover:text-on-surface' }} transition-colors">
                        Beranda
                    </a>
                    <a href="{{ route('produk.index') }}" class="text-xs font-semibold {{ request()->routeIs('produk.*') ? 'text-primary' : 'text-on-surface-variant hover:text-on-surface' }} transition-colors">
                        Katalog Produk
                    </a>
                    <a href="{{ route('panduan.ukuran') }}" class="text-xs font-semibold {{ request()->routeIs('panduan.ukuran') ? 'text-primary' : 'text-on-surface-variant hover:text-on-surface' }} transition-colors">
                        Panduan Ukuran
                    </a>
                    @auth
                        <a href="{{ route('riwayat.index') }}" class="text-xs font-semibold {{ request()->routeIs('riwayat.*') ? 'text-primary' : 'text-on-surface-variant hover:text-on-surface' }} transition-colors">
                            Riwayat Pembelian
                        </a>
                    @endauth
                </nav>
            </div>

            <!-- Right: Action Slots & User Profile -->
            <div class="flex items-center gap-2 sm:gap-3">
                
                {{-- Slot FRI-16: Tombol WhatsApp --}}
                @if(\App\Support\WhatsApp::number())
                    <div class="relative">
                        <a href="{{ wa_link() }}" 
                           target="_blank" 
                           rel="noopener noreferrer" 
                           aria-label="Hubungi kami lewat WhatsApp"
                           class="w-9 h-9 rounded-full bg-surface-container-low hover:bg-emerald-50 text-on-surface-variant hover:text-emerald-600 flex items-center justify-center transition-colors shadow-xs" 
                           title="Hubungi kami lewat WhatsApp">
                            <span class="material-symbols-outlined text-lg">chat</span>
                        </a>
                    </div>
                @endif

                <!-- Keranjang Belanja (FRI-03) -->
                <div class="relative">
                    <a href="{{ route('keranjang.index') }}" class="w-9 h-9 rounded-full bg-surface-container-low hover:bg-surface-container text-on-surface-variant hover:text-primary flex items-center justify-center transition-colors shadow-xs relative" title="Keranjang Belanja">
                        <span class="material-symbols-outlined text-lg">shopping_bag</span>
                        @if(!empty($cartItemCount) && $cartItemCount > 0)
                            <span id="nav-cart-badge" class="absolute -top-1 -right-1 min-w-[18px] h-[18px] rounded-full bg-primary text-white text-[10px] font-bold flex items-center justify-center px-1 shadow-xs">
                                {{ $cartItemCount }}
                            </span>
                        @endif
                    </a>
                </div>

                <!-- User Profile & Dropdown Navigation -->
                <div class="relative" x-data="{ open: false }" @click.outside="open = false">
                    @php
                        $userName = Auth::user()->name ?? 'User';
                        $words = explode(' ', trim($userName));
                        $initials = '';
                        if (count($words) >= 2) {
                            $initials = strtoupper(substr($words[0], 0, 1) . substr($words[1], 0, 1));
                        } else {
                            $initials = strtoupper(substr($userName, 0, 2));
                        }
                    @endphp

                    <button @click="open = !open" type="button" class="flex items-center gap-2 pl-1 sm:pl-2 py-1 rounded-full hover:bg-surface-container-low transition-colors cursor-pointer" title="Profil & Data Bayi">
                        <div class="hidden sm:flex flex-col text-right">
                            <span class="text-xs font-semibold text-on-surface leading-tight max-w-[120px] truncate">
                                {{ $userName }}
                            </span>
                        </div>
                        <div class="relative w-9 h-9 shrink-0">
                            <div class="w-9 h-9 rounded-full bg-primary flex items-center justify-center text-on-primary font-bold text-xs shadow-sm overflow-hidden">
                                @if(!empty(Auth::user()->photo))
                                    <img src="{{ asset('storage/' . Auth::user()->photo) }}" alt="Foto" class="w-full h-full object-cover" />
                                @else
                                    {{ $initials }}
                                @endif
                            </div>
                            @if(!empty($hasBabyReminder))
                                <span id="nav-avatar-baby-reminder-dot"
                                      title="Data bayi perlu diperbarui"
                                      class="absolute -top-0.5 -right-0.5 w-3 h-3 rounded-full bg-amber-500 ring-2 ring-surface"></span>
                            @endif
                        </div>
                        <span class="material-symbols-outlined text-outline text-xs hidden sm:inline transition-transform duration-200" :class="open ? 'rotate-180' : ''">expand_more</span>
                    </button>

                    <!-- Dropdown Menu -->
                    <div x-show="open" x-transition.origin.top.right class="absolute right-0 mt-2 w-56 rounded-2xl bg-surface-container-lowest border border-surface-container shadow-lg py-2 z-50" style="display: none;">
                        <div class="px-4 py-2 border-b border-surface-container">
                            <p class="text-xs font-bold text-on-surface truncate">{{ Auth::user()->name }}</p>
                            <p class="text-[11px] text-on-surface-variant truncate">{{ Auth::user()->email }}</p>
                        </div>
                        <a href="{{ route('profile.edit') }}" class="flex items-center justify-between gap-2 px-4 py-2.5 text-xs font-semibold text-on-surface hover:bg-surface-container-low transition-colors">
                            <span class="flex items-center gap-2.5">
                                <span class="material-symbols-outlined text-primary text-base">manage_accounts</span>
                                <span>Profil &amp; Data Bayi</span>
                            </span>
                            @if(!empty($hasBabyReminder))
                                <span id="nav-dropdown-baby-badge" class="px-1.5 py-0.5 rounded-full bg-amber-100 text-amber-800 text-[9px] font-bold">
                                    Perlu Update
                                </span>
                            @endif
                        </a>
                        <a href="{{ route('riwayat.index') }}" class="flex items-center justify-between gap-2 px-4 py-2.5 text-xs font-semibold text-on-surface hover:bg-surface-container-low transition-colors {{ request()->routeIs('riwayat.*', 'pesanan.lacak') ? 'text-primary bg-surface-container-low' : '' }}">
                            <span class="flex items-center gap-2.5">
                                <span class="material-symbols-outlined text-primary text-base">local_shipping</span>
                                <span>Pesanan Saya</span>
                            </span>
                            @if(!empty($activeOrderCount) && $activeOrderCount > 0)
                                <span id="nav-active-order-badge" class="inline-flex items-center justify-center min-w-[20px] h-5 px-1.5 rounded-full bg-primary text-white text-[10px] font-bold">
                                    {{ $activeOrderCount }}
                                </span>
                            @endif
                        </a>
                        <a href="{{ route('riwayat.index') }}" class="flex items-center gap-2.5 px-4 py-2.5 text-xs font-semibold text-on-surface hover:bg-surface-container-low transition-colors {{ request()->routeIs('riwayat.*') ? 'text-primary bg-surface-container-low' : '' }}">
                            <span class="material-symbols-outlined text-primary text-base">receipt_long</span>
                            <span>Riwayat Pembelian</span>
                        </a>
                        <div class="border-t border-surface-container my-1"></div>
                        <form action="{{ route('logout') }}" method="POST" class="w-full">
                            @csrf
                            <button type="submit" class="w-full flex items-center gap-2.5 px-4 py-2 text-xs font-semibold text-error hover:bg-error-container/40 transition-colors text-left cursor-pointer">
                                <span class="material-symbols-outlined text-base">logout</span>
                                <span>Keluar</span>
                            </button>
                        </form>
                    </div>
                </div>

            </div>
        </div>

        <!-- Mobile Navigation Bar Under Header -->
        <div class="md:hidden flex items-center justify-around border-t border-surface-container bg-surface/95 px-4 py-2 text-xs">
            <a href="{{ route('dashboard') }}" class="flex items-center gap-1 font-semibold {{ request()->routeIs('dashboard') ? 'text-primary' : 'text-on-surface-variant' }}">
                <span class="material-symbols-outlined text-sm">home</span>
                <span>Beranda</span>
            </a>
            <a href="{{ route('produk.index') }}" class="flex items-center gap-1 font-semibold {{ request()->routeIs('produk.*') ? 'text-primary' : 'text-on-surface-variant' }}">
                <span class="material-symbols-outlined text-sm">grid_view</span>
                <span>Katalog</span>
            </a>
            <a href="{{ route('panduan.ukuran') }}" class="flex items-center gap-1 font-semibold {{ request()->routeIs('panduan.ukuran') ? 'text-primary' : 'text-on-surface-variant' }}">
                <span class="material-symbols-outlined text-sm">straighten</span>
                <span>Panduan</span>
            </a>
            <a href="{{ route('keranjang.index') }}" class="flex items-center gap-1 font-semibold {{ request()->routeIs('keranjang.*') ? 'text-primary' : 'text-on-surface-variant' }} relative">
                <span class="material-symbols-outlined text-sm">shopping_bag</span>
                <span>Keranjang</span>
                @if(!empty($cartItemCount) && $cartItemCount > 0)
                    <span class="min-w-[16px] h-4 rounded-full bg-primary text-white text-[9px] font-bold flex items-center justify-center px-1">
                        {{ $cartItemCount }}
                    </span>
                @endif
            </a>
            @auth
                <a href="{{ route('riwayat.index') }}" class="flex items-center gap-1 font-semibold {{ request()->routeIs('riwayat.*') ? 'text-primary' : 'text-on-surface-variant' }}">
                    <span class="material-symbols-outlined text-sm">receipt_long</span>
                    <span>Riwayat</span>
                </a>
            @endauth
        </div>
    </header>

    <!-- FLASH MESSAGES -->
    <div class="w-full pt-28 md:pt-24">
        @if(session('cart_success'))
            <div class="max-w-[1280px] mx-auto px-4 lg:px-8 mb-4">
                <div class="p-4 rounded-2xl bg-secondary-container/80 border border-secondary text-on-surface text-xs font-medium flex flex-col sm:flex-row sm:items-center justify-between gap-3 shadow-xs">
                    <div class="flex items-center gap-2.5">
                        <span class="material-symbols-outlined text-secondary text-xl">shopping_cart</span>
                        <div>
                            <span class="font-bold text-secondary">Berhasil ditambahkan ke keranjang!</span>
                            <span class="text-on-surface-variant ml-1">{{ session('cart_success')['product_name'] }} ({{ session('cart_success')['variant'] }}) sebanyak {{ session('cart_success')['jumlah'] }} pcs.</span>
                        </div>
                    </div>
                    <a href="{{ route('keranjang.index') }}" class="px-4 py-2 rounded-xl bg-primary hover:bg-surface-tint text-on-primary font-bold text-xs shrink-0 text-center shadow-xs transition-all flex items-center justify-center gap-1.5">
                        <span>Lihat Keranjang</span>
                        <span class="material-symbols-outlined text-sm">arrow_forward</span>
                    </a>
                </div>
            </div>
        @endif

        @if(session('success') && !session('cart_success'))
            <div class="max-w-[1280px] mx-auto px-4 lg:px-8 mb-4">
                <div class="p-4 rounded-2xl bg-secondary-container/60 border border-secondary text-secondary text-xs font-semibold flex items-center gap-2 shadow-xs">
                    <span class="material-symbols-outlined text-base">check_circle</span>
                    <span>{{ session('success') }}</span>
                </div>
            </div>
        @endif

        @if(session('error') || $errors->any())
            <div class="max-w-[1280px] mx-auto px-4 lg:px-8 mb-4">
                <div class="p-4 rounded-2xl bg-error-container border border-error text-error text-xs font-semibold flex items-center gap-2 shadow-xs">
                    <span class="material-symbols-outlined text-base">error</span>
                    <span>{{ session('error') ?? $errors->first() }}</span>
                </div>
            </div>
        @endif
    </div>

    <!-- MAIN CONTENT -->
    <main class="w-full flex-1 bg-background flex flex-col items-center">
        @yield('content')
    </main>

    <!-- FOOTER -->
    <footer class="w-full bg-surface-container-low py-12 border-t border-surface-container mt-12">
        <div class="max-w-[1280px] mx-auto px-4 lg:px-8 grid grid-cols-1 md:grid-cols-4 gap-8">
            <div class="space-y-3">
                <span class="font-bold text-base text-on-surface tracking-tight block">Baby Corner</span>
                <p class="text-xs text-on-surface-variant leading-relaxed">
                    Pakaian bayi berbahan 100% katun organik bersertifikasi. Menghadirkan kelembutan alami dan kenyamanan bernapas untuk kulit si kecil sejak hari pertama.
                </p>
            </div>
            <div class="space-y-2">
                <h4 class="text-xs font-bold text-on-surface uppercase tracking-wider">Belanja</h4>
                <ul class="space-y-1.5 text-xs text-on-surface-variant">
                    <li><a href="{{ route('produk.index') }}" class="hover:text-on-surface transition-colors">Koleksi Bayi Baru Lahir</a></li>
                    <li><a href="{{ route('produk.index') }}" class="hover:text-on-surface transition-colors">Baju Tidur Organik</a></li>
                    <li><a href="{{ route('produk.index') }}" class="hover:text-on-surface transition-colors">Aksesoris & Topi Bayi</a></li>
                    <li><a href="{{ route('produk.index') }}" class="hover:text-on-surface transition-colors">Paket Bundling Lahiran</a></li>
                </ul>
            </div>
            <div class="space-y-2">
                <h4 class="text-xs font-bold text-on-surface uppercase tracking-wider">Bantuan</h4>
                <ul class="space-y-1.5 text-xs text-on-surface-variant">
                    <li><a href="{{ route('panduan.ukuran') }}" class="hover:text-on-surface transition-colors">Panduan Ukuran</a></li>
                    <li><a href="#" class="hover:text-on-surface transition-colors">Status Pengiriman</a></li>
                    <li><a href="#" class="hover:text-on-surface transition-colors">Kebijakan Pengembalian</a></li>
                    <li><a href="{{ \App\Support\WhatsApp::number() ? wa_link() : '#' }}" @if(\App\Support\WhatsApp::number()) target="_blank" rel="noopener noreferrer" @endif class="hover:text-on-surface transition-colors">Pusat Bantuan & FAQ</a></li>
                </ul>
            </div>
            <div class="space-y-2">
                <h4 class="text-xs font-bold text-on-surface uppercase tracking-wider">Tentang Baby Corner</h4>
                <ul class="space-y-1.5 text-xs text-on-surface-variant">
                    <li><a href="#" class="hover:text-on-surface transition-colors">Filosofi Organik</a></li>
                    <li><a href="#" class="hover:text-on-surface transition-colors">Standar & Sertifikasi</a></li>
                    <li><a href="{{ \App\Support\WhatsApp::number() ? wa_link() : '#' }}" @if(\App\Support\WhatsApp::number()) target="_blank" rel="noopener noreferrer" @endif class="hover:text-on-surface transition-colors">Hubungi Kami</a></li>
                </ul>
            </div>
        </div>
        <div class="max-w-[1280px] mx-auto px-4 lg:px-8 mt-10 pt-6 border-t border-surface-container flex flex-col sm:flex-row items-center justify-between gap-4 text-xs text-on-surface-variant">
            <p>© 2026 Baby Corner. Hak cipta dilindungi undang-undang. Dirancang dengan kelembutan untuk ibu & buah hati.</p>
            <div class="flex items-center gap-6">
                <a href="#" class="hover:text-on-surface transition-colors">Kebijakan Privasi</a>
                <a href="#" class="hover:text-on-surface transition-colors">Syarat & Ketentuan</a>
            </div>
        </div>
    </footer>

    <!-- Tombol Mengambang (Floating) WhatsApp (FRI-16) -->
    @if(\App\Support\WhatsApp::number())
        <div class="fixed bottom-20 md:bottom-6 right-4 sm:right-6 z-40">
            <a href="{{ wa_link() }}" 
               target="_blank" 
               rel="noopener noreferrer" 
               aria-label="Hubungi kami lewat WhatsApp"
               title="Hubungi kami lewat WhatsApp"
               class="flex items-center justify-center w-12 h-12 sm:w-14 sm:h-14 rounded-full bg-[#25D366] hover:bg-[#20bd5a] text-white shadow-lg hover:shadow-xl hover:scale-105 transition-all duration-200">
                <span class="material-symbols-outlined text-2xl sm:text-3xl">chat</span>
            </a>
        </div>
    @endif

    @stack('scripts')
</body>
</html>

