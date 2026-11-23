<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Models\Pembelian;
use App\Models\PembelianDetail;
use App\Models\Supplier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PembelianController extends Controller
{
    // ============================================================
    // INDEX - List pembelian (dengan filter status + scoping sales)
    // ============================================================
    public function index(Request $request)
    {
        $user = auth()->user();
        $statusFilter = $request->get('status', 'semua');

        $query = Pembelian::with([
    'supplier',
    'detail.barang',
    'createdBy' => function ($q) {
        $q->withTrashed();
    },
    'approvedBy' => function ($q) {
        $q->withTrashed();
    }
])
            ->orderBy('created_at', 'desc');

        // Sales: hanya lihat pembelian miliknya sendiri
        if ($user->role === 'sales') {
            $query->where('created_by', $user->id);
        }

        // Filter status (kecuali 'semua')
        if ($statusFilter !== 'semua') {
            $query->where('status', $statusFilter);
        }

        $pembelian = $query->get();
        $role = $user->role;

        // Badge: hitung pending (untuk admin)
        $pendingCount = 0;
        if ($user->role === 'admin') {
            $pendingCount = Pembelian::where('status', 'pending')->count();
        }

        return view('pembelian.index', compact('pembelian', 'role', 'statusFilter', 'pendingCount'));
    }

    // ============================================================
    // CREATE - Form tambah pembelian
    // ============================================================
    public function create()
    {
        $barang = Barang::all();
        $supplier = Supplier::all();
        return view('pembelian.create', compact('barang', 'supplier'));
    }

    // ============================================================
    // STORE - Simpan pembelian baru
    // Admin: langsung selesai + update stok
    // Sales: pending, tunggu approval
    // ============================================================
    public function store(Request $request)
    {
        try {
            $validator = validator($request->all(), [
                'supplier_id' => 'required|exists:suppliers,id',
                'items' => 'required|array|min:1',
                'items.*.barang_id' => 'required|exists:barang,id',
                'items.*.jumlah' => 'required|integer|min:1',
                'items.*.harga_modal_saat_beli' => 'required|numeric|min:0',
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

            $user = auth()->user();
            $isAdmin = $user->role === 'admin';
            $status = $isAdmin ? 'selesai' : 'pending';
            $approvedBy = $isAdmin ? $user->id : null;
            $approvedAt = $isAdmin ? now() : null;

            $supplier = Supplier::findOrFail($request->supplier_id);

            DB::transaction(function () use ($request, $supplier, $user, $status, $approvedBy, $approvedAt, $isAdmin) {
                $totalHarga = 0;
                foreach ($request->items as $item) {
                    $totalHarga += $item['jumlah'] * $item['harga_modal_saat_beli'];
                }

                $pembelian = Pembelian::create([
                    'supplier_id' => $request->supplier_id,
                    'nama_supplier_snapshot' => $supplier->nama,
                    'total_harga' => $totalHarga,
                    'status' => $status,
                    'created_by' => $user->id,
                    'approved_by' => $approvedBy,
                    'approved_at' => $approvedAt,
                ]);

                foreach ($request->items as $item) {
                    $barang = Barang::findOrFail($item['barang_id']);

                    PembelianDetail::create([
                        'pembelian_id' => $pembelian->id,
                        'barang_id' => $item['barang_id'],
                        'nama_barang_snapshot' => $barang->nama,
                        'satuan_snapshot' => $barang->satuan,
                        'jumlah' => $item['jumlah'],
                        'harga_modal_saat_beli' => $item['harga_modal_saat_beli'],
                        'subtotal' => $item['jumlah'] * $item['harga_modal_saat_beli'],
                    ]);

                    // HANYA ADMIN yang update stok langsung
                    if ($isAdmin) {
                        $barang->stok += $item['jumlah'];
                        $barang->harga_modal = $item['harga_modal_saat_beli'];
                        $barang->save();
                    }
                }
            });

            return response()->json([
                'success' => true,
                'message' => $isAdmin
                    ? 'Pembelian berhasil dicatat! Stok sudah diperbarui.'
                    : 'Pembelian diajukan! Menunggu persetujuan admin.',
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 500);
        }
    }

    // ============================================================
    // EDIT - Hanya untuk pembelian dengan status "selesai"
    // ============================================================
    public function edit($id)
    {
        $pembelian = Pembelian::with('detail.barang')->findOrFail($id);

        if ($pembelian->status === 'pending') {
            return redirect()->route('pembelian.index')
                ->with('error', 'Pembelian pending tidak bisa diedit. Silakan approve atau reject terlebih dahulu.');
        }

        if ($pembelian->status === 'rejected' || $pembelian->status === 'batal') {
            return redirect()->route('pembelian.index')
                ->with('error', 'Pembelian yang sudah ditolak atau dibatalkan tidak bisa diedit.');
        }

        $barang = Barang::all();
        $supplier = Supplier::all();
        return view('pembelian.edit', compact('pembelian', 'barang', 'supplier'));
    }

    // ============================================================
    // UPDATE - Hanya untuk pembelian selesai
    // ============================================================
    // ============================================================
// UPDATE - Hanya untuk pembelian selesai (pendekatan DELTA)
// ============================================================
public function update(Request $request, $id)
{
    try {
        $validator = validator($request->all(), [
            'supplier_id' => 'required|exists:suppliers,id',
            'items' => 'required|array|min:1',
            'items.*.barang_id' => 'required|exists:barang,id',
            'items.*.jumlah' => 'required|integer|min:1',
            'items.*.harga_modal_saat_beli' => 'required|numeric|min:0',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        DB::transaction(function () use ($request, $id) {
            $pembelian = Pembelian::with('detail')->findOrFail($id);

            if ($pembelian->status !== 'selesai') {
                throw new \Exception('Hanya pembelian selesai yang bisa diedit.');
            }

            // ============================================================
            // STEP 1: HITUNG DELTA PER BARANG (bukan rollback + apply)
            // ============================================================
            $oldDetails = $pembelian->detail->keyBy('barang_id');
            $newItems = collect($request->items)->keyBy('barang_id');
            $allBarangIds = $oldDetails->keys()->merge($newItems->keys())->unique();

            // ============================================================
            // STEP 2: VALIDASI & TERAPKAN DELTA
            // ============================================================
            foreach ($allBarangIds as $barangId) {
                $oldQty = $oldDetails->has($barangId) ? $oldDetails[$barangId]->jumlah : 0;
                $newQty = $newItems->has($barangId) ? (int) $newItems[$barangId]['jumlah'] : 0;

                $delta = $newQty - $oldQty;

                if ($delta === 0) {
                    continue; // Tidak ada perubahan untuk barang ini
                }

                $barang = Barang::findOrFail($barangId);

                // Kalau delta negatif (stok berkurang), cek stok cukup
                if ($delta < 0 && $barang->stok < abs($delta)) {
                    throw new \Exception(
                        "Stok {$barang->nama} tidak mencukupi untuk edit pembelian (tersedia: {$barang->stok}, butuh pengurangan: " . abs($delta) . ")."
                    );
                }

                $barang->stok += $delta;
                $barang->save();
                // CATATAN: harga_modal TIDAK diupdate di sini
                // (biarkan dari pembelian terakhir yang valid, bukan dari edit)
            }

            // ============================================================
            // STEP 3: HAPUS DETAIL LAMA
            // ============================================================
            $pembelian->detail()->delete();

            // ============================================================
            // STEP 4: HITUNG TOTAL BARU & UPDATE HEADER
            // ============================================================
            $totalHarga = 0;
            foreach ($request->items as $item) {
                $totalHarga += $item['jumlah'] * $item['harga_modal_saat_beli'];
            }

            $pembelian->update([
                'supplier_id' => $request->supplier_id,
                'total_harga' => $totalHarga,
            ]);

            // ============================================================
            // STEP 5: SIMPAN DETAIL BARU (SNAPSHOT)
            // ============================================================
            foreach ($request->items as $item) {
                $barang = Barang::findOrFail($item['barang_id']);

                $pembelian->detail()->create([
                    'barang_id' => $item['barang_id'],
                    'nama_barang_snapshot' => $barang->nama,
                    'satuan_snapshot' => $barang->satuan,
                    'jumlah' => $item['jumlah'],
                    'harga_modal_saat_beli' => $item['harga_modal_saat_beli'],
                    'subtotal' => $item['jumlah'] * $item['harga_modal_saat_beli'],
                ]);
            }
        });

        return response()->json([
            'success' => true,
            'message' => 'Pembelian berhasil diupdate!'
        ]);

    } catch (\Exception $e) {
        return response()->json([
            'success' => false,
            'message' => $e->getMessage()
        ], 500);
    }
}

    // ============================================================
    // APPROVE - Admin menyetujui pembelian pending
    // ============================================================
    public function approve($id)
    {
        if (auth()->user()->role !== 'admin') {
            return response()->json(['success' => false, 'message' => 'Hanya admin yang bisa approve.'], 403);
        }

        try {
            DB::transaction(function () use ($id) {
                $pembelian = Pembelian::with('detail')->findOrFail($id);

                if ($pembelian->status !== 'pending') {
                    throw new \Exception('Hanya pembelian dengan status pending yang bisa disetujui.');
                }

                // Update stok di sini (baru saat approve)
                foreach ($pembelian->detail as $detail) {
                    $barang = Barang::findOrFail($detail->barang_id);
                    $barang->stok += $detail->jumlah;
                    $barang->harga_modal = $detail->harga_modal_saat_beli;
                    $barang->save();
                }

                $pembelian->update([
                    'status' => 'selesai',
                    'approved_by' => auth()->id(),
                    'approved_at' => now(),
                ]);
            });

            return response()->json([
                'success' => true,
                'message' => 'Pembelian disetujui! Stok sudah diperbarui.'
            ]);

        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    // ============================================================
    // REJECT - Admin menolak pembelian pending
    // ============================================================
    public function reject($id)
    {
        if (auth()->user()->role !== 'admin') {
            return response()->json(['success' => false, 'message' => 'Hanya admin yang bisa reject.'], 403);
        }

        try {
            $pembelian = Pembelian::findOrFail($id);

            if ($pembelian->status !== 'pending') {
                throw new \Exception('Hanya pembelian dengan status pending yang bisa ditolak.');
            }

            $pembelian->update([
                'status' => 'rejected',
                'approved_by' => auth()->id(),
                'approved_at' => now(),
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Pembelian ditolak.'
            ]);

        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    // ============================================================
    // BATAL - Batalkan pembelian
    // Sales: hanya pending miliknya (tidak ada perubahan stok)
    // Admin: selesai (kembalikan stok)
    // ============================================================
    public function batal($id)
    {
        try {
            $user = auth()->user();

            DB::transaction(function () use ($id, $user) {
                $pembelian = Pembelian::with('detail')->findOrFail($id);

                // ============ SALES ============
                if ($user->role === 'sales') {
                    if ($pembelian->status !== 'pending') {
                        throw new \Exception('Sales hanya bisa membatalkan pembelian yang masih pending.');
                    }
                    if ($pembelian->created_by !== $user->id) {
                        throw new \Exception('Anda hanya bisa membatalkan pembelian milik Anda sendiri.');
                    }

                    $pembelian->update(['status' => 'batal']);
                    return;
                }

                // ============ ADMIN ============
                if ($pembelian->status === 'batal') {
                    throw new \Exception('Pembelian sudah dibatalkan sebelumnya.');
                }

                if ($pembelian->status === 'pending') {
                    $pembelian->update(['status' => 'batal']);
                    return;
                }

                if ($pembelian->status === 'rejected') {
                    throw new \Exception('Pembelian yang sudah ditolak tidak bisa dibatalkan.');
                }

                // Status selesai: kembalikan stok
                foreach ($pembelian->detail as $detail) {
                    $barang = Barang::findOrFail($detail->barang_id);
                    if ($barang->stok < $detail->jumlah) {
                        throw new \Exception("Stok {$barang->nama} tidak mencukupi untuk pembatalan (tersisa {$barang->stok}, butuh {$detail->jumlah}).");
                    }
                }

                foreach ($pembelian->detail as $detail) {
                    $barang = Barang::findOrFail($detail->barang_id);
                    $barang->stok -= $detail->jumlah;
                    $barang->save();
                }

                $pembelian->update(['status' => 'batal']);
            });

            return redirect()->route('pembelian.index')
                ->with('success', 'Pembelian berhasil dibatalkan.');

        } catch (\Exception $e) {
            return redirect()->route('pembelian.index')
                ->with('error', 'Gagal membatalkan: ' . $e->getMessage());
        }
    }
}