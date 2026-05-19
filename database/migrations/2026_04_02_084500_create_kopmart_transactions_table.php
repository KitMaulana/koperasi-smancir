<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kopmart_transactions', function (Blueprint $table) {
            $table->id();
            $table->date('tanggal');
            $table->string('keterangan');
            $table->decimal('debit', 15, 2)->default(0); // Pemasukan Masuk
            $table->decimal('kredit', 15, 2)->default(0); // Pengeluaran Keluar
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kopmart_transactions');
    }
};
