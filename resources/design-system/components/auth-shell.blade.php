{{-- Kerangka halaman masuk dan daftar: navbar kaca gelap, kain nila 3D, dan panel formulir. --}}
@props(['title', 'heading', 'sub', 'mode' => 'masuk'])
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta content="width=device-width, initial-scale=1.0" name="viewport">
    <title>{{ $title }} - Baby Corner</title>
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <x-ui::theme />
</head>
<body class="flex min-h-screen flex-col font-ui text-ui-foreground antialiased">
    <header class="fixed inset-x-0 top-0 z-40 border-b border-white/15 bg-[#1c1e22]/85 backdrop-blur-xl">
        <div class="mx-auto flex h-16 max-w-[1280px] items-center justify-between px-4 lg:px-8">
            <a href="{{ url('/') }}" class="font-display text-xl font-semibold text-white">Baby Corner</a>
            <nav class="flex items-center gap-1" aria-label="Akun">
                <a href="{{ route('login') }}" @if($mode === 'masuk') aria-current="page" @endif class="rounded-full px-4 py-2 text-ui-small font-semibold {{ $mode === 'masuk' ? 'bg-white/15 text-white' : 'text-white/70 hover:text-white' }}">Masuk</a>
                <a href="{{ route('register') }}" @if($mode === 'daftar') aria-current="page" @endif class="rounded-full px-4 py-2 text-ui-small font-semibold {{ $mode === 'daftar' ? 'bg-white/15 text-white' : 'text-white/70 hover:text-white' }}">Daftar</a>
            </nav>
        </div>
    </header>

    <main class="mx-auto grid w-full max-w-[1280px] flex-1 grid-cols-1 items-center gap-6 px-4 pb-3 pt-20 lg:grid-cols-12 lg:px-8">
        <div class="relative h-44 lg:col-span-8 lg:col-start-1 lg:row-start-1 lg:h-[min(820px,76vh)]">
            <x-ui::cloth-stage still="rak.jpg" alt="Pakaian bayi di gantungan" class="h-full" />
            <div data-masuk class="glass absolute bottom-6 left-0 hidden max-w-sm space-y-2 rounded-ui-lg p-6 lg:block">
                <p class="font-display text-2xl font-semibold leading-snug">Baju bayi katun organik, pas di ukurannya</p>
                <p class="text-ui-small text-ui-secondary">Isi data si kecil, lalu lihat ukuran yang disarankan di setiap produk</p>
            </div>
        </div>

        <section data-masuk class="glass relative z-10 w-full max-w-md justify-self-center rounded-ui-lg p-6 sm:p-8 lg:col-span-5 lg:col-start-8 lg:row-start-1 lg:max-w-none 2xl:p-12">
            <h1 class="text-3xl font-semibold">{{ $heading }}</h1>
            <p class="mt-1 text-ui-body text-ui-secondary">{{ $sub }}</p>

            @if(session('success'))
                <p role="status" class="mt-4 flex gap-2 rounded-ui bg-green-100 px-4 py-3 text-ui-small text-green-800"><span class="material-symbols-outlined text-[18px]">check_circle</span>{{ session('success') }}</p>
            @endif
            @if($errors->any())
                <div role="alert" class="mt-4 flex gap-2 rounded-ui bg-red-100 px-4 py-3 text-ui-small text-red-800">
                    <span class="material-symbols-outlined text-[18px]">error</span>
                    <ul>@foreach($errors->all() as $pesan)<li>{{ $pesan }}</li>@endforeach</ul>
                </div>
            @endif

            {{ $slot }}
        </section>
    </main>

    <footer class="px-4 pb-3 text-center text-ui-meta text-ui-muted">© 2026 Baby Corner</footer>

    <style>
        @keyframes masuk { from { opacity: 0; translate: 0 14px; } to { opacity: 1; translate: 0 0; } }
        [data-masuk] { animation: masuk .6s cubic-bezier(.22, 1, .36, 1) backwards; }
        section[data-masuk] { animation-delay: .08s; }
        @media (prefers-reduced-motion: reduce) { [data-masuk] { animation: none; } }
    </style>
    <script>
        // tombol mata: tampilkan atau sembunyikan password
        document.querySelectorAll('[data-lihat]').forEach((tombol) => tombol.addEventListener('click', () => {
            const kolom = tombol.parentElement.querySelector('input');
            const terlihat = kolom.type === 'password';
            kolom.type = terlihat ? 'text' : 'password';
            tombol.setAttribute('aria-pressed', terlihat);
            tombol.firstElementChild.textContent = terlihat ? 'visibility_off' : 'visibility';
        }));
    </script>
    @stack('scripts')
</body>
</html>
