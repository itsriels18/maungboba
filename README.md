# APP_MAUNGBOBA
website maung boba

## Konfigurasi database produksi

Konfigurasi lokal tetap memakai MySQL Laragon (`localhost`, user `root`, tanpa
password) jika environment variables tidak diatur. Untuk produksi, set
`APP_ENV=production` dan isi `DB_HOST`, `DB_USER`, `DB_PASSWORD`, serta
`DB_NAME`. Aplikasi menolak konfigurasi produksi yang memakai user `root` atau
password kosong.
