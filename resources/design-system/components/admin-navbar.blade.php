{{-- Navbar admin: kaca gelap seperti navbar pelanggan. --}}
@props(['title' => 'Dashboard'])
@php
    $judul = html_entity_decode((string) $title, ENT_QUOTES);
    $menunggu = $pendingOrdersCount ?? \App\Models\Order::perluDitangani()->count();
    $nama = Auth::user()->name ?? 'Admin';
    $ikon = 'relative flex h-10 w-10 shrink-0 cursor-pointer items-center justify-center rounded-full text-white transition-colors hover:bg-white/15';
@endphp
<header class="admin-nav fixed left-0 right-0 top-0 z-40 h-20 font-ui text-white lg:left-72">
    <div class="flex h-20 items-center gap-3 pl-[4.5rem] pr-4 lg:gap-6 lg:px-8">
        <p class="hidden shrink-0 whitespace-nowrap font-display text-lg font-semibold xl:block">{{ $judul }}</p>

        <a href="{{ route('admin.produk.create') }}" class="ml-auto hidden h-10 shrink-0 items-center gap-2 rounded-full bg-ui-accent px-4 text-ui-small font-semibold text-ui-foreground md:inline-flex">
            <span class="material-symbols-outlined text-[18px]">add</span> Tambah Produk
        </a>

        <a href="{{ route('admin.pesanan.index') }}" aria-label="Notifikasi Pesanan" class="{{ $ikon }} max-md:ml-auto">
            <span class="material-symbols-outlined text-[22px]">notifications</span>
            <span id="header-pesanan-dot" class="{{ $menunggu > 0 ? '' : 'hidden' }} absolute right-2 top-2 h-2.5 w-2.5 rounded-full bg-[#ff8a75]"></span>
        </a>

        <div class="relative shrink-0" x-data="{ buka: false }" @click.outside="buka = false" @keydown.escape.window="buka = false">
            <button type="button" @click="buka = !buka" :aria-expanded="buka" aria-label="Menu akun" class="flex cursor-pointer items-center gap-2 rounded-full p-1 transition-colors hover:bg-white/15">
                <span class="hidden max-w-[140px] truncate pl-2 text-ui-small font-semibold lg:block">{{ $nama }}</span>
                <span class="flex h-9 w-9 items-center justify-center rounded-full bg-ui-primary text-ui-small font-bold">{{ strtoupper(substr($nama, 0, 1)) }}</span>
            </button>
            <div x-show="buka" style="display:none" x-transition.opacity class="absolute right-0 mt-3 w-60 rounded-ui border border-ui-border bg-ui-card p-2 text-ui-foreground shadow-xl">
                <p class="px-3 py-2 text-ui-meta text-ui-muted">Administrator</p>
                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <button type="submit" class="flex w-full cursor-pointer items-center gap-2 rounded-ui-sm px-3 py-2 text-ui-small font-semibold hover:bg-ui-raised">
                        <span class="material-symbols-outlined text-[18px]">logout</span> Keluar
                    </button>
                </form>
            </div>
        </div>
    </div>
</header>
