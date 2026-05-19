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
        Schema::create('accounting_journals', function (Blueprint $table) {
            $table->id();
            $table->date('transaction_date');
            $table->string('reference_code')->unique(); // e.g. JU-001
            $table->string('description');
            $table->string('source_model')->nullable(); // e.g. Simpanan, Pinjaman, Angsuran
            $table->unsignedBigInteger('source_id')->nullable();
            $table->unsignedBigInteger('anggota_id')->nullable(); // For Buku Besar Pembantu
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('accounting_journals');
    }
};
