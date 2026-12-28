# APP_MAUNGBOBA
website maung boba

## Konfigurasi database produksi

Konfigurasi lokal tetap memakai MySQL Laragon (`localhost`, user `root`, tanpa
password) jika environment variables tidak diatur. Untuk produksi, set
`APP_ENV=production` dan isi `DB_HOST`, `DB_USER`, `DB_PASSWORD`, serta
`DB_NAME`. Aplikasi menolak konfigurasi produksi yang memakai user `root` atau
password kosong.

## Pembaruan alur pembayaran, promo, dan peran

Sebelum menggunakan versi ini, buat backup database lalu jalankan satu kali
`database/migrations/001_payment_promotions.sql` pada database aplikasi. Migrasi
mengubah kolom status pesanan dan peran agar mendukung status serta peran baru,
menambahkan status pembayaran, data diskon dan pembatalan, membuat tabel voucher,
serta menandai pesanan lama yang sudah diproses/selesai sebagai sudah dibayar.
Pesanan lama yang masih menunggu perlu diverifikasi manual oleh kasir.

Pembayaran tunai dan QRIS untuk pesanan baru sama-sama berstatus menunggu
verifikasi. Kasir/admin harus mencatat pembayaran diterima sebelum pesanan dapat
diproses. Pembatalan mengembalikan stok dalam transaksi database; jika pesanan
sudah dibayar, sistem menandainya perlu refund. Setelah refund benar-benar
dilakukan di luar sistem, kasir/admin menandainya sebagai dikembalikan.

Admin penuh dapat menambahkan akun staf di halaman Pengguna. Kasir dapat
mengelola pesanan, pembayaran, dan laporan; dapur hanya dapat melihat pesanan
serta memperbarui tahap pengerjaan. Admin dapat membuat voucher berkode dengan
diskon persen atau nominal, masa berlaku, minimum belanja, serta batas
pemakaian. Checkout memvalidasi dan mencatat penggunaan voucher secara
transaksional.
