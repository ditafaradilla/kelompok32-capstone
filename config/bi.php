<?php

/*
|--------------------------------------------------------------------------
| Pengaturan Business Intelligence (Anggota 3)
|--------------------------------------------------------------------------
| Dashboard, analisis bazar, dan forecasting menggunakan tabel
| `transactions` sebagai sumber data keuangan.
|
| Analisis produk terlaris membaca detail produk dari kolom
| `description` pada tabel `transactions`.
*/

return [
    'product_sales' => [
        // Mengaktifkan analisis produk terlaris.
        'enabled' => (bool) env('BI_PRODUCT_SALES', true),
    ],
];
