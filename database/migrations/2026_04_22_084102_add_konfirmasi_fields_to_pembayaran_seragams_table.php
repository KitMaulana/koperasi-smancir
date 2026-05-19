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
        Schema::table('pembayaran_seragams', function (Blueprint $table) {
            $table->string('status', 20)->default('verified')->after('keterangan');
            $table->string('bukti_transfer')->nullable()->after('status');
            $table->integer('nominal_transfer')->nullable()->after('bukti_transfer');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('pembayaran_seragams', function (Blueprint $table) {
            $table->dropColumn(['status', 'bukti_transfer', 'nominal_transfer']);
        });
    }
};
