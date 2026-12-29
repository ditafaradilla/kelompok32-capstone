{{-- Gaya khusus admin. Letakkan sesudah <x-ui::theme />. Tenang dan rapat: ini layar kerja. --}}
<style>
    /* Label dan judul: huruf biasa, tanpa kapital berjarak lebar; tebal secukupnya. */
    main .uppercase { text-transform: none !important; letter-spacing: 0 !important; }
    main .tracking-wider, main .tracking-widest, main .tracking-tight { letter-spacing: 0 !important; }
    main .font-bold, main .font-bold { font-weight: 600 !important; }
    main h1, main h2, main h3 { letter-spacing: -.01em !important; }

    /* Tombol utama lama memakai warna pucat dengan teks putih. */
    .bg-primary-container.text-on-primary { background-color: #23456f !important; }

    /* Navbar atas: kaca gelap, sama dengan sisi pelanggan. */
    .admin-nav { background: rgba(28, 30, 34, .86); -webkit-backdrop-filter: blur(22px); backdrop-filter: blur(22px); border-bottom: 1px solid rgba(255, 255, 255, .14); }
    main [data-cards] > a { transition-property: box-shadow, border-color; }

    /* Tabel: angka sejajar, baris yang ditunjuk terbaca. */
    main table { font-variant-numeric: tabular-nums; }
    main thead th { font-weight: 600 !important; color: #5f6269; background: rgba(227, 226, 222, .65); }
    main tbody tr { transition: background-color .15s; }
    main tbody tr:hover { background-color: rgba(35, 69, 111, .055); }

    /* Kolom isian cekung; tombol menekan sedikit saat diklik. */
    main input:not([type=checkbox]):not([type=radio]):not([type=file]):not([type=hidden]), main select, main textarea {
        background-color: #e5e4e0 !important; border: 1px solid #d8d6d1 !important; border-radius: 12px !important;
        box-shadow: inset 2px 2px 5px #cbc9c3, inset -2px -2px 5px #fff;
    }
    main input:focus, main select:focus, main textarea:focus { outline: 2px solid #23456f; outline-offset: 1px; }
    main button, main a { transition-property: color, background-color, border-color, transform, opacity; transition-duration: .18s; }
    main button:active { transform: translateY(1px); }

    /* Satu kali masuk saat halaman dibuka. */
    @keyframes admin-masuk { from { opacity: 0; translate: 0 10px; } to { opacity: 1; translate: 0 0; } }
    main > * { animation: admin-masuk .45s cubic-bezier(.22, 1, .36, 1) backwards; }
    main > :nth-child(2) { animation-delay: .06s; }
    main > :nth-child(n+3) { animation-delay: .12s; }
    @media (prefers-reduced-motion: reduce) { main > * { animation: none; } }

    /* Layar sempit: sidebar disembunyikan, dibuka lewat tombol menu. */
    @media (max-width: 1023px) {
        body > .pl-72 { padding-left: 0 !important; }
        main { padding-left: 1rem !important; padding-right: 1rem !important; }
        main table { display: block; overflow-x: auto; }
    }
</style>
