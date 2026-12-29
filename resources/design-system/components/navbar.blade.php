{{-- Navbar pelanggan bergaya kaca gelap: tautan, tombol Belanja, dan menu Katalog tiga kolom. --}}
@props(['cartItemCount' => 0, 'activeOrderCount' => 0, 'hasBabyReminder' => false, 'categories' => [], 'sizes' => [], 'counts' => []])
@php
    $photos = require resource_path('design-system/photos.php');
    $photoFor = fn ($name) => asset('images/contoh/' . $photos[collect(array_keys($photos))->first(fn ($k) => $k !== '*' && str_contains(strtolower($name), $k)) ?? '*']);
    $links = [
        ['Beranda', route('dashboard'), request()->routeIs('dashboard')],
        ['Katalog Produk', route('produk.index'), request()->routeIs('produk.*')],
        ['Panduan Ukuran', route('panduan.ukuran'), request()->routeIs('panduan.ukuran')],
        ['Riwayat Pembelian', route('riwayat.index'), request()->routeIs('riwayat.*')],
    ];
    $iconClass = 'relative flex h-10 w-10 items-center justify-center rounded-full text-white transition-colors hover:bg-white/15 cursor-pointer';
@endphp
<header id="site-nav" x-data="{ menu: null, timer: null }"
        @keydown.escape.window="menu = null" @mouseleave="timer = setTimeout(() => { if (menu === 'katalog') menu = null }, 200)" @mouseenter="clearTimeout(timer)"
        :class="menu && 'is-open'" class="site-nav fixed inset-x-0 top-0 z-50 font-ui">
    <div class="nav-bar">
        <div class="mx-auto flex h-16 max-w-[1280px] items-center justify-between gap-4 px-4 lg:px-8">
            <div class="flex items-center gap-10">
                <a href="{{ route('dashboard') }}" class="font-display text-xl font-semibold text-white">Baby Corner</a>
                <nav aria-label="Navigasi utama" class="hidden items-center gap-1 lg:flex">
                    @foreach($links as [$label, $url, $active])
                        <a href="{{ $url }}"
                           @if($label === 'Katalog Produk') @mouseenter="menu = 'katalog'" @focus="menu = 'katalog'" :aria-expanded="menu === 'katalog'" @else @mouseenter="menu = null" @endif
                           class="whitespace-nowrap rounded-full px-4 py-2 text-ui-small font-semibold transition-colors hover:bg-white/15 hover:text-white {{ $active ? 'bg-white/15 text-white' : 'text-white/75' }}">{{ $label }}</a>
                    @endforeach
                </nav>
            </div>

            <div class="flex items-center gap-1">
                <a href="{{ route('produk.index') }}" class="mr-2 hidden h-10 items-center gap-2 rounded-full bg-ui-accent px-4 text-ui-small font-semibold text-ui-foreground transition-transform hover:-translate-y-px sm:inline-flex">
                    <span class="material-symbols-outlined text-lg">storefront</span> Belanja
                </a>
                <button type="button" class="{{ $iconClass }}" aria-label="Cari produk" @click="menu = menu === 'cari' ? null : 'cari'; $nextTick(() => $refs.search?.focus())">
                    <span class="material-symbols-outlined text-xl">search</span>
                </button>
                @if(\App\Support\WhatsApp::number())
                    <a href="{{ wa_link() }}" target="_blank" rel="noopener noreferrer" aria-label="Hubungi kami lewat WhatsApp" title="Hubungi kami lewat WhatsApp" class="{{ $iconClass }} hidden sm:flex">
                        <span class="material-symbols-outlined text-xl">chat</span>
                    </a>
                @endif
                <a href="{{ route('keranjang.index') }}" class="{{ $iconClass }}" title="Keranjang Belanja">
                    <span class="material-symbols-outlined text-xl">shopping_bag</span>
                    @if(!empty($cartItemCount) && $cartItemCount > 0)
                        <span id="nav-cart-badge" class="absolute right-0 top-0 flex h-[18px] min-w-[18px] items-center justify-center rounded-full bg-ui-accent px-1 text-[10px] font-bold text-ui-foreground">
                            {{ $cartItemCount }}
                        </span>
                    @endif
                </a>
                <!-- User Profile dan Dropdown Navigation -->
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

                    <button @click="open = !open" type="button" class="flex items-center gap-2 pl-1 sm:pl-2 py-1 rounded-full hover:bg-surface-container-low transition-colors cursor-pointer" title="Profil dan Data Bayi">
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
                                <span>Profil dan Data Bayi</span>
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
                <button type="button" class="{{ $iconClass }} lg:hidden" aria-label="Buka menu" :aria-expanded="menu === 'mobile'" @click="menu = menu === 'mobile' ? null : 'mobile'">
                    <span class="material-symbols-outlined text-2xl" x-text="menu === 'mobile' ? 'close' : 'menu'">menu</span>
                </button>
            </div>
        </div>
    </div>

    {{-- Menu Katalog: kategori, kartu produk, ukuran --}}
    <div x-show="menu === 'katalog'" x-cloak x-transition.opacity.duration.250ms class="nav-panel hidden lg:block">
        <div class="mx-auto grid max-w-[1280px] grid-cols-12 gap-8 px-8 py-8 text-white">
            <ul class="col-span-2 space-y-1">
                <li><a href="{{ route('produk.index') }}" class="block rounded-full bg-white/15 px-4 py-2 text-ui-small font-semibold text-white">Semua produk</a></li>
                @foreach($categories as $category)
                    <li><a href="{{ route('produk.index', ['category' => $category]) }}" class="block rounded-full px-4 py-2 text-ui-small font-semibold text-white/65 hover:bg-white/15 hover:text-white">{{ $category }}</a></li>
                @endforeach
                <li><a href="{{ route('panduan.ukuran') }}" class="block rounded-full px-4 py-2 text-ui-small font-semibold text-white/65 hover:bg-white/15 hover:text-white">Panduan Ukuran</a></li>
            </ul>

            <ul class="col-span-7 grid auto-rows-min grid-cols-2 gap-4">
                @foreach($categories as $category)
                    <li>
                        <a href="{{ route('produk.index', ['category' => $category]) }}" class="nav-card flex items-center gap-4 rounded-ui p-3">
                            <img src="{{ $photoFor($category) }}" alt="" loading="lazy" class="h-24 w-24 shrink-0 rounded-ui-sm object-cover">
                            <span class="space-y-1">
                                <span class="block text-ui-body font-bold">{{ $category }}</span>
                                <span class="block text-ui-meta text-white/60">{{ $counts[$category] ?? 0 }} produk</span>
                            </span>
                        </a>
                    </li>
                @endforeach
            </ul>

            <div class="col-span-3 border-l border-white/10 pl-8">
                <p class="text-ui-meta text-white/55">Belanja menurut ukuran</p>
                <ul class="mt-2">
                    @foreach($sizes as $size)
                        <li>
                            <a href="{{ route('produk.index', ['size' => $size]) }}" class="flex items-center gap-3 rounded-full px-3 py-2 text-ui-small font-semibold text-white/80 transition-colors hover:bg-white/15 hover:text-white">
                                <span class="material-symbols-outlined text-lg text-white/55">straighten</span>
                                <span class="flex-1 tabular-nums">{{ $size }}</span>
                                <span class="material-symbols-outlined text-lg text-white/40">chevron_right</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>
        </div>
        <div class="pb-6 text-center">
            <a href="{{ route('produk.index') }}" class="inline-flex items-center gap-1 rounded-full border border-white/20 px-6 py-2 text-ui-small font-semibold text-white hover:bg-white/15">
                Lihat semua <span class="material-symbols-outlined text-base">chevron_right</span>
            </a>
        </div>
    </div>

    {{-- Pencarian --}}
    <div x-show="menu === 'cari'" x-cloak x-transition.opacity.duration.250ms class="nav-panel">
        <form action="{{ route('produk.index') }}" method="GET" role="search" class="mx-auto flex max-w-2xl gap-3 px-4 py-6">
            <input name="q" x-ref="search" placeholder="Cari jumper, bedong, kaos" aria-label="Cari produk" class="h-11 w-full rounded-full border border-white/20 bg-white/10 px-4 text-ui-body text-white placeholder:text-white/55 focus:outline-none focus:ring-2 focus:ring-ui-accent">
            <button type="submit" class="h-11 shrink-0 cursor-pointer rounded-full bg-ui-accent px-6 text-ui-small font-bold text-ui-foreground">Cari</button>
        </form>
    </div>

    {{-- Menu layar penuh di HP dan tablet --}}
    <nav x-show="menu === 'mobile'" x-cloak x-transition.opacity.duration.250ms aria-label="Menu" class="nav-panel h-[calc(100dvh-4rem)] overflow-y-auto px-4 py-6 text-white lg:hidden">
        <ul class="space-y-1">
            @foreach($links as [$label, $url, $active])
                <li><a href="{{ $url }}" class="block rounded-full px-4 py-3 font-display text-2xl font-semibold {{ $active ? 'bg-white/15' : '' }}">{{ $label }}</a></li>
            @endforeach
        </ul>
        <p class="mt-8 px-4 text-ui-meta text-white/55">Kategori</p>
        <ul class="mt-3 grid grid-cols-3 gap-3">
            @foreach($categories as $category)
                <li>
                    <a href="{{ route('produk.index', ['category' => $category]) }}" class="block space-y-1">
                        <span class="block aspect-square overflow-hidden rounded-ui"><img src="{{ $photoFor($category) }}" alt="" loading="lazy" class="h-full w-full object-cover"></span>
                        <span class="block text-ui-meta">{{ $category }}</span>
                    </a>
                </li>
            @endforeach
        </ul>
    </nav>
</header>

<style>
    [x-cloak] { display: none !important; }
    :root { --nav-offset: 64px; }
    .site-nav { transition: transform .35s cubic-bezier(.22,1,.36,1); }
    .site-nav.is-hidden { transform: translateY(-100%); }
    /* kaca gelap */
    .nav-bar, .nav-panel { background: rgba(28, 30, 34, .84); -webkit-backdrop-filter: blur(22px); backdrop-filter: blur(22px); }
    .nav-bar { border-bottom: 1px solid rgba(255, 255, 255, .14); }
    .nav-panel { background: rgba(28, 30, 34, .94); border-bottom: 1px solid rgba(255, 255, 255, .14); box-shadow: 0 30px 60px rgba(28, 30, 34, .28); }
    .nav-card { background: rgba(255, 255, 255, .07); border: 1px solid rgba(255, 255, 255, .09); transition: background-color .2s, transform .2s; }
    .nav-card:hover { background: rgba(255, 255, 255, .15); transform: translateY(-2px); }
    #site-nav button[title="Profil dan Data Bayi"]:hover { background: rgba(255, 255, 255, .15); }
    #site-nav button[title="Profil dan Data Bayi"] span.text-on-surface, #site-nav button[title="Profil dan Data Bayi"] > span { color: #fff; }
</style>
<script>
    (() => {
        const nav = document.getElementById('site-nav');
        let last = window.scrollY;
        const update = () => {
            const y = window.scrollY;
            nav.classList.toggle('is-scrolled', y > 8);
            if (Math.abs(y - last) > 6) {
                const hide = y > last && y > 160 && !nav.classList.contains('is-open') && !nav.contains(document.activeElement);
                nav.classList.toggle('is-hidden', hide);
                document.documentElement.style.setProperty('--nav-offset', hide ? '0px' : '64px');
                last = y;
            }
        };
        addEventListener('scroll', update, { passive: true });
        update();
    })();
</script>
