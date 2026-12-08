# 🍽️ Selera — Platform Pemesanan QR & Manajemen Restoran

Selera adalah aplikasi web untuk restoran: pelanggan memesan langsung dari meja dengan memindai QR code, dan pemilik restoran mengelola menu, pesanan, voucher, meja, serta laporan penjualan dari panel admin. Selera dirancang untuk menjadi platform **multi-restoran** (SaaS), dengan **Bakmi Jawa Mas Agus** sebagai restoran pertama sekaligus data contoh.

> **Status:** saat ini aplikasi masih berjalan untuk satu restoran. Dukungan multi-restoran, panel super admin, dan asisten AI sedang dikerjakan (lihat [Roadmap](#-roadmap)).

---

## 🚀 Fitur

### 👤 Pelanggan

* **Pesan dari meja lewat QR code**: setiap meja punya QR unik (`/order/{token}`). Sesi meja disimpan di server, ID meja tidak pernah tampil di URL.
* Melihat menu per kategori, lengkap dengan gambar dan harga
* Keranjang: tambah, ubah jumlah, hapus, kosongkan
* Checkout pesanan dengan **voucher diskon**
* Halaman konfirmasi pesanan
* **Ulasan menu** setelah pesanan, dinilai berdasarkan beberapa kriteria
* Halaman profil restoran (alamat, telepon, jam buka)

### 🛠️ Admin restoran (`/admin`)

* Dashboard ringkasan penjualan dan pesanan aktif
* **Notifikasi pesanan baru secara realtime** (Laravel broadcasting + Pusher)
* Manajemen pesanan: ubah status (`dipesan` → `diproses` → `selesai` / `dibatalkan`) dan cetak struk
* Manajemen kategori dan menu (CRUD, termasuk gambar)
* Manajemen voucher
* Manajemen meja: buat meja, generate ulang QR, unduh QR (SVG)
* **Rekomendasi menu metode SAW** (Simple Additive Weighting): kelola kriteria dan bobot, lihat skor tiap menu dari ulasan pelanggan
* Daftar ulasan yang masuk
* Laporan penjualan dengan **export ke Excel**

---

## 🧱 Teknologi

| Bagian | Teknologi |
|---|---|
| Backend | PHP 8.2+, Laravel 12 |
| Frontend | Vue 3 + Inertia.js v3 (server-driven SPA) |
| Styling | Tailwind CSS 4 |
| Build tool | Vite |
| Database | MySQL 8 |
| Realtime | Laravel Broadcasting + Pusher |
| Export laporan | SheetJS (`xlsx`) |
| Deployment | Docker (php-fpm + Nginx + MySQL) |

---

## ⚙️ Instalasi (lokal)

```bash
git clone <url-repo> selera
cd selera

composer install
npm install

cp .env.example .env
php artisan key:generate
```

Atur koneksi database di `.env` (aplikasi memakai MySQL):

```env
APP_NAME=Selera
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=selera
DB_USERNAME=root
DB_PASSWORD=
```

Secara bawaan `BROADCAST_CONNECTION=log`, jadi notifikasi realtime tidak aktif. Untuk mengaktifkannya, ubah ke `BROADCAST_CONNECTION=pusher` dan tambahkan `PUSHER_APP_ID`, `PUSHER_APP_KEY`, `PUSHER_APP_SECRET`, `PUSHER_APP_CLUSTER`.

```bash
php artisan migrate --seed
php artisan storage:link
npm run dev
php artisan serve
```

Buka `http://localhost:8000`. Panel admin ada di `http://localhost:8000/admin`. Akun admin bawaan dibuat oleh `UserSeeder` (`admin@email.com`); **ganti password-nya sebelum dipakai di server**.

### 🐳 Docker

```bash
docker compose up -d --build
```

`docker-compose.yml` menjalankan tiga container: aplikasi (php-fpm), Nginx, dan MySQL. File `.env` produksi di-mount dari server.

---
