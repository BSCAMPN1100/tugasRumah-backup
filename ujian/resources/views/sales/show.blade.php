@extends('layouts.app')

@section('title', 'Detail Sales · CatatRezekimu')

@push('styles')
<style>
    .card-info {
        background: white;
        border-radius: 16px;
        padding: 20px;
        box-shadow: 0 4px 12px rgba(0,0,0,0.05);
        margin-bottom: 16px;
    }

    .btn-primary-page {
        background: #0b3b2c;
        color: white;
        padding: 8px 20px;
        border-radius: 40px;
        text-decoration: none;
        display: inline-block;
        font-weight: 600;
        font-size: 14px;
    }
    .btn-primary-page:hover { background: #082f23; }

    .badge-active {
        background: #dcfce7;
        color: #166534;
        padding: 2px 10px;
        border-radius: 20px;
        font-size: 11px;
        font-weight: 600;
    }
    .badge-inactive {
        background: #fee2e2;
        color: #991b1b;
        padding: 2px 10px;
        border-radius: 20px;
        font-size: 11px;
        font-weight: 600;
    }

    .stats-grid {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 12px;
        margin-bottom: 16px;
    }
    .stat-card {
        background: #f8fafc;
        border: 1px solid #eef2f6;
        border-radius: 16px;
        padding: 16px;
        text-align: center;
    }
    .stat-card .label {
        font-size: 11px;
        color: #64748b;
        text-transform: uppercase;
        font-weight: 600;
        margin-bottom: 6px;
    }
    .stat-card .value {
        font-size: 18px;
        font-weight: 700;
        color: #0b3b2c;
    }

    .info-row {
        display: flex;
        justify-content: space-between;
        padding: 8px 0;
        border-bottom: 1px solid #eef2f6;
        align-items: flex-start;
        gap: 12px;
    }
    .info-row:last-child { border-bottom: none; }
    .info-row .label {
        font-weight: 600;
        color: #64748b;
        font-size: 13px;
        flex-shrink: 0;
    }
    .info-row .value {
        font-weight: 600;
        color: #1e293b;
        font-size: 14px;
        text-align: right;
    }

    .riwayat-item {
        background: #f8fafc;
        border: 1px solid #eef2f6;
        border-radius: 12px;
        padding: 12px 16px;
        margin-bottom: 8px;
    }
    .riwayat-item .header {
        display: flex;
        justify-content: space-between;
        margin-bottom: 6px;
    }
    .riwayat-item .id { font-weight: 700; color: #0b3b2c; }
    .riwayat-item .total { font-weight: 700; color: #0b3b2c; }
    .riwayat-item .tanggal { font-size: 12px; color: #64748b; }
    .riwayat-item .detail-list {
        font-size: 13px;
        color: #475569;
        margin-top: 4px;
    }

    .empty-state {
        text-align: center;
        color: #94a3b8;
        padding: 20px 0;
    }

    /* ============================================================
       PASSWORD RESET SECTION
    ============================================================ */
    .password-section {
        background: #f8fafc;
        border: 1px solid #eef2f6;
        border-radius: 12px;
        padding: 14px 16px;
    }
    .password-status {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        flex-wrap: wrap;
    }
    .password-status .status-info {
        display: flex;
        align-items: center;
        gap: 8px;
        font-size: 13px;
        color: #475569;
    }
    .password-status .status-badge {
        background: #dcfce7;
        color: #166534;
        padding: 2px 10px;
        border-radius: 20px;
        font-size: 11px;
        font-weight: 600;
    }
    .btn-reset-password {
        background: #fef3c7;
        color: #92400e;
        border: none;
        padding: 8px 16px;
        border-radius: 20px;
        font-size: 12px;
        font-weight: 600;
        cursor: pointer;
        transition: background 0.15s;
        white-space: nowrap;
    }
    .btn-reset-password:hover { background: #fde68a; }

    /* Alert password baru */
    .new-password-alert {
        background: #fffbeb;
        border: 2px solid #fbbf24;
        border-radius: 12px;
        padding: 16px;
        margin-bottom: 16px;
    }
    .new-password-alert .alert-title {
        font-size: 14px;
        font-weight: 700;
        color: #92400e;
        margin-bottom: 8px;
        display: flex;
        align-items: center;
        gap: 6px;
    }
    .new-password-alert .alert-message {
        font-size: 12px;
        color: #78350f;
        margin-bottom: 12px;
        line-height: 1.5;
    }
    .new-password-alert .password-display {
        display: flex;
        align-items: center;
        gap: 8px;
        background: white;
        border: 1px solid #fbbf24;
        border-radius: 8px;
        padding: 10px 14px;
        margin-bottom: 8px;
    }
    .new-password-alert .password-display .password-text {
        font-family: 'Courier New', monospace;
        font-size: 16px;
        font-weight: 700;
        color: #0b3b2c;
        letter-spacing: 1px;
        flex: 1;
        word-break: break-all;
    }
    .new-password-alert .btn-copy {
        background: #0b3b2c;
        color: white;
        border: none;
        padding: 6px 14px;
        border-radius: 20px;
        font-size: 12px;
        font-weight: 600;
        cursor: pointer;
        white-space: nowrap;
    }
    .new-password-alert .btn-copy:hover { background: #082f23; }
    .new-password-alert .alert-warning {
        font-size: 11px;
        color: #991b1b;
        font-weight: 600;
        display: flex;
        align-items: flex-start;
        gap: 4px;
        margin-top: 8px;
    }

    @media (max-width: 480px) {
        .stats-grid { grid-template-columns: 1fr; }
    }
</style>
@endpush

@section('content')
<div class="max-w-3xl mx-auto p-5">

    {{-- ✅ Alert password baru (muncul sekali setelah reset) --}}
    @if(session('new_password'))
        <div class="new-password-alert">
            <div class="alert-title">
                🔑 Password Baru untuk {{ session('new_password_sales') }}
            </div>
            <div class="alert-message">
                Password berhasil direset. Salin password di bawah dan berikan ke sales.
                <strong>Password tidak akan ditampilkan lagi setelah halaman ini di-refresh.</strong>
            </div>
            <div class="password-display">
                <span class="password-text" id="newPasswordText">{{ session('new_password') }}</span>
                <button type="button" class="btn-copy" onclick="copyPassword()">
                    📋 Salin
                </button>
            </div>
            <div class="alert-warning">
                ⚠️ Penting: Catat password ini sekarang. Tidak bisa dilihat lagi nanti.
            </div>
        </div>
    @endif

    <!-- HEADER -->
    <div class="flex justify-between items-center mb-4">
        <div>
            <a href="{{ route('sales.index') }}" class="text-sm text-[#0b3b2c] font-semibold">⬅️ Kembali</a>
            <h1 class="text-2xl font-bold text-[#0b3b2c] mt-1">👤 Detail Sales</h1>
        </div>
        <a href="{{ route('sales.edit', $sales->id) }}" class="btn-primary-page">✏️ Edit</a>
    </div>

    <!-- PROFIL -->
    <div class="card-info">
        <h2 class="text-lg font-bold text-[#0b3b2c] mb-3">Profil</h2>

        <div class="info-row">
            <span class="label">Nama</span>
            <span class="value">
                {{ $sales->display_name ?? $sales->name }}
                @if($sales->trashed())
                    <span class="badge-inactive">Tidak Aktif</span>
                @else
                    <span class="badge-active">Aktif</span>
                @endif
            </span>
        </div>

        <div class="info-row">
            <span class="label">Email</span>
            <span class="value">{{ $sales->email }}</span>
        </div>

        <div class="info-row">
            <span class="label">Password</span>
            <span class="value" style="width: 100%; max-width: 320px;">
                <div class="password-section">
                    <div class="password-status">
                        <div class="status-info">
                            <span>🔒</span>
                            <span class="status-badge">✓ Sudah di-set</span>
                        </div>
                        <form action="{{ route('sales.reset-password', $sales->id) }}" method="POST"
                              onsubmit="return confirm('Yakin reset password sales ini? Password lama akan tidak berlaku.');"
                              style="display: inline;">
                            @csrf
                            <button type="submit" class="btn-reset-password">
                                🔄 Reset Password
                            </button>
                        </form>
                    </div>
                </div>
            </span>
        </div>

        <div class="info-row">
            <span class="label">Terdaftar</span>
            <span class="value">{{ $sales->created_at->format('d/m/Y H:i') }}</span>
        </div>

        @if($sales->trashed())
            <div class="info-row">
                <span class="label">Dinonaktifkan</span>
                <span class="value">{{ $sales->deleted_at->format('d/m/Y H:i') }}</span>
            </div>
        @endif
    </div>

    <!-- STATISTIK -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="label">Total Transaksi</div>
            <div class="value">{{ $sales->total_transaksi ?? 0 }}</div>
        </div>
        <div class="stat-card">
            <div class="label">Total Omzet</div>
            <div class="value">Rp {{ number_format($sales->total_omzet ?? 0, 0, ',', '.') }}</div>
        </div>
        <div class="stat-card">
            <div class="label">Keuntungan Kotor</div>
            <div class="value">Rp {{ number_format($sales->total_keuntungan ?? 0, 0, ',', '.') }}</div>
        </div>
    </div>

    <!-- RIWAYAT PENJUALAN -->
    <div class="card-info">
        <h2 class="text-lg font-bold text-[#0b3b2c] mb-3">📋 Riwayat Penjualan (10 Terakhir)</h2>

        @if($penjualan->count() > 0)
            @foreach($penjualan as $p)
                <div class="riwayat-item">
                    <div class="header">
                        <span class="id">#{{ $p->id }}</span>
                        <span class="total">Rp {{ number_format($p->total_harga, 0, ',', '.') }}</span>
                    </div>
                    <div class="tanggal">{{ $p->created_at->format('d/m/Y H:i') }}</div>
                    <div class="detail-list">
                        @foreach($p->detail as $detail)
                            <div>
                                • {{ $detail->nama_barang_snapshot ?? $detail->barang->nama ?? '(barang dihapus)' }}
                                × {{ $detail->jumlah }}
                                @ Rp {{ number_format($detail->harga_jual_saat_transaksi, 0, ',', '.') }}
                            </div>
                        @endforeach
                    </div>
                </div>
            @endforeach
        @else
            @include('partials.empty-state', ['icon' => '📋', 'title' => 'Belum Ada Transaksi', 'description' => 'Sales ini belum memiliki riwayat transaksi penjualan.', 'size' => 'sm'])
        @endif
    </div>

</div>
@endsection

@push('scripts')
<script>
    function copyPassword() {
        const el = document.getElementById('newPasswordText');
        if (!el) return;
        const passwordText = el.textContent.trim();

        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(passwordText)
                .then(() => showToast('Password berhasil disalin!', 'success'))
                .catch(() => fallbackCopy(passwordText));
        } else {
            fallbackCopy(passwordText);
        }
    }

    function fallbackCopy(text) {
        const textarea = document.createElement('textarea');
        textarea.value = text;
        textarea.style.position = 'fixed';
        textarea.style.opacity = '0';
        document.body.appendChild(textarea);
        textarea.select();
        try {
            document.execCommand('copy');
            showToast('Password berhasil disalin!', 'success');
        } catch (err) {
            showToast('Gagal menyalin. Silakan copy manual.', 'error');
        }
        document.body.removeChild(textarea);
    }
</script>
@endpush