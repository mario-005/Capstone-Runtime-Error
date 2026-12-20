# Panduan Desain & Arah Visual: Silih Asih ERP

> Dial: ENERGY 2 / RHYTHM 2 / MOTION 1  
> Standar: Anti-Slop Compliant (R-01 s/d R-38)

---

## 1. Identitas Produk & Filosofi Brand
- **Nama Produk**: Silih Asih ERP & POS System
- **Domain**: Manajemen Restoran, Point of Sales (POS), Kitchen Display System (KDS), Katering Acara, dan Persediaan Bahan Baku.
- **Karakter Visual**: Profesional, presisi, hangat, mencerminkan keramahan kuliner nusantara dan ketangguhan sistem operasional backend.

---

## 2. Deklarasi Tiga Dial Liveliness
1. **ENERGY: 2 (Balanced)**
   - Desain tegas dan percaya diri untuk lingkungan kerja operasional yang sibuk, tanpa ornamen berlebihan atau efek visual liar yang mengaburkan konsentrasi staf.
2. **RHYTHM: 2 (Consistent with Functional Breaks)**
   - Komposisi layout konsisten dengan variasi terarah: ringkasan statistik (KPI grid), alur kerja dapur (Kanban 3 kolom KDS), formulir input (POS split 2 kolom), dan data tabular (riwayat pesanan).
3. **MOTION: 1 (Calm)**
   - Transisi cepat dan efisien (150ms-200ms) untuk hover dan klik tombol. Tidak ada animasi mengambang (floating), perulangan tanpa henti, atau efek scroll parallax yang memperlambat performa operasional.

---

## 3. Sistem Palet Warna & Alasan Keputusan (R-29, R-31)
- **Primary Core (Emerald Luxury)**: `#064e3b` (Primary 800), `#059669` (Primary 600), `#10b981` (Primary 500).
  - *Alasan*: Hijau zamrud dipilih untuk merepresentasikan kesegaran bahan baku masakan dan keramahan tradisi kuliner Sunda/Indonesia, sekaligus memberikan rasa tenang bagi staf kasir & manajer.
- **Neutral Core (Slate)**: `#0f172a` (Slate 900), `#334155` (Slate 700), `#64748b` (Slate 500), `#f8fafc` (Slate 50 / Background).
  - *Alasan*: Palet slate netral memberikan kontras tajam (WCAG AA > 7:1) untuk keterbacaan data numerik, teks struk, dan kode pesanan.
- **Functional Accent (Amber & Warmth)**: `#d97706` (Amber 600) untuk status antrean dapur dan batas kritis stok.
  - *Alasan*: Warna amber memberikan sinyal visual segera tanpa memicu kepanikan, ideal untuk alur kerja dapur yang berkejaran dengan waktu target saji.
- **Status Tones**:
  - DRAFT: Abu-abu netral
  - CONFIRMED / MENUNGGU: Amber
  - IN_PREPARATION / DIMASAK: Biru operasional
  - READY / SIAP: Hijau sukses
  - HANDED_OVER / SELESAI: Mint emerald
  - CANCELLED / KRITIS: Merah bahaya

---

## 4. Tipografi & Alasan Keputusan (R-06, R-31)
- **Font Utama**: `Instrument Sans`, `-apple-system`, `BlinkMacSystemFont`, `Segoe UI`, `Roboto`, `sans-serif`.
- **Angka Numerik**: `font-feature-settings: 'tnum'` (tabular numbers).
- *Alasan*: Instrument Sans memiliki x-height yang proporsional dan bentuk glyph yang tegas, memudahkan staf kasir membaca kuantitas porsi dan harga Rupiah secara cepat tanpa salah input.

---

## 5. Tata Letak, Spacing, & Tap Targets (R-03, R-31)
- **Ukuran Target Sentuh (Tap Targets)**: Semua tombol aksi utama memiliki tinggi minimal 42px - 48px untuk kenyamanan penggunaan tablet POS di meja kasir.
- **Grid & Panel**: Menggunakan panel berbatas halus (`border: 1px solid var(--border-subtle)`) dengan radius sudut terstandarisasi (`radius-md: 12px`, `radius-lg: 16px`).
- *Alasan*: Panel berbatas tegas membantu pengelompokan informasi secara fungsional tanpa mengandalkan bayangan tebal (heavy shadow) yang membuat elemen tampak melayang palsu.

---

## 6. Aksesibilitas & Dukungan Tema (R-21, R-25, R-32)
- **Kontras Warna**: Seluruh teks memenuhi rasio minimal WCAG AA (4.5:1 untuk teks standar dan 3:1 untuk teks tebal >18px).
- **Keyboard Navigation**: Semua elemen interaktif wajib memiliki outline visual `:focus-visible` (ring emerald 2px dengan offset 2px). Modal dialog wajib dapat ditutup dengan tombol `Escape`.
- **Dual Mode (Light & Dark)**: Sistem mendukung tema terang untuk pencahayaan siang hari di kasir dan tema gelap untuk lingkungan minim silau di dapur/shift malam.

---

## 7. Catatan Keputusan Desain (One-Line Reasons / R-31)
1. **Warna Emerald**: Dipilih untuk mengasosiasikan kesegaran kuliner dan ketenangan alur kerja daripada biru korporat generic.
2. **Komposisi Kanban KDS**: Dipilih untuk menampilkan tiket pesanan dapur secara real-time berdasarkan tahapan memasak nyata.
3. **Penyusunan POS Kasir**: Dipilih dengan pembagian katalog menu 60% dan keranjang ringkasan 40% agar kasir dapat memproses checkout dalam 3 ketukan.
4. **Ikon Tajam Monokrom**: Didesain secara spesifik mewakili alat saji, kalender acara katering, dan kotak bahan baku, menolak ikon generik AI seperti kilau bintang (sparkles) atau robot.
5. **Penghapusan Orbs Radial**: Latar belakang dibuat solid dan bersih untuk meningkatkan kecepatan render dan fokus mata pengguna pada data penting.
