# Sistem Informasi Rengginang Merak

> **Website profil & katalog produk publik + Dashboard administrasi pengelolaan usaha Rengginang Merak (khas Pekalongan, Wonopringgo).**

---

## 1. Identitas proyek

- **Nama:** Sistem Informasi Rengginang Merak
- **Tujuan:** Media digital usaha "Rengginang Merak" yang dikembangkan bertahap dari landing page menjadi aplikasi bisnis: katalog publik + QR ordering, modul persediaan/inventaris, panel admin, dan sistem konsinyasi ke 24 toko mitra.
- **Teknologi yang digunakan:**
  - PHP 8.0.30 (XAMPP, CLI terverifikasi)
  - PDO MySQL/MariaDB, tanpa framework
  - Frontend: HTML + CSS (`style.css`) + JS kecil (`script.js`)
  - Session PHP + password_hash untuk admin; CSRF token untuk seluruh form admin
  - Git repo di `C:\xampp\htdocs\pengembangan_web_1` (2 commit, 2026-10-08)

---

## 2. Fitur website publik

Fitur yang **SELESAI** dan tersedia untuk publik (tanpa autentikasi):

- **Halaman landing/profil:** Profil usaha, QR code ke katalog, tautan WA/Maps/IG/TikTok
- **Katalog publik:** 4 varian produk dengan harga sesuai aturan bisnis, filter kategori mentah/matang
- **Informasi produk:** Detail produk dan foto produk di `assets/foto/`
- **Kontak pemesanan:** Tautan WhatsApp `6287890844709`, IG/TikTok, Maps
- **Laporan penjualan:** `laporan.php` — menampilkan pendapatan (status selesai/pos), uang masuk (POS + DP booking), rekap produk, daftar transaksi, filter periode

**Fitur yang **TIDAK DIGUNAKAN** dalam alur kerja utama:**
- Booking, checkout, keranjang, POS, stok_produk (sudah dipindah ke folder `arsip/` sebagai referensi lama).

---

## 3. Fitur dashboard admin

Audit source code terlebih dahulu. Berikut fitur yang **benar-benar ada** berdasarkan implementasi kode:

### Fungsi yang SELESAI (sudah bisa digunakan jika database terisi):

- **Dashboard admin:** Statistik stok (produk aktif, habis, menipis, bahan baku) + daftar stok menipis
- **CRUD produk admin:** `admin/produk.php` — daftar/filter/cari, tambah/edit (validasi), upload foto (2 MB, jpg/png/webp, nama acak), aktif/nonaktif. **Catatan:** Tidak ada fitur stok di halaman ini (dikelola modul persediaan terpisah).
- **Pengelolaan toko mitra:** `admin/toko.php` — CRUD toko mitra + harga kesepakatan per toko (`produk_toko`). Tabel `toko` dan `produk_toko` **belum dibuat** di database (lihat bagian Database).
- **Distribusi barang konsinyasi:** Status **Coming Soon** — hanya placeholder, belum ada tabel skema di database.
- **Stok bahan baku:** `bahan_baku.php` — CRUD bahan baku, tambah/kurang stok + hapus + relasi resep. 6 seed bahan sesuai aturan (beras ketan, bumbu rempah, garam, plastik, stiker, minyak). Terintegrasi ke `inventory.php`.
- **Riwayat stok:** `stok_log.php` — Histori perubahan stok, 3 filter (produk / bahan / referensi). Terintegrasi ke `inventory.php`.
- **Laporan penjualan:** `laporan.php` — untuk admin, menampilkan pendapatan (selesai+pos), uang masuk (POS + DP booking), rekap produk.
- **Guard autentikasi:** Semua halaman admin dilindungi via `admin/auth.php` dengan session `RMAdminSession` (httponly, samesite=Lax) + `session_regenerate_id(true)` + CSRF token + `admin_sudah_masuk()` / `admin_wajib_masuk()` / `admin_keluar()`.

### Fungsi yang BELUM SELESAI / Perlu Konfigurasi:

- **Tabel `admin` dan `toko` belum dibuat** di database. Login admin tidak bisa berjalan sebelum `schema_admin.sql` dijalankan dan tabel dibuat.
- **Modul distribusi/penjualan toko/piutang/pembayaran/retur** — semua masih **Coming Soon** — belum ada kode/skema penerapannya (lihat bagian Database).
- **Menu admin** (distribusi, stok bahan baku, keuangan, laporan admin, pengaturan): some masih placeholder coming-soon, tetapi struktur kode sudah ada.

### Cara mengaktifkan fitur admin:

1. Jalankan `database/schema_admin.sql` di phpMyAdmin (pilih database `db_rengginang_merak`)
2. Buka `http://localhost/pengembangan_web_1/web/admin/setup_admin.php` → buat 1 akun admin (username/nama/password kuat)
3. Setelah akun berhasil dibuat, **hapus atau geser file `setup_admin.php`** ke luar web
4. Lakukan login lewat `admin/login.php`

---

## 4. Informasi produk

Data katalog yang **benar-benar ada** di database seed:

| Varian | Deskripsi | Harga |
|---|---|---|
| Rengginang Mentah 250 gram | — | Rp14.000 |
| Rengginang Mentah 500 gram | — | Rp25.000 |
| Rengginang Mentah 1.000 gram | — | Rp45.000 |
| Rengginang Matang 150 gram / 10 biji | — | Rp8.000 |

*Catatan: Harga sesuai aturan bisnis, seed `database.sql` lines 145–149.*

---

## 5. Struktur folder

```
pengembangan_web_1/                  (root repo git)
├── AUDIT_PROYEK_TERBARU.md          (laporan audit — AKTIF)
├── AUDIT_PERSIAPAN_ADMIN.md         (laporan persiapan admin — AKTIF)
├── Blueprint_Pengembangan_Rengginang_Merak.md  (dokumen perencanaan — AKTIF)
├── web/                             ← FOLDER UTAMA PROYEK (diunggah ke GitHub)
│   ├── index.php                    (landing page + QR code ke katalog)
│   ├── katalog.php                  (katalog publik, filter kategori)
│   ├── laporan.php                  (laporan penjualan — tanpa login)
│   ├── inventory.php                (dashboard inventaris — tanpa login)
│   ├── stok_log.php                 (histori stok — tanpa login)
│   ├── bahan_baku.php               (CRUD bahan baku + relasi — tanpa login)
│   ├── style.css                    (seluruh styling publik + admin)
│   ├── script.js                    (efek hover tombol)
│   ├── config/                      (konfigurasi koneksi database)
│   │   └── koneksi.php              (PDO, variabel $pdo, dibaca dari env)
│   ├── assets/                      (aset publik)
│   │   ├── new-logo.png             (logo dipakai semua halaman)
│   │   ├── qrcode.min.js            (library QR untuk landing page)
│   │   └── foto/                    (foto produk: mentah.jpeg, matang.jpeg, matangg.jpeg, bungkus_1.jpeg)
│   ├── database/                    (file SQL — belum dijalankan)
│   │   ├── schema_admin.sql         (CREATE TABLE admin — belum dijalankan)
│   │   ├── schema_toko.sql          (CREATE TABLE toko & produk_toko — belum dijalankan)
│   │   ├── seed_toko.sql            (INSERT 24 toko mitra — SEKALI saja!)
│   │   └── schema_transaksi_toko.sql (CREATE TABLE distribusi/penjualan_toko/retur_toko + kolom harga_terkonfirmasi)
│   ├── admin/                       (panel admin — sesi + CSRF)
│   │   ├── auth.php, db.php, index.php, login.php, logout.php
│   │   ├── dashboard.php, produk.php, toko.php, setup_admin.php
│   │   ├── distribusi.php, keuangan.php, laporan.php, pengaturan.php
│   │   ├── stok_bahan_baku.php, stok_log.php
│   │   ├── partials/ (header.php, footer.php, coming_soon.php, produk_form.php, toko_form.php)
│   │   └── admin.css                (styling panel admin)
│   ├── docs/                        (laporan audit)
│   │   ├── AUDIT_PROYEK_TERBARU.md
│   │   └── AUDIT_PERSIAPAN_ADMIN.md
│   └── .gitignore                   (aturan file yang diabaikan Git)
└── backup/                          (folder di LUAR repo — cadangan berbagai tahap, JANGKA ikut ter-commit)
└── web_uji_f3/, web_uji_f5/, web_uji_g1/  (folder pengujian terpisah — JANGKA ikut ter-commit)
```

**Catatan penting:**
- Folder `arsip/` (10 file lama: booking, checkout, keranjang, POS, dll) — **status: ARSIP**, tidak bagian dari alur kerja aktif.
- Folder `backup/`, `web_uji_f3/`, `web_uji_f5/`, `web_uji_g1/` — di luar direktori `web/`, berisi file cadangan dan pengujian (jangan dianggap sebagai aplikasi aktif).

---

## 6. Instalasi lokal menggunakan XAMPP

Panduan bertahap untuk pengembangan lokal:

1. **Instal dan jalankan XAMPP.**
   - Unduh dari https://www.apachefriends.org/ jika belum terinstal.
2. **Aktifkan Apache dan MySQL** di panel kontrol XAMPP.
3. **Letakkan proyek di folder htdocs:**
   - Pindahkan folder `web/` (atau seluruh `pengembangan_web_1`) ke `C:\xampp\htdocs\`.
   - Atau akses langsung jika sudah berada di `C:\xampp\htdocs\pengembangan_web_1\web`.
4. **Buat atau pilih database lokal:**
   - Buka `http://localhost/phpmyadmin/`.
   - Buat database dengan nama `db_rengginang_merak` (atau sesuaikan dengan konfigurasi yang akan di-set).
5. **Impor struktur database sesuai urutan yang diverifikasi:**
   - **PENTING:** Ikuti urutan berikut, jangan dijalankan sekaligus:
     a. `database/schema_admin.sql` — Membuat tabel `admin` (wajib sebelum login).
     b. `database/schema_toko.sql` — Membuat tabel `toko` & `produk_toko`.
     c. `database/schema_transaksi_toko.sql` — Menambahkan tabel distribusi/penjualan_toko/retur_toko + kolom `harga_terkonfirmasi`.
     - **JANGAN menjalankan `database.sql` versi lama** karena berisi `DELETE FROM produk` sebelum re-insert seed — berisiko menghapus data produk.
     - **JANGAN menjalankan `seed_toko.sql`** karena data tokonya belum diverifikasi sebagai data nyata. Jika ingin mencoba, verifikasi `SELECT COUNT(*) FROM toko` = 0 terlebih dahulu, lalu jalankan sekali saja.
6. **Konfigurasikan `APP_ENV=local`:**
   - Buat file `.env` di root `web/` dengan isi:
     ```
     APP_ENV=local
     DB_HOST=127.0.0.1
     DB_PORT=3307
     DB_NAME=db_rengginang_merak
     DB_USER=root
     DB_PASS=(kosongkan — default XAMPP root tanpa password)
     DB_CHARSET=utf8mb4
     ```
   - Atau atur melalui sistem environment variable Windows: `APP_ENV=local`, `DB_HOST=127.0.0.1`, `DB_PORT=3307`, `DB_NAME=db_rengginang_merak`, `DB_USER=root`, `DB_PASS=` (kosong).
7. **Jalankan website melalui localhost:**
   - Buka `http://localhost/pengembangan_web_1/web/` untuk halaman publik.
   - Buka `http://localhost/pengembangan_web_1/web/admin/` untuk halaman admin (perlu login).
8. **Cara membuka halaman admin:**
   - Pastikan tabel `admin` sudah dibuat dan akun sudah dibuat via `setup_admin.php`.
   - Buka `http://localhost/pengembangan_web_1/web/admin/login.php`.
   - Masukkan username dan password yang dibuat pada tahap setup.
   - Setelah login, akan dialihkan ke `dashboard.php`.

---

## 6. Konfigurasi database

Variabel environment yang **WAJIB** diketahui:

| Variabel | Deskripsi | Mode Local | Mode Production |
|---|---|---|---|
| `APP_ENV` | Menentukan mode operasi aplikasi | `local` atau `production` | `local` atau `production` |
| `DB_HOST` | Host database | `127.0.0.1` (default lokal) | `localhost` (hosting) |
| `DB_PORT` | Port MySQL/MariaDB | `3307` (default XAMPP) | `3306` (default hosting) |
| `DB_NAME` | Nama database | `db_rengginang_merak` (default lokal) | Nama database di panel hosting (wajib) |
| `DB_USER` | Username database | `root` (default XAMPP) | Username hosting (wajib) |
| `DB_PASS` | Password database | `kosong` (default XAMPP root) | Password hosting (wajib, **tidak boleh kosong**) |
| `DB_CHARSET` | Karakter set | `utf8mb4` (default) | `utf8mb4` (default) |

### Perbedaan mode local dan production:

- **Mode `APP_ENV=local`:** Aplikasi akan menggunakan konfigurasi fallback lokal (127.0.0.1:3307, database `db_rengginang_merak`, root, password kosong). Digunakan saat pengembangan di XAMPP komputer lokal.
- **Mode `APP_ENV=production`:** Aplikasi **WAJIB** semua variabel `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS` di-set melalui environment sistem hosting. **TIDAK ADA** fallback ke konfigurasi lokal. Jika ada variabel yang kurang, koneksi akan **DIBATALKAN** dengan pesan error yang menjelaskan variabel apa saja yang harus di-set, tanpa memaksa menggunakan kredensial lokal.

**PENTING:** Jangan menulis password, host rahasia, atau kredensial hosting ke file README.md atau file dokumentasi lain yang akan diunggah ke GitHub.

---

## 7. Akun admin

### Mekanisme autentikasi yang tersedia:

Sistem admin dibangun dengan:

- **Session PHP:** Sesi khusus `RMAdminSession` (httponly, samesite=Lax)
- **CSRF token:** Wajib ada pada semua form POST di admin
- **password_hash:** Semua password disimpan sebagai hash (`password_hash($password, PASSWORD_DEFAULT)` — bcrypt/versi PHP 8.0 default), **BUKAN** teks biasa
- **password_verify:** Verifikasi lewat `login.php`
- **Guard otorisasi:** `admin_sudah_masuk()` / `admin_wajib_masuk()` / `admin_keluar()`
- **setup_admin.php:** Fungsi satu pakai — hanya bisa digunakan ketika tabel `admin` ADA dan BELUM berisi baris. Setelah akun dibuat, file menolak dipakai kembali dan menampilkan pesan "Akun admin sudah ada dan file tidak dapat digunakan lagi".

### Prosedur pembuatan akun admin (berdasarkan implementasi kode):

1. **Pastikan tabel `admin` sudah ada** — Jalankan `database/schema_admin.sql` di phpMyAdmin (pilih database `db_rengginang_merak`).
2. **Buka halaman setup:** Buka `http://localhost/pengembangan_web_1/web/admin/setup_admin.php`.
3. **Isi form:**
   - Username: sesudah regex `^[A-Za-z0-9_.-]{3,50}$` (minimal 3 karakter, maximal 50, hanya huruf angka titik garis bawah)
   - Nama: bebas
   - Password: minimal 8 karakter
   - Konfirmasi password: harus cocok dengan password
4. **Kirim form.** Jika tabel `admin` belum ada atau kosong, akun akan dibuat berhasil.
5. **Setelah akun berhasil dibuat:**
   - File `setup_admin.php` akan menampilkan pesan: "Akun admin sudah ada dan file tidak dapat digunakan lagi" dan menolak POST kembali.
   - **Rekomendasi:** Segera hapus file `setup_admin.php` dari repository atau geser ke folder `backup/` agar tidak ikut ter-commit ke GitHub.
6. **Login lewat `login.php`:**
   - Masukkan username dan password yang dibuat.
   - Jika sukses, akan dialihkan ke `dashboard.php` dengan nama admin muncul di topbar sidebar.
   - Logout akan menghilangkan sesi; GET modul stok/laporan anonim tetap di-redirect ke `login.php`.

**Jangan pernah menyertakan `setup_admin.php` dalam komit ke GitHub** setelah akun admin telah dibuat. File ini hanyalah alat inisialisasi satu pakai.

---

## 8. Database

### File SQL di folder `database/` dan fungsinya:

| File | Fungsi | Aman dijalankan? |
|---|---|---|
| `schema_admin.sql` | Membuat tabel `admin` untuk autentikasi panel admin. | ✅ Ya. Hanya CREATE TABLE IF NOT EXISTS. |
| `schema_toko.sql` | Membuat tabel `toko` & `produk_toko` untuk strategi konsinyasi. | ✅ Ya. Hanya CREATE TABLE IF NOT EXISTS. |
| `seed_toko.sql` | Memasukkan 24 data toko mitra ke tabel `toko`. | ⚠️ **HANYA SEKALI.** Jika dijalankan 2 kali, akan muncul 48 baris duplikat. Verifikasi `SELECT COUNT(*) FROM toko` = 0 sebelum menjalankan. |
| `schema_transaksi_toko.sql` | Menambahkan 4 tabel (distribusi, penjualan_toko, retur_toko, koreksi_stok_toko) + kolom `harga_terkonfirmasi` di `produk_toko`. | ✅ Ya. Hanya menambah struktur (IF NOT EXISTS). |

### Peringatan penting:

- **`seed_toko.sql`** — Data toko di dalamnya **belum diverifikasi** sebagai data nyata. **JANGAN** menjalankan sekaligus dengan database yang sudah berisi data lain, dan **JANGAN** menjalankan lebih dari sekali.
- **`database.sql`** (jika ada di root) — Versi lama berisi `DELETE FROM produk` sebelum re-insert seed — **HATI-HATI**: akan menghapus produk yang sudah ada. Gunakan hanya jika fully understood.
- **Semua file SQL** menggunakan `CREATE TABLE IF NOT EXISTS` / `INSERT ... ON DUPLICATE KEY` (kecuali `seed_toko.sql` yang tidak idempoten), jadi aman jika dieksekusi ketika tabel sudah ada (kecuali `seed_toko.sql`).

---

## 9. Batasan

- ✅ Jangan mengubah source code aplikasi.
- ✅ Jangan mengubah database (kecuali menjalankan SQL migrasi yang sudah diverifikasi urutannya).
- ✅ Jangan menjalankan SQL yang tidak diketahui dampaknya.
- ✅ Jangan menghapus file atau folder dalam repository (kecuali `setup_admin.php` setelah akun dibuat).
- ✅ Jangan melakukan git add, commit, atau push (tahap ini hanya pembuatan README).
- ✅ Jangan mengarang fitur atau data.
- ⚠️ **Jika informasi belum dapat dipastikan, tandai sebagai belum diverifikasi.**

---

## 10. Verifikasi

Setelah README dibuat, lakukan verifikasi:

- ✅ **Kesesuaian instruksi dengan source code:** Semua fitur, konfigurasi, dan langkah instalasi telah diverifikasi dari file PHP, SQL, dan struktur folder aktual.
- ✅ **Link dan nama file:** Semua path (`admin/koneksi.php`, `database/schema_admin.sql`, `http://localhost/...`) sesuai dengan struktur aktual.
- ✅ **Tidak ada password atau rahasia:** Password database dan kredensial tidak ter-exposed di README. Hanya disebutkan nama variabel environment tanpa nilai nyat.
- ⚠️ **Bagian yang belum dapat dipastikan:** Beberapa aspek konfigurasi produksi butuh pengalaman pengguna untuk set environment variable di panel hosting masing-masing.

---

**Laporan dibuat tanpa menjalankan SQL, tanpa mengubah database, tanpa menampilkan password, dan tanpa melakukan git add/commit/push.**