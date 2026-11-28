# AUDIT PERSIAPAN SISTEM ADMIN — Rengginang Merak

> Tanggal: 20 Oktober 2026. Audit **tanpa menjalankan SQL**, tanpa membuat akun, tanpa mengubah file/database/hosting.
> Prasyarat yang sudah terpenuhi: backup DB terverifikasi (`backup/db_rengginang_merak_20261020.sql`), koneksi lokal benar (127.0.0.1:3307, db_rengginang_merak), 6 modul stok/laporan sudah terlindungi sesi + CSRF.

---

## 1. Ringkasan
Tiga file SQL baru (`database/schema_admin.sql`, `database/schema_toko.sql`, `database/seed_toko.sql`) **aman dari operasi destruktif** — tidak ada satu pun `DROP`, `DELETE`, `TRUNCATE`, atau `ALTER`. Semua memakai `CREATE TABLE IF NOT EXISTS` / `INSERT` murni. Risiko utama bukan penghapusan data, melainkan **urutan eksekusi** dan **seed yang tidak idempoten** (dapat menduplikasi baris bila dijalankan dua kali). Detail di §3 dan §5.

---

## 2. Konteks database aktual
- DB: `db_rengginang_merak` (MariaDB 10.4.32 lokal, port **3307**, phpMyAdmin XAMPP sudah dikonfigurasi ke `127.0.0.1:3307` — tidak perlu penyelarasan tambahan).
- Ada saat ini: 8 tabel + 2 view (kategori, produk, pelanggan, pesanan, detail_pesanan, stok_log, bahan_baku, detail_bahan_baku_produk; v_katalog, v_pesanan_lengkap).
- Belum ada: `admin`, `toko`, `produk_toko`.

---

## 3. Audit isi file SQL

### 3.1 `database/schema_admin.sql`
| Aspek | Temuan |
|---|---|
| Operasi | `CREATE TABLE IF NOT EXISTS admin` (1 tabel) |
| Kolom | `id` PK AUTO_INCREMENT, `username` UNIQUE VARCHAR(50), `password_hash` VARCHAR(255), `nama` VARCHAR(100), `created_at` |
| FK | Tidak ada (tabel mandiri) |
| Operasi berbahaya | Tidak ada |
| Kecocokan kode | **Pas** dengan `admin/login.php` (`SELECT id, username, password_hash, nama FROM admin`) dan `admin/setup_admin.php` (`INSERT admin(username, password_hash, nama)`); enggine InnoDB, utf8mb4 konsisten |
| Catatan | `USE` disabled (komentar) → wajib memilih database `db_rengginang_merak` di phpMyAdmin sebelum Eksekusi |

### 3.2 `database/schema_toko.sql`
| Aspek | Temuan |
|---|---|
| Operasi | `CREATE TABLE IF NOT EXISTS toko` dan `produk_toko` |
| `toko` | nama, kontak_person, no_wa, alamat, catatan, `jenis_kerja_sama ENUM('titip_jual','jual_putus','keduanya')` default `titip_jual`, aktif, created_at/updated_at, indeks aktif |
| `produk_toko` | FK `toko_id → toko(id)` dan `produk_id → produk(id)`, keduanya `ON DELETE CASCADE`; `UNIQUE(toko_id, produk_id)` mencegah duplikasi harga per produk per toko |
| Operasi berbahaya | Tidak ada |
| Dependensi | `produk_toko` menunggu `toko` + `produk` — karena `produk` sudah ada, urutan eksekusi: **toko dahulu, produk_toko kedua** (sesuai urutan di file, aman dieksekusi sebagai satu file) |
| Kecocokan kode | **Pas** dengan `admin/toko.php`: kolom sama persis dengan INSERT/UPDATE/SELECT-nya; nama kolom `harga_sepakatan` (ejaan memang begitu di kode, konsisten) |
| Catatan | Menambah ENUM `jual_putus`/`keduanya` di skema; `toko_form.php` dihardcode hanya `titip_jual` (input hidden) — tidak konflik, hanya belum dipakai |

### 3.3 `database/seed_toko.sql`
| Aspek | Temuan |
|---|---|
| Operasi | `INSERT INTO toko (nama, jenis_kerja_sama, aktif) VALUES (…24 toko…)` |
| Operasi berbahaya | Tidak ada (tidak ada DELETE/TRUNCATE) |
| **RISIKO UTAMA** | **Tidak idempoten**: tabel `toko.nama` tidak UNIQUE dan INSERT tidak memakai `ON DUPLICATE KEY`. Jika dijalankan dua kali, muncul 48 baris duplikat. Harus dijalankan **tepat satu kali**; kalau terlanjur dua kali, bersihkan duplikasi manual atau restore dari backup |
| Kecocokan | 24 nama toko realistis Kepemilikan Pekalongan/Sragi/Klunjukan; semua `titip_jual` aktif — cocok dengan aturan bisnis (konsinyasi) |
| Dependensi | Wajib dijalankan setelah `schema_toko.sql` |

---

## 4. Audit `admin/setup_admin.php`
- **Akun pertama**: POST username + nama + password + konfirmasi, hanya ketika tabel `admin` ADA dan BELUM berisi baris (`SELECT COUNT(*)`; jika tabel tidak ada → pesan perintah menjalankan `schema_admin.sql` dulu).
- **Hash password**: `password_hash($password, PASSWORD_DEFAULT)` → bcrypt/versi PHP 8.0 default; disimpan di kolom `password_hash`; verifikasi lewat `password_verify` di `login.php`. Tidak ada password plaintext di storage.
- **Proteksi**:
  - CSRF token wajib pada POST.
  - Username regex `^[A-Za-z0-9_.-]{3,50}$`; password minimal 8 karakter, wajib konfirmasinya cocok.
  - Unauthorized error tidak berhenti menampilkan kredensial; log ke error_log.
  - Guard "sudah ada": jika `admin` berisi baris → menampilkan "Akun admin sudah ada dan file tidak dapat digunakan lagi" dan menolak POST; jika query count gagal → diperlakukan "ada" (lebih aman).
  - **Asimetris risiko race**: dua request hampir serempak keduanya bisa lolos check count (baris belum commit). Dalam local single-user praktis tidak masalah; UNIQUE username hanya memblok username sama, bukan akun ke-dua dengan username berbeda. **Mitigasi**: buat akun sekali saja dan langsung non-fungsikan file (lihat §5).
- **Setelah akun dibuat**: file tetap bisa diakses tapi hanya menampilkan pesan penolakan — tidak bisa dipakai mem-reset password/mendaftar lagi. Namun sesuai anjuran pada skema dan file sendiri, **hapus file ini setelah dipakai** (atau geser ke luar web). File masih ada di git sebagai untracked; rekomendasi: hapus via git juga.
- **Login sesi**: `admin/login.php` menyiapkan sesi khusus `RMAdminSession` (httponly, samesite=Lax) + `session_regenerate_id(true)` saat sukses + menghindari open-redirect (`basename()`), error tanpa detail internal. **Sudah cukup untuk modul-modul stok/laporan yang memakainya** (melalui guard `admin_sudah_masuk()`).

---

## 5. Cara modul Inventory & Laporan diakses dari dashboard admin (rencana, belum diterapkan)
Saat ini dashboard admin **belum punya tautan** ke 6 modul stok/laporan yang berada di root (`web/*.php`). Rencana minimal TANPA membuka akses publik:

1. **Tambah tautan di sidebar** `admin/partials/header.php`:
   - Persediaan: `../inventory.php` (ringkasan), `../stok_produk.php`, `../bahan_baku.php`, `../stok_log.php`
   - Laporan: `../laporan.php`
   - Semua halaman target **sudah mengharuskan sesi admin** (guard dari Tahap sebelumnya) → tautan ini tidak membuka akses publik baru; pelanggan tanpa sesi tetap diredirect ke `admin/login.php`.
2. **Highlight menu aktif**: file root saat ini tidak menyetel `$halaman_aktif`; sidebar menandai menu aktif via `basename($_SERVER['PHP_SELF'])` default, tidak menyamai label modul ('stok_produk.php' dsb). Bila perlu highlight presisi, pada tahap berikutnya utk setiap file root set `$halaman_aktif` ke nama menu yang sesuai ini (opsional, kosmetik).
3. **Alternatif jangka panjang** (tahap migrasi berikut): pindahkan modul ke `admin/` dengan layar `partials/header.php` penuh; tahap ini TIDAK menyetujui pemindahan file, jadi jalur minimal di atas cukup.

---

## 6. Risiko dan mitigasi
| # | Risiko | Level | Mitigasi |
|---|---|---|---|
| 1 | Seed toko dijalankan 2× → duplikasi 24 toko | Sedang | Jalankan tepat sekali; verifikasi `SELECT COUNT(*) FROM toko` = 24 sebelum lanjut |
| 2 | `USE` di SQL di-comment → dieksekusi di database salah | Sedang | Di phpMyAdmin **pilih database `db_rengginang_merak` dulu** sebelum Eksekusi |
| 3 | setup admin lomba-lomba signedup (race) | Rendah (pemakai tunggal) | Buat 1 akun lalu hapus/nonaktifkan file setup segera |
| 4 | Lupa menghapus setup_admin.php | Sedang | Selembar checklist di §8 langkah 4 |
| 5 | FK `produk_toko → produk` `ON DELETE CASCADE` menghapus harga saat produk dihapus | Rendah | CRUD produk tidak menyediakan hapus fisik produk (hanya aktif/nonaktif) sehingga CASCADE tidak akan terpicu dari UI |
| 6 | Kredensial hosting tetap tertanam di `koneksi.php` | Tingkat lanjut (di luar cakupan tahap ini) | Strategi pemisahan env — tahap selanjutnya |
| 7 | Backup | — | Backup sudah ada & terverifikasi; data saat eksekusi skrip tidak memiliki kemungkinan tergantikan

Tidak ada operasi yang menimpa/menghapus data lama pada tahap ini.

---

## 7. Urutan eksekusi yang disarankan (setelah persetujuan Anda)
1. **`schema_admin.sql`** (pilih database `db_rengginang_merak` di phpMyAdmin).
2. Buka `http://localhost/pengembangan_web_1/web/admin/setup_admin.php` → buat 1 akun admin (username/nama/password kuat). Catat kredensial di tempat aman (bukan di repo/laporan).
3. **Uji login** lewat `admin/login.php` + uji modul yang sudah kunci sesi (lihat §8).
4. **Hapus/geser `setup_admin.php`** (rekomendasi pindah ke folder `backup/`).
5. **`schema_toko.sql`** (masih di database yang sama).
6. **`seed_toko.sql`** (SEKALI). Verifikasi `SELECT COUNT(*) FROM toko` = 24.
7. (Opsional, di backlog THP selanjutnya) tambah tautan modul ke sidebar admin.

---

## 8. Pengujian setelah implementasi (rencana)
1. Tabel ada: `SHOW TABLES` menampilkan `admin`, `toko`, `produk_toko`; jumlah toko = 24.
2. `setup_admin.php` menolak dipakai kedua kali (tampilkan pesan "Akun admin sudah ada").
3. **Login asli pertama** melalui `admin/login.php` → landas dashboard, nama admin tampil di topbar → inilah uji yang belum pernah bisa dilakukan sebelumnya.
4. Logout → sesi hilang; GET modul stok/laporan anonim tetap 302 → login.
5. Dengan sesi login asli: buka `inventory.php`, `laporan.php`, `stok_log.php`, `stok_produk.php`, `bahan_baku.php` → 200 semua.
6. UI modul stok (tambah/kurang stok via form) → CSRF token dari form ini harus benar (uji pun dengan `action` normal, bukan data fiktif yang merusak; atau cukup sekali penambahan stok lalu kurangi kembali — akan dikerjakan dengan persetujuan).
7. `admin/toko.php` → daftar 24 toko muncul; fitur harga kesepakatan per toko (`?aksi=harga`) → tabel `produk_toko` dapat menyimpan angka (uji sekali lalu buat konsisten).
8. Katalog publik & landing page tetap 200 tanpa perubahan.

---

## 9. Laporan kredensial
Tidak ada kredensial atau password yang ditampilkan di laporan ini. Password akun admin baru nantinya hanya Anda yang tahu (masukkan saat form setup).

---

*Status: MENUNGGU PERSETUJUAN untuk menjalankan urutan §7. Tidak ada perubahan yang telah dilakukan.*
