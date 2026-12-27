# 🍱 Mega Canteen — Sistem Kantin Sekolah dengan Pre-Order & Manajemen Stok

Sistem kantin berbasis web untuk sekolah: siswa memesan menu lewat NIS, admin mengelola katalog, stok, dan status pesanan. Dibangun sebagai inisiatif ikatan alumni untuk menciptakan sumber dana berkelanjutan bagi sekolah.

> **Status:** MVP siap demo · **Skala target:** 50–100 pengguna harian · **Deployment:** lokal (LAN sekolah) / siap VPS

---

## 🎯 Masalah yang Diselesaikan

Kantin sekolah dengan sistem manual menghadapi beberapa masalah:

- **Antrean panjang** saat jam istirahat — siswa kehabisan waktu makan.
- **Stok tidak terpantau** — dapur tidak tahu berapa porsi yang harus disiapkan.
- **Pesanan tidak tercatat** — tidak ada riwayat transaksi untuk evaluasi.
- **Tidak ada mekanisme pembatasan** — pembelian siswa tidak terkendali, berpotensi mengganggu peran dapur sebagai penyedia konsumsi utama.

Mega Canteen hadir sebagai **jalur tambahan**, bukan pengganti: dapur tetap menentukan menu, harga, dan jumlah; sistem hanya membantu mencatat dan mengalirkan pesanan.

---

## ✨ Fitur Utama

### Untuk Siswa
- **Login dengan NIS** — tidak ada registrasi publik; akun dibuat oleh admin.
- **Katalog menu** — melihat menu tersedia, harga, dan status (`available` / `pre_order` / `sold_out`).
- **Keranjang & checkout** — memesan beberapa menu sekaligus, dengan status awal `waiting for payment`.
- **Riwayat pesanan** — melihat status pesanan dan riwayat transaksi sendiri.
- **UI bergaya Retro-Modern Arcade** — tema gamified dengan dark/light mode.

### Untuk Admin
- **Kelola menu** — tambah, ubah, hapus menu; atur stok dan kategori.
- **Manajemen stok otomatis** — stok 0 otomatis `sold_out`; bisa ditandai `pre_order` secara manual.
- **Order list** — melihat semua pesanan masuk dan mengubah status melalui 4 tahap:
  `waiting for payment` → `waiting for confirmation` → `ready to pick-up` → `finished`.
- **Kelola user** — membuat akun siswa baru (NIS + password), mengatur role.
- **Dashboard operasional** — statistik pesanan hari ini, pesanan perlu konfirmasi, siap diambil, dan menu habis.

### Keamanan & Akses
- **Registrasi tertutup** — hanya admin yang bisa membuat akun; route registrasi publik dinonaktifkan.
- **Otorisasi berlapis** — middleware route + atribut `#[Authorize]` di komponen Livewire (bukan hanya UI).
- **Reset password via email** — hanya untuk user terdaftar, dengan pesan error yang tidak membocorkan keberadaan email.
- **Database tidak terekspos** — MySQL listen ke `127.0.0.1`; aplikasi memakai akun DB dengan permission minimal.

---

## 🛠️ Tech Stack

| Lapisan | Teknologi |
|---|---|
| Backend | Laravel 13, PHP 8.3+ |
| Frontend | Livewire v4 (single-file components), Tailwind CSS, Flux UI |
| Database | MySQL 8 (migrasi dari SQLite di awal pengembangan) |
| Autentikasi | Laravel Fortify (login via NIS, reset password via email) |
| Tema | Retro-Modern Arcade — pixel-art accents, dark/light mode |

---

## 🏗️ Arsitektur Singkat

```
Siswa (NIS) ──► Katalog ──► Cart ──► Checkout ──► Order (waiting for payment)
                                                        │
Admin ──► Kelola Menu/Stok                              ▼
Admin ──► Order List ──► Ubah Status ──► waiting for confirmation
                                      ──► ready to pick-up ──► finished
```

- **Satu halaman dashboard** yang bercabang berdasarkan role (admin vs siswa) — data hanya dimuat sesuai hak akses.
- **Otorisasi di server** — setiap aksi admin dilindungi Gate/atribut, bukan sekadar menyembunyikan tombol.
- **Status pesanan dikelola sebagai enum** — konsisten antara database, label, dan warna badge di UI.

---

## 🚀 Cara Menjalankan

```bash
# Clone dan masuk ke direktori
git clone https://github.com/username/mega-canteen.git
cd mega-canteen

# Install dependencies
composer install
npm install

# Salin konfigurasi dan sesuaikan database
cp .env.example .env
php artisan key:generate

# Jalankan migrasi dan seeder (akun admin awal: NIS admin / password 12345678)
php artisan migrate --seed

# Jalankan development server + Vite
composer run dev
```

Akses di `http://localhost:8000`. Login admin dengan NIS `admin` dan password `12345678` (ubah di produksi).

---

## 📌 Catatan Pengembangan

Proyek ini dikembangkan dengan pendekatan **Agile ringan**:

- Papan Kanban di Trello (`Review` / `Backlog`) untuk mengelola fitur.
- Siklus pendek: bangun fitur → demo → evaluasi → perbaiki.
- **Fitur yang sengaja ditunda** (menunggu keputusan BPH/sekolah):
  - Batas pemesanan per NIS
  - Pembayaran QRIS dinamis + webhook konfirmasi
  - Notifikasi email/WhatsApp saat pesanan siap
  - Ekspor laporan bulanan (CSV)

Keputusan arsitektur (MySQL vs SQLite, Livewire vs React, LAN vs VPS) diambil berdasarkan konteks: skala kecil, kebutuhan cepat didemokan, dan tujuan jangka panjang (sistem siap dirawat oleh alumni/sekolah).

---

## 🗺️ Rencana ke Depan

- [ ] Integrasi QRIS dinamis (Midtrans/DOKU) + webhook pembayaran
- [ ] Batas pemesanan per NIS (harian/mingguan, dapat diatur admin)
- [ ] Notifikasi pesanan siap (email/WhatsApp)
- [ ] Laporan bulanan dan ekspor CSV
- [ ] Deployment ke VPS / LAN sekolah dengan backup otomatis
- [ ] Monitoring dan logging operasional

---

## 👤 Tentang Pengembang

Dibangun oleh **\[Kaka\]** — fokus pada pengembangan web, infrastruktur, keamanan, dan jaringan.

- 📩 Terbuka untuk proyek pembuatan web, maintenance sistem, atau konsultasi teknis.
- 🔗 [Instagram](https://instagram.com/mhmmdkakafrds_) · [GitHub](https://github.com/mindofkaka) · [Email](mailto:ludaka.firdaus@gmail.com)

> *"Bukan cuma membuat web yang jalan—tapi yang bisa dirawat, aman, dan sesuai alur bisnisnya."*