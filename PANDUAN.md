# Dikflow: panduan pemasangan di cPanel

Dikflow adalah aplikasi terpisah dari OJS. Ia hanya MEMBACA database OJS (hak SELECT) dan menyimpan data sendiri.

## 1. Subdomain
1. cPanel → **Domains** → buat subdomain `app.diklinko.com`.
2. **Document Root** diarahkan ke `dikflow/public` (di luar `public_html`), mis. `/home/CPUSER/dikflow/public`.
3. Aktifkan SSL (AutoSSL) untuk subdomain itu.
4. Unggah isi folder `dikflow` (File Manager → Upload ZIP → Extract) ke `/home/CPUSER/dikflow`.

## 2. Database
1. **MySQL Databases** → buat database `dikflow` + user (semua hak) → catat nama, user, sandi.
2. Buat **user MySQL kedua** `ojsro`, lalu tambahkan ke database OJS dengan hak **SELECT saja**.
3. phpMyAdmin → pilih database `dikflow` → **Import** → `database/schema.sql`.

## 3. Konfigurasi
1. Salin `config/config.sample.php` menjadi `config/config.php`, lalu isi semua nilainya
   (alamat app, database, kunci Resend, data PT, nomor rekening, `setup_key` acak panjang).
2. PHP minimal **8.1** (MultiPHP Manager), ekstensi: `pdo_mysql`, `mbstring`, `curl`, `gd`.

## 4. Resend
1. Resend → Domains → tambah `diklinko.com` → pasang record DNS-nya di **Zone Editor** → tunggu Verified.
2. Buat API key → isi di `config.php`.
3. (Opsional) Webhooks → URL `https://app.diklinko.com/webhook/resend`, event `email.delivered`, `email.bounced`,
   `email.complained`, `email.opened` → salin *signing secret* (`whsec_...`) ke `resend.webhook_secret`.
4. Pastikan `editorial@diklinko.com` aktif di cPanel (mailbox/forwarder). Buat forwarder `billing@` → `editorial@`.

## 5. Admin pertama
Buka `https://app.diklinko.com/setup`, isi kunci setup + nama/email/sandi. Halaman itu otomatis hilang setelah admin dibuat.

## 6. Cek kode keputusan OJS (WAJIB)
Login → menu **Cek OJS**. Pastikan kode untuk "Accept" di jurnal Anda ada pada `ojs.accept_decisions`
(umumnya `1` = Accept dan `17` = Accept tanpa review). Cocokkan dengan naskah yang Anda tahu sudah diterima.

## 7. Cron (opsional, jaring pengaman)
cPanel → Cron Jobs → sekali per jam:
```
/usr/local/bin/php /home/CPUSER/dikflow/cron/sync.php
```
Jika gagal, gunakan path PHP versi Anda, mis. `/opt/cpanel/ea-php83/root/usr/bin/php`.

## Cara kerja
- Sinkron: tombol "Sinkronkan sekarang", otomatis saat dashboard dibuka (bila >15 menit), dan cron.
- Naskah Diterima → **Aksi** → terbitkan & kirim invoice → validasi pembayaran (URL GDrive Restricted) → tombol **Kirim LOA** aktif.
- PDF tidak disimpan: dibuat saat tautan dibuka dari data beku (snapshot) di database.
- Verifikasi publik: `https://app.diklinko.com/verifikasi` (QR di LOA mengarah ke sini).

## Keamanan & perawatan
- Jangan bagikan `config.php`. Folder selain `public/` dilindungi `.htaccess`.
- Aktifkan backup database `dikflow` berkala (cPanel Backup atau cron mysqldump).
- Library bawaan: Dompdf 3.1.0 (LGPL) dan qrcode-generator (MIT) di folder `lib/`.
