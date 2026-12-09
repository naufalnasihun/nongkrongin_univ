# Nongkrongin Univ

Sistem pre-order makanan & minuman kantin kampus. Customer memesan dari warung,
kasir memverifikasi pembayaran dan status pesanan, admin mengelola master data
serta laporan.

## Fitur utama

- Katalog kantin, warung, dan menu dengan stok serta kategori.
- Keranjang satu warung, checkout tunai, QRIS, atau saldo deposit.
- QRIS diverifikasi manual oleh kasir memakai kode 4 digit per pesanan.
- Upload bukti bayar QRIS dan preview bukti di panel kasir.
- Voucher diskon (nominal/persen) dengan kuota, periode, minimum belanja, dan
  aturan satu kali pakai per customer.
- Poin loyalitas: 1 poin per Rp 1.000 pesanan yang berstatus `Selesai`.
- Chat per pesanan antara customer dan kasir, tersimpan di database.
- Pembatalan pesanan dengan pengembalian stok, saldo deposit, dan kuota voucher.
- Reset password lewat link email.
- Dashboard analitik, laporan penjualan, ekspor Excel/CSV, dan struk HTML/PDF.

## Kebutuhan

- PHP 8.3 atau lebih baru
- Composer
- Node.js 20 atau lebih baru
- MySQL (disarankan) atau SQLite
- Ekstensi PHP: `pdo`, `mbstring`, `openssl`, `fileinfo`, `gd`/`imagick`
  untuk upload gambar, dan `zip` untuk ekspor Excel

## Instalasi

```bash
composer install
cp .env.example .env
php artisan key:generate
```

Atur koneksi database di `.env`, lalu:

```bash
php artisan migrate --seed
php artisan storage:link
npm install
npm run build
php artisan serve
```

Buka `http://127.0.0.1:8000`.

## Akun demo

Semua akun memakai password `password`:

| Role     | Email                        |
| -------- | ---------------------------- |
| Admin    | `admin@nongkrongin.test`     |
| Kasir    | `kasir@nongkrongin.test`     |
| Customer | `customer@nongkrongin.test`  |

Voucher demo: `HEMAT10` (10%, maksimal Rp 10.000) dan `MAHASISWA5K`
(potongan Rp 5.000, minimum belanja Rp 20.000).

## Alur pembayaran

- **Tunai**: kasir menandai lunas setelah uang diterima.
- **QRIS**: customer memindai QR, mengunggah bukti, lalu kasir mencocokkan
  kode 4 digit pada halaman pesanan sebelum menandai lunas.
- **Deposit**: saldo dipotong otomatis saat checkout dan dikembalikan jika
  pesanan dibatalkan.

Letakkan gambar QRIS merchant asli di `public/images/qris.jpeg`,
`public/images/qris.jpg`, atau `public/images/qris.png`. Aplikasi memilih file
yang tersedia secara berurutan. Jika tidak ada, aplikasi memakai QR generator
sementara `api.qrserver.com` agar halaman tetap berfungsi.

Gambar QRIS ikut di-commit agar hasil deploy langsung memakai QRIS yang benar.
Peringatan: repository ini publik. Jika QRIS merchant asli dipakai, siapa pun
yang dapat melihat repository juga dapat melihat gambar QRIS tersebut. Untuk
produksi, gunakan repository privat atau upload QRIS hanya ke server.

## Testing

```bash
php artisan test
vendor/bin/pint --test
npm run build
```

## Catatan produksi

- Isi `APP_URL` dengan domain aplikasi dan set `APP_DEBUG=false`.
- Ganti `MAIL_MAILER=log` dengan SMTP agar reset password terkirim ke email.
- Jalankan `php artisan storage:link` dan pastikan folder `storage` writable.
- Letakkan QRIS merchant asli di `public/images/qris.jpeg` (atau `.jpg`/`.png`).
- Gunakan `php artisan config:cache`, `route:cache`, dan `view:cache` setelah
  konfigurasi final.
