<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Data lama ikut memakai "dan", supaya kategori Pembukuan tetap cocok dengan pilihan di form. */
return new class extends Migration
{
    public function up(): void
    {
        $kolom = [
            'transactions' => ['category', 'description'],
            'suppliers' => ['address'],
            'order_items' => ['nama_produk'],
            'products' => ['name', 'description'],
            'locations' => ['name', 'address'],
        ];

        foreach ($kolom as $tabel => $daftar) {
            foreach ($daftar as $k) {
                DB::table($tabel)->where($k, 'like', '% & %')->update([$k => DB::raw("REPLACE($k, ' & ', ' dan ')")]);
            }
        }
    }

    public function down(): void
    {
        // Tidak dibalik: kata "dan" asli tidak bisa dibedakan dari hasil penggantian.
    }
};
