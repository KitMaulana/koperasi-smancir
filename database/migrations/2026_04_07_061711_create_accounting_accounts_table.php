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
        Schema::create('accounting_accounts', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique(); // e.g. 1.1.1
            $table->string('name'); // e.g. Kas Utama
            $table->string('type'); // e.g. Aset Lancar, Aset Tetap, Kewajiban, Ekuitas, Pendapatan, Beban
            $table->enum('normal_balance', ['debit', 'kredit']);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('accounting_accounts');
    }
};
