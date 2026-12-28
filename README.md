# Kantin UNIDA Food Court — Sistem Informasi Pengelolaan Kantin Berbasis Web

Aplikasi kasir dan pengelolaan kantin berbasis web (PHP 8+, MySQL, Bootstrap 5, JavaScript) dengan dua peran pengguna: **Admin** dan **Kasir**.

## Cara Menjalankan di Lokal (XAMPP / Laragon)

1. Ekstrak folder `kantin-unida-food-court` ke dalam direktori web server:
   - **XAMPP:** `htdocs/kantin-unida-food-court/`
   - **Laragon:** `www/kantin-unida-food-court/`
2. Jalankan layanan **Apache** dan **MySQL**.
3. Buka `http://localhost/phpmyadmin`, pilih tab **Import**, lalu impor file `database.sql`.
4. Sesuaikan kredensial database pada `config/koneksi.php` bila MySQL menggunakan password.
5. Akses `http://localhost/kantin-unida-food-court/` melalui browser.

## Akun Default

Akun dibuat otomatis saat halaman login pertama kali dibuka apabila tabel `users` masih kosong:

| Role  | Username | Password   |
|-------|----------|------------|
| Admin | `admin`  | `admin123` |
| Kasir | `kasir`  | `kasir123` |

> Segera ubah password default melalui menu **Data Pengguna** setelah login pertama.

## Fitur Utama

- **Admin:** Dashboard (omzet, menu terlaris, peringatan stok), CRUD Kategori, CRUD Menu, Kelola Stok dengan riwayat mutasi, CRUD Pengguna, dan Laporan Penjualan harian/bulanan (siap cetak).
- **Kasir:** Dashboard kasir, halaman transaksi responsif dengan pencarian/filter kategori, keranjang belanja, pembayaran Tunai (dengan hitung kembalian & tombol uang pas) dan QRIS, pemotongan stok otomatis, cetak struk, serta riwayat transaksi.

## Data Menu Awal (`database.sql`)

- **Makanan Berat:** Nasi geprek (Rp15.000), Nasi pecel (Rp8.000), Soto (Rp5.000), Bakso (Rp10.000), Mie ayam (Rp10.000)
- **Snack:** Tempe goreng (Rp1.000), Tahu bakso (Rp2.000), Tahu bacem (Rp1.000)
- **Minuman:** Es teh (Rp5.000)
