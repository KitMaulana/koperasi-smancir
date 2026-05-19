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
        Schema::table('penjualan_seragams', function (Blueprint $table) {
            $table->decimal('rencana_bayar', 15, 2)->nullable()->after('total_tagihan_manual');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('penjualan_seragams', function (Blueprint $table) {
            $table->dropColumn('rencana_bayar');
        });
    }
};
