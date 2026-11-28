# AUDIT PROYEK TERBARU — Rengginang Merak

> Tanggal audit: 20 Oktober 2026 (parsial klien waktu lokal).
> Sumber: pembacaan seluruh file di `C:\xampp\htdocs\pengembangan_web_1\web`, folder data MySQL XAMPP (read-only), `git status/log`, dan pengujian sintaks PHP CLI.
> Laporan ini HANYA berisi temuan faktual. Tidak ada file proyek yang diubah, tidak ada SQL yang dijalankan, dan tidak ada layanan yang dinyalakan selama audit.

---

## 1. Ringkasan Proyek

**Tujuan website:** Media digital usaha "Rengginang Merak" (rengginang khas Pekalongan, Wonopringgo) yang dikembangkan bertahap dari landing page menjadi aplikasi bisnis: katalog publik + QR ordering, modul persediaan/inventaris, panel admin, dan (direncanakan) sistem konsinyasi ke 24 toko mitra.

**Sifat proyek:** Proyek akademik basis data/web (Blueprint "Pengembangan Web 1", dokumen di root repo: `Blueprint_Pengembangan_Rengginang_Merak.md` + PDF versinya). Pengembangan 8 tahap; saat ini telah tercapai: tahap 1–3 penuh, tahap 7 (stok/bahan baku) di folder root, tahap 5–6 (booking/POS) sudah diarsipkan, tahap berikutnya (distribusi/keuangan) belum dimulai.

**Teknologi:**
- PHP 8.0.30 (XAMPP, CLI terverifikasi), PDO MySQL/MariaDB, tanpa framework.
- Frontend HTML + CSS (`style.css`, `admin.css`) + JS kecil (`script.js`, `qrcode.min.js`).
- Session PHP + password_hash untuk admin; CSRF token untuk seluruh form admin.
- Git repo di `C:\xampp\htdocs\pengembangan_web_1` (2 commit, 2026-10-08).

**Status layanan saat audit:**
- Apache (port 80): TIDAK AKTIF (tidak ada listener, tidak ada service Windows terdaftar).
- MySQL/MariaDB (port 3306): TIDAK AKTIF.
- phpMyAdmin: tidak dapat diakses.
- Karena itu seluruh pengujian runtime halaman/DB berstatus **belum dapat diuji**.

---

## 2. Struktur Folder

```
pengembangan_web_1/                  (root repo git)
├── Blueprint_Pengembangan_Rengginang_Merak.md   (dokum. perencanaan — AKTIF)
├── Blueprint_Rengginang_Merak_60225073.pdf      (dokum. perencanaan — AKTIF)
└── web/                             ← FOLDER UTAMA PROYEK
    ├── index.php                    (landing page + QR code)
    ├── katalog.php                  (katalog publik)
    ├── laporan.php                  (laporan penjualan sisi publik — TANPA login)
    ├── inventory.php                (dashboard inventaris — TANPA login)
    ├── stok_produk.php              (penyesuaian stok produk — TANPA login)
    ├── proses_stok.php              (proses penyesuaian stok — TANPA login)
    ├── bahan_baku.php               (CRUD bahan baku + relasi — TANPA login)
    ├── stok_log.php                 (histori stok — TANPA login)
    ├── style.css, script.js
    ├── bitnami.css                  (sisa file skeleton Bitnami XAMPP, tidak dipakai)
    ├── database.sql                 (SKEMA UTAMA + seed produk/bahan + 4 view)
    ├── assets/
    │   ├── new-logo.png, qrcode.min.js
    │   └── foto/  (mentah.jpeg, matang.jpeg, matangg.jpeg, bungkus_1.jpeg, bungkus_2.jpeg)
    ├── config/
    │   └── koneksi.php              (PDO, variasi env; fallback = kredensial hosting)
    ├── database/
    │   ├── schema_admin.sql         (tabel `admin`)  — BELUM DIJALANKAN
    │   ├── schema_toko.sql          (tabel `toko`, `produk_toko`) — BELUM DIJALANKAN
    │   └── seed_toko.sql            (seed 24 toko) — BELUM DIJALANKAN
    ├── admin/
    │   ├── auth.php, db.php, index.php, login.php, logout.php
    │   ├── dashboard.php, produk.php, toko.php, setup_admin.php
    │   ├── distribusi.php, keuangan.php, laporan.php, pengaturan.php,
    │   │   stok_produk.php, stok_bahan_baku.php   ← semua "coming soon"
    │   ├── admin.css
    │   └── partials/ (header.php, footer.php, coming_soon.php, produk_form.php, toko_form.php)
    ├── arsip/                       (10 file lama e-commerce/bookng/POS — usang)
    └── docs/                        (kosong; folder ini baru per laporan audit)
```

---

## 3. Inventaris File dan Fungsi

Status: **AKTIF** (bagian alur utama), **PENDUKUNG** (aset/helper), **ARSIP** (usang), **PINJAMAN** (sisa skeleton, tidak dipakai), **BLUM DIPAKAI** (dipersiapkan).

### 3.1 Root (`web/`)

| File | Fungsi | Data | Keterkaitan | Status |
|---|---|---|---|---|
| `index.php` | Landing page: profil, QR code ke katalog, tautan WA/Maps/IG/TikTok | — (tanpa DB) | → `katalog.php`, `style.css`, `script.js`, `assets/qrcode.min.js` | AKTIF |
| `katalog.php` | Katalog publik, filter kategori mentah/matang, tombol pesan WA | `v_katalog` (read) | `config/koneksi.php` | AKTIF |
| `inventory.php` | Dashboard stok: total produk, stok habis/menipis, stok bahan baku | `produk`, `bahan_baku` (read) | → `stok_produk.php`, `bahan_baku.php`, `stok_log.php` | AKTIF |
| `stok_produk.php` | Tambah/kurang stok produk manual (tabel + form inline) | `produk` (write), `stok_log` (write) | `proses_stok` tidak dipakai dari sini (aksi POST di file sendiri); → `inventory.php` | AKTIF |
| `proses_stok.php` | Endpoint penyesuaian stok produk + catat `stok_log` (redirect ke `stok_produk.php`) | `produk`, `stok_log` | Dipanggil via POST; saat ini tidak direferensikan oleh form mana pun (duplikasi logika stok_produk.php) | PENDUKUNG |
| `bahan_baku.php` | CRUD bahan baku, tambah/kurang stok bahan, hapus (hapus juga relasi), relasi produk↔bahan | `bahan_baku`, `detail_bahan_baku_produk`, `stok_log` | → `inventory.php` | AKTIF |
| `stok_log.php` | Histori perubahan stok, 3 filter (produk / bahan / referensi) | `stok_log` (read) | read-only | AKTIF |
| `laporan.php` | Laporan penjualan: pendapatan (status selesai/pos), uang masuk (POS + DP booking), rekap produk, daftar transaksi, filter periode | `pesanan`, `detail_pesanan`, `pelanggan`, `produk` (read) | mandiri | AKTIF |
| `style.css` | Seluruh styling publik + kelas `inv-*` (inventaris) + `laporan-*` | — | dipakai semua halaman publik & admin | AKTIF |
| `script.js` | Efek hover tombol (17 baris) | — | dipakai semua halaman | AKTIF |
| `bitnami.css` | Sisa styling skeleton Bitnami | — | tidak direferensikan file mana pun | PINJAMAN |
| `database.sql` | Skema + seed utama: kategori, produk, pelanggan, pesanan, detail_pesanan, stok_log, bahan_baku, detail_bahan_baku_produk + seed 4 produk + 6 bahan baku + 4 view | membuat DB `db_rengginang_merak` | sumber definisi DB utama | AKTIF (tetapi versi DB lokal LEbih lama, lihat §5) |

### 3.2 `config/`

| File | Fungsi | Catatan | Status |
|---|---|---|---|
| `koneksi.php` | Koneksi PDO tunggal; variabel `$pdo`. Dibaca dari env `DB_HOST/DB_NAME/DB_USER/DB_PASS/DB_CHARSET`; fallback ke konfigurasi hardcoded. Gagal koneksi → `die()` dengan pesan yang menyebut nama DB dan detail PDO exception | Fallback menunjuk DB **hosting** (`kmbybxuj_rengginang`), BUKAN DB lokal `db_rengginang_merak`. Berisi kredensial (password) hosting dalam teks biasa —**risiko kebocoran**, tidak dituliskan di laporan | AKTIF • masalah |

### 3.3 `admin/`

| File | Fungsi | Data | Status |
|---|---|---|---|
| `auth.php` | Helper sesi admin: `admin_sudah_masuk()`, `admin_wajib_masuk()`, `admin_simpan_sesi()` (session_regenerate_id), `admin_keluar()`, CSRF (`admin_csrf_token/valid`), flash pesan, fungsi escape `e()` | `$_SESSION` | AKTIF |
| `db.php` | Membungkus `config/koneksi.php` dengan output-buffer + shutdown handler agar detail kredensial TIDAK bocor saat koneksi gagal | `$pdo` | AKTIF (dipakai `produk.php`, `toko.php`) |
| `index.php` | Redirect → dashboard/login | — | AKTIF |
| `login.php` | Login: CSRF, `password_verify`, redirect lokal (anti open-redirect), pesan aman | tabel `admin` | AKTIF (butuh tabel admin) |
| `logout.php` | Panggil `admin_keluar()` → login.php | — | AKTIF |
| `dashboard.php` | Statistik stok (produk aktif, habis, menipis, bahan baku) + daftar stok menipis + kartu "fitur dalam pengembangan" | `produk`, `bahan_baku` | AKTIF |
| `produk.php` | CRUD produk admin: daftar/filter/cari, tambah/edit (validasi), upload foto (2 MB, jpg/png/webp, nama acak), aktif/nonaktif. **Tidak ada stok** (sengaja, dikelola modul persediaan) dan tidak ada hapus fisik | `produk`, `kategori` | AKTIF |
| `toko.php` | CRUD toko mitra + harga kesepakatan per toko (`produk_toko`), hapus ditolak bila punya relasi, cek eksistensi tabel via `information_schema` | `toko`, `produk_toko`, (cek `distribusi`) | AKTIF (butuh tabel toko/produk_toko) |
| `setup_admin.php` | Pembuatan akun admin pertama (sekali pakai; menolak bila admin sudah ada) | tabel `admin` | PENDUKUNG — disarankan dihapus setelah pakai |
| `distribusi.php`, `keuangan.php`, `laporan.php`, `pengaturan.php`, `stok_produk.php`, `stok_bahan_baku.php` | Halaman placeholder "coming soon" dengan deskripsi fitur yang direncanakan | — | BLUM DIPAKAI (struktur) |
| `admin.css` | Styling panel admin (sidebar, stat, tabel, alert, form) | — | AKTIF |

### 3.4 `admin/partials/`

| File | Fungsi | Status |
|---|---|---|
| `header.php` | Layout: sidebar (9 menu), topbar dengan nama admin, membuka `<main>` | AKTIF |
| `footer.php` | Menutup layout, muat `script.js` | AKTIF |
| `coming_soon.php` | Template placeholder ($judul, $deskripsi) | AKTIF |
| `produk_form.php` | Form tambah/edit produk (semua field + upload foto + checkbox aktif) | AKTIF |
| `toko_form.php` | Form tambah/edit toko; jenis kerja sama dithardcode `titip_jual` (konsinyasi) | AKTIF |

### 3.5 `database/` (file SQL tambahan, semuanya berlabel "BELUM dijalankan")

| File | Isi | Status |
|---|---|---|
| `schema_admin.sql` | `CREATE TABLE admin (id, username UNIQUE, password_hash, nama, created_at)` | BELUM DIJALANKAN |
| `schema_toko.sql` | `CREATE TABLE toko (nama, kontak_person, no_wa, alamat, catatan, jenis_kerja_sama ENUM titip_jual/jual_putus/keduanya, aktif)` dan `produk_toko (toko_id, produk_id, harga_sepakatan, UNIQUE(toko_id, produk_id))` dengan FK ke toko & produk | BELUM DIJALANKAN |
| `seed_toko.sql` | INSERT 24 toko mitra (daftar aktual toko sekitar Pekalongan–Sragi), semua `titip_jual` aktif; tanpa transaksi/harga fiktif | BELUM DIJALANKAN |

### 3.6 `assets/`

| File | Fungsi | Status |
|---|---|---|
| `new-logo.png` | Logo dipakai semua halaman | AKTIF |
| `qrcode.min.js` | Library QR untuk landing page | AKTIF |
| `foto/mentah.jpeg` | Foto produk mentah (dipakai seed 3 produk) | AKTIF |
| `foto/matang.jpeg` | Foto produk matang (dipakai seed) | AKTIF |
| `foto/matangg.jpeg` | Duplikat/varian foto matang — tidak direferensikan kode | BLUM DIPAKAI |
| `foto/bungkus_1.jpeg` | Foto kemasan produk matang (katalog.php menampilkannya) | AKTIF |
| `foto/bungkus_2.jpeg` | Varian kemasan — tidak direferensikan kode | BLUM DIPAKAI |

### 3.7 `arsip/` — 10 file lama (status: ARSIP, tidak dipanggil dari kode aktif)

`index.html`, `keranjang.php`, `checkout.php`, `proses_pesanan.php`, `sukses.php`, `booking.php`, `proses_booking.php`, `sukses_booking.php`, `pos.php`, `proses_pos.php`, `struk.php`.

Isi: sistem e-commerce lama (keranjang session → checkout → pesanan status `baru`; booking 30% DP; POS kasir dengan stok dikurangi otomatis + `stok_log` + struk). **Catatan penting:** file-file ini memanggil `require __DIR__ . '/config/koneksi.php'`, padahal di dalam `arsip/` tidak ada folder `config` → jika diakses langsung, semuanya fatal error. Ini wajar karena arsip; jangan dijalankan. Fitur POS/booking ini pernah jadi tahap 5–6 dan masih jadi referensi alur, tetapi versi file root sudah dihapus (git status menandai `D web/pos.php` dll).

Riwayat git: 2 commit (2026-10-08): `ba79d28 pengembangan 1`, `5652f7c Fix pengembangan web 1`. **Perubahan masih belum di-commit**: penghapusan file e-commerce dari root dan penambahan `admin/`, `arsip/`, `database/` (`?? untracked`).

---

## 4. Arsitektur dan Alur Aplikasi

Dua area terpisah:

**A. Sisi publik (root web/)** — tanpa autentikasi:
- `index.php` (beranda statis + QR) → `katalog.php` (baca view `v_katalog`, filter kategori) → tombol "Pesan via WhatsApp" (wa.me) — transaksi diselenggarakan di luar web; tidak ada checkout aktif (versi lamanya di `arsip/`).
- Alat operasional berada di root (bukan di panel admin!): `inventory.php`, `stok_produk.php`, `bahan_baku.php`, `stok_log.php` — semua membaca/menulis DB tanpa login. `laporan.php` sebagai laporan penjualan harian.

**B. Panel admin (`admin/`)** — sesi + CSRF:
- `login.php` → `dashboard.php` (statistik stok) → `produk.php` (CRUD) → `toko.php` (mitra + harga kesepakatan).
- Menu `distribusi`, `stok produk`, `stok bahan baku`, `keuangan`, `laporan admin`, `pengaturan`: masih placeholder coming-soon.

**Ketimpangan struktur penting (temuan):** modul persediaan (stok produk, bahan baku, histori) masih berada di root publik dan belum dimasukkan ke panel admin; menu admin untuk modul tersebut masih coming-soon. Dua halaman (`proses_stok.php`, logika di `stok_produk.php`) menduplikasi fungsi.

---

## 5. Audit Database

### 5.1 Kode koneksi (`config/koneksi.php`)
- Metode: PDO MySQL, DSN `mysql:host=...;dbname=...;charset=utf8mb4`, ERRMODE_EXCEPTION, EMULATE_PREPARES false, fetch ASSOC.
- Host fallback: `localhost`. **Nama DB fallback: `kmbybxuj_rengginang`** (jumpa via env jika tersedia).
- Kredensial tersimpan sebagai teks biasa (tidak ditampilkan di laporan ini sesuai permintaan) — sebaiknya diputar/dihapus/diputar dari kode.

### 5.2 Database aktual (dibuktikan dari folder data MySQL — read-only; MySQL tidak berjalan)

Database yang benar-benar ada di server lokal XAMPP: **`db_rengginang_merak`** (+ sistem `mysql`, `performance_schema`, `phpmyadmin`, `test`).

Tabel yang benar-benar ada (file `.ibd`/`.frm`):

| Tabel/View | Ada? | Fungsi |
|---|---|---|
| `kategori` | ✔ | mentah (1) / matang (2) |
| `produk` | ✔ | katalog; FK `kategori_id` |
| `pelanggan` | ✔ | data pembeli |
| `pesanan` | ✔ | transaksi; status ENUM('baru','diproses','selesai','batal','booking','pos'); kolom total/dp/pembayaran/kembalian/catat/bukti_pembayaran |
| `detail_pesanan` | ✔ | snapshot qty/harga_satuan/subtotal |
| `stok_log` | ✔ | jejak perubahan stok produk & bahan baku; kolom referensi_tabel/referensi_id |
| `bahan_baku` | ✔ | 6 bahan (seed) |
| `detail_bahan_baku_produk` | ✔ | relasi produk↔bahan baku (resep) |
| `v_katalog` | VIEW ✔ | produk aktif + kategori |
| `v_pesanan_lengkap` | VIEW ✔ | pesanan + pelanggan |
| `v_inventory_produk`, `v_inventory_bahan_baku` | **TIDAK ADA** | ada di `database.sql` versi baru; re-impor belum dilakukan |
| `admin` | **TIDAK ADA** | `schema_admin.sql` belum dijalankan → **login admin tidak bisa dipakai sebelum tabel ini dibuat** |
| `toko`, `produk_toko` | **TIDAK ADA** | `schema_toko.sql` belum dijalankan → seluruh halaman toko/harga mitra hanya bisa tampil dalam keadaan "gagal dimuat" (dibungkus try-catch) |
| `distribusi*`, `penjualan_toko*`, `piutang`, `pembayaran*`, `retur*` | **TIDAK ADA dan TIDAK DIRENCANAKAN dalam SQL apa pun** | modul belum dirancang di level skema |

### 5.3 Ketidaksesuaian kode ↔ skema ↔ DB aktual
1. **Nama database tidak cocok**: kode fallback `kmbybxuj_rengginang` vs DB lokal `db_rengginang_merak`. Di lingkungan lokal (tanpa env vars), semua halaman yang butuh DB PASTI gagal dengan "Koneksi database gagal". Ini **penyebab kegagalan paling mungkin** saat mencoba membuka situs lokal.
2. `database.sql` versi sekarang membuat 4 view + DB `db_rengginang_merak`, tetapi DB lokal hanya punya 2 view → impor terakhir memakai versi lama `database.sql`.
3. `schema_admin.sql`, `schema_toko.sql`, `seed_toko.sql` belum pernah dijalankan (disayarat "jalankan setelah persetujuan").
4. File `database.sql` berisi `DELETE FROM produk` sebelum re-insert seed — **jalankan hati-hati**: akan menghapus produk yang diinput admin.
5. Kolom `admin.pengaturan` menu dsb belum berapa; di klien kode tidak ada query ke tabel view `v_inventory_*` (kode memakai tabel langsung) → re-impor bersih bersifat konsistensi saja.

---

## 6. Status Modul (implementasi)

| Modul | Status | Ringkasan |
|---|---|---|
| Beranda/Landing + QR | SELESAI | `index.php`, statis + QR ke katalog |
| Katalog publik (4 varian, harga sesuai aturan) | SELESAI | `katalog.php` + `v_katalog`; harga seed: 250 g Rp14.000, 500 g Rp25.000, 1 kg Rp45.000, matang 150 g/10 biji Rp8.000 — **sesuai aturan bisnis** |
| Koneksi DB | SELESAI *korupsi nama DB lokal* | §5.3 poin 1 |
| Login/admin sesi/CSRF | SIAP KODE, TAK DAPAT DIPAKAI | tabel `admin` belum dibuat; `setup_admin.php` tersedia |
| Dashboard admin | SELESAI | statistik stok + daftar stok menipis |
| CRUD produk | SELESAI | `admin/produk.php` (tanpa stok, без hapus fisik, validasi + upload foto) |
| Pengelolaan toko/mitra | SIAP KODE, TAK DIPAKAI | `admin/toko.php` mengarah ke tabel `toko` yang belum dibuat |
| Harga kesepakatan per toko | SIAP KODE, TAK DIPAKAI | `produk_toko` (toko_id, produk_id, harga_sepakatan unik); UI di `toko.php?aksi=harga`; nilai kosong = belum diatur |
| Distribusi barang konsinyasi | **BELUM** | hanya placeholder; belum ada tabel skema |
| Laporan penjualan toko | **BELUM** | laporan saat ini hanya `laporan.php` untuk pesanan/POS/booking bukan toko |
| Piutang & pembayaran | **BELUM** | - |
| Retur / barang rusak | **BELUM** | - |
| Persediaan bahan baku & kemasan | SELESAI DI ROOT (bukan admin) | `bahan_baku.php`: CRUD + tambah/kurang + hapus + relasi resep; 6 seed sesuai aturan (beras ketan, bumbu rempah, garam, plastik, stiker, minyak) |
| Riwayat stok | SELESAI DI ROOT | `stok_log.php` + tabel `stok_log`, referensi `pesanan/booking/pos/penyesuaian/bahan_baku` |
| Laporan usaha/keuangan | SELESAI SEBAGIAN | `laporan.php`: pendapatan (selesai+pos), uang masuk (POS + DP booking), rekap produk; **tanpa HPP/laba rugi/biaya**; catatan keterangan disertakan |
| POS, booking, checkout, keranjang | **DIARSIPKAN** | `arsip/` — tidak aktif |

---

## 7. Kecocokan Aturan Bisnis

| Aturan | Status | Bukti |
|---|---|---|
| 4 varian harga katalog (14.000/25.000/45.000/8.000) | ✔ SESUAI | seed `database.sql` lines 145–149 |
| Konsinyasi hanya matang 150 g (10 biji) | ✗ BELUM DITEGAKKAN | form harga kesepakatan menampilkan SEMUA produk aktif; tidak ada validasi "hanya kategori matang" |
| Harga per toko berbeda & terpisah | ✔ DIRANCANG | tabel `produk_toko` + UI toko.php; perlu dijalankan skemanya |
| Kirim barang ≠ pendapatan | BELUM ADA implementasi distribusi | kosong |
| Pendapatan dari laporan penjualan toko | BELUM ADA | - |
| Pembayaran mengurangi piutang, tanpa double-count | BELUM ADA | - |
| Pembayaran sebagian/lunas | BELUM ADA isi (konsep DP/pembayaran hanya pada arsip booking/POS) | - |
| Retur vs rusak terpisah | BELUM ADA | hanya disebut di deskripsi coming-soon |
| Bahan & perlengkapan 6 jenis | ✔ SESUAI | seed `database.sql` + `bahan_baku.php` aktif |

---

## 8. Hasil Pengujian (20-Okt-2026)

| Pengujian | Hasil |
|---|---|
| `php -l` seluruh 39 file PHP (root, admin, admin/partials, arsip, config) | ✔ BERHASIL: tidak ada error sintaks |
| MySQL aktif / port 3306 | ✗ GAGAL: tidak ada listener/service |
| Apache aktif / port 80 | ✗ GAGAL: tidak ada listener/service (phpMyAdmin tidak dapat diakses) |
| Koneksi PDO aktual dari PHP CLI | BELUM DAPAT DIUJI (DB off); dugaan kuat gagal karena nama DB tidak cocok (§5.3-1) |
| Halaman web (katalog, admin, laporan, dsb.) | BELUM DAPAT DIUJI (butuh Apache/MySQL aktif) |
| Sintaks SQL / import coba | TIDAK dijalankan (sesuai batasan; jangan di-impor ulang) |
| `git status/log` | ✔ BERHASIL: ada perubahan tak-committed (lihat §3.7) |

**Membutuhkan konfirmasi Anda:** menyalakan layanan XAMPP (Apache + MySQL) untuk uji runtime; menjalankan 3 file SQL baru; menyamakan nama DB koneksi vs lokal.

---

## 9. Masalah dan Risiko yang Ditemukan

1. **KRITIKAL — nama DB tidak cocok**: koneksi lokal bermuara ke `kmbybxuj_rengginang` yang tidak ada di XAMPP; situs pasti gagal "Koneksi database gagal" di lokal.
2. **HIGH — kredensial hosting dalam teks biasa** di `config/koneksi.php` (fallback); tersimpan juga di riwayat git → sebaiknya password dirotasi dan file diset agar memakai env var saja (atau konfigurasi lokal terpisah).
3. **HIGH — modul persediaan & laporan di root TANPA autentikasi**: `inventory.php`, `stok_produk.php`, `proses_stok.php`, `bahan_baku.php`, `stok_log.php`, `laporan.php` bebas diakses publik dan sebagian menulis DB (tambah/kurang/hapus stok, hapus bahan baku) — tanpa CSRF, tanpa sesi.
4. **MEDIUM — skema baru belum diterapkan**: tanpa tabel `admin` login admin gagal; tanpa tabel `toko`/`produk_toko` strategi konsinyasi mati datanya.
5. **MEDIUM — versi skema utama vs DB aktual berbeda** (view `v_inventory_*` belum ada).
6. **LOW — duplikasi logika stok**: `proses_stok.php` vs POST inline di `stok_produk.php`.
7. **LOW — koneksi langsung `config/koneksi.php`** di `login.php` & `dashboard.php` (bukan membungkus `admin/db.php`): bila MySQL mati, halaman admin menampilkan detail internal (nama DB, pesan exception) meski `db.php` disiapkan untuk menyembunyikannya.
8. **LOW — file berisiko ikut tersaji publik**: `setup_admin.php` (ada Proteksi "admin_ada", tapi sebaiknya dihapus atau dipindah setelah akun dibuat); `bitnami.css` sisa skeleton; `arsip/` menyediakan kode lama dengan path rusak jika diakses.
9. **INFO — perubahan git belum di-commit** (rm e-commerce root, tambah admin/arsip/database) → risiko kehilangan pekerjaan bila tidak di-commit segera.
10. **INFO — harga kesepakatan belum dibatasi ke produk matang 150 g.**

---

## 10. Riwayat & Keputusan Proyek (fakta dari file)

- Proyek dikembangkan bertahap (Blueprint 8 tahap); fokus kini adalah **struktur admin + strategi konsinyasi 24 toko**, bukan e-commerce online (versi e-commerce dipindah ke `arsip/`).
- Keputusan teknis yang terlihat: PDO dibungkus agar kredensial tak bocor (`admin/db.php`); CSRF + password_hash + session regenerate di seluruh admin; foto disimpan sebagai file di `assets/foto/` (path di DB, bukan BLOB); normalisasi 1NF/2NF/3NF disengaja (kategori terpisah, harga snapshot di detail).
- Rencana alur konsinyasi (dari teks/label file): toko titip_jual → harga kesepakatan per produk per toko → distribusi (snapshot harga pada transaksi restok "Part 8") → laporan penjualan → tagihan/piutang → pembayaran, retur & kerusakan terpisah; keuangan tanpa pencatatan ganda. **Ini semua masih perencanaan (coming-soon), belum ada kode/skema penerapannya.**
- Link usaha (WA 6287890844709, IG/TikTok/maps) tetap menunjuk akun asli.
- Informasi yang belum dapat diverifikasi dari file akurat (butuh konfirmasi Anda): keputusan komputasi, kenapa nama DB lokal vs kode tak sama, dan berapa banyak data DB aktual yang sudah terisi.

---

## 11. Pekerjaan yang Belum Selesai (dari bukti kode)

1. Menyelaraskan konfigurasi DB lokal vs kode (atau memakai env).
2. Menjalankan `schema_admin.sql` → `setup_admin.php` → menghapus `setup_admin.php`.
3. Menjalankan `schema_toko.sql` + `seed_toko.sql` (24 toko).
4. Re-impor `database.sql` terbaru untuk menambahkan `v_inventory_*` (HATI-HATI `DELETE FROM produk` di file).
5. Implementasi modul distribusi/penjualan toko/piutang/pembayaran/retur (semua coming-soon).
6. Menggabungkan modul persediaan ke panel admin + proteksi login.
7. Menu "Pengaturan" (ganti password admin).
8. Commit perubahan git saat ini.
9. Kebersihan: hapus `bitnami.css`, `stok produk` di root diintegrasi, buang `matangg.jpeg`/`bungkus_2.jpeg` bila tidak dipakai.

---

## 12. File Penting yang Harus Dibaca Sebelum Mengubah Modul

| Akan mengubah… | Wajib baca dulu |
|---|---|
| Koneksi/DB | `config/koneksi.php`, `admin/db.php`, `database.sql`, `database/schema_*.sql` |
| Login/admin | `admin/auth.php`, `admin/login.php`, `admin/setup_admin.php`, `database/schema_admin.sql` |
| Produk | `admin/produk.php` + `admin/partials/produk_form.php` + tabel `produk`/`kategori` di `database.sql` |
| Toko/harga | `admin/toko.php` + `admin/partials/toko_form.php` + `database/schema_toko.sql` |
| Stok/bahan baku | `bahan_baku.php`, `stok_produk.php`, `proses_stok.php`, `stok_log.php`, `inventory.php` |
| Laporan penjualan | `laporan.php` + schema `pesanan`/`detail_pesanan`/`pelanggan` |
| Tampilan | `style.css` (kelas `inv-*`, `laporan-*`), `admin/admin.css` |

---

*Catatan akhir: laporan ini dibuat tanpa melakukan perubahan apa pun ke file proyek, database, atau konfigurasi. TidakAda tindakan tambalan lain. Password/kredensial sengaja tidak disalin ke dalam laporan.*
