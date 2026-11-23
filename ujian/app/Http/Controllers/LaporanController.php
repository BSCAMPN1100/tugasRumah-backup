<?php

namespace App\Http\Controllers;

use App\Models\Penjualan;
use App\Models\Pembelian;
use App\Models\Barang;
use Illuminate\Http\Request;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class LaporanController extends Controller
{
    // ============================================================
    // KONFIGURASI
    // ============================================================
    private const STOK_MINIMUM = 10;      // Threshold stok menipis
    private const LIMIT_TOP = 10;         // Limit produk terlaris

    // ============================================================
    // INDEX - MAIN METHOD
    // ============================================================
    public function index(Request $request)
    {
        // Ambil parameter periode (default: bulan ini)
        $periode = $request->get('periode', 'bulan');
        $dari = $request->get('dari');
        $sampai = $request->get('sampai');

        // Tentukan rentang tanggal (CP 1: sekarang support 'semua' & 'bulan_lalu')
        [$startDate, $endDate, $labelPeriode] = $this->getRentangTanggal($periode, $dari, $sampai);

        // ==================== PENJUALAN (PEMASUKAN) ====================
        $queryPenjualan = Penjualan::whereBetween('created_at', [$startDate, $endDate]);
        $totalOmzet = (clone $queryPenjualan)->sum('total_harga') ?? 0;
        $totalKeuntunganKotor = (clone $queryPenjualan)->sum('keuntungan_kotor') ?? 0;
        $totalTransaksiPenjualan = (clone $queryPenjualan)->count();

        $transaksiPenjualan = $queryPenjualan->with('user', 'detail')
            ->orderBy('created_at', 'desc')
            ->get();

        // ==================== PEMBELIAN (PENGELUARAN) ====================
        $queryPembelian = Pembelian::whereBetween('created_at', [$startDate, $endDate])
            ->where('status', 'selesai');

        $totalPengeluaran = (clone $queryPembelian)->sum('total_harga') ?? 0;
        $totalTransaksiPembelian = (clone $queryPembelian)->count();

        $transaksiPembelian = $queryPembelian->with('supplier', 'detail')
            ->orderBy('created_at', 'desc')
            ->get();

        // ==================== CP 2: LABA RUGI ====================
        $totalPenjualan = $totalOmzet;
        $totalHPP = $totalPengeluaran;          // Pendekatan sederhana: HPP = total pembelian
        $labaKotor = $totalPenjualan - $totalHPP;
        $totalBeban = 0;                        // Placeholder: belum ada fitur beban operasional
        $labaBersih = $labaKotor - $totalBeban;

        // ==================== CP 3: ARUS KAS ====================
        $kasMasuk = $totalOmzet;
        $kasKeluar = $totalPengeluaran;
        $arusKasBersih = $kasMasuk - $kasKeluar;

        // ==================== CP 5: LAPORAN PER PRODUK ====================
        $produkTerjual = DB::table('penjualan_detail')
            ->join('transaksi_penjualan', 'penjualan_detail.penjualan_id', '=', 'transaksi_penjualan.id')
            ->whereBetween('transaksi_penjualan.created_at', [$startDate, $endDate])
            ->select(
                'penjualan_detail.barang_id',
                'penjualan_detail.nama_barang_snapshot',
                'penjualan_detail.satuan_snapshot',
                DB::raw('SUM(penjualan_detail.jumlah) as total_terjual'),
                DB::raw('SUM(penjualan_detail.subtotal) as total_omzet')
            )
            ->groupBy('penjualan_detail.barang_id', 'penjualan_detail.nama_barang_snapshot', 'penjualan_detail.satuan_snapshot')
            ->orderByDesc('total_omzet')
            ->limit(self::LIMIT_TOP)
            ->get();

        // ==================== CP 6: LAPORAN PER SALES ====================
        $salesPerforma = DB::table('transaksi_penjualan')
            ->join('users', 'transaksi_penjualan.user_id', '=', 'users.id')
            ->whereBetween('transaksi_penjualan.created_at', [$startDate, $endDate])
            ->select(
                'users.id as user_id',
                'users.display_name',
                'users.name',
                'users.deleted_at',
                DB::raw('COUNT(transaksi_penjualan.id) as total_transaksi'),
                DB::raw('SUM(transaksi_penjualan.total_harga) as total_omzet'),
                DB::raw('SUM(transaksi_penjualan.keuntungan_kotor) as total_keuntungan')
            )
            ->groupBy('users.id', 'users.display_name', 'users.name', 'users.deleted_at')
            ->orderByDesc('total_omzet')
            ->get();

        // ==================== CP 8: LAPORAN PER SUPPLIER ====================
        $supplierTerbanyak = DB::table('pembelian')
            ->join('suppliers', 'pembelian.supplier_id', '=', 'suppliers.id')
            ->whereBetween('pembelian.created_at', [$startDate, $endDate])
            ->where('pembelian.status', 'selesai')
            ->select(
                'suppliers.id as supplier_id',
                'suppliers.nama',
                'suppliers.deleted_at',
                DB::raw('COUNT(pembelian.id) as total_transaksi'),
                DB::raw('SUM(pembelian.total_harga) as total_pembelian')
            )
            ->groupBy('suppliers.id', 'suppliers.nama', 'suppliers.deleted_at')
            ->orderByDesc('total_pembelian')
            ->get();

        // ==================== CP 9: STOK MENIPIS ====================
        $stokMenipis = Barang::where('stok', '<', self::STOK_MINIMUM)
            ->orderBy('stok', 'asc')
            ->get();

        // ==================== CP 7: INSIGHT OTOMATIS ====================
        $insights = $this->buildInsights(
            $labaBersih, $produkTerjual, $salesPerforma,
            $stokMenipis, $totalTransaksiPenjualan, $totalTransaksiPembelian
        );

        // ==================== RETURN VIEW ====================
        return view('laporan.index', compact(
            // Filter
            'periode', 'dari', 'sampai', 'labelPeriode',
            // Penjualan
            'totalOmzet', 'totalKeuntunganKotor', 'totalTransaksiPenjualan', 'transaksiPenjualan',
            // Pembelian
            'totalPengeluaran', 'totalTransaksiPembelian', 'transaksiPembelian',
            // CP 2 - Laba Rugi
            'totalPenjualan', 'totalHPP', 'labaKotor', 'totalBeban', 'labaBersih',
            // CP 3 - Arus Kas
            'kasMasuk', 'kasKeluar', 'arusKasBersih',
            // CP 5 - Per Produk
            'produkTerjual',
            // CP 6 - Per Sales
            'salesPerforma',
            // CP 7 - Insight
            'insights',
            // CP 8 - Per Supplier
            'supplierTerbanyak',
            // CP 9 - Stok Menipis
            'stokMenipis'
        ));
    }

    // ============================================================
    // HELPER: BUAT INSIGHT OTOMATIS
    // ============================================================
    private function buildInsights(
        $labaBersih,
        $produkTerjual,
        $salesPerforma,
        $stokMenipis,
        $totalTransaksiPenjualan,
        $totalTransaksiPembelian
    ) {
        $insights = [];

        // Insight 1: Status laba bersih
        if ($labaBersih > 0) {
            $insights[] = [
                'type' => 'success',
                'icon' => '✅',
                'message' => 'Laba bersih positif: Rp ' . number_format($labaBersih, 0, ',', '.') . ' pada periode ini.',
            ];
        } elseif ($labaBersih < 0) {
            $insights[] = [
                'type' => 'warning',
                'icon' => '⚠️',
                'message' => 'Laba bersih negatif (Rp ' . number_format(abs($labaBersih), 0, ',', '.') . '). Pengeluaran melebihi pendapatan.',
            ];
        }

        // Insight 2: Top produk
        if ($produkTerjual->count() > 0) {
            $top = $produkTerjual->first();
            $insights[] = [
                'type' => 'info',
                'icon' => '🏆',
                'message' => 'Produk terlaris: ' . $top->nama_barang_snapshot . ' (' . $top->total_terjual . ' unit terjual).',
            ];
        }

        // Insight 3: Top sales
        if ($salesPerforma->count() > 0) {
            $topSales = $salesPerforma->first();
            $namaSales = $topSales->display_name ?? $topSales->name;
            $insights[] = [
                'type' => 'info',
                'icon' => '👥',
                'message' => 'Sales terbaik: ' . $namaSales . ' (Rp ' . number_format($topSales->total_omzet, 0, ',', '.') . ').',
            ];
        }

        // Insight 4: Stok menipis
        if ($stokMenipis->count() > 0) {
            $insights[] = [
                'type' => 'warning',
                'icon' => '📦',
                'message' => $stokMenipis->count() . ' barang dengan stok menipis (di bawah ' . self::STOK_MINIMUM . ' unit). Segera restock!',
            ];
        }

        // Insight 5: Belum ada transaksi
        if ($totalTransaksiPenjualan === 0 && $totalTransaksiPembelian === 0) {
            $insights = [[
                'type' => 'info',
                'icon' => 'ℹ️',
                'message' => 'Belum ada transaksi pada periode ini. Coba ubah filter periode.',
            ]];
        }

        return $insights;
    }

    // ============================================================
    // HELPER: TENTUKAN RENTANG TANGGAL
    // ============================================================
    private function getRentangTanggal($periode, $dari, $sampai)
    {
        $now = Carbon::now();

        switch ($periode) {
            case 'hari':
                return [$now->copy()->startOfDay(), $now->copy()->endOfDay(), 'Hari Ini'];

            case '7hari':
                return [$now->copy()->subDays(6)->startOfDay(), $now->copy()->endOfDay(), '7 Hari Terakhir'];

            case '30hari':
                return [$now->copy()->subDays(29)->startOfDay(), $now->copy()->endOfDay(), '30 Hari Terakhir'];

            case 'bulan':
                return [$now->copy()->startOfMonth(), $now->copy()->endOfMonth(), 'Bulan Ini'];

            case 'bulan_lalu':
                return [
                    $now->copy()->subMonth()->startOfMonth(),
                    $now->copy()->subMonth()->endOfMonth(),
                    'Bulan Lalu',
                ];

            case 'semua':
                return [
                    Carbon::create(2000, 1, 1)->startOfDay(),
                    Carbon::now()->endOfDay(),
                    'Semua Transaksi',
                ];

            case 'custom':
                if ($dari && $sampai) {
                    return [
                        Carbon::parse($dari)->startOfDay(),
                        Carbon::parse($sampai)->endOfDay(),
                        Carbon::parse($dari)->format('d/m/Y') . ' - ' . Carbon::parse($sampai)->format('d/m/Y'),
                    ];
                }
                // Fallback kalau custom kosong
                return [$now->copy()->startOfMonth(), $now->copy()->endOfMonth(), 'Bulan Ini'];

            default:
                return [$now->copy()->startOfMonth(), $now->copy()->endOfMonth(), 'Bulan Ini'];
        }
    }
}