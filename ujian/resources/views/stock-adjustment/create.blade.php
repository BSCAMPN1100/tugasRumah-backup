@extends('layouts.app')

@section('title', 'Sesuaikan Stok · CatatRezekimu')

@push('styles')
<style>
    .page-wrapper { display: flex; justify-content: center; align-items: center; min-height: 100vh; padding: 20px; }
    .card-main { max-width: 560px; width: 100%; background: #fff; border-radius: 32px; padding: 30px 24px; box-shadow: 0 20px 60px rgba(0, 20, 40, 0.10); }
    .card-main h2 { font-size: 22px; font-weight: 700; color: #0b3b2c; margin-bottom: 8px; }
    .back-link { margin-bottom: 20px; }
    .back-link a { text-decoration: none; color: #0b3b2c; font-weight: 600; font-size: 14px; }

    .info-box {
        background: #f8fafc;
        border: 1px solid #eef2f6;
        border-radius: 16px;
        padding: 16px;
        margin-bottom: 20px;
    }
    .info-box .row {
        display: flex;
        justify-content: space-between;
        padding: 6px 0;
        font-size: 14px;
    }
    .info-box .label { color: #64748b; }
    .info-box .value { font-weight: 600; color: #0f172a; }
    .info-box .value.stok { font-size: 20px; color: #0b3b2c; }

    .form-group { margin-bottom: 18px; }
    label { display: block; font-weight: 600; font-size: 14px; color: #1e293b; margin-bottom: 6px; }
    label .required { color: #991b1b; }

    input[type="number"],
    input[type="date"],
    input[type="file"],
    select,
    textarea {
        width: 100%;
        padding: 10px 14px;
        border: 1px solid #d1d5db;
        border-radius: 12px;
        font-size: 14px;
        font-family: inherit;
        transition: border 0.15s;
    }
    input:focus, select:focus, textarea:focus {
        outline: none;
        border-color: #0b3b2c;
        box-shadow: 0 0 0 3px rgba(11, 59, 44, 0.15);
    }
    textarea { resize: vertical; min-height: 80px; }

    .preview-selisih {
        padding: 12px 16px;
        border-radius: 12px;
        margin-top: 8px;
        font-weight: 600;
        font-size: 14px;
    }
    .preview-selisih.penambahan { background: #dcfce7; color: #166534; }
    .preview-selisih.pengurangan { background: #fee2e2; color: #991b1b; }
    .preview-selisih.sama { background: #f1f5f9; color: #64748b; }

    .btn-group { display: flex; gap: 12px; margin-top: 20px; }
    .btn-submit {
        background: #0b3b2c; color: #fff; border: none; padding: 12px 20px;
        border-radius: 40px; font-weight: 600; cursor: pointer; flex: 1; font-size: 15px;
    }
    .btn-submit:hover { background: #082f23; }
    .btn-cancel {
        background: #eef2f6; color: #1e293b; border: none; padding: 12px 20px;
        border-radius: 40px; font-weight: 600; text-decoration: none; text-align: center; flex: 1; font-size: 15px;
    }
    .btn-cancel:hover { background: #dce1e8; }

    .error-text { color: #991b1b; font-size: 12px; margin-top: 4px; }
    .alert-error { background: #fee2e2; padding: 12px 16px; border-radius: 12px; color: #991b1b; margin-bottom: 16px; font-size: 13px; }
/* ============================================================
   PREVIEW FOTO
============================================================ */
.file-input-wrapper {
    position: relative;
}
.file-input-wrapper input[type="file"] {
    width: 100%;
    padding: 10px 14px;
    border: 1.5px dashed #d1d5db;
    border-radius: 12px;
    font-size: 13px;
    background: #f8fafc;
    cursor: pointer;
    transition: border-color 0.2s, background 0.2s;
}
.file-input-wrapper input[type="file"]:hover {
    border-color: #0b3b2c;
    background: #f1f5f9;
}

.file-preview-box {
    display: none;
    margin-top: 12px;
    background: #f8fafc;
    border: 1px solid #eef2f6;
    border-radius: 12px;
    padding: 12px;
}
.file-preview-box.active {
    display: block;
}

.file-preview-box .preview-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 12px;
    margin-bottom: 10px;
    flex-wrap: wrap;
}
.file-preview-box .file-info {
    display: flex;
    align-items: center;
    gap: 8px;
    font-size: 12px;
    color: #475569;
    flex: 1;
    min-width: 0;
}
.file-preview-box .file-info .file-icon {
    font-size: 16px;
    flex-shrink: 0;
}
.file-preview-box .file-info .file-name {
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
    font-weight: 600;
}
.file-preview-box .file-info .file-size {
    color: #94a3b8;
    font-size: 11px;
    flex-shrink: 0;
}
.file-preview-box .btn-hapus-foto {
    background: #fee2e2;
    color: #991b1b;
    border: none;
    padding: 6px 12px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: 600;
    cursor: pointer;
    transition: background 0.15s;
    flex-shrink: 0;
}
.file-preview-box .btn-hapus-foto:hover {
    background: #fecaca;
}

.file-preview-box .preview-image {
    max-width: 100%;
    max-height: 200px;
    border-radius: 8px;
    display: block;
    margin: 0 auto;
    border: 1px solid #e2e8f0;
  }
</style>
@endpush

@section('content')
<div class="page-wrapper">
    <div class="card-main">

        <h2>📦 Sesuaikan Stok</h2>
        <div class="back-link">
            <a href="{{ route('barang.index') }}">⬅️ Kembali ke Data Barang</a>
        </div>

        {{-- Info Barang --}}
        <div class="info-box">
            <div class="row">
                <span class="label">Nama Barang</span>
                <span class="value">{{ $barang->nama }}</span>
            </div>
            <div class="row">
                <span class="label">Satuan</span>
                <span class="value">{{ $barang->satuan ?? '-' }}</span>
            </div>
            <div class="row">
                <span class="label">Stok Saat Ini</span>
                <span class="value stok">{{ $barang->stok }}</span>
            </div>
        </div>

        {{-- Error validasi --}}
        @if($errors->any())
            <div class="alert-error">
                @foreach($errors->all() as $error)
                    <div>• {{ $error }}</div>
                @endforeach
            </div>
        @endif

        {{-- Error session (misal: stok sama) --}}
        @if(session('error'))
            <div class="alert-error">{{ session('error') }}</div>
        @endif

        {{-- Form --}}
        <form action="{{ route('stock-adjustment.store', $barang->id) }}" method="POST" enctype="multipart/form-data"
              onsubmit="setLoading(this.querySelector('[type=submit]'), 'Menyimpan...');">
            @csrf

            {{-- Stok Baru --}}
            <div class="form-group">
                <label for="stok_baru">Stok Baru <span class="required">*</span></label>
                <input type="number" id="stok_baru" name="stok_baru" 
                       value="{{ old('stok_baru', $barang->stok) }}" 
                       min="0" required
                       oninput="updatePreview()">
                <div id="preview" class="preview-selisih sama">Tidak ada perubahan</div>
                @error('stok_baru') <div class="error-text">{{ $message }}</div> @enderror
            </div>

            {{-- Alasan --}}
            <div class="form-group">
                <label for="alasan_kode">Alasan Koreksi <span class="required">*</span></label>
                <select id="alasan_kode" name="alasan_kode" required>
                    <option value="">-- Pilih Alasan --</option>
                    <option value="DAMAGE" {{ old('alasan_kode') === 'DAMAGE' ? 'selected' : '' }}>💔 Barang Rusak</option>
                    <option value="EXPIRED" {{ old('alasan_kode') === 'EXPIRED' ? 'selected' : '' }}>⏰ Kedaluwarsa</option>
                    <option value="THEFT" {{ old('alasan_kode') === 'THEFT' ? 'selected' : '' }}>🚨 Hilang / Dicuri</option>
                    <option value="RECOUNT_CORRECTION" {{ old('alasan_kode') === 'RECOUNT_CORRECTION' ? 'selected' : '' }}>🔢 Koreksi Salah Hitung</option>
                    <option value="SUPPLIER_SHORT_SHIP" {{ old('alasan_kode') === 'SUPPLIER_SHORT_SHIP' ? 'selected' : '' }}>📦 Kiriman Kurang dari Supplier</option>
                    <option value="DATA_ENTRY_CORRECTION" {{ old('alasan_kode') === 'DATA_ENTRY_CORRECTION' ? 'selected' : '' }}>✏️ Koreksi Salah Input</option>
                    <option value="OTHER" {{ old('alasan_kode') === 'OTHER' ? 'selected' : '' }}>📝 Lainnya</option>
                </select>
                @error('alasan_kode') <div class="error-text">{{ $message }}</div> @enderror
            </div>

            {{-- Tanggal Kejadian --}}
            <div class="form-group">
                <label for="tanggal_kejadian">Tanggal Kejadian</label>
                <input type="date" id="tanggal_kejadian" name="tanggal_kejadian" 
                       value="{{ old('tanggal_kejadian', date('Y-m-d')) }}">
                <p style="font-size: 11px; color: #64748b; margin-top: 4px;">
                    Kapan kejadian fisiknya (rusak/hilang). Kosongkan jika hari ini.
                </p>
            </div>

            {{-- Catatan --}}
            <div class="form-group">
                <label for="catatan">Catatan Detail</label>
                <textarea id="catatan" name="catatan" 
                          placeholder="Contoh: 5 karung rusak karena bocor saat pengiriman">{{ old('catatan') }}</textarea>
                @error('catatan') <div class="error-text">{{ $message }}</div> @enderror
            </div>

{{-- Foto Bukti --}}
<div class="form-group">
    <label for="bukti_foto">Foto Bukti (opsional)</label>
    <div class="file-input-wrapper">
        <input type="file" id="bukti_foto" name="bukti_foto"
       onchange="handleFileSelect(this)">
    </div>
    <p style="font-size: 11px; color: #64748b; margin-top: 4px;">
        Maks 2MB. Format: JPG, PNG, WEBP.
    </p>

    {{-- Preview Box --}}
    <div class="file-preview-box" id="filePreviewBox">
        <div class="preview-header">
            <div class="file-info">
                <span class="file-icon">📷</span>
                <span class="file-name" id="fileName">-</span>
                <span class="file-size" id="fileSize">-</span>
            </div>
            <button type="button" class="btn-hapus-foto" onclick="hapusFileFoto()">
                ✕ Hapus Foto
            </button>
        </div>
        <img id="filePreviewImage" class="preview-image" src="" alt="Preview">
    </div>

    @error('bukti_foto') <div class="error-text">{{ $message }}</div> @enderror
</div>

            <div class="btn-group">
                <button type="submit" class="btn-submit">💾 Simpan Adjustment</button>
                <a href="{{ route('barang.index') }}" class="btn-cancel">Batal</a>
            </div>
        </form>

    </div>
</div>
@endsection

@push('scripts')
<script>
    // ============================================================
    // UPDATE PREVIEW SELISIH STOK
    // ============================================================
    function updatePreview() {
        const stokAwal = {{ $barang->stok }};
        const stokBaru = parseInt(document.getElementById('stok_baru').value) || 0;
        const selisih = stokBaru - stokAwal;

        const preview = document.getElementById('preview');

        if (selisih === 0) {
            preview.className = 'preview-selisih sama';
            preview.textContent = 'Tidak ada perubahan';
        } else if (selisih > 0) {
            preview.className = 'preview-selisih penambahan';
            preview.textContent = `+${selisih} (stok bertambah)`;
        } else {
            preview.className = 'preview-selisih pengurangan';
            preview.textContent = `${selisih} (stok berkurang)`;
        }
    }

    // ============================================================
    // HANDLE FILE FOTO (preview + hapus) — DI LUAR updatePreview
    // ============================================================
    function handleFileSelect(input) {
        const file = input.files[0];
        const previewBox = document.getElementById('filePreviewBox');
        const previewImg = document.getElementById('filePreviewImage');
        const fileName = document.getElementById('fileName');
        const fileSize = document.getElementById('fileSize');

        if (!file) {
            // Tidak ada file → sembunyikan preview
            previewBox.classList.remove('active');
            previewImg.src = '';
            fileName.textContent = '-';
            fileSize.textContent = '-';
            return;
        }

        // Validasi ukuran (2MB)
        if (file.size > 2 * 1024 * 1024) {
            showToast('Ukuran file terlalu besar. Maksimal 2MB.', 'warning');
            input.value = '';
            previewBox.classList.remove('active');
            return;
        }

        // Validasi tipe
        if (!file.type.startsWith('image/')) {
            showToast('File harus berupa gambar (JPG, PNG, WEBP).', 'warning');
            input.value = '';
            previewBox.classList.remove('active');
            return;
        }

        // Tampilkan preview
        fileName.textContent = file.name;
        fileSize.textContent = ' (' + formatFileSize(file.size) + ')';
        previewImg.src = URL.createObjectURL(file);
        previewBox.classList.add('active');
    }

    // ============================================================
    // HAPUS FILE FOTO
    // ============================================================
    function hapusFileFoto() {
        const input = document.getElementById('bukti_foto');
        const previewBox = document.getElementById('filePreviewBox');
        const previewImg = document.getElementById('filePreviewImage');

        // Reset input file
        input.value = '';

        // Reset preview
        previewBox.classList.remove('active');
        previewImg.src = '';
        document.getElementById('fileName').textContent = '-';
        document.getElementById('fileSize').textContent = '-';
    }

    // ============================================================
    // FORMAT UKURAN FILE
    // ============================================================
    function formatFileSize(bytes) {
        if (bytes < 1024) return bytes + ' B';
        if (bytes < 1024 * 1024) return (bytes / 1024).toFixed(1) + ' KB';
        return (bytes / (1024 * 1024)).toFixed(2) + ' MB';
    }

    // ============================================================
    // JALANKAN SAAT PAGE LOAD
    // ============================================================
    document.addEventListener('DOMContentLoaded', updatePreview);
</script>
@endpush