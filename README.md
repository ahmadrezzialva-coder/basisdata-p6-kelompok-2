# Sistem Manajemen Stok dan Penjualan — Warung Nasi Nani

Aplikasi web berbasis **PHP 8 Native (PDO)** dan **PostgreSQL** untuk mengelola operasional harian Warung Nasi Nani, mencakup pencatatan transaksi penjualan, inventaris bahan baku, pengadaan ke pemasok, riwayat perubahan harga menu, serta pemantauan ketersediaan stok secara *real-time*.

**Disusun oleh Kelompok 2 Basis Data — Statistika dan Sains Data, IPB University:**
* Ahmad Alva Rezzi (M0401251004)
* Zalfa Nida Istiqomah (M0401251030)
* Kayla Sabrina Nur Aiyana (M0401251071)

---

## Proses Bisnis Utama

Sistem mengimplementasikan alur **Pelayanan Pesanan Pelanggan Terintegrasi (*Order-to-Stock*)** yang didukung oleh proses **Pengadaan dan Restock Bahan Baku**:

1. **Pengecekan Ketersediaan Menu (`READ`):** Kasir memantau daftar menu, pengaturan bawaan tingkat pedas/suhu, serta sisa `stok_porsi` sebelum menerima pesanan.
2. **Pencatatan Nota & Varian Pesanan (`CREATE`):** Kasir mencatat nota baru untuk pelanggan terdaftar maupun pelanggan baru (*Langsung* dengan `no_pesanan` atau *WhatsApp* dengan `alamat`), disertai kustomisasi `request_pedas` (level 0–5) untuk makanan dan `request_suhu` (`Es`/`Panas`) untuk minuman.
3. **Pemotongan Stok Otomatis & Database Trigger (`UPDATE`):** Saat nota disimpan, transaksi PDO memvalidasi kecukupan stok dan memotong `stok_porsi` pada tabel `Menu`. Jika sisa stok menyentuh `0`, *trigger* PostgreSQL (`trg_status_stok_menu`) otomatis mengubah status menu menjadi `Tidak Tersedia`.
4. **Pembaruan Status & Pemulihan Stok (`UPDATE` / `DELETE`):** Status pesanan dapat diperbarui ke `Selesai` (wajib berstatus `Lunas`), sedangkan pembatalan pesanan (`Batal`) atau penghapusan nota otomatis mengembalikan `stok_porsi` menu seperti semula.

---

## Fitur & Implementasi Basis Data

* **Arsitektur Relasional (13 Tabel):** Mencakup tabel `Pelanggan`, `Pembeli_Langsung`, `Pembeli_WA`, `Menu`, `Produk_Makanan`, `Produk_Minuman`, `Transaksi_Penjualan`, `Detail_Penjualan`, `Pemasok`, `Bahan_Baku`, `Transaksi_Pembelian`, `Resep`, dan `Riwayat_Harga` dengan integritas referensial (`PRIMARY KEY`, `FOREIGN KEY`, `CHECK`, dan `ON DELETE RESTRICT`).
* **Hierarki Generalisasi/Spesialisasi (EERD):**
  * `Pelanggan` → `Pembeli_Langsung` (`no_pesanan`) & `Pembeli_WA` (`alamat`).
  * `Menu` → `Produk_Makanan` (bawaan `tingkat_pedas` 0–5) & `Produk_Minuman` (bawaan `tipe_suhu` `Es`/`Panas`).
* **Database Triggers (`PostgreSQL`):**
  * `trg_status_stok_menu`: Otomatis memperbarui `status_tersedia` menu menjadi `Tidak Tersedia` saat `stok_porsi = 0` dan mengaktifkannya kembali saat stok terisi.
  * `trg_riwayat_harga`: Otomatis mencatat jejak perubahan harga jual menu ke dalam tabel `Riwayat_Harga`.
* **Transaksi Atomik PDO (`beginTransaction` & `commit`):**
  * Modul **Penjualan (`penjualan/`)** mengunci baris menu (`FOR UPDATE`) untuk mencegah stok minus dan menjaga sinkronisasi stok saat pembuatan, pembatalan, maupun penghapusan nota.
  * Modul **Pembelian Bahan (`pembelian/`)** otomatis menambah `stok_tersedia` pada tabel `Bahan_Baku` saat belanja dicatat dan menguranginya kembali apabila riwayat pembelian dihapus.

---

## Navigasi Struktur Kode

| Folder / File | Keterangan |
| :--- | :--- |
| `database/warung_nasi.sql` | Skema lengkap 13 tabel PostgreSQL, *constraint*, *trigger*, dan data awal (*seed data*). |
| `config/db.example.php` | Contoh konfigurasi koneksi PDO PostgreSQL (salin menjadi `config/db.php` saat instalasi). |
| `index.php` | Halaman Dashboard (KPI harian & total lunas, sapaan waktu WIB, menu terlaris, dan panel saran belanja). |
| `penjualan/` | Modul CRUD transaksi penjualan (`index.php`, `create.php`, `detail.php`, `edit.php`, `delete.php`). |
| `menu/` | Modul CRUD katalog menu dan atribut spesialisasi makanan/minuman (`index.php`, `create.php`, `edit.php`, `delete.php`). |
| `bahan/` | Modul CRUD inventaris bahan baku dapur dan batas stok minimum (`index.php`, `create.php`, `edit.php`, `delete.php`). |
| `pemasok/` | Modul CRUD data agen/toko pemasok bahan baku (`index.php`, `create.php`, `edit.php`, `delete.php`). |
| `pembelian/` | Modul CRUD transaksi pembelian bahan baku dari pemasok (`index.php`, `create.php`, `delete.php`). |
| `layout/` | Komponen antarmuka dan gaya tampilan terpusat (`header.php` dan `footer.php`). |

---

## Cara Menjalankan Aplikasi di Lokal

1. **Buat Database:** Buka DBeaver, pgAdmin, atau terminal `psql`, lalu buat database baru dengan nama `warung_nasi`.
2. **Impor Skema & Data Awal:** Jalankan file `database/warung_nasi.sql` ke dalam database `warung_nasi`:
   ```bash
   psql -U postgres -d warung_nasi -f database/warung_nasi.sql