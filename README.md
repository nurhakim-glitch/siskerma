# SISKERMA - Sistem Informasi Kerjasama Lembaga

Aplikasi web manajemen kerjasama antar lembaga (mirip https://siskerma.unpam.ac.id) berbasis **PHP 7.4+ / MySQL 5.7+**.

## Fitur

- Autentikasi user (Admin & Operator)
- Dashboard statistik kerjasama
- Manajemen Mitra (lembaga/instansi mitra)
- Manajemen Kerjasama (MoU / MoA / IA) lengkap dengan upload dokumen
- Manajemen Kategori kerjasama
- Manajemen user (khusus admin)
- Tracking masa berlaku kerjasama (aktif / berakhir / akan berakhir)

## Instalasi

1. **Clone repo** ke folder web server (`htdocs` / `/var/www/html`):

   ```bash
   git clone https://github.com/nurhakim-glitch/siskerma.git
   cd siskerma
   ```

2. **Buat database** MySQL bernama `siskerma` lalu import schema:

   ```bash
   mysql -u root -p -e "CREATE DATABASE siskerma CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
   mysql -u root -p siskerma < database.sql
   ```

3. **Konfigurasi koneksi DB** di `config/database.php` (host, user, password).

4. **Berikan permission** pada folder upload:

   ```bash
   mkdir -p uploads && chmod 755 uploads
   ```

5. **Akses** aplikasi melalui browser: `http://localhost/siskerma/`

## Akun Default

| Role     | Username | Password |
|----------|----------|----------|
| Admin    | admin    | admin123 |
| Operator | operator | admin123 |

> **PENTING:** Ganti password default segera setelah login pertama.

## Struktur

```
siskerma/
├── config/database.php   # konfigurasi koneksi MySQL
├── includes/             # auth, header, sidebar, footer
├── assets/css/           # stylesheet
├── uploads/              # dokumen kerjasama (PDF)
├── database.sql          # schema + data awal
├── index.php             # entry point (redirect)
├── login.php / logout.php
├── dashboard.php
├── mitra.php
├── kerjasama.php
├── kategori.php
└── users.php
```
