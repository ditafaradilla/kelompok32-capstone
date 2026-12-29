{{-- Hero beranda: kain katun 3D (Three.js) dengan jahitan. Foto diam dipakai bila WebGL tidak ada atau animasi dimatikan. --}}
<section class="relative w-full overflow-hidden font-ui text-ui-foreground">
    <div class="mx-auto grid min-h-[100svh] max-w-[1280px] grid-cols-1 items-center gap-8 px-4 pb-12 pt-24 lg:grid-cols-12 lg:px-8 lg:pt-16">
        <div class="glass relative z-10 space-y-6 rounded-ui-lg p-6 sm:p-10 lg:col-span-6 lg:col-start-1 lg:row-start-1">
            <p data-hero class="text-ui-body font-medium text-ui-primary">100% katun organik bersertifikasi OEKO-TEX</p>
            <h1 data-hero class="text-4xl font-semibold leading-[1.1] sm:text-6xl 2xl:text-7xl">Baju bayi katun organik, pas di ukurannya</h1>
            <p data-hero class="max-w-md text-base text-ui-secondary">Isi usia, berat, dan tinggi si kecil, lalu lihat ukuran yang disarankan di setiap produk</p>
            <div data-hero class="flex flex-wrap gap-3">
                <x-ui::button :href="route('produk.index')">Belanja sekarang</x-ui::button>
                <x-ui::button variant="outline" :href="route('panduan.ukuran')">Panduan ukuran</x-ui::button>
            </div>
        </div>

        <x-ui::cloth-stage class="h-[46svh] lg:col-span-8 lg:col-start-5 lg:row-start-1 lg:h-[82svh]" />
    </div>
</section>
