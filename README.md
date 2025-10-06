# Sistem Manajemen Produk & Penjualan Online

Sistem ini dirancang untuk mengelola produk dan transaksi penjualan dengan fitur lengkap untuk admin dan frontend untuk pembeli.

## Fitur

### Admin
- Login admin dengan keamanan password_hash
- Dashboard dengan ringkasan penjualan, pendapatan, dan stok rendah
- Manajemen produk (tambah, edit, hapus)
- Upload gambar produk dengan validasi tipe dan ukuran
- Sistem kasir/POS untuk transaksi penjualan
- Manajemen pelanggan
- Daftar transaksi dengan filter tanggal
- Export data transaksi ke CSV

### Frontend (Pembeli)
- Katalog produk responsif dengan pencarian dan filter kategori
- Keranjang belanja
- Checkout dengan pilihan metode pembayaran
- Riwayat pesanan
- Registrasi pelanggan (opsional)

## Persyaratan

- PHP 7.0 atau lebih tinggi
- MySQL 5.6 atau lebih tinggi
- Web server (Apache, Nginx, dll.)
- XAMPP (untuk pengembangan lokal)

## Instalasi

1. Unduh atau clone repositori ini
2. Buat database MySQL baru bernama `product_management`
3. Impor file `install.sql` ke database Anda
4. Edit file `koneksi.php` sesuaikan dengan koneksi database Anda
5. Buat folder `uploads/products` dengan permission write (777)
6. Akses aplikasi melalui browser: `http://localhost/nama_folder/`

## Login Admin

- Email: `admin@example.com`
- Password: `password`

## Struktur Folder
