<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('angsurans', function (Blueprint $table) {
            $table->dateTime('waktu_bayar')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('angsurans', function (Blueprint $table) {
            $table->date('waktu_bayar')->nullable()->change();
        });
    }
};
