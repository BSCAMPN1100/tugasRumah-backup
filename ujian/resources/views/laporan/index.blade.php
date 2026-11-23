@extends('layouts.app')

@section('title', 'Laporan Keuangan · CatatRezekimu')

@push('styles')
<style>
    .card-laporan {
        background: white;
        border-radius: 16px;
        padding: 20px;
        box-shadow: 0 4px 12px rgba(0,0,0,0.05);
        margin-bottom: 16px;
    }

    .btn-primary-page {
        background: #0b3b2c;
        color: white;
        padding: 8px 16px;
        border-radius: 40px;
        font-weight: 600;
        font-size: 13px;
        cursor: pointer;
        border: none;
    }
    .btn-primary-page:hover { background: #082f23; }

    .btn-filter {
        background: #eef2f6;
        color: #1e293b;
        padding: 8px 16px;
        border-radius: 40px;
        text-decoration: none;
        display: inline-block;
        font-weight: 600;
        font-size: 13px;
        border: none;
        cursor: pointer;
    }
    .btn-filter:hover { background: #dce1e8; }
    .btn-filter.active { background: #0b3b2c; color: white; }

    .filter-group {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
        margin-bottom: 12px;
    }

    .custom-range {
        display: none;
        gap: 8px;
        margin-top: 8px;
    }
    .custom-range.active { display: flex; flex-wrap: wrap; }
    .custom-range input {
        padding: 6px 12px;
        border: 1px solid #d1d5db;
        border-radius: 12px;
        font-size: 13px;
    }

    .summary-grid {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 12px;
        margin-bottom: 16px;
    }
    .summary-card {
        background: #f8fafc;
        border: 1px solid #eef2f6;
        border-radius: 16px;
        padding: 16px;
        text-align: center;
    }
    .summary-card .label {
        font-size: 11px;
        color: #64748b;
        text-transform: uppercase;
        font-weight: 600;
        margin-bottom: 6px;
    }
    .summary-card .value {
        font-size: 18px;
        font-weight: 700;
        color: #0b3b2c;
    }
    .summary-card.income .value { color: #166534; }
    .summary-card.expense .value { color: #991b1b; }
    .summary-card.profit { background: #e6f0ec; }
    .summary-card.profit .value { color: #0b3b2c; font-size: 20px; }
    .summary-card.profit.negative { background: #fee2e2; }
    .summary-card.profit.negative .value { color: #991b1b; }

    .section-title {
        font-size: 16px;
        font-weight: 700;
        color: #0b3b2c;
        margin-bottom: 12px;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }
    .section-title .badge {
        font-size: 12px;
        background: #eef2f6;
        padding: 4px 12px;
        border-radius: 40px;
        color: #64748b;
        font-weight: 500;
    }

    .transaksi-item {
        background: #f8fafc;
        border: 1px solid #eef2f6;
        border-radius: 12px;
        padding: 12px 16px;
        margin-bottom: 8px;
    }
    .transaksi-item .header {
        display: flex;
        justify-content: space-between;
        margin-bottom: 4px;
    }
    .transaksi-item .id { font-weight: 700; color: #0b3b2c; }
    .transaksi-item .total { font-weight: 700; }
    .transaksi-item .total.in { color: #166534; }
    .transaksi-item .total.out { color: #991b1b; }
    .transaksi-item .info {
        font-size: 12px;
        color: #64748b;
        margin-bottom: 6px;
    }
    .transaksi-item .detail-list {
        font-size: 13px;
        color: #475569;
    }

    .empty-state {
        text-align: center;
        color: #94a3b8;
        padding: 20px 0;
        font-size: 13px;
    }
    .periode-info {
        font-size: 13px;
        color: #64748b;
        margin-bottom: 12px;
    }

    @media (max-width: 480px) {
        .summary-grid { grid-template-columns: 1fr; }
    }
/* ============================================================
   LABA RUGI
============================================================ */
.laba-rugi-item {
    display: flex;
    justify-content: space-between;
    padding: 10px 0;
    border-bottom: 1px dashed #e2e8f0;
    font-size: 14px;
}
.laba-rugi-item:last-of-type {
    border-bottom: none;
}
.laba-rugi-item .label {
    color: #475569;
}
.laba-rugi-item .value {
    font-weight: 600;
    color: #0f172a;
    text-align: right;
}
.laba-rugi-item .text-red {
    color: #991b1b;
}
.laba-rugi-item.total {
    font-weight: 700;
    border-top: 2px solid #0b3b2c;
    border-bottom: 2px solid #0b3b2c;
    margin: 8px 0;
    padding: 12px 0;
}
.laba-rugi-item.total .value {
    color: #0b3b2c;
}
.laba-rugi-item.grand-total {
    font-size: 16px;
    font-weight: 700;
    color: #0b3b2c;
    background: #e6f0ec;
    padding: 14px 16px;
    border-radius: 12px;
    margin-top: 12px;
    border-bottom: none;
}
.laba-rugi-item.grand-total .label {
    color: #0b3b2c;
}
.laba-rugi-item.grand-total .value {
    color: #0b3b2c;
    font-size: 18px;
}
.laba-rugi-item.grand-total.negative {
    background: #fee2e2;
}
.laba-rugi-item.grand-total.negative .label,
.laba-rugi-item.grand-total.negative .value {
    color: #991b1b;
}

/* ============================================================
   ARUS KAS
============================================================ */
.arus-kas-item {
    display: flex;
    justify-content: space-between;
    padding: 10px 0;
    border-bottom: 1px dashed #e2e8f0;
    font-size: 14px;
}
.arus-kas-item:last-of-type {
    border-bottom: none;
}
.arus-kas-item .label {
    color: #475569;
}
.arus-kas-item .value {
    font-weight: 600;
    text-align: right;
}
.arus-kas-item .text-green {
    color: #166534;
}
.arus-kas-item .text-red {
    color: #991b1b;
}
.arus-kas-item.total {
    font-weight: 700;
    border-top: 2px solid #0b3b2c;
    margin-top: 8px;
    padding: 12px 0;
    font-size: 16px;
}
.arus-kas-item.total .value {
    color: #0b3b2c;
}
.arus-kas-item.total.negative .value {
    color: #991b1b;
  }
/* ============================================================
   TABEL ANALISIS (Per Produk, Sales, Supplier)
============================================================ */
.analysis-table {
    width: 100%;
    border-collapse: collapse;
    font-size: 13px;
}
.analysis-table thead th {
    background: #f8fafc;
    text-align: left;
    padding: 10px 8px;
    font-weight: 600;
    color: #475569;
    font-size: 12px;
    text-transform: uppercase;
    letter-spacing: 0.3px;
    border-bottom: 2px solid #e2e8f0;
    white-space: nowrap;
}
.analysis-table thead th.text-right {
    text-align: right;
}
.analysis-table thead th.text-center {
    text-align: center;
}
.analysis-table tbody td {
    padding: 10px 8px;
    border-bottom: 1px solid #f1f5f9;
    color: #1e293b;
}
.analysis-table tbody td.text-right {
    text-align: right;
    font-variant-numeric: tabular-nums;
}
.analysis-table tbody td.text-center {
    text-align: center;
}
.analysis-table tbody tr:last-child td {
    border-bottom: none;
}
.analysis-table tbody tr:hover {
    background: #f8fafc;
}

.rank-badge {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 24px;
    height: 24px;
    border-radius: 50%;
    background: #e6f0ec;
    color: #0b3b2c;
    font-weight: 700;
    font-size: 12px;
}
.rank-badge.top-1 {
    background: #fef3c7;
    color: #92400e;
}
.rank-badge.top-2 {
    background: #e5e7eb;
    color: #374151;
}
.rank-badge.top-3 {
    background: #fed7aa;
    color: #9a3412;
}

.product-name-cell {
    font-weight: 600;
    color: #0f172a;
}
.product-unit-cell {
    font-size: 11px;
    color: #94a3b8;
    font-weight: 400;
}

.text-green {
    color: #166534 !important;
}
.text-red {
    color: #991b1b !important;
}
.text-muted {
    color: #94a3b8 !important;
    font-style: italic;
}

/* Table wrapper untuk mobile scroll */
.table-wrapper {
    overflow-x: auto;
    margin: 0 -8px;
    padding: 0 8px;
}

@media (max-width: 640px) {
    .analysis-table {
        font-size: 12px;
    }
    .analysis-table thead th,
    .analysis-table tbody td {
        padding: 8px 6px;
    }
    .analysis-table thead th {
        font-size: 10px;
    }
  }
/* ============================================================
   INSIGHT OTOMATIS
============================================================ */
.insight-list {
    display: flex;
    flex-direction: column;
    gap: 10px;
}
.insight-item {
    display: flex;
    align-items: flex-start;
    gap: 12px;
    padding: 12px 14px;
    border-radius: 12px;
    font-size: 14px;
    line-height: 1.5;
}
.insight-item .insight-icon {
    font-size: 20px;
    flex-shrink: 0;
}
.insight-item .insight-message {
    flex: 1;
    color: #1e293b;
}
.insight-item.insight-success {
    background: #dcfce7;
    border-left: 4px solid #166534;
}
.insight-item.insight-warning {
    background: #fef3c7;
    border-left: 4px solid #ca8a04;
}
.insight-item.insight-info {
    background: #e0f2fe;
    border-left: 4px solid #0369a1;
}
.insight-item.insight-danger {
    background: #fee2e2;
    border-left: 4px solid #991b1b;
}

/* ============================================================
   STOK MENIPIS
============================================================ */
.stok-menipis-list {
    display: flex;
    flex-direction: column;
    gap: 8px;
}
.stok-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 10px 14px;
    background: #fef3c7;
    border-left: 4px solid #ca8a04;
    border-radius: 8px;
    font-size: 14px;
}
.stok-item .stok-name {
    font-weight: 600;
    color: #1e293b;
    flex: 1;
}
.stok-item .stok-info {
    display: flex;
    align-items: center;
    gap: 12px;
    flex-shrink: 0;
}
.stok-item .stok-value {
    font-weight: 700;
    color: #92400e;
    background: #fde68a;
    padding: 2px 10px;
    border-radius: 20px;
    font-size: 13px;
}
.stok-item .stok-unit {
    font-size: 12px;
    color: #64748b;
}
.stok-item.critical {
    background: #fee2e2;
    border-left-color: #991b1b;
}
.stok-item.critical .stok-value {
    background: #fecaca;
    color: #991b1b;
}
.stok-item.zero {
    background: #fecaca;
    border-left-color: #7f1d1d;
}
.stok-item.zero .stok-name {
    color: #7f1d1d;
  }
/* ============================================================
   SMOOTH SCROLL (untuk anchor link)
============================================================ */
html {
    scroll-behavior: smooth;
}
.anchor-target {
    scroll-margin-top: 80px;
}

/* ============================================================
   UPGRADE KARTU RINGKASAN
============================================================ */
.summary-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 12px;
    margin-bottom: 16px;
}
@media (min-width: 640px) {
    .summary-grid {
        grid-template-columns: repeat(4, 1fr);
    }
}

.summary-card.upgraded {
    background: #f8fafc;
    border: 1px solid #eef2f6;
    border-radius: 16px;
    padding: 16px 12px;
    text-align: center;
    text-decoration: none;
    color: inherit;
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 8px;
    transition: transform 0.15s, box-shadow 0.15s, border-color 0.15s;
    cursor: pointer;
    position: relative;
    overflow: hidden;
}

.summary-card.upgraded:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 20px rgba(0, 0, 0, 0.08);
}

.summary-card.upgraded::after {
    content: '↓';
    position: absolute;
    top: 8px;
    right: 10px;
    font-size: 11px;
    color: #94a3b8;
    opacity: 0.5;
}

.summary-card.upgraded .icon-circle {
    width: 44px;
    height: 44px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 22px;
    margin-bottom: 4px;
}

.summary-card.upgraded.income .icon-circle {
    background: #dcfce7;
}
.summary-card.upgraded.expense .icon-circle {
    background: #fee2e2;
}
.summary-card.upgraded.gross .icon-circle {
    background: #fef3c7;
}
.summary-card.upgraded.profit .icon-circle {
    background: #e6f0ec;
}
.summary-card.upgraded.profit.negative .icon-circle {
    background: #fee2e2;
}

.summary-card.upgraded .label {
    font-size: 10px;
    font-weight: 600;
    color: #64748b;
    text-transform: uppercase;
    letter-spacing: 0.3px;
    line-height: 1.3;
}

.summary-card.upgraded .value {
    font-size: 16px;
    font-weight: 700;
    color: #0b3b2c;
    line-height: 1.2;
    word-break: break-word;
}

.summary-card.upgraded.income .value {
    color: #166534;
}
.summary-card.upgraded.expense .value {
    color: #991b1b;
}
.summary-card.upgraded.profit.negative .value {
    color: #991b1b;
}

.summary-card.upgraded .sub-text {
    font-size: 10px;
    color: #94a3b8;
}

@media (max-width: 480px) {
    .summary-card.upgraded {
        padding: 12px 8px;
    }
    .summary-card.upgraded .icon-circle {
        width: 36px;
        height: 36px;
        font-size: 18px;
    }
    .summary-card.upgraded .value {
        font-size: 13px;
    }
    .summary-card.upgraded .label {
        font-size: 9px;
    }
  }
</style>
@endpush

@section('content')
<div class="max-w-4xl mx-auto p-4">

    <!-- HEADER -->
    <div class="flex justify-between items-center mb-4">
        <div>
            <a href="{{ route('dashboard.admin') }}" class="text-sm text-[#0b3b2c] font-semibold">⬅️ Dashboard</a>
            <h1 class="text-2xl font-bold text-[#0b3b2c] mt-1">📊 Laporan Keuangan</h1>
        </div>
    </div>

    <!-- FILTER PERIODE -->
    <div class="card-laporan">
        <div class="periode-info">
            Periode aktif: <strong>{{ $labelPeriode }}</strong>
        </div>

        <div class="filter-group">
    <a href="{{ route('laporan.index', ['periode' => 'hari']) }}"
       class="btn-filter {{ $periode === 'hari' ? 'active' : '' }}">Hari Ini</a>
    <a href="{{ route('laporan.index', ['periode' => '7hari']) }}"
       class="btn-filter {{ $periode === '7hari' ? 'active' : '' }}">7 Hari</a>
    <a href="{{ route('laporan.index', ['periode' => '30hari']) }}"
       class="btn-filter {{ $periode === '30hari' ? 'active' : '' }}">30 Hari</a>
    <a href="{{ route('laporan.index', ['periode' => 'bulan']) }}"
       class="btn-filter {{ $periode === 'bulan' ? 'active' : '' }}">Bulan Ini</a>
    <a href="{{ route('laporan.index', ['periode' => 'bulan_lalu']) }}"
       class="btn-filter {{ $periode === 'bulan_lalu' ? 'active' : '' }}">Bulan Lalu</a>
    <a href="{{ route('laporan.index', ['periode' => 'semua']) }}"
       class="btn-filter {{ $periode === 'semua' ? 'active' : '' }}">Semua</a>
    <button onclick="toggleCustom()"
            class="btn-filter {{ $periode === 'custom' ? 'active' : '' }}">Custom</button>
        </div>

        <form action="{{ route('laporan.index') }}" method="GET"
              class="custom-range {{ $periode === 'custom' ? 'active' : '' }}" id="customRange">
            <input type="hidden" name="periode" value="custom">
            <input type="date" name="dari" value="{{ $dari }}" required>
            <input type="date" name="sampai" value="{{ $sampai }}" required>
            <button type="submit" class="btn-primary-page">Terapkan</button>
        </form>
    </div>

    <!-- RINGKASAN KEUANGAN -->
    <!-- ============================================================ -->
<!-- CP 4: RINGKASAN 4 KARTU (upgraded, clickable)                 -->
<!-- ============================================================ -->
<div class="summary-grid">

    <!-- Kartu 1: Omzet → Top Produk -->
    <a href="#section-top-produk" class="summary-card upgraded income">
        <div class="icon-circle">💰</div>
        <div class="label">Pemasukan</div>
        <div class="value">Rp {{ number_format($totalOmzet, 0, ',', '.') }}</div>
        <div class="sub-text">{{ $totalTransaksiPenjualan }} transaksi</div>
    </a>

    <!-- Kartu 2: Pengeluaran → Analisis Supplier -->
    <a href="#section-analisis-supplier" class="summary-card upgraded expense">
        <div class="icon-circle">💸</div>
        <div class="label">Pengeluaran</div>
        <div class="value">Rp {{ number_format($totalPengeluaran, 0, ',', '.') }}</div>
        <div class="sub-text">{{ $totalTransaksiPembelian }} pembelian</div>
    </a>

    <!-- Kartu 3: Laba Kotor → Laba Rugi -->
    <a href="#section-laba-rugi" class="summary-card upgraded gross">
        <div class="icon-circle">📈</div>
        <div class="label">Laba Kotor</div>
        <div class="value">Rp {{ number_format($labaKotor, 0, ',', '.') }}</div>
        <div class="sub-text">Omzet − HPP</div>
    </a>

    <!-- Kartu 4: Laba Bersih → Laba Rugi -->
    <a href="#section-laba-rugi" class="summary-card upgraded profit {{ $labaBersih < 0 ? 'negative' : '' }}">
        <div class="icon-circle">🎯</div>
        <div class="label">Laba Bersih</div>
        <div class="value">Rp {{ number_format($labaBersih, 0, ',', '.') }}</div>
        <div class="sub-text">{{ $labaBersih >= 0 ? 'Positif' : 'Negatif' }}</div>
    </a>

</div>

    <!-- ============================================================ -->
<!-- CP 7: INSIGHT OTOMATIS                                        -->
<!-- ============================================================ -->
@if(!empty($insights))
    <div class="card-laporan">
        <h2 class="section-title">
            <span>💡 Insight</span>
            <span class="badge">Otomatis</span>
        </h2>

        <div class="insight-list">
            @foreach($insights as $insight)
                <div class="insight-item insight-{{ $insight['type'] ?? 'info' }}">
                    <span class="insight-icon">{{ $insight['icon'] ?? 'ℹ️' }}</span>
                    <span class="insight-message">{{ $insight['message'] }}</span>
                </div>
            @endforeach
        </div>
    </div>
@endif
<!-- ============================================================ -->
<!-- CP 2: LAPORAN LABA RUGI                                       -->
<!-- ============================================================ -->
<div class="card-laporan anchor-target" id="section-laba-rugi">
    <h2 class="section-title">
        <span>📊 Laporan Laba Rugi</span>
        <span class="badge">{{ $labelPeriode }}</span>
    </h2>

    <div class="laba-rugi-item">
        <span class="label">Penjualan</span>
        <span class="value">Rp {{ number_format($totalPenjualan, 0, ',', '.') }}</span>
    </div>

    <div class="laba-rugi-item">
        <span class="label">Harga Pokok Penjualan (Pembelian)</span>
        <span class="value text-red">(Rp {{ number_format($totalHPP, 0, ',', '.') }})</span>
    </div>

    <div class="laba-rugi-item total">
        <span class="label">Laba Kotor</span>
        <span class="value">Rp {{ number_format($labaKotor, 0, ',', '.') }}</span>
    </div>

    <div class="laba-rugi-item">
        <span class="label">Beban Operasional</span>
        <span class="value text-red">(Rp {{ number_format($totalBeban, 0, ',', '.') }})</span>
    </div>

    <div class="laba-rugi-item grand-total {{ $labaBersih < 0 ? 'negative' : '' }}">
        <span class="label">Laba Bersih</span>
        <span class="value">Rp {{ number_format($labaBersih, 0, ',', '.') }}</span>
    </div>
</div>

<!-- ============================================================ -->
<!-- CP 3: LAPORAN ARUS KAS                                        -->
<!-- ============================================================ -->
<div class="card-laporan">
    <h2 class="section-title">
        <span>💵 Laporan Arus Kas</span>
        <span class="badge">{{ $labelPeriode }}</span>
    </h2>

    <div class="arus-kas-item">
        <span class="label">Kas Masuk dari Penjualan</span>
        <span class="value text-green">+ Rp {{ number_format($kasMasuk, 0, ',', '.') }}</span>
    </div>

    <div class="arus-kas-item">
        <span class="label">Kas Keluar untuk Pembelian</span>
        <span class="value text-red">- Rp {{ number_format($kasKeluar, 0, ',', '.') }}</span>
    </div>

    <div class="arus-kas-item total {{ $arusKasBersih < 0 ? 'negative' : '' }}">
        <span class="label">Arus Kas Bersih</span>
        <span class="value">Rp {{ number_format($arusKasBersih, 0, ',', '.') }}</span>
    </div>
</div>
<!-- ============================================================ -->
<!-- CP 5: LAPORAN PER PRODUK (TOP 10)                             -->
<!-- ============================================================ -->
<div class="card-laporan anchor-target" id="section-top-produk">
    <h2 class="section-title">
        <span>🏆 Top Produk</span>
        <span class="badge">{{ $produkTerjual->count() }} produk</span>
    </h2>

    @if($produkTerjual->count() > 0)
        <div class="table-wrapper">
            <table class="analysis-table">
                <thead>
                    <tr>
                        <th class="text-center" style="width: 40px;">#</th>
                        <th>Produk</th>
                        <th class="text-center">Terjual</th>
                        <th class="text-right">Omzet</th>
                        <th class="text-right">%</th>
                    </tr>
                </thead>
                <tbody>
                    @php $totalOmzetProduk = $produkTerjual->sum('total_omzet'); @endphp
                    @foreach($produkTerjual as $index => $produk)
                        @php
                            $rank = $index + 1;
                            $rankClass = $rank <= 3 ? 'top-' . $rank : '';
                            $persen = $totalOmzetProduk > 0 
                                ? ($produk->total_omzet / $totalOmzetProduk * 100) 
                                : 0;
                        @endphp
                        <tr>
                            <td class="text-center">
                                <span class="rank-badge {{ $rankClass }}">{{ $rank }}</span>
                            </td>
                            <td>
                                <div class="product-name-cell">{{ $produk->nama_barang_snapshot }}</div>
                                <div class="product-unit-cell">{{ $produk->satuan_snapshot ?? '-' }}</div>
                            </td>
                            <td class="text-center">{{ number_format($produk->total_terjual, 0, ',', '.') }}</td>
                            <td class="text-right text-green">Rp {{ number_format($produk->total_omzet, 0, ',', '.') }}</td>
                            <td class="text-right">{{ number_format($persen, 1, ',', '.') }}%</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @else
        <p class="text-muted" style="text-align: center; padding: 20px 0;">
            Belum ada produk terjual pada periode ini.
        </p>
    @endif
</div>

<!-- ============================================================ -->
<!-- CP 6: LAPORAN PER SALES                                       -->
<!-- ============================================================ -->
<div class="card-laporan">
    <h2 class="section-title">
        <span>👥 Kinerja Sales</span>
        <span class="badge">{{ $salesPerforma->count() }} sales</span>
    </h2>

    @if($salesPerforma->count() > 0)
        <div class="table-wrapper">
            <table class="analysis-table">
                <thead>
                    <tr>
                        <th>Sales</th>
                        <th class="text-center">Transaksi</th>
                        <th class="text-right">Omzet</th>
                        <th class="text-right">Keuntungan</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($salesPerforma as $sales)
                        <tr>
                            <td>
                                <div class="product-name-cell">
                                    {{ $sales->display_name ?? $sales->name }}
                                </div>
                                @if($sales->deleted_at)
                                    <div class="product-unit-cell">(tidak aktif)</div>
                                @endif
                            </td>
                            <td class="text-center">{{ number_format($sales->total_transaksi, 0, ',', '.') }}</td>
                            <td class="text-right text-green">Rp {{ number_format($sales->total_omzet, 0, ',', '.') }}</td>
                            <td class="text-right">Rp {{ number_format($sales->total_keuntungan, 0, ',', '.') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @else
        <p class="text-muted" style="text-align: center; padding: 20px 0;">
            Belum ada transaksi penjualan pada periode ini.
        </p>
    @endif
</div>

<!-- ============================================================ -->
<!-- CP 8: LAPORAN PER SUPPLIER                                    -->
<!-- ============================================================ -->
<div class="card-laporan anchor-target" id="section-analisis-supplier">
    <h2 class="section-title">
        <span>🏭 Analisis Supplier</span>
        <span class="badge">{{ $supplierTerbanyak->count() }} supplier</span>
    </h2>

    @if($supplierTerbanyak->count() > 0)
        <div class="table-wrapper">
            <table class="analysis-table">
                <thead>
                    <tr>
                        <th>Supplier</th>
                        <th class="text-center">Transaksi</th>
                        <th class="text-right">Total Pembelian</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($supplierTerbanyak as $sup)
                        <tr>
                            <td>
                                <div class="product-name-cell">
                                    {{ $sup->nama }}
                                </div>
                                @if($sup->deleted_at)
                                    <div class="product-unit-cell">(tidak aktif)</div>
                                @endif
                            </td>
                            <td class="text-center">{{ number_format($sup->total_transaksi, 0, ',', '.') }}</td>
                            <td class="text-right text-red">Rp {{ number_format($sup->total_pembelian, 0, ',', '.') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @else
        <p class="text-muted" style="text-align: center; padding: 20px 0;">
            Belum ada pembelian pada periode ini.
        </p>
    @endif
</div>

<!-- ============================================================ -->
<!-- CP 9: STOK MENIPIS (Monitoring Real-time)                     -->
<!-- ============================================================ -->
@if($stokMenipis->count() > 0)
    <div class="card-laporan">
        <h2 class="section-title">
            <span>⚠️ Stok Menipis</span>
            <span class="badge">{{ $stokMenipis->count() }} barang</span>
        </h2>

        <p style="font-size: 12px; color: #64748b; margin-bottom: 12px;">
            Daftar barang dengan stok di bawah 10 unit. Segera restock untuk menghindari kehilangan penjualan.
        </p>

        <div class="stok-menipis-list">
            @foreach($stokMenipis as $barang)
                @php
                    $criticalClass = $barang->stok == 0 ? 'zero' : ($barang->stok < 5 ? 'critical' : '');
                @endphp
                <div class="stok-item {{ $criticalClass }}">
                    <span class="stok-name">{{ $barang->nama }}</span>
                    <div class="stok-info">
                        <span class="stok-value">
                            @if($barang->stok == 0)
                                HABIS
                            @else
                                {{ $barang->stok }}
                            @endif
                        </span>
                        <span class="stok-unit">{{ $barang->satuan ?? '-' }}</span>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
@endif

    <!-- DETAIL PENJUALAN (PEMASUKAN) -->
    <div class="card-laporan">
        <div class="section-title">
            <span>💰 Detail Penjualan</span>
            <span class="badge">{{ $totalTransaksiPenjualan }} transaksi</span>
        </div>

        @if($transaksiPenjualan->count() > 0)
            @foreach($transaksiPenjualan as $t)
                <div class="transaksi-item">
                    <div class="header">
                        <span class="id">#{{ $t->id }}</span>
                        <span class="total in">+ Rp {{ number_format($t->total_harga, 0, ',', '.') }}</span>
                    </div>
                    <div class="info">
                        👤 {{ $t->user->display_name ?? $t->user->name ?? '(sales dihapus)' }}
                        · 🕐 {{ $t->created_at->format('d/m/Y H:i') }}
                    </div>
                    <div class="detail-list">
                        @foreach($t->detail as $d)
                            <div>
                                • {{ $d->nama_barang_snapshot ?? $d->barang->nama ?? '(barang dihapus)' }}
                                × {{ $d->jumlah }}
                                {{ $d->satuan_snapshot ?? $d->barang->satuan ?? '-' }}
                                = <strong>Rp {{ number_format($d->subtotal, 0, ',', '.') }}</strong>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endforeach
        @else
            
      @include('partials.empty-state', ['icon' => '💰', 'title' => 'Belum Ada Penjualan', 'description' => 'Belum ada transaksi penjualan pada periode ini.', 'size' => 'sm'])
        @endif
    </div>

    <!-- DETAIL PEMBELIAN (PENGELUARAN) -->
    <div class="card-laporan">
        <div class="section-title">
            <span>💸 Detail Pembelian</span>
            <span class="badge">{{ $totalTransaksiPembelian }} transaksi</span>
        </div>

        @if($transaksiPembelian->count() > 0)
            @foreach($transaksiPembelian as $p)
                <div class="transaksi-item">
                    <div class="header">
                        <span class="id">#{{ $p->id }}</span>
                        <span class="total out">- Rp {{ number_format($p->total_harga, 0, ',', '.') }}</span>
                    </div>
                    <div class="info">
                        🏭 {{ $p->nama_supplier_snapshot ?? $p->supplier->nama ?? '(supplier dihapus)' }}
                        · 🕐 {{ $p->created_at->format('d/m/Y H:i') }}
                    </div>
                    <div class="detail-list">
                        @foreach($p->detail as $d)
                            <div>
                                • {{ $d->nama_barang_snapshot ?? $d->barang->nama ?? '(barang dihapus)' }}
                                × {{ $d->jumlah }}
                                {{ $d->satuan_snapshot ?? $d->barang->satuan ?? '-' }}
                                = <strong>Rp {{ number_format($d->subtotal, 0, ',', '.') }}</strong>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endforeach
        @else
            @include('partials.empty-state', ['icon' => '🛒', 'title' => 'Belum Ada Pembelian', 'description' => 'Belum ada transaksi pembelian pada periode ini.', 'size' => 'sm'])
        @endif
    </div>

</div>
@endsection

@push('scripts')
<script>
    function toggleCustom() {
        const form = document.getElementById('customRange');
        form.classList.toggle('active');
    }
</script>
@endpush