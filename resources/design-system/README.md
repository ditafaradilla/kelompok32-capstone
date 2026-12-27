# Design system Baby Corner

Semua warna, huruf, sudut, dan komponen tampilan ada di folder ini.

```
design-system/
  tokens/       colors.php, typography.php, radius.php
  components/   satu file per komponen
```

## Arah desain
- Karakter: lembut, tenang, teliti. Untuk orang tua yang memilih pakaian bayi.
- Netral hangat (katun tanpa pewarna), satu aksen biru `#216586`.
- Ciri khas: garis jahitan (putus-putus) di kartu produk.
- Tanpa gradasi warna, bayangan berwarna, atau animasi yang berulang.

## Memakai di halaman lain
1. Tambahkan di view: `@push('styles') <x-ui::theme /> @endpush`
2. Bungkus isi halaman dengan `class="font-ui text-ui-foreground bg-ui-background"`
3. Panggil komponennya, misalnya `<x-ui::button>Simpan</x-ui::button>`

Komponen: `theme`, `button`, `card`, `badge`, `input`, `select`, `chip`, `page-header`,
`empty-state`, `product-card`. Cara pakai tiap komponen ada di baris pertama filenya.

Mengubah warna, huruf, atau sudut cukup di `tokens/`.

## Catatan terbaru (menggantikan petunjuk pemasangan tema di atas)

`<x-ui::theme />` sudah dipasang di semua layout, jadi halaman tidak perlu memanggilnya lagi.

Komponen tambahan:

| Komponen | Isi |
|---|---|
| `navbar` | Navbar pelanggan, menu Katalog, pencarian, menu HP |
| `cloth-hero` | Hero beranda dengan kain 3D (Three.js), foto diam sebagai cadangan |
| `size-story` | Pemilih ukuran yang diklik, data dari `size_guides` |
| `motion` | Skrip GSAP + ScrollTrigger |
| `stitch` | Garis jahitan |
| `product-photo`, `section-heading`, `bento-card`, `stat` | Foto produk, judul bagian, kartu, angka ringkas |

`photos.php` memetakan nama produk ke foto contoh di `public/images/contoh`.

GSAP, Three.js, dan Tailwind dimuat dari CDN, jadi perlu koneksi internet. Animasi dimatikan bila perangkat meminta `prefers-reduced-motion`.

Palet: netral abu dan satu aksen nila (`tokens/colors.php`).

Gaya saat ini: glassmorphism (kelas `glass`, juga otomatis pada `bg-ui-card` dan `bg-surface-container-lowest`) dan neumorphism (kelas `neu`, `neu-in`, `neu-primary`), diatur di `components/theme.blade.php`. Huruf: Fraunces untuk judul, Nunito untuk antarmuka.

`admin-theme` menata halaman admin (header, tabel, kolom isian, tampilan HP) dan dipasang di ketiga layout admin.

`admin-navbar` (bilah atas dengan pencarian), `admin-hero` (atas dashboard), dan `cloth-stage` (kain 3D, dipakai beranda dan dashboard).
