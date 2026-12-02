# POS Kantin Digital (PHP + MySQL)

Aplikasi POS Inventaris Toko dan Kantin Digital, dibuat mengikuti ERD, flowchart, dan wireframe UI di laporan.

## Cara menjalankan (XAMPP / Laragon)
1. Salin folder `pos_kantin` ke `htdocs` (XAMPP) atau `www` (Laragon).
2. Jalankan Apache + MySQL, buka phpMyAdmin, lalu **Import** file `database.sql`
   (otomatis membuat database `pos_kantin`, tabel, dan data contoh).
3. Cek `koneksi.php` (default: host `localhost`, user `root`, password kosong).
4. Buka `http://localhost/pos_kantin/`.

## Akun contoh
| Role  | Username | Password   | Setelah login            |
|-------|----------|------------|--------------------------|
| Admin | andi     | admin123   | Dashboard (akses penuh)  |
| Owner | budi     | owner123   | Dashboard, Laporan (lihat Barang/Kategori) |
| Kasir | siti     | kasir123   | Halaman Transaksi        |

## Struktur file
- `database.sql` – skema sesuai ERD (users, kategori, barang, transaksi, detail_transaksi)
- `koneksi.php` – koneksi PHP-MySQL
- `includes/auth.php` – session guard, helper, CSRF · `header.php` / `footer.php` – layout
- `login.php`, `logout.php`, `index.php` – autentikasi multi-role
- `dashboard.php`, `barang.php`, `kategori.php`, `transaksi.php`, `laporan.php`, `pengguna.php`, `struk.php`
- `assets/style.css`

## Catatan
- Password disimpan dengan `password_hash()` dan dicek dengan `password_verify()`.
- Semua query memakai prepared statement. Session guard ada di setiap halaman (`require_login`).
- Diskon pada form transaksi mengurangi `total`; tabel `transaksi` tidak punya kolom diskon (sesuai ERD),
  jadi diskon di struk dihitung dari selisih subtotal detail dan total.
- Grafik memakai Chart.js dan ikon memakai Bootstrap Icons lewat CDN (butuh internet saat membuka halaman).
