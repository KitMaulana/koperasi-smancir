<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use App\Models\Pinjaman;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Pastikan semua pinjaman lama yang sudah di-topup berstatus 'lunas'
        $parentIds = Pinjaman::whereNotNull('parent_pinjaman_id')->pluck('parent_pinjaman_id')->filter()->unique();
        if ($parentIds->isNotEmpty()) {
            Pinjaman::whereIn('id', $parentIds)->where('status', '!=', 'lunas')->update(['status' => 'lunas']);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // No reverse needed
    }
};