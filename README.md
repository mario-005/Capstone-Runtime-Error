# Sistem Pengelolaan Produksi dan Bahan Baku Silih Asih

Fondasi aplikasi capstone untuk menghubungkan pesanan langsung dan katering dengan kebutuhan bahan, persediaan, serta pekerjaan dapur.

## Stack

- PHP 8.4 dan Laravel 13
- React 19, Tailwind CSS 4, dan Vite 8
- PostgreSQL melalui Supabase
- Docker Compose

Versi persis PHP package berada di `composer.lock`; versi JavaScript berada di `package-lock.json`.

## Menjalankan dengan Docker

Salin `.env.example` menjadi `.env`, lalu buat application key:

```powershell
Copy-Item .env.example .env
docker-compose run --rm app php artisan key:generate
```

Bangun dan jalankan seluruh service:

```powershell
docker-compose up --build
```

Instalasi Docker Compose modern juga dapat memakai `docker compose` sebagai pengganti `docker-compose`. Aplikasi tersedia di `http://localhost:8000`, Vite dev server di port `5173`, dan gateway WhatsApp (GOWA) di port `3000` untuk tautan/scan QR WhatsApp. Migration dijalankan ketika service aplikasi dimulai. Database memakai PostgreSQL Supabase sesuai konfigurasi `.env`, dan sesi WhatsApp disimpan di volume `whatsapp_storages`.

## Menjalankan tanpa Docker

Pastikan ekstensi PHP `pdo_pgsql` aktif dan detail koneksi Supabase sudah diisi di `.env`, lalu jalankan:

```powershell
composer install
npm.cmd install
php artisan key:generate
php artisan migrate
composer run dev
```

Isi `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, dan `DB_PASSWORD` dari Supabase Connect (Session pooler). Gunakan `DB_CONNECTION=pgsql` dan `DB_SSLMODE=require`. Tes membuat schema PostgreSQL sementara yang terpisah dari tabel aplikasi, lalu menghapus schema tersebut setelah selesai.

Pada shell yang tidak memblokir script npm, `npm install` dapat digunakan menggantikan `npm.cmd install`.

## Verifikasi

```powershell
npm.cmd run build
php artisan test --compact
php vendor/bin/pint --format agent
docker-compose config
```

Dokumentasi analisis dan rancangan tersedia di [docs/README.md](docs/README.md).
