<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('penjualan_seragams', function (Blueprint $table) {
            $table->string('payment_token', 64)->nullable()->unique()->after('total_tagihan_manual');
        });

        Schema::table('penjualan_moduls', function (Blueprint $table) {
            $table->string('payment_token', 64)->nullable()->unique()->after('total_tagihan_manual');
        });
    }

    public function down(): void
    {
        Schema::table('penjualan_seragams', function (Blueprint $table) {
            $table->dropColumn('payment_token');
        });

        Schema::table('penjualan_moduls', function (Blueprint $table) {
            $table->dropColumn('payment_token');
        });
    }
};
