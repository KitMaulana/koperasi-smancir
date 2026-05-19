<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dana_transits', function (Blueprint $table) {
            $table->id();
            $table->enum('jenis', ['masuk', 'keluar']);
            $table->decimal('jumlah', 15, 2);
            $table->string('keterangan')->nullable();
            $table->string('sumber')->default('manual'); // manual, angsuran, pinjaman
            $table->unsignedBigInteger('referensi_id')->nullable(); // ID angsuran/pinjaman jika otomatis
            $table->timestamp('waktu_transaksi')->useCurrent();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dana_transits');
    }
};
