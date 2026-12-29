@extends('User.layout')

@section('title', 'Baby Corner - Baju Bayi Katun Organik')

@section('content')
<x-ui::cloth-hero />

@if(!empty($latestActiveOrder) || (auth()->check() && (($babyReminders ?? collect())->isNotEmpty() || ($userBabies ?? collect())->isEmpty())))
<div class="mx-auto flex w-full max-w-[1280px] flex-col gap-4 px-4 pb-16 lg:px-8">

    <!-- PESANAN TERAKHIR ANDA (Hanya tampil jika ada pesanan aktif) -->
    @if(!empty($latestActiveOrder))
        <x-ui::last-order :order="$latestActiveOrder" />
    @endif

    <!-- PENGINGAT PEMBARUAN DATA BAYI / AJAKAN TAMBAH DATA BAYI -->
    @auth
        @if(($babyReminders ?? collect())->isNotEmpty())
            <div class="space-y-3">
                @foreach($babyReminders->take(2) as $reminderBaby)
                    @php
                        $reasons = $reminderBaby->perluDiperbarui();
                    @endphp
                    <div class="bg-amber-50 border border-amber-300 rounded-2xl p-4 sm:p-5 flex flex-col md:flex-row md:items-center justify-between gap-4 shadow-xs">
                        <div class="flex items-start gap-3">
                            <div class="w-10 h-10 rounded-xl bg-amber-100 text-amber-700 flex items-center justify-center shrink-0">
                                <span class="material-symbols-outlined text-xl">child_care</span>
                            </div>
                            <div class="space-y-1 text-xs">
                                <div class="font-bold text-amber-900">
                                    Pembaruan Data {{ $reminderBaby->nama_bayi }} Diperlukan
                                </div>
                                <ul class="space-y-0.5 text-amber-900/90">
                                    @foreach($reasons as $reason)
                                        <li>{{ $reason['pesan'] }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        </div>

                        <div class="flex items-center gap-2 flex-wrap shrink-0">
                            <a href="{{ route('profile.edit', ['redirect' => request()->getRequestUri()]) }}"
                               class="px-4 py-2 rounded-xl bg-primary hover:bg-surface-tint text-on-primary text-xs font-bold transition-colors shadow-xs">
                                Perbarui Data Bayi
                            </a>
                            <form action="{{ route('bayi.snooze', $reminderBaby) }}" method="POST">
                                @csrf
                                <button type="submit"
                                        class="px-4 py-2 rounded-xl bg-white hover:bg-amber-100 text-amber-900 border border-amber-300 text-xs font-semibold transition-colors cursor-pointer">
                                    Ingatkan Nanti
                                </button>
                            </form>
                        </div>
                    </div>
                @endforeach
            </div>
        @elseif(($userBabies ?? collect())->isEmpty())
            <div class="bg-surface-container-low border border-surface-container rounded-2xl p-4 sm:p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-primary/10 text-primary flex items-center justify-center shrink-0">
                        <span class="material-symbols-outlined text-xl">child_care</span>
                    </div>
                    <div class="text-xs">
                        <div class="font-bold text-on-surface">Tambahkan data bayi</div>
                        <p class="text-on-surface-variant">Lengkapi usia, berat, dan tinggi si kecil untuk mendapatkan rekomendasi ukuran pakaian yang pas.</p>
                    </div>
                </div>
                <a href="{{ route('profile.edit', ['redirect' => request()->getRequestUri()]) }}"
                   class="px-4 py-2 rounded-xl bg-primary hover:bg-surface-tint text-on-primary text-xs font-bold shrink-0 text-center transition-colors shadow-xs">
                    Tambahkan data bayi
                </a>
            </div>
        @endif
    @endauth
</div>
@endif

<x-ui::size-story :sizes="$sizeGuides" />

<div class="mx-auto flex w-full max-w-[1280px] flex-col gap-24 px-4 py-24 lg:px-8">

    <section class="space-y-8">
        <x-ui::stitch />
        <h2 class="max-w-2xl text-3xl font-semibold sm:text-5xl">Bahan dan kemasan</h2>
        <div class="grid grid-cols-1 gap-8 md:grid-cols-12">
            <img src="{{ asset('images/contoh/tidur.jpg') }}" alt="Bayi tidur di atas kain lembut" loading="lazy" class="aspect-[4/3] w-full rounded-ui-lg object-cover md:col-span-7">
            <dl class="space-y-6 self-center md:col-span-5">
                @foreach([
                    ['100% katun organik', 'Sertifikasi OEKO-TEX Standard 100 bebas pestisida dan zat kimia berbahaya untuk kulit si kecil'],
                    ['Higienis dan tersegel', 'Dikemas bersih dalam kantong tersegel sebelum dikirim'],
                    ['Ukuran sesuai si kecil', 'Isi usia, berat, dan tinggi untuk mendapat rekomendasi'],
                ] as [$judul, $isi])
                    <div data-reveal data-tilt class="neu space-y-1 rounded-ui-lg p-6">
                        <dt class="text-ui-title font-semibold">{{ $judul }}</dt>
                        <dd class="text-ui-body text-ui-secondary">{{ $isi }}</dd>
                    </div>
                @endforeach
            </dl>
        </div>
    </section>

    <section class="space-y-6">
        <x-ui::stitch />
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div class="space-y-1">
                <h2 class="text-3xl font-semibold sm:text-5xl">Koleksi Terbaru</h2>
                <p class="text-ui-body text-ui-secondary">Pilihan pakaian katun organik lembut untuk kenyamanan harian si kecil</p>
            </div>
            <a href="{{ route('produk.index') }}" class="flex items-center gap-1 text-ui-small font-semibold text-ui-primary">
                <span>Lihat Semua</span>
                <span class="material-symbols-outlined text-base">arrow_forward</span>
            </a>
        </div>

    <!-- SEARCH dan FILTER SECTION -->
    <div class="bg-surface-container-lowest p-4 rounded-2xl shadow-sm border border-surface-container">
        <form action="{{ route('produk.index') }}" method="GET" class="flex flex-col md:flex-row items-center justify-between gap-4">
            <!-- Size Filter Pills from size_guides dan Sorting -->
            <div class="flex flex-wrap items-center gap-2 w-full justify-between">
                <div class="flex items-center gap-1.5 overflow-x-auto pb-1 md:pb-0 scrollbar-none max-w-full">
                    <a href="{{ route('produk.index') }}" class="px-3 py-2 rounded-xl bg-primary text-on-primary font-semibold text-xs shrink-0 transition-colors">
                        Semua
                    </a>
                    @foreach($sizeGuides as $guide)
                        <a href="{{ route('produk.index', ['size' => $guide->ukuran]) }}" class="px-3 py-2 rounded-xl bg-surface-container-low hover:bg-surface-container text-on-surface text-xs shrink-0 transition-colors">
                            {{ $guide->ukuran }}
                        </a>
                    @endforeach
                </div>

                <!-- Sort Dropdown -->
                <div class="relative shrink-0">
                    <select name="sort" onchange="this.form.submit()" class="h-11 pl-3 pr-8 bg-surface-container-low text-on-surface text-xs rounded-xl focus:outline-none focus:ring-2 focus:ring-primary border-0 appearance-none cursor-pointer font-medium">
                        <option value="terbaru">Terbaru</option>
                        <option value="harga_terendah">Harga Terendah</option>
                        <option value="harga_tertinggi">Harga Tertinggi</option>
                    </select>
                    <span class="material-symbols-outlined absolute right-2.5 top-3 text-outline text-sm pointer-events-none">expand_more</span>
                </div>
            </div>
        </form>
    </div>

        @if(count($products) > 0)
            <div data-cards class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-4">
                @foreach($products as $product)
                    <x-ui::product-card :product="$product" />
                @endforeach
            </div>
        @else
            <!-- Placeholder Jika Kosong -->
            <div class="w-full bg-surface-container-lowest rounded-3xl p-16 text-center shadow-sm border border-surface-container flex flex-col items-center justify-center">
                <div class="w-16 h-16 rounded-2xl bg-surface-container-low text-primary flex items-center justify-center mb-4">
                    <span class="material-symbols-outlined text-3xl">styler</span>
                </div>
                <h3 class="text-lg font-bold text-on-surface mb-1">Belum Ada Produk</h3>
                <p class="text-xs text-on-surface-variant max-w-sm">
                    Katalog pakaian bayi sedang dipersiapkan. Silakan kembali lagi nanti untuk melihat koleksi terbaru kami.
                </p>
            </div>
        @endif
    </section>

    <section class="space-y-8">
        <x-ui::stitch />
        <h2 class="text-3xl font-semibold sm:text-5xl">Untuk setiap momen</h2>
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
            <x-ui::bento-card title="Tidur" image="tidur.jpg" class="aspect-[3/4]" />
            <x-ui::bento-card title="Bermain" image="bermain.jpg" class="aspect-[3/4]" />
            <x-ui::bento-card title="Santai" image="santai.jpg" class="aspect-[3/4]" />
        </div>
    </section>
</div>

<x-ui::motion />
@endsection
