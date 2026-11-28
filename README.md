# Rengginang Merak

Website profil usaha dan sistem pengelolaan usaha Rengginang Merak berbasis PHP dan MySQL.

## Tentang Proyek

Rengginang Merak merupakan usaha makanan ringan yang memproduksi rengginang mentah dan matang. Proyek ini dikembangkan untuk membantu memperkenalkan produk kepada masyarakat sekaligus mendukung pengelolaan data usaha melalui halaman administrator.

Website ini memiliki dua bagian utama:

1. **Halaman publik** — menampilkan informasi usaha dan katalog produk.
2. **Halaman administrator** — menyediakan fitur pengelolaan data usaha.

## Fitur Website

### Halaman Publik
- Halaman utama dan profil usaha.
- Katalog produk.
- Informasi berat dan harga produk.
- Informasi kontak dan tautan media sosial.
- Penghubung pemesanan melalui WhatsApp.

### Halaman Administrator
- Dashboard administrator.
- Pengelolaan data produk.
- Pengelolaan data toko.
- Pengelolaan distribusi produk.
- Pengelolaan stok produk.
- Pengelolaan bahan baku.
- Pengelolaan keuangan.
- Laporan usaha.

*Catatan: Ketersediaan setiap fitur mengikuti implementasi pada versi kode yang terdapat di repository.*

## Data Produk

Katalog produk Rengginang Merak terdiri dari empat varian:

| Produk | Berat / Isi | Harga |
|---|---:|---:|
| Rengginang Mentah | 250 gram | Rp14.000 |
| Rengginang Mentah | 500 gram | Rp25.000 |
| Rengginang Mentah | 1.000 gram | Rp45.000 |
| Rengginang Matang | 150 gram / 10 biji | Rp8.000 |

## Teknologi yang Digunakan

- PHP
- MySQL / MariaDB
- HTML
- CSS
- JavaScript
- Bootstrap (jika digunakan pada halaman terkait)
- XAMPP sebagai lingkungan pengembangan lokal

## Struktur Folder

```text
web/
├── admin/          # Halaman administrator
├── assets/         # CSS, JavaScript, dan gambar
├── config/         # Konfigurasi aplikasi dan database
├── database/       # File SQL untuk struktur database
├── docs/           # Dokumentasi proyek
├── index.php       # Halaman utama
├── katalog.php     # Halaman katalog produk
├── README.md       # Dokumentasi proyek
└── .gitignore      # Daftar file yang tidak dilacak Git
```

Struktur di atas merupakan gambaran umum. Isi folder dapat berkembang mengikuti pembaruan proyek.

## Cara Menjalankan Proyek

1. Pastikan XAMPP sudah terpasang.
2. Aktifkan Apache dan MySQL.
3. Letakkan folder proyek di dalam direktori `htdocs`.
4. Siapkan database MySQL sesuai struktur database proyek.
5. Atur konfigurasi koneksi database melalui environment variable yang dibutuhkan aplikasi.
6. Buka browser dan akses:

```text
http://localhost/pengembangan_web_1/web/
```

Sesuaikan alamat tersebut jika nama folder proyek berbeda.

## Konfigurasi Database

Aplikasi menggunakan environment variable untuk konfigurasi koneksi database.

Variabel yang diperlukan:

```text
APP_ENV
DB_HOST
DB_NAME
DB_USER
DB_PASS
DB_CHARSET
```

Jangan memasukkan password database asli atau informasi rahasia ke repository publik. Gunakan `.env.example` sebagai contoh konfigurasi apabila tersedia.

## Tujuan Pengembangan

Proyek ini dikembangkan sebagai penerapan pembelajaran pemrograman web dan basis data, sekaligus sebagai upaya membantu digitalisasi pengelolaan usaha Rengginang Merak.

## Pengembang

**Mohammad Mazidul Khoir**

Repository: [rengginang_merak](https://github.com/mazidulkhoir/rengginang_merak)
