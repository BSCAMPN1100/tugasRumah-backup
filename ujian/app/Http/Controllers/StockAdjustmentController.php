<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Models\StockAdjustment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class StockAdjustmentController extends Controller
{
    /**
     * Form untuk menyesuaikan stok barang.
     */
    public function create($barang_id)
    {
        $barang = Barang::findOrFail($barang_id);
        return view('stock-adjustment.create', compact('barang'));
    }

    /**
     * Simpan adjustment + update stok barang.
     */
    public function store(Request $request, $barang_id)
    {
        $barang = Barang::findOrFail($barang_id);

        // Validasi
        $validator = Validator::make($request->all(), [
            'stok_baru' => 'required|integer|min:0',
            'alasan_kode' => 'required|in:DAMAGE,EXPIRED,THEFT,RECOUNT_CORRECTION,SUPPLIER_SHORT_SHIP,DATA_ENTRY_CORRECTION,OTHER',
            'catatan' => 'nullable|string|max:1000',
            'bukti_foto' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
            'tanggal_kejadian' => 'nullable|date',
        ]);

        if ($validator->fails()) {
            return redirect()->back()->withErrors($validator)->withInput();
        }

        // Cegah adjustment tanpa perubahan
        if ((int) $request->stok_baru === (int) $barang->stok) {
            return redirect()->back()
                ->with('error', 'Stok baru sama dengan stok sekarang. Tidak ada perubahan yang perlu dicatat.')
                ->withInput();
        }

        try {
            $fotoPath = null;

            // Upload foto langsung ke public/uploads/stock-adjustments/
            if ($request->hasFile('bukti_foto')) {
                $file = $request->file('bukti_foto');
                $filename = time() . '_' . preg_replace('/[^A-Za-z0-9._-]/', '_', $file->getClientOriginalName());
                $file->move(public_path('uploads/stock-adjustments'), $filename);
                $fotoPath = 'uploads/stock-adjustments/' . $filename;
            }

            DB::transaction(function () use ($request, $barang, $fotoPath) {
                $stokSebelum = $barang->stok;
                $stokSesudah = (int) $request->stok_baru;
                $selisih = $stokSesudah - $stokSebelum;

                StockAdjustment::create([
                    'barang_id' => $barang->id,
                    'user_id' => auth()->id(),
                    'stok_sebelum' => $stokSebelum,
                    'stok_sesudah' => $stokSesudah,
                    'selisih' => $selisih,
                    'harga_satuan' => $barang->harga_modal,
                    'alasan_kode' => $request->alasan_kode,
                    'catatan' => $request->catatan,
                    'bukti_foto' => $fotoPath,
                    'tanggal_kejadian' => $request->tanggal_kejadian ?? now(),
                ]);

                $barang->stok = $stokSesudah;
                $barang->save();
            });

            return redirect()->route('barang.index')
                ->with('success', "Stok {$barang->nama} berhasil disesuaikan.");
        } catch (\Exception $e) {
            // Hapus foto kalau transaksi gagal
            if ($fotoPath && file_exists(public_path($fotoPath))) {
                @unlink(public_path($fotoPath));
            }
            return redirect()->back()
                ->with('error', 'Gagal menyimpan adjustment: ' . $e->getMessage())
                ->withInput();
        }
    }

    /**
     * Riwayat adjustment untuk satu barang.
     */
    public function index($barang_id)
    {
        $barang = Barang::findOrFail($barang_id);
        $adjustments = StockAdjustment::where('barang_id', $barang_id)
            ->with('user')
            ->orderBy('created_at', 'desc')
            ->get();
        return view('stock-adjustment.index', compact('barang', 'adjustments'));
    }
}
