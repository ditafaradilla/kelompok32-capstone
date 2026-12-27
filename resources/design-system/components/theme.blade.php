{{-- Tema untuk semua layout. Letakkan sebelum </head>, sesudah tailwind.config. --}}
@php
    $tokens = resource_path('design-system/tokens');
    $typography = require $tokens . '/typography.php';
    $c = require $tokens . '/colors.php';

    // Nama warna lama dipetakan ke token, sehingga halaman lama ikut berganti warna.
    $legacy = [
        'background' => $c['background'], 'surface' => $c['background'], 'surface-bright' => $c['background'],
        'surface-container-lowest' => $c['card'], 'surface-container-low' => $c['raised'],
        'surface-container' => $c['border'], 'surface-container-high' => '#d2d0ca',
        'surface-container-highest' => '#c9c7c1', 'surface-variant' => $c['raised'], 'surface-dim' => '#d2d0ca',
        'on-surface' => $c['foreground'], 'on-background' => $c['foreground'],
        'on-surface-variant' => $c['secondary'], 'outline' => $c['muted'], 'outline-variant' => '#c4c2bc',
        'primary' => $c['primary'], 'surface-tint' => $c['primary-hover'], 'on-primary' => $c['on-primary'],
        'primary-fixed' => '#dbe1ea', 'primary-fixed-dim' => '#a8b6cc', 'primary-container' => '#c3cddd',
        'on-primary-container' => $c['primary-hover'], 'inverse-primary' => '#a8b6cc',
        // warna kedua dan ketiga dari tema lama dilebur ke netral dan nila
        'secondary' => $c['primary'], 'on-secondary' => '#ffffff', 'secondary-container' => '#dbe1ea',
        'on-secondary-container' => $c['primary-hover'], 'secondary-fixed' => '#dbe1ea', 'secondary-fixed-dim' => '#a8b6cc',
        'tertiary' => $c['secondary'], 'tertiary-container' => '#c9c7c1', 'tertiary-fixed' => '#e3e2de', 'tertiary-fixed-dim' => '#c9c7c1',
        'on-tertiary-container' => $c['foreground'],
        'error' => $c['destructive'], 'error-container' => '#f0dedb', 'on-error-container' => '#6d211c',
    ];

    // Warna status (amber, hijau, merah, biru, ungu) diredam supaya satu nada dengan palet.
    $campur = fn (string $a, string $b, float $porsi) => sprintf('#%02x%02x%02x', ...array_map(
        fn ($i) => (int) round(hexdec(substr($a, $i, 2)) * (1 - $porsi) + hexdec(substr($b, $i, 2)) * $porsi), [1, 3, 5]));
    $skala = fn (string $dasar) => [
        50 => $campur($dasar, '#f6f5f3', .93), 100 => $campur($dasar, '#f6f5f3', .86), 200 => $campur($dasar, '#f6f5f3', .74),
        300 => $campur($dasar, '#f6f5f3', .56), 400 => $campur($dasar, '#f6f5f3', .30), 500 => $dasar,
        600 => $campur($dasar, '#1c1e22', .12), 700 => $campur($dasar, '#1c1e22', .26),
        800 => $campur($dasar, '#1c1e22', .42), 900 => $campur($dasar, '#1c1e22', .56), 950 => $campur($dasar, '#1c1e22', .70),
    ];
    foreach ([
        '#8a6a2f' => ['amber', 'yellow', 'orange'],
        '#4c6b55' => ['green', 'emerald', 'teal'],
        '#9c4a43' => ['red', 'rose', 'pink'],
        '#3f5c84' => ['blue', 'sky', 'indigo', 'violet', 'purple'],
    ] as $dasar => $namaWarna) {
        foreach ($namaWarna as $nama) {
            $legacy[$nama] = $skala($dasar);
        }
    }

    $theme = [
        'colors'       => $legacy + ['ui' => $c],
        'fontFamily'   => ['ui' => $typography['family'], 'display' => $typography['display']],
        'fontSize'     => $typography['sizes'],
        'borderRadius' => require $tokens . '/radius.php',
    ];
@endphp
<script>
    (() => {
        const config = tailwind.config || {};
        const extend = ((config.theme ||= {}).extend ||= {});
        Object.entries(@js($theme)).forEach(([key, value]) => extend[key] = { ...extend[key], ...value });
        tailwind.config = { ...config };
        document.documentElement.classList.add('ui-js');
    })();
</script>
<link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght,SOFT@9..144,500..700,100&family=Nunito:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<style>
    html { scroll-behavior: smooth; }

    /* Layar lebar: huruf dan lebar isi ikut membesar supaya halaman tidak mengecil di tengah. */
    @media (min-width: 1440px) {
        html { font-size: 17px; }
        [class*="max-w-[1280px]"] { max-width: min(1600px, 90%) !important; }
    }
    @media (min-width: 1800px) {
        html { font-size: 18px; }
    }

    /* Huruf: Nunito untuk antarmuka, Fraunces untuk judul. Ikon tetap memakai fontnya sendiri. */
    body, input, button, select, textarea, a, p, li, dt, dd, th, td, label, .font-ui { font-family: Nunito, sans-serif !important; }
    h1, h2, h3, .font-display { font-family: Fraunces, serif !important; font-variation-settings: 'SOFT' 100; letter-spacing: -.01em; }
    .material-symbols-outlined { font-family: 'Material Symbols Outlined' !important; }

    /* Latar netral polos. Kedalaman di balik kaca datang dari foto dan kain, bukan bercak warna. */
    html { background: #ebeae7; }
    body { background: transparent !important; }
    main.bg-background, .bg-ui-background { background-color: transparent !important; }

    /* Glassmorphism: kaca buram dengan garis tepi terang. */
    .glass, .bg-surface-container-lowest, .bg-ui-card {
        background-color: rgba(246, 245, 243, .58) !important;
        -webkit-backdrop-filter: blur(20px); backdrop-filter: blur(20px);
        border: 1px solid rgba(255, 255, 255, .75);
        box-shadow: 0 10px 30px rgba(28, 30, 34, .08);
    }

    /* Panel melayang harus tetap terbaca. */
    .fixed .bg-surface-container-lowest, .absolute.bg-surface-container-lowest, #site-nav .bg-surface-container-lowest { background-color: rgba(255, 255, 255, .96) !important; }

    /* Neumorphism: permukaan timbul (.neu) dan cekung (.neu-in) dari dua bayangan lembut. */
    .neu { background-color: #ebeae7 !important; border: 1px solid rgba(255, 255, 255, .6) !important; box-shadow: 5px 5px 12px #c9c7c2, -5px -5px 12px #fff !important; }
    .neu:active, .neu[aria-pressed="true"], .neu-in, input.bg-surface-container-low, select.bg-surface-container-low, textarea.bg-surface-container-low {
        background-color: #e5e4e0 !important; box-shadow: inset 3px 3px 7px #c7c5bf, inset -3px -3px 7px #fff !important;
    }
    .neu-primary { box-shadow: 0 8px 18px rgba(28, 30, 34, .22), inset 0 1px 0 rgba(255, 255, 255, .18); }
    .neu-primary:active { box-shadow: inset 3px 3px 8px rgba(8, 16, 30, .5); }
    /* Elemen [data-reveal] memudar masuk saat terlihat, sekali saja. */
    .ui-js [data-reveal] { opacity: 0; transform: translateY(12px); transition: opacity .6s cubic-bezier(.22,1,.36,1), transform .6s cubic-bezier(.22,1,.36,1); }
    .ui-js [data-reveal].is-visible { opacity: 1; transform: none; }
    @media (prefers-reduced-motion: reduce) {
        html { scroll-behavior: auto; }
        .ui-js [data-reveal] { opacity: 1; transform: none; transition: none; }
    }
</style>
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const items = document.querySelectorAll('[data-reveal]');
        if (!('IntersectionObserver' in window)) return items.forEach(el => el.classList.add('is-visible'));
        const observer = new IntersectionObserver(entries => entries.forEach(entry => {
            if (entry.isIntersecting) { entry.target.classList.add('is-visible'); observer.unobserve(entry.target); }
        }), { rootMargin: '0px 0px -10% 0px' });
        items.forEach(el => observer.observe(el));
    });
</script>
