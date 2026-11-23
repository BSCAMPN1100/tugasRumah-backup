@extends('layouts.app')

@section('title', 'Kelola Pembelian · CatatRezekimu')

@push('styles')
<style>
    .card-table { background: white; border-radius: 16px; padding: 20px; box-shadow: 0 4px 12px rgba(0,0,0,0.05); margin-bottom: 20px; }
    .btn-primary-page { background: #0b3b2c; color: white; padding: 8px 20px; border-radius: 40px; text-decoration: none; display: inline-block; font-weight: 600; font-size: 14px; }
    .btn-primary-page:hover { background: #082f23; }
    .table-container { overflow-x: auto; }
    table { width: 100%; border-collapse: collapse; font-size: 14px; }
    th { background: #f8fafc; text-align: left; padding: 10px 12px; font-weight: 600; color: #1e293b; border-bottom: 2px solid #eef2f6; white-space: nowrap; }
    td { padding: 10px 12px; border-bottom: 1px solid #eef2f6; vertical-align: middle; }
    .detail-row { background: #fafcff; }
    .detail-row td { padding-left: 30px; font-size: 13px; color: #475569; }

    /* Badge status */
    .badge-status {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        padding: 3px 10px;
        border-radius: 40px;
        font-size: 11px;
        font-weight: 600;
        white-space: nowrap;
    }
    .badge-status.pending  { background: #fef3c7; color: #92400e; }
    .badge-status.selesai  { background: #dcfce7; color: #166534; }
    .badge-status.rejected { background: #fee2e2; color: #991b1b; }
    .badge-status.batal    { background: #e5e7eb; color: #374151; }

    /* Filter tab */
    .filter-tabs {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
        margin-bottom: 16px;
    }
    .filter-tab {
        padding: 6px 14px;
        border-radius: 40px;
        font-size: 13px;
        font-weight: 600;
        text-decoration: none;
        background: #eef2f6;
        color: #1e293b;
        border: none;
        cursor: pointer;
        transition: background 0.15s;
    }
    .filter-tab:hover { background: #dce1e8; }
    .filter-tab.active { background: #0b3b2c; color: white; }
    .filter-tab .tab-count {
        display: inline-block;
        margin-left: 4px;
        padding: 0 6px;
        border-radius: 20px;
        font-size: 11px;
        background: rgba(0,0,0,0.1);
    }
    .filter-tab.active .tab-count {
        background: rgba(255,255,255,0.25);
    }

    /* Aksi tombol inline */
    .action-cell { display: flex; gap: 8px; flex-wrap: wrap; align-items: center; }
    .btn-action {
        background: none;
        border: none;
        padding: 4px 8px;
        border-radius: 8px;
        font-size: 12px;
        font-weight: 600;
        cursor: pointer;
        text-decoration: none;
        white-space: nowrap;
        transition: background 0.15s;
    }
    .btn-action.edit { color: #1e293b; }
    .btn-action.edit:hover { background: #f1f5f9; }
    .btn-action.approve { color: #166534; }
    .btn-action.approve:hover { background: #dcfce7; }
    .btn-action.reject { color: #991b1b; }
    .btn-action.reject:hover { background: #fee2e2; }
    .btn-action.cancel { color: #92400e; }
    .btn-action.cancel:hover { background: #fef3c7; }

    .creator-cell { font-size: 12px; color: #1e293b; }
    .creator-cell .role-label {
        display: inline-block;
        font-size: 10px;
        color: #64748b;
        text-transform: uppercase;
        font-weight: 600;
        margin-top: 2px;
    }

    @media (max-width: 640px) {
        .card-table { padding: 12px; }
        th, td { padding: 8px 6px; font-size: 12px; }
    }
</style>
@endpush

@section('content')
<div class="max-w-6xl mx-auto p-5">

    <!-- HEADER -->
    <div class="flex justify-between items-center mb-6 flex-wrap gap-3">
        <div>
            <a href="{{ route('dashboard.admin') }}" class="text-sm text-[#0b3b2c] font-semibold">⬅️ Dashboard</a>
            <h1 class="text-2xl font-bold text-[#0b3b2c] mt-1">
                @if($role === 'admin')
                    🛒 Kelola Pembelian
                @else
                    🛒 Pembelian Saya
                @endif
            </h1>
        </div>
        <a href="{{ route('pembelian.create') }}" class="btn-primary-page">
            ➕ {{ $role === 'admin' ? 'Catat Pembelian' : 'Ajukan Pembelian' }}
        </a>
    </div>

    <!-- FILTER TAB -->
    <div class="filter-tabs">
        @php
            $tabs = [
                'semua' => 'Semua',
                'pending' => 'Menunggu',
                'selesai' => 'Selesai',
                'rejected' => 'Ditolak',
                'batal' => 'Batal',
            ];
        @endphp
        @foreach($tabs as $key => $label)
            <a href="{{ route('pembelian.index', ['status' => $key]) }}"
               class="filter-tab {{ $statusFilter === $key ? 'active' : '' }}">
                {{ $label }}
                @if($key === 'pending' && $pendingCount > 0)
                    <span class="tab-count">{{ $pendingCount }}</span>
                @endif
            </a>
        @endforeach
    </div>

    <!-- TABLE -->
    <div class="card-table">
        @if($pembelian->count() > 0)
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Supplier</th>
                            <th>Diajukan oleh</th>
                            <th>Total</th>
                            <th>Item</th>
                            <th>Tanggal</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($pembelian as $p)
                            <tr>
                                <td>#{{ $p->id }}</td>
                                <td>
                                    {{ $p->nama_supplier_snapshot ?? $p->supplier->nama ?? '(supplier dihapus)' }}
                                    @if($p->supplier && $p->supplier->trashed())
                                        <span class="badge-status batal" style="font-size:10px;">(nonaktif)</span>
                                    @endif
                                </td>
                             <td>
    <div class="creator-cell">
        {{ $p->createdBy->display_name ?? $p->createdBy->name ?? '-' }}
        @if($p->createdBy && $p->createdBy->trashed())
            <span style="color:#991b1b; font-size:10px; font-weight:600; margin-left:4px;">(Non-Aktif)</span>
        @endif
        <div class="role-label">
            {{ $p->createdBy->role ?? '-' }}
        </div>
    </div>
                             </td>
                                <td>Rp {{ number_format($p->total_harga, 0, ',', '.') }}</td>
                                <td>{{ $p->detail->count() }} barang</td>
                                <td>{{ $p->created_at->format('d/m/Y H:i') }}</td>
                                <td>
                                    @php
                                        $badgeLabel = match($p->status) {
                                            'pending' => '🟡 Menunggu',
                                            'selesai' => '🟢 Selesai',
                                            'rejected' => '🔴 Ditolak',
                                            'batal' => '⚫ Batal',
                                            default => $p->status,
                                        };
                                    @endphp
                                    <span class="badge-status {{ $p->status }}">{{ $badgeLabel }}</span>
                                </td>
                                <td>
                                    <div class="action-cell">
                                        {{-- ===== ADMIN ===== --}}
                                        @if($role === 'admin')
                                            {{-- Status PENDING: Setujui / Tolak --}}
                                            @if($p->status === 'pending')
                                                <button class="btn-action approve"
                                                        onclick="approvePembelian({{ $p->id }}, this)">
                                                    ✅ Setujui
                                                </button>
                                                <button class="btn-action reject"
                                                        onclick="rejectPembelian({{ $p->id }}, this)">
                                                    ❌ Tolak
                                                </button>
                                            @endif

                                            {{-- Status SELESAI: Edit / Batal --}}
                                            @if($p->status === 'selesai')
                                                <a href="{{ route('pembelian.edit', $p->id) }}" class="btn-action edit">
                                                    ✏️ Edit
                                                </a>
                                                <form id="form-batal-pembelian-{{ $p->id }}"
                                                      action="{{ route('pembelian.batal', $p->id) }}"
                                                      method="POST" style="display:inline;">
                                                    @csrf
                                                    <button type="button" class="btn-action cancel"
                                                            onclick="batalPembelian({{ $p->id }}, this)">
                                                        🚫 Batal
                                                    </button>
                                                </form>
                                            @endif

                                            {{-- Status REJECTED / BATAL: tidak ada aksi --}}
                                            @if(in_array($p->status, ['rejected', 'batal']))
                                                <span class="text-gray-400" style="font-size:12px;">—</span>
                                            @endif
                                        @endif

                                        {{-- ===== SALES ===== --}}
                                        @if($role === 'sales')
                                            {{-- Status PENDING (miliknya): Batalkan --}}
                                            @if($p->status === 'pending' && $p->created_by === auth()->id())
                                                <form id="form-batal-pembelian-{{ $p->id }}"
                                                      action="{{ route('pembelian.batal', $p->id) }}"
                                                      method="POST" style="display:inline;">
                                                    @csrf
                                                    <button type="button" class="btn-action cancel"
                                                            onclick="batalPembelian({{ $p->id }}, this)">
                                                        🚫 Batalkan
                                                    </button>
                                                </form>
                                            @else
                                                <span class="text-gray-400" style="font-size:12px;">—</span>
                                            @endif
                                        @endif
                                    </div>
                                </td>
                            </tr>

                            <!-- DETAIL BARANG -->
                            @foreach($p->detail as $detail)
                                <tr class="detail-row">
                                    <td colspan="8">
                                        <span class="font-medium">{{ $detail->nama_barang_snapshot ?? $detail->barang->nama ?? '(barang dihapus)' }}</span>
                                        × {{ $detail->jumlah }}
                                        {{ $detail->satuan_snapshot ?? $detail->barang->satuan ?? '-' }}
                                        @ Rp {{ number_format($detail->harga_modal_saat_beli, 0, ',', '.') }}
                                        = <span class="font-semibold">Rp {{ number_format($detail->subtotal, 0, ',', '.') }}</span>
                                    </td>
                                </tr>
                            @endforeach
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            @php
                $emptyMessages = [
                    'semua' => ['title' => 'Belum Ada Pembelian', 'desc' => 'Belum ada pembelian tercatat.'],
                    'pending' => ['title' => 'Tidak Ada Menunggu Persetujuan', 'desc' => 'Tidak ada pembelian yang menunggu persetujuan.'],
                    'selesai' => ['title' => 'Belum Ada Pembelian Selesai', 'desc' => 'Belum ada pembelian yang disetujui.'],
                    'rejected' => ['title' => 'Tidak Ada Ditolak', 'desc' => 'Tidak ada pembelian yang ditolak.'],
                    'batal' => ['title' => 'Tidak Ada Pembatalan', 'desc' => 'Tidak ada pembelian yang dibatalkan.'],
                ];
                $empty = $emptyMessages[$statusFilter] ?? $emptyMessages['semua'];
            @endphp
            @include('partials.empty-state', [
                'icon' => '🛒',
                'title' => $empty['title'],
                'description' => $empty['desc'],
                'actionUrl' => $statusFilter === 'semua' ? route('pembelian.create') : null,
                'actionLabel' => '➕ Catat Pembelian',
            ])
        @endif
    </div>

</div>
@endsection

@push('scripts')
<script>
    // ============================================================
    // APPROVE PEMBELIAN (Admin)
    // ============================================================
    async function approvePembelian(id, btn) {
        const ok = await showConfirm({
            icon: '✅',
            title: 'Setujui Pembelian',
            message: 'Setelah disetujui, stok barang akan bertambah. Yakin ingin menyetujui?',
            yesText: 'Ya, Setujui',
            noText: 'Batal',
        });

        if (!ok) return;

        setLoading(btn, 'Memproses...');

        try {
            const response = await fetch(`/pembelian/${id}/approve`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    'Accept': 'application/json',
                },
            });

            const result = await response.json();

            if (response.ok && result.success) {
                showToast(result.message, 'success');
                setTimeout(() => window.location.reload(), 800);
            } else {
                resetLoading(btn);
                showToast(result.message || 'Gagal menyetujui', 'error');
            }
        } catch (error) {
            resetLoading(btn);
            showToast('Terjadi kesalahan jaringan', 'error');
        }
    }

    // ============================================================
    // REJECT PEMBELIAN (Admin)
    // ============================================================
    async function rejectPembelian(id, btn) {
        const ok = await showConfirm({
            icon: '❌',
            title: 'Tolak Pembelian',
            message: 'Pembelian akan ditolak dan tidak mengubah stok. Yakin?',
            yesText: 'Ya, Tolak',
            noText: 'Batal',
            danger: true,
        });

        if (!ok) return;

        setLoading(btn, 'Memproses...');

        try {
            const response = await fetch(`/pembelian/${id}/reject`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    'Accept': 'application/json',
                },
            });

            const result = await response.json();

            if (response.ok && result.success) {
                showToast(result.message, 'success');
                setTimeout(() => window.location.reload(), 800);
            } else {
                resetLoading(btn);
                showToast(result.message || 'Gagal menolak', 'error');
            }
        } catch (error) {
            resetLoading(btn);
            showToast('Terjadi kesalahan jaringan', 'error');
        }
    }

    // ============================================================
    // BATAL PEMBELIAN (Admin & Sales)
    // ============================================================
    async function batalPembelian(id, btn) {
        const ok = await showConfirm({
            icon: '⚠️',
            title: 'Batalkan Pembelian',
            message: 'Yakin batalkan pembelian ini? Stok akan dikembalikan (jika sudah selesai).',
            yesText: 'Ya, Batalkan',
            noText: 'Batal',
            danger: true,
        });

        if (ok) {
            setLoading(btn, 'Membatalkan...');
            document.getElementById('form-batal-pembelian-' + id).submit();
        }
    }

    // ============================================================
    // FLASH MESSAGE → TOAST
    // ============================================================
    @if(session('success'))
        showToast(@json(session('success')), 'success');
    @endif
    @if(session('error'))
        showToast(@json(session('error')), 'error');
    @endif
    @if(session('warning'))
        showToast(@json(session('warning')), 'warning');
    @endif
</script>
@endpush
