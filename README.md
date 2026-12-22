# Dejavu Milkshake — Sistem Informasi Penjualan Online UMKM

Proyek Informatika, Universitas Sanata Dharma. Laravel 12 · SQLite · Midtrans (QRIS & Transfer Bank).

## Menjalankan
```bash
composer install            # jika folder vendor belum ada
cp .env.example .env        # jika belum ada .env, lalu: php artisan key:generate
php artisan migrate         # tambah --seed untuk akun demo + data contoh
php artisan storage:link    # opsional: foto produk baru kini disimpan di public/images/products
php artisan serve           # http://127.0.0.1:8000
php artisan test            # 37 tes otomatis
```
> `php artisan migrate:fresh --seed` menghapus seluruh data lalu mengisi data demo.
> `php artisan db:seed` pada database lama akan MERESET password 4 akun demo (email di bawah) menjadi `password123`.

## Akun demo (hasil `--seed`, password: `password123`)
| Role | Email | Akses |
|---|---|---|
| Admin | admin@dejavumilkshake.com | Produk, kategori, promo, pesanan, kasir, laporan, grafik |
| Kasir | kasir@dejavumilkshake.com | Transaksi offline + struk, pesanan & update status |
| Owner | owner@dejavumilkshake.com | Dashboard, laporan (harian/mingguan/bulanan, cetak, CSV), grafik |
| Customer | customer@dejavumilkshake.com | Menu, keranjang, checkout, pesanan saya, riwayat, profil |

Login memakai **email atau nomor telepon**.

## Pemetaan use case → fitur
| Use case | Lokasi |
|---|---|
| RA-01 Registrasi (+OTP, kedaluwarsa, kirim ulang) | `/register`, `AuthController` |
| LGn-02 Login · UC-AU-02 Logout (pop-up konfirmasi) | `/login`, `partials/logout-modal` |
| UC-AU-01 Kelola Profil | `/profil` |
| UC-PJ-05 Daftar Produk (+cari, kategori) | `/menu` |
| UC-PJ-01 Keranjang · UC-PJ-02/07 Checkout/Transaksi Online | `/keranjang`, `/checkout` |
| UC-PJ-03 Status Pesanan · UC-PJ-04 Riwayat | `/pesanan`, `/riwayat` |
| UC-PJ-06 Transaksi Offline | `/panel/kasir` (+ struk, tombol BATAL) |
| UC-MP-01 Kelola Produk · UC-MP-02 Kelola Promo | `/panel/produk`, `/panel/kategori`, `/panel/promo` |
| UC-MP-03 Update Status Pesanan | `/panel/pesanan/{id}` |
| UC-MP-04 Laporan · UC-MP-05 Grafik | `/panel/laporan`, `/panel/grafik` |

Alur status: **Diterima → Diproses → Pengiriman → Selesai** (atau Dibatalkan; stok dikembalikan sekali saja).
Transaksi offline langsung Selesai & Lunas. Promo: diskon % atau bundle (Beli X Gratis Y), hanya dalam periode aktif.

## Catatan
- **OTP**: belum ada gateway SMS/email. Kode dikirim lewat `Mail` (driver `log` → `storage/logs/laravel.log`) dan, saat `APP_DEBUG=true`, ditampilkan di layar. Matikan `APP_DEBUG` di produksi dan atur `MAIL_*`.
- **Midtrans**: isi `MIDTRANS_SERVER_KEY`, `MIDTRANS_CLIENT_KEY`, `MIDTRANS_IS_PRODUCTION` di `.env`; atur Notification URL ke `https://domain-anda/midtrans/notification`. Tanpa key, pesanan QRIS/Transfer tetap tersimpan dan admin bisa memakai tombol **Tandai Lunas**.
- Cash online = bayar di tempat (COD): otomatis Lunas saat pesanan diselesaikan.
- Hasil tes memakai database memori (`phpunit.xml`), tidak menyentuh `database.sqlite`.
