# Deploy ke Vercel

App berjalan sebagai container (`Dockerfile`, `docker/`, `vercel.json`). Setiap push ke branch
production project Vercel otomatis membangun versi baru. Untuk cPanel, lihat [DEPLOY.md](DEPLOY.md).

## Setup project

1. Import repo di Vercel, isi **Root Directory** dengan `POS_Kasir`.
   Repo akun pribadi hanya bisa di-import oleh pemiliknya.
2. Siapkan database MySQL online. Sudah diuji dengan MySQL 8.4 dan TiDB 8.5.
3. Isi Environment Variables:

| Nama | Isi |
|---|---|
| `APP_KEY` | hasil `php artisan key:generate --show`, jangan diganti setelah dipakai |
| `APP_NAME` | `Taman Teras Cafe` |
| `APP_URL` | `https://<domain>` |
| `DB_CONNECTION` | `mysql` |
| `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | dari penyedia database |
| `MYSQL_ATTR_SSL_CA` | `/etc/ssl/certs/ca-certificates.crt` untuk TiDB Cloud |
| `SESSION_SECURE_COOKIE` | `true` |
| `QRIS_SYNC_WINDOW_MINUTES` | `180` |
| `VAPID_PUBLIC_KEY`, `VAPID_PRIVATE_KEY`, `VAPID_SUBJECT` | hasil `php artisan push:vapid-keys` |
| `APP_TIMEZONE` | zona waktu kafe, misalnya `Asia/Makassar` (default `Asia/Jakarta`) |
| `WHATSAPP_ENABLED`, `WHATSAPP_TOKEN` | opsional, token dari Fonnte |
| `MIDTRANS_SERVER_KEY`, `MIDTRANS_IS_PRODUCTION` | dari dashboard Midtrans |

## Migrasi

Migrasi tidak jalan otomatis saat deploy. Kalau sebuah update membawa file baru di
`database/migrations`, jalankan `php artisan migrate --force` dengan kredensial database online.

Jangan jalankan `db:seed` di database online: akun demonya memakai password yang tertulis di repo ini.

## Yang berbeda dari hosting biasa

- **Foto menu** disimpan di tabel `menu_photos`, karena disk container hilang tiap deploy.
- **Konfirmasi QRIS** dipicu oleh dashboard kasir yang sedang terbuka, paling sering sekali per menit,
  jadi tidak butuh cron.
- **Notifikasi** dikirim langsung saat pesanan dibuat, tanpa `queue:work`.
- **Tombol login demo** tidak tampil di production.
