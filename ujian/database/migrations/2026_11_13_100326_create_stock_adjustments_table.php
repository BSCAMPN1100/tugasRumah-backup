<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_adjustments', function (Blueprint $table) {
            $table->id();

            // Relasi
            $table->foreignId('barang_id')
                ->constrained('barang')
                ->onDelete('cascade');

            $table->foreignId('user_id')
                ->constrained('users')
                ->onDelete('restrict');

            // Data stok
            $table->integer('stok_sebelum');
            $table->integer('stok_sesudah');
            $table->integer('selisih'); // Bisa negatif

            // Nilai finansial
            $table->decimal('harga_satuan', 15, 2)->default(0);

            // Alasan (enum)
            $table->enum('alasan_kode', [
                'DAMAGE',
                'EXPIRED',
                'THEFT',
                'RECOUNT_CORRECTION',
                'SUPPLIER_SHORT_SHIP',
                'DATA_ENTRY_CORRECTION',
                'OTHER',
            ]);

            $table->text('catatan')->nullable();
            $table->string('bukti_foto')->nullable();
            $table->timestamp('tanggal_kejadian')->nullable();

            $table->timestamps();

            // Index untuk query riwayat per barang
            $table->index(['barang_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_adjustments');
    }
};
