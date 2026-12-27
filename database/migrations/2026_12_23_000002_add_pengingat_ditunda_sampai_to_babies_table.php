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
        Schema::table('babies', function (Blueprint $table) {
            if (!Schema::hasColumn('babies', 'pengingat_ditunda_sampai')) {
                $table->dateTime('pengingat_ditunda_sampai')->nullable()->after('tinggi_badan');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('babies', function (Blueprint $table) {
            if (Schema::hasColumn('babies', 'pengingat_ditunda_sampai')) {
                $table->dropColumn('pengingat_ditunda_sampai');
            }
        });
    }
};
