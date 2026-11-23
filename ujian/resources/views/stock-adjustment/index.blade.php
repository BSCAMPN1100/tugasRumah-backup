@extends('layouts.app')

@section('title', 'Riwayat Adjustment · CatatRezekimu')

@push('styles')
<style>
    .card-table {
        background: white; border-radius: 16px; padding: 20px;
        box-shadow: 0 4px 12px rgba(0,0,0,0.05); margin-bottom: 20px;
    }
    .btn-primary-page {
        background: #0b3b2c; color: white; padding: 8px 20px; border-radius: 40px;
        text-decoration: none; display: inline-block; font-weight: 600; font-size: 14px;
    }
    .btn-primary-page:hover { background: #082f23; }

    .info-barang {
        background: #f8fafc; border: 1px solid #eef2f6;
        border-radius: 16px; padding: 16px; margin-bottom: 20px;
        display: flex; justify-content: space-between; flex-wrap: wrap; gap: 12px;
    }
    .info-barang .item { flex: 1; min-width: 120px; }
    .info-barang .label { font-size: 11px; color: #64748b; text-transform: uppercase; font-weight: 600; }
    .info-barang .value { font-size: 16px; font-weight: 700; color: #0f172a; margin-top: 2px; }

    .adjustment-item {
        background: #f8fafc; border: 1px solid #eef2f6;
        border-radius: 16px; padding: 16px; margin-bottom: 12px;
        border-left: 4px solid #e2e8f0;
    }
    .adjustment-item.penambahan { border-left-color: #166534; }
    .adjustment-item.pengurangan { border-left-color: #991b1b; }

    .adj-header {
        display: flex; justify-content: space-between; align-items: flex-start;
        margin-bottom: 10px; flex-wrap: wrap; gap: 8px;
    }
    .adj-alasan {
        font-size: 15px; font-weight: 700; color: #0f172a;
        display: flex; align-items: center; gap: 6px;
    }
    .adj-selisih {
        font-size: 18px; font-weight: 700; padding: 4px 12px;
        border-radius: 40px; white-space: nowrap;
    }
    .adj-selisih.penambahan { background: #dcfce7; color: #166534; }
    .adj-selisih.pengurangan { background: #fee2e2; color: #991b1b; }

    .adj-meta {
        font-size: 12px; color: #64748b; margin-bottom: 8px;
        display: flex; flex-wrap: wrap; gap: 6px 16px;
    }
    .adj-stok {
        font-size: 13px; color: #475569; background: white;
        padding: 8px 12px; border-radius: 8px; border: 1px solid #eef2f6;
        margin-bottom: 8px; font-family: monospace;
    }
    .adj-stok .arrow { color: #94a3b8; margin: 0 6px; }
    .adj-stok .sebelum { color: #64748b; }
    .adj-stok .sesudah { color: #0b3b2c; font-weight: 700; }

    .adj-catatan {
        font-size: 13px; color: #475569; font-style: italic;
        background: #fffbeb; padding: 8px 12px; border-radius: 8px;
        border-left: 3px solid #fbbf24; margin-bottom: 8px;
    }
    .adj-foto {
        display: inline-block; margin-top: 8px;
    }
    .adj-foto img {
        max-width: 200px; max-height: 150px; border-radius: 8px;
        border: 1px solid #e2e8f0; cursor: pointer;
    }
    .adj-foto .label {
        font-size: 11px; color: #64748b; margin-bottom: 4px; display: block;
    }

    .empty-adjustment {
        text-align: center; padding: 40px 20px; color: #94a3b8;
    }
    .empty-adjustment .icon { font-size: 48px; margin-bottom: 12px; opacity: 0.6; }
</style>
@endpush

@section('content')
<div class="max-w-4xl mx-auto p-5">

    <!-- HEADER -->
    <div class="flex justify-between items-center mb-4 flex-wrap gap-3">
        <div>
            <a href="{{ route('barang.index') }}" class="text-sm text-[#0b3b2c] font-semibold">⬅️ Data Barang</a>
            <h1 class="text-2xl font-bold text-[#0b3b2c] mt-1">📋 Riwayat Penyesuaian Stok</h1>
        </div>
        <a href="{{ route('stock-adjustment.create', $barang->id) }}" class="btn-primary-page">
            📦 Sesuaikan Lagi
        </a>
    </div>

    <!-- INFO BARANG -->
    <div class="info-barang">
        <div class="item">
            <div class="label">Nama Barang</div>
            <div class="value">{{ $barang->nama }}</div>
        </div>
        <div class="item">
            <div class="label">Satuan</div>
            <div class="value">{{ $barang->satuan ?? '-' }}</div>
        </div>
        <div class="item">
            <div class="label">Stok Saat Ini</div>
            <div class="value" style="color: #0b3b2c;">{{ $barang->stok }}</div>
        </div>
        <div class="item">
            <div class="label">Total Adjustment</div>
            <div class="value">{{ $adjustments->count() }}x</div>
        </div>
    </div>

    <!-- LIST ADJUSTMENT -->
    <div class="card-table">
        @if($adjustments->count() > 0)
            @foreach($adjustments as $adj)
                <div class="adjustment-item {{ $adj->isPenambahan() ? 'penambahan' : 'pengurangan' }}">
                    <div class="adj-header">
                        <div class="adj-alasan">
                            {{ $adj->alasanIcon() }} {{ $adj->alasanLabel() }}
                        </div>
                        <div class="adj-selisih {{ $adj->isPenambahan() ? 'penambahan' : 'pengurangan' }}">
                            {{ $adj->selisih > 0 ? '+' : '' }}{{ $adj->selisih }}
                        </div>
                    </div>

                    <div class="adj-meta">
                        <span>👤 {{ $adj->user->display_name ?? $adj->user->name ?? '-' }}</span>
                        <span>🕐 Kejadian: {{ \Carbon\Carbon::parse($adj->tanggal_kejadian)->format('d/m/Y') }}</span>
                        <span>📅 Dicatat: {{ $adj->created_at->format('d/m/Y H:i') }}</span>
                    </div>

                    <div class="adj-stok">
                        Stok: <span class="sebelum">{{ $adj->stok_sebelum }}</span>
                        <span class="arrow">→</span>
                        <span class="sesudah">{{ $adj->stok_sesudah }}</span>
                    </div>

                    @if($adj->catatan)
                        <div class="adj-catatan">
                            💬 {{ $adj->catatan }}
                        </div>
                    @endif

                    @if($adj->bukti_foto)
                        <div class="adj-foto">
                            <span class="label">📸 Bukti:</span>
                            <a href="{{ asset($adj->bukti_foto) }}" target="_blank">
                                <img src="{{ asset($adj->bukti_foto) }}" alt="Bukti">
                            </a>
                        </div>
                    @endif
                </div>
            @endforeach
        @else
            <div class="empty-adjustment">
                <div class="icon">📭</div>
                <div style="font-weight: 600; color: #475569; margin-bottom: 4px;">Belum Ada Riwayat Adjustment</div>
                <div style="font-size: 13px;">Barang ini belum pernah disesuaikan stoknya.</div>
            </div>
        @endif
    </div>

</div>
@endsection