<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // ============================================================
        // 1. TAMBAH 3 KOLOM BARU
        // ============================================================
        Schema::table('pembelian', function (Blueprint $table) {
            $table->foreignId('created_by')
                ->nullable()
                ->after('total_harga')
                ->constrained('users')
                ->onDelete('restrict');

            $table->foreignId('approved_by')
                ->nullable()
                ->after('created_by')
                ->constrained('users')
                ->onDelete('restrict');

            $table->timestamp('approved_at')
                ->nullable()
                ->after('approved_by');
        });

        // ============================================================
        // 2. EXTEND ENUM STATUS
        // ============================================================
        DB::statement("ALTER TABLE pembelian MODIFY COLUMN status ENUM('selesai','batal','pending','rejected') NOT NULL DEFAULT 'selesai'");

        // ============================================================
        // 3. BACKFILL DATA LAMA
        // ============================================================
        $adminId = DB::table('users')->where('role', 'admin')->orderBy('id')->value('id');

        if ($adminId) {
            DB::table('pembelian')
                ->whereNull('created_by')
                ->update([
                    'created_by' => $adminId,
                    'approved_by' => $adminId,
                    'approved_at' => DB::raw('created_at'),
                ]);
        }
    }

    public function down(): void
    {
        // Revert status data yang tidak valid
        DB::table('pembelian')
            ->whereIn('status', ['pending', 'rejected'])
            ->update(['status' => 'selesai']);

        // Revert enum
        DB::statement("ALTER TABLE pembelian MODIFY COLUMN status ENUM('selesai','batal') NOT NULL DEFAULT 'selesai'");

        // Hapus 3 kolom
        Schema::table('pembelian', function (Blueprint $table) {
            $table->dropForeign(['created_by']);
            $table->dropForeign(['approved_by']);
            $table->dropColumn(['created_by', 'approved_by', 'approved_at']);
        });
    }
};
