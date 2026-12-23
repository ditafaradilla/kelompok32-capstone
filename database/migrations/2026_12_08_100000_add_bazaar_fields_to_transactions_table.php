<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            if (! Schema::hasColumn('transactions', 'event_location')) {
                $table->string('event_location', 100)->nullable()->after('event_name'); // lokasi bazar
            }
            if (! Schema::hasColumn('transactions', 'quantity')) {
                $table->unsignedInteger('quantity')->nullable()->after('amount');       // jumlah barang terjual (pcs)
            }
        });
    }

    public function down(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            foreach (['event_location', 'quantity'] as $column) {
                if (Schema::hasColumn('transactions', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};