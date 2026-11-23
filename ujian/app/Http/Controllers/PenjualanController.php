<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Models\Penjualan;
use App\Models\PenjualanDetail;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PenjualanController extends Controller
{
public function index()
{
    $user = auth()->user();
    
    // PERBAIKAN DI SINI: Tambahkan withTrashed() agar user yang dihapus tetap bisa dibaca
    $query = Penjualan::with([
        'user' => function ($q) {
            $q->withTrashed();
        },
        'detail.barang'
    ])->orderBy('created_at', 'desc');
    
    // Jika sales, filter hanya miliknya sendiri
    if ($user->role === 'sales') {
        $query->where('user_id', $user->id);
    }
    
    $penjualan = $query->get();
    $role = $user->role;
    
    return view('penjualan.index', compact('penjualan', 'role'));
}
    public function create()
    {
        $barang = Barang::where('stok', '>', 0)->get();
        return view('penjualan.create', compact('barang'));
    }
    public function edit($id)
{
    $penjualan = Penjualan::with('detail.barang')->findOrFail($id);
    $barang = Barang::where('stok', '>', 0)->get();
    return view('penjualan.edit', compact('penjualan', 'barang'));
}
public function update(Request $request, $id)
    {
        try {
            $validator = validator($request->all(), [
                'items' => 'required|array|min:1',
                'items.*.barang_id' => 'required|exists:barang,id',
                'items.*.jumlah' => 'required|integer|min:1',
                'items.*.harga_jual_saat_transaksi' => 'required|numeric|min:0',
                'uang_dibayar' => 'required|numeric|min:0',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'errors' => $validator->errors()
                ], 422);
            }

            DB::transaction(function () use ($request, $id) {
                $penjualan = Penjualan::with('detail')->findOrFail($id);

                // ============================================================
                // STEP 1: Kumpulkan semua ID barang yang terlibat (lama + baru)
                // ============================================================
                $affectedBarangIds = collect($penjualan->detail)->pluck('barang_id')
                    ->merge(collect($request->items)->pluck('barang_id'))
                    ->unique();

                // ============================================================
                // STEP 2: Load SEMUA barang ke dalam Cache (Hanya 1x per barang)
                // ============================================================
                $barangCache = [];
                foreach ($affectedBarangIds as $bId) {
                    $barangCache[$bId] = Barang::findOrFail($bId);
                } // <--- INI YANG SEBELUMNYA HILANG

                // ============================================================
                // STEP 3: Rollback stok lama (menggunakan instance dari Cache)
                // ============================================================
                foreach ($penjualan->detail as $detail) {
                    $barangCache[$detail->barang_id]->stok += $detail->jumlah;
                }

                // ============================================================
                // STEP 4: Validasi stok setelah rollback
                // ============================================================
                foreach ($request->items as $item) {
                    $stokTersedia = $barangCache[$item['barang_id']]->stok;
                    if ($item['jumlah'] > $stokTersedia) {
                        throw new \Exception(
                            "Stok {$barangCache[$item['barang_id']]->nama} tidak mencukupi (tersedia: {$stokTersedia}, diminta: {$item['jumlah']})."
                        );
                    }
                }

                // ============================================================
                // STEP 5: Simpan HASIL ROLLBACK ke database
                // ============================================================
                foreach ($affectedBarangIds as $bId) {
                    $barangCache[$bId]->save();
                }

                // ============================================================
                // STEP 6: Hapus detail lama
                // ============================================================
                $penjualan->detail()->delete();

                // ============================================================
                // STEP 7: Hitung ulang & Terapkan stok baru (menggunakan Cache yang sama)
                // ============================================================
                $totalHarga = 0;
                $totalKeuntungan = 0;

                foreach ($request->items as $item) {
                    $barang = $barangCache[$item['barang_id']]; // Ambil dari cache, JANGAN findOrFail lagi!
                    
                    $subtotal = $item['jumlah'] * $item['harga_jual_saat_transaksi'];
                    $keuntungan = ($item['harga_jual_saat_transaksi'] - $barang->harga_modal) * $item['jumlah'];
                    
                    $totalHarga += $subtotal;
                    $totalKeuntungan += $keuntungan;

                    // Simpan detail baru dengan snapshot
                    PenjualanDetail::create([
                        'penjualan_id' => $penjualan->id,
                        'barang_id' => $item['barang_id'],
                        'nama_barang_snapshot' => $barang->nama,
                        'satuan_snapshot' => $barang->satuan,
                        'jumlah' => $item['jumlah'],
                        'harga_jual_saat_transaksi' => $item['harga_jual_saat_transaksi'],
                        'subtotal' => $subtotal,
                    ]);

                    // Kurangi stok dengan jumlah baru (langsung pada instance cache)
                    $barang->stok -= $item['jumlah'];
                }

                // ============================================================
                // STEP 8: Simpan perubahan stok akhir & Update Header
                // ============================================================
                foreach ($affectedBarangIds as $bId) {
                    $barangCache[$bId]->save();
                }

                $uangDibayar = $request->uang_dibayar ?? $penjualan->uang_dibayar;
                $kembalian = $uangDibayar - $totalHarga;

                $penjualan->update([
                    // TIDAK ADA 'kasir_nama_snapshot' di sini. Nama kasir asli tetap aman.
                    'total_harga' => $totalHarga,
                    'keuntungan_kotor' => $totalKeuntungan,
                    'uang_dibayar' => $uangDibayar,
                    'kembalian' => $kembalian,
                ]);
            });

            return response()->json([
                'success' => true,
                'message' => 'Penjualan berhasil diupdate!'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 500);
        }
    }
public function success($id)
{
    $penjualan = Penjualan::with('user', 'detail.barang')->findOrFail($id);
    return view('penjualan.success', compact('penjualan'));
}
public function store(Request $request)
{
    \Log::info('STORE PENJUALAN', [
        'all' => $request->all(),
        'uang_dibayar_dari_request' => $request->uang_dibayar,
    ]);
    try {
        // Validasi
        $validator = validator($request->all(), [
            'items' => 'required|array|min:1',
            'items.*.barang_id' => 'required|exists:barang,id',
            'items.*.jumlah' => 'required|integer|min:1',
            'items.*.harga_jual_saat_transaksi' => 'required|numeric|min:0',
            'uang_dibayar' => 'required|numeric|min:0',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        // Cek duplikasi barang
        $barangIds = array_column($request->items, 'barang_id');
        if (count($barangIds) !== count(array_unique($barangIds))) {
            return response()->json([
                'success' => false,
                'message' => 'Tidak boleh ada duplikasi barang dalam satu transaksi!'
            ], 422);
        }

        // Hitung total
        $totalHarga = 0;
        foreach ($request->items as $item) {
            $totalHarga += $item['jumlah'] * $item['harga_jual_saat_transaksi'];
        }

        // Validasi uang dibayar >= total
        if ($request->uang_dibayar < $totalHarga) {
            return response()->json([
                'success' => false,
                'message' => 'Uang dibayar kurang dari total transaksi!'
            ], 422);
        }

        $kembalian = $request->uang_dibayar - $totalHarga;

        // Simpan dalam transaction
        $penjualan = null;
        DB::transaction(function () use ($request, $totalHarga, $kembalian, &$penjualan) {
            // Hitung total keuntungan
            $totalKeuntungan = 0;
            foreach ($request->items as $item) {
                $barang = Barang::findOrFail($item['barang_id']);
                $keuntungan = ($item['harga_jual_saat_transaksi'] - $barang->harga_modal) * $item['jumlah'];
                $totalKeuntungan += $keuntungan;
            }

            // Simpan header
            $penjualan = Penjualan::create([
                'user_id' => auth()->id(),
		'kasir_nama_snapshot' => auth()->user()->display_name ?? auth()->user()->name,
                'total_harga' => $totalHarga,
                'keuntungan_kotor' => $totalKeuntungan,
                'uang_dibayar' => $request->uang_dibayar,
                'kembalian' => $kembalian,
            ]);

            // Simpan detail & kurangi stok
            foreach ($request->items as $item) {
                $barang = Barang::findOrFail($item['barang_id']);

                PenjualanDetail::create([
                    'penjualan_id' => $penjualan->id,
                    'barang_id' => $item['barang_id'],
                    'nama_barang_snapshot' => $barang->nama,
                    'satuan_snapshot' => $barang->satuan,
                    'jumlah' => $item['jumlah'],
                    'harga_jual_saat_transaksi' => $item['harga_jual_saat_transaksi'],
                    'subtotal' => $item['jumlah'] * $item['harga_jual_saat_transaksi'],
                ]);

                $barang->stok -= $item['jumlah'];
                $barang->save();
            }
        });

        // Tentukan redirect ke halaman success
        return response()->json([
            'success' => true,
            'message' => 'Penjualan berhasil dicatat!',
            'redirect_url' => route('penjualan.success', $penjualan->id),
        ]);

    } catch (\Exception $e) {
        return response()->json([
            'success' => false,
            'message' => $e->getMessage()
        ], 500);
    }
}
}
