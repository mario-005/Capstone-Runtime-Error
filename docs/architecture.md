# Architecture

## Keputusan
Arsitektur usulan: monolith modular Laravel dengan REST API, React + Tailwind, PostgreSQL Supabase, dan Docker Compose untuk development. Microservices, AI, layanan berbayar, dan infrastruktur rumit dihindari karena belum ada kebutuhan atau bukti volume. Fondasi yang terpasang saat ini adalah Laravel 13.34 dan Sanctum 4.3 pada PHP 8.4, React 19.3, Tailwind CSS 4.3, Vite 8.3, dan PostgreSQL Supabase. Lockfile menjadi sumber versi persis; upgrade mayor harus melalui pemeriksaan kompatibilitas dan pengujian.

## Diagram
```mermaid
flowchart LR
 WhatsApp[WhatsApp user] <--> GOWA[GOWA gateway]
 GOWA -->|signed message webhook| API
 API -->|send text via REST| GOWA
 Browser[React web] --> API[Laravel REST API]
 API --> Auth[Auth and policy]
 API --> Domain[Application services]
 Domain --> DB[(PostgreSQL Supabase)]
 Domain --> Log[Structured logs]
 DB --> Backup[Encrypted backup]
```

## Modul
`IdentityAccess`: user, role, policy; `Catalog`: menu, ingredient, unit, recipe version; `Ordering`: order, item, requirement, status; `Inventory`: balance, movement, allocation; `Production`: queue, production, usage; `Reporting`: read models/query; `Audit`: audit and idempotency; `WhatsAppIntegration`: validasi webhook GOWA, normalisasi nama menu, deduplikasi event, orkestrasi order satu porsi, dan client REST GOWA. Modul berkomunikasi melalui service/domain contract internal, bukan memanggil tabel modul lain sembarang.

## Struktur folder usulan
```text
app/Domain/{IdentityAccess,Catalog,Ordering,Inventory,Production,Reporting,Audit,WhatsAppIntegration}
app/Http/Controllers/Api/V1
app/Http/Requests
app/Policies
database/migrations database/seeders tests/Feature tests/Unit
resources/js/{pages,components,services}
routes/api.php docker-compose.yml
```

Validasi bentuk request berada di Form Request; authorization di Policy/permission middleware; aturan dan transaksi di application service/domain; query laporan di Reporting. Controller hanya orchestration dan response mapping.

Dependensi modul diarahkan melalui application service: `Ordering` membaca kontrak `Catalog`, `Inventory` menangani saldo/alokasi, dan `Production` memanggil operasi penggunaan milik `Inventory`. Tidak ada controller atau modul yang mengubah saldo dengan query langsung. Event internal setelah commit boleh memperbarui read model laporan, tetapi ledger dan saldo inti tetap sinkron.

## Keamanan dan operasi
Password di-hash framework; session cookie, CSRF, rate limit login, least privilege, validasi input, output escaping, HTTPS production, secret lewat environment/secret store, dan tidak ada secret di dokumentasi. Log berisi request ID, actor, route, durasi, dan error tanpa password atau data sensitif. Error internal dipetakan ke pesan umum.

Webhook GOWA dikecualikan dari autentikasi session dan CSRF, tetapi wajib memakai HTTPS dan memverifikasi `X-Hub-Signature-256` terhadap raw request body dengan webhook secret. Perbandingan signature harus constant-time. Endpoint diberi rate limit dan batas payload; event ditolak sebelum diproses bila signature atau schema tidak valid. Credential REST GOWA, webhook secret, JID/nomor lengkap, dan isi pesan tidak masuk log. Akses keluar menuju GOWA dibatasi pada host yang dikonfigurasi untuk mencegah SSRF.

GOWA dijalankan sebagai service terpisah dengan versi image/API yang dipin. Kontrak integrasi awal memakai event `message`, `device_id`, ID pesan eksternal, JID pengirim, penanda pesan dari akun sendiri, dan teks pesan sesuai payload versi yang dipin. Adapter meneruskan perintah domain ke service transaksi yang membuat order, alokasi, produksi, usage, dan movement secara atomik; panggilan balasan ke GOWA baru dilakukan setelah commit. Upgrade GOWA memerlukan contract test karena payload dapat berubah. GOWA adalah proyek tidak resmi; penggunaan production memerlukan penerimaan risiko dan evaluasi WhatsApp Business Platform resmi.

Backup PostgreSQL terjadwal, terenkripsi, dan diuji restore di environment terpisah. Gunakan backup Supabase sesuai paket yang tersedia atau pg_dump agar snapshot konsisten. Frekuensi, retensi, RPO, dan RTO menunggu V-13/V-14 dan tidak boleh ditebak. Migration production dijalankan terkontrol setelah backup dan memiliki rencana rollback/forward-fix.

## Environment dan deployment minimum

| Environment | Tujuan | Data dan kontrol |
|---|---|---|
| Development | Pengembangan lokal melalui Docker Compose | fixture ilustratif; debug lokal; secret di `.env` yang tidak di-commit |
| Testing/CI | Unit, feature, integration, dan concurrency test | database terisolasi yang dibuat ulang; tidak memakai data pribadi |
| Staging/UAT | UAT dan latihan deployment | data anonim/sintetis; konfigurasi mendekati production; akses terbatas |
| Production | Operasional | debug mati, HTTPS, backup, monitoring, least privilege, dan data demo dilarang |

Deployment minimum adalah satu host aplikasi yang menjalankan web server, PHP/Laravel, build statis React, dan koneksi PostgreSQL Supabase melalui SSL. Wajib ada HTTPS, health check aplikasi/database, log rotation, backup terjadwal, sinkronisasi waktu, dan prosedur restore. Spesifikasi CPU/RAM/storage baru ditentukan setelah volume V-03 dan anggaran/perangkat V-13 tersedia.

## Queue dan realtime
MVP tidak memerlukan queue untuk transaksi inti karena konsistensi harus selesai sinkron. Webhook GOWA harus mengembalikan respons cepat setelah event tervalidasi dan dideduplikasi; pengiriman balasan dapat dijalankan sebagai job queue dengan retry terbatas dan idempotensi agar gangguan GOWA tidak menahan request webhook. Realtime tidak wajib; layar dapur dapat polling/refresh terkontrol sampai kebutuhan dan jaringan divalidasi.
