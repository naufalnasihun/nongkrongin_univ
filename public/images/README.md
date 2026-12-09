# Gambar QRIS Statis

Aplikasi memakai QRIS merchant statis yang diverifikasi manual oleh kasir
lewat kode 4 digit pada setiap pesanan. Letakkan gambar QRIS asli di folder ini
dengan salah satu nama berikut (dicek berurutan):

```
public/images/qris.jpeg
public/images/qris.jpg
public/images/qris.png
```

Gambar dipakai otomatis pada:

- halaman checkout customer,
- halaman pesanan (QRIS belum lunas),
- halaman top-up saldo.

Jika tidak ada gambar QRIS lokal, aplikasi memakai QR generator sementara
(`api.qrserver.com`) agar halaman tetap bisa dipakai saat presentasi.

Catatan keamanan: gambar QRIS ikut di-commit agar hasil deploy langsung
berfungsi. Repository ini publik, jadi QRIS merchant asli dapat dilihat siapa
saja yang membuka repository. Untuk produksi, gunakan repository privat atau
upload QRIS hanya ke server.
