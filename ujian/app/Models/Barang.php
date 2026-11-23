<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Barang extends Model
{
    use HasFactory;

    protected $table = 'barang';

    protected $fillable = ['nama', 'satuan', 'stok', 'harga_modal', 'harga_jual'];

    public function stockAdjustments()
    {
        return $this->hasMany(StockAdjustment::class)->orderBy('created_at', 'desc');
    }
}
