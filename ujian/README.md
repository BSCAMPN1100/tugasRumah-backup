# 📦 CatatRezekimu - Sistem Manajemen Keuangan & Stok Distributor

![Laravel](https://img.shields.io/badge/Laravel-13.x-FF2D20?style=flat-square&logo=laravel)
![PHP](https://img.shields.io/badge/PHP-8.5-777BB4?style=flat-square&logo=php)
![Database](https://img.shields.io/badge/Database-MariaDB-003545?style=flat-square&logo=mariadb)
![License](https://img.shields.io/badge/License-MIT-green?style=flat-square)

**CatatRezekimu** adalah aplikasi manajemen keuangan dan stok yang dirancang khusus untuk distributor sembako skala kecil-menengah. Aplikasi ini fokus pada pencatatan transaksi yang akurat, alur persetujuan (approval workflow), dan audit trail yang andal.

---

##  Fitur Utama

- **Manajemen Master Data**: CRUD Barang (dengan validasi unik case-insensitive), Supplier, dan Sales (dengan soft delete).
- **Alur Pembelian (Approval Workflow)**: Sales dapat mengajukan pembelian, Admin melakukan review (Approve/Reject). Stok hanya bertambah setelah disetujui.
- **Alur Penjualan**: Pencatatan transaksi kasir dengan kalkulasi kembalian otomatis, validasi stok real-time, dan halaman sukses.
- **Stock Adjustment & Audit Trail**: Koreksi stok manual (DAMAGE, EXPIRED, THEFT, dll) dengan wajib menyertakan alasan dan bukti foto, menjamin akuntabilitas.
- **Laporan Keuangan Komprehensif**: Ringkasan, Laba Rugi, Arus Kas, Top Produk, Kinerja Sales, Analisis Supplier, dan Stok Menipis.
- **UX Modern**: Top navigation sticky, toast notification, loading state, format angka otomatis (ribuan), dan validasi real-time.

---

##  Tech Stack

- **Backend**: Laravel 13.x, PHP 8.5.x
- **Database**: MariaDB / MySQL
- **Frontend**: Blade Templates, Tailwind CSS (via CDN), Vanilla JavaScript (ES6)
- **Library Tambahan**: Choices.js (untuk searchable dropdown)
- **Environment**: Dioptimalkan untuk development di Termux (Android) dan testing di browser mobile.

---

##  Design Decisions & Arsitektur (Penting!)

Proyek ini menerapkan beberapa pola desain untuk menjamin **integritas data historis** dan **akurasi akuntansi**:

1. **Snapshot Pattern untuk Transaksi**  
   Setiap detail transaksi (Pembelian & Penjualan) menyimpan `nama_barang_snapshot`, `satuan_snapshot`, dan `harga_saat_transaksi`.  
   *Alasan*: Jika nama atau harga barang di master data diubah di masa depan, laporan historis masa lalu **tidak boleh berubah**. Ini sesuai dengan prinsip akuntansi bahwa fakta historis adalah immutable (tidak dapat diubah).

2. **Historical User Integrity (Soft Delete Handling)**  
   Saat seorang Sales dihapus (soft delete), nama mereka di riwayat transaksi **tetap muncul** dengan label `(Non-Aktif)`.  
   *Alasan*: Menggunakan kombinasi kolom `kasir_nama_snapshot` dan relasi `withTrashed()`. Ini mencegah hilangnya jejak audit ("siapa yang melakukan transaksi ini?") yang sering terjadi jika hanya mengandalkan relasi user aktif.

3. **Delta Approach untuk Edit Transaksi**  
   Saat mengedit pembelian/penjualan yang sudah selesai, sistem tidak melakukan "rollback total lalu apply ulang". Sistem menghitung **selisih (delta)** per barang dan hanya mengupdate selisih tersebut ke stok.  
   *Alasan*: Mencegah race condition dan inkonsistensi stok jika ada transaksi lain yang terjadi di milidetik yang sama.

---

##  Panduan Instalasi

Ikuti langkah berikut untuk menjalankan proyek ini di lingkungan lokal (Termux / Local Server):

1. **Clone Repository**
```bash
   git clone <https://github.com/BSCAMPN1100/tugasRumah-backup>
   cd CatatRezekimu
```

2. **Install Dependencies**
```bash
   composer install
```

3. **Setup Environment**
```bash
   cp .env.example .env
   php artisan key:generate
```
   *Pastikan konfigurasi database di file `.env` sudah sesuai.*

4. **Migrasi & Seeding Database**
```bash
   php artisan migrate
   # (Opsional) php artisan db:seed
```

5. **Jalankan Server**
```bash
   php artisan serve --host=0.0.0.0 --port=8000
```
   *Akses aplikasi via browser di `http://localhost:8000` atau IP lokal Anda.*

---

##  Akun Default untuk Testing

| Role      |      Email                | Password   |
| :-------- | :------------------------ |  :-------  |
| **Admin** | `admin@catatrezekimu.com` | `password` |
| **Sales** | `sales@catatrezekimu.com` | `password` |

---

##  Roadmap & Fitur yang Diparkir (V2)

Versi 1.0 difokuskan pada stabilitas fitur inti. Pengembangan selanjutnya akan mencakup:
- [ ] Modul Hutang-Piutang (Customer & Supplier Credit)
- [ ] Kartu Stok Detail (Running Balance per item)
- [ ] Export Laporan ke PDF/Excel
- [ ] Multi-Gudang / Multi-Cabang
- [ ] Notifikasi Stok Menipis via WhatsApp/Email

---

##  Lisensi

Proyek ini dibuat untuk tujuan edukasi dan portofolio. Penggunaan komersial harus disesuaikan dengan kebutuhan bisnis.
