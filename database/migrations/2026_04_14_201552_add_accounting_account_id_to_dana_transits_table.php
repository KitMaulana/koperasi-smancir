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
        Schema::table('dana_transits', function (Blueprint $table) {
            $table->unsignedBigInteger('accounting_account_id')->nullable()->after('referensi_id');
            $table->foreign('accounting_account_id')->references('id')->on('accounting_accounts')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('dana_transits', function (Blueprint $table) {
            //
        });
    }
};
