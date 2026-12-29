<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            if (!Schema::hasColumn('products', 'bahan')) {
                $table->string('bahan')->nullable()->after('description');
            }
            if (!Schema::hasColumn('products', 'deskripsi_bahan')) {
                $table->text('deskripsi_bahan')->nullable()->after('bahan');
            }
        });

        Schema::table('size_guides', function (Blueprint $table) {
            if (!Schema::hasColumn('size_guides', 'panjang_cm')) {
                $table->integer('panjang_cm')->nullable()->after('tinggi_maks');
            }
            if (!Schema::hasColumn('size_guides', 'lebar_cm')) {
                $table->integer('lebar_cm')->nullable()->after('panjang_cm');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $columns = array_filter(['bahan', 'deskripsi_bahan'], fn ($col) => Schema::hasColumn('products', $col));
            if (!empty($columns)) {
                $table->dropColumn($columns);
            }
        });

        Schema::table('size_guides', function (Blueprint $table) {
            $columns = array_filter(['panjang_cm', 'lebar_cm'], fn ($col) => Schema::hasColumn('size_guides', $col));
            if (!empty($columns)) {
                $table->dropColumn($columns);
            }
        });
    }
};
