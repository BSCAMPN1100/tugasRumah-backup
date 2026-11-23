<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StockAdjustment extends Model
{
    use HasFactory;

    protected $table = 'stock_adjustments';

    protected $fillable = [
        'barang_id',
        'user_id',
        'stok_sebelum',
        'stok_sesudah',
        'selisih',
        'harga_satuan',
        'alasan_kode',
        'catatan',
        'bukti_foto',
        'tanggal_kejadian',
    ];

    protected $casts = [
        'stok_sebelum' => 'integer',
        'stok_sesudah' => 'integer',
        'selisih' => 'integer',
        'harga_satuan' => 'decimal:2',
        'tanggal_kejadian' => 'datetime',
    ];

    // ============================================================
    // RELASI
    // ============================================================
    public function barang()
    {
        return $this->belongsTo(Barang::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    // ============================================================
    // HELPER: Label Alasan (untuk tampilan)
    // ============================================================
    public function alasanLabel(): string
    {
        return match($this->alasan_kode) {
            'DAMAGE' => 'Barang Rusak',
            'EXPIRED' => 'Kedaluwarsa',
            'THEFT' => 'Hilang / Dicuri',
            'RECOUNT_CORRECTION' => 'Koreksi Salah Hitung',
            'SUPPLIER_SHORT_SHIP' => 'Kiriman Kurang dari Supplier',
            'DATA_ENTRY_CORRECTION' => 'Koreksi Salah Input',
            'OTHER' => 'Lainnya',
            default => $this->alasan_kode,
        };
    }

    // ============================================================
    // HELPER: Icon Alasan (untuk tampilan)
    // ============================================================
    public function alasanIcon(): string
    {
        return match($this->alasan_kode) {
            'DAMAGE' => '💔',
            'EXPIRED' => '⏰',
            'THEFT' => '🚨',
            'RECOUNT_CORRECTION' => '🔢',
            'SUPPLIER_SHORT_SHIP' => '📦',
            'DATA_ENTRY_CORRECTION' => '✏️',
            'OTHER' => '📝',
            default => '📌',
        };
    }

    // ============================================================
    // HELPER: Arah Selisih
    // ============================================================
    public function isPenambahan(): bool
    {
        return $this->selisih > 0;
    }

    public function isPengurangan(): bool
    {
        return $this->selisih < 0;
    }
}
