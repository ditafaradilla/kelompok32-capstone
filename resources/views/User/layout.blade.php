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
    <x-ui::theme />
</head>
<body class="bg-background text-on-surface antialiased min-h-screen flex flex-col justify-between">

    <x-ui::navbar :cart-item-count="$cartItemCount ?? 0" :active-order-count="$activeOrderCount ?? 0" :has-baby-reminder="$hasBabyReminder ?? false"
                  :categories="$navCategories ?? []" :sizes="$navSizes ?? []" :counts="$navCounts ?? []" />

    <!-- FLASH MESSAGES -->
    <div class="w-full {{ request()->routeIs('dashboard') && !session()->hasAny(['success', 'cart_success', 'error', 'warning', 'info']) && !$errors->any() ? '' : 'pt-20' }}">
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
        <div class="max-w-[1280px] mx-auto px-4 lg:px-8 grid grid-cols-1 md:grid-cols-3 gap-8">
            <div class="space-y-3">
                <span class="font-bold text-base text-on-surface block">Baby Corner</span>
                <p class="text-xs text-on-surface-variant leading-relaxed">Jumper, piyama, setelan, dan romper katun untuk bayi.</p>
            </div>
            <div class="space-y-2">
                <h4 class="text-xs font-bold text-on-surface">Belanja</h4>
                <ul class="space-y-2 text-xs text-on-surface-variant">
                    @foreach(\App\Models\Product::CATEGORIES as $kategori)
                        <li><a href="{{ route('produk.index', ['category' => $kategori]) }}" class="hover:text-on-surface transition-colors">{{ $kategori }}</a></li>
                    @endforeach
                </ul>
            </div>
            <div class="space-y-2">
                <h4 class="text-xs font-bold text-on-surface">Bantuan</h4>
                <ul class="space-y-2 text-xs text-on-surface-variant">
                    <li><a href="{{ route('panduan.ukuran') }}" class="hover:text-on-surface transition-colors">Panduan ukuran</a></li>
                    <li><a href="{{ route('riwayat.index') }}" class="hover:text-on-surface transition-colors">Status pesanan</a></li>
                    @if(\App\Support\WhatsApp::number())
                        <li><a href="{{ wa_link() }}" target="_blank" rel="noopener noreferrer" class="hover:text-on-surface transition-colors">Hubungi kami</a></li>
                    @endif
                </ul>
            </div>
        </div>
        <div class="max-w-[1280px] mx-auto px-4 lg:px-8 mt-10 pt-6 border-t border-surface-container text-xs text-on-surface-variant">
            <p>© 2026 Baby Corner</p>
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
               class="flex items-center justify-center w-12 h-12 sm:w-14 sm:h-14 rounded-full bg-[#25D366] hover:bg-[#20bd5a] text-white shadow-lg transition-colors duration-200">
                <span class="material-symbols-outlined text-2xl sm:text-3xl">chat</span>
            </a>
        </div>
    @endif

    @stack('scripts')
</body>
</html>

