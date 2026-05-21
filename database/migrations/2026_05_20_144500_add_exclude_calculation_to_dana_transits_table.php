<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('dana_transits', function (Blueprint $table) {
            $table->boolean('exclude_calculation')->default(false)->after('waktu_transaksi');
        });
    }

    public function down(): void
    {
        Schema::table('dana_transits', function (Blueprint $table) {
            $table->dropColumn('exclude_calculation');
        });
    }
};
