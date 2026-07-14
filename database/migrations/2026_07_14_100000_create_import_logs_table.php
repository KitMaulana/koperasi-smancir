<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('import_logs', function (Blueprint $table) {
            $table->id();
            $table->string('tipe', 50)->default('import_kelas'); // tipe import
            $table->foreignId('user_id')->nullable()->constrained('users')->onDelete('set null');
            $table->string('filename'); // nama file CSV yang diimport
            $table->foreignId('setting_id')->nullable()->constrained('setting_penjualan_seragams')->onDelete('set null');
            $table->json('summary')->nullable(); // ringkasan: {matched, not_found, ambiguous, skipped, gender_filled, gender_fixed, per_rombel}
            $table->json('detail')->nullable(); // detail per baris
            $table->string('backup_file')->nullable(); // path file backup
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('import_logs');
    }
};
