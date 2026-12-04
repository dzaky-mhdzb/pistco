# PIST & CO 💚 — Aplikasi Web Pre-Order Dessert Pistachio

🌐 **Demo live:** https://pistco.dzakyproject.cloud · admin: https://pistco.dzakyproject.cloud/admin

> Proyek tugas kuliah. **Pembayaran hanya simulasi** memakai gambar QRIS dummy, tidak ada uang yang berpindah dan tidak memakai payment gateway asli.

**PIST & CO** adalah toko *pre-order* (PO) dessert dan minuman bertema pistachio–kunafa untuk area sekitar **Telkom University, Bandung**. Pembeli memesan selama periode PO dibuka, lalu makanan diproduksi dan dikirim pada tanggal kirim yang sudah ditentukan.

Aplikasi terdiri dari dua bagian:

- **Halaman pembeli** (tanpa akun): lihat menu, keranjang, checkout dengan peta & ongkir otomatis, bayar QRIS simulasi, cek status pesanan.
- **Panel admin** (`/admin`, wajib login): dashboard, verifikasi pembayaran, ubah status pesanan, kelola menu & periode PO.

---

## Daftar isi

1. [Fitur](#fitur)
2. [Teknologi](#teknologi)
3. [Instalasi lokal](#instalasi-lokal)
4. [Akun admin demo](#akun-admin-demo)
5. [Skenario demo untuk presentasi](#skenario-demo-untuk-presentasi)
6. [Struktur database](#struktur-database)
7. [Alur status pesanan](#alur-status-pesanan)
8. [Aturan bisnis](#aturan-bisnis)
9. [Keamanan](#keamanan)
10. [Struktur folder](#struktur-folder)
11. [Daftar route](#daftar-route)
12. [Pengujian otomatis](#pengujian-otomatis)
13. [Keterbatasan](#keterbatasan)
14. [Deploy ke VPS](#deploy-ke-vps)
15. [Aplikasi Android (APK)](#aplikasi-android-apk)

---

## Fitur

### Pembeli

| Fitur | Keterangan |
|---|---|
| **Beranda** | Daftar menu (foto, kategori, nama, harga, deskripsi), info periode PO aktif (tanggal tutup, tanggal kirim, sisa kuota, hitung mundur). Jika PO tidak dibuka tampil pesan **"PO sedang ditutup"**. Ada bagian *Cara pesan* dan *FAQ*. |
| **Keranjang** | Tambah / kurangi / hapus item, disimpan di *session*. Tombol − jumlah + langsung di kartu menu. |
| **Checkout** | Form nama, no. HP, metode (**ambil sendiri / diantar**), alamat, catatan. Untuk *diantar*, pembeli menandai lokasi di **peta** (atau tombol "Gunakan lokasi saya") dan **ongkir dihitung otomatis**. |
| **Kode pesanan unik** | Format `PIST-YYYYMMDD-NNNN`, contoh `PIST-20261204-0001` (nomor urut mulai lagi dari 0001 setiap hari). |
| **Pembayaran simulasi** | Gambar QRIS dummy bertanda **SIMULASI**, total bayar, kode pesanan, dan teks *"QRIS simulasi untuk keperluan tugas – bukan pembayaran asli"*. Tombol **Sudah Bayar** mengubah status menjadi `menunggu_verifikasi`, mencatat waktu klik, lalu menampilkan pop-up **"Terima kasih sudah membeli!"**. |
| **Cek status pesanan** | Cukup masukkan **no. HP** untuk melihat **semua pesanan** dengan nomor itu (status, progres, item, total). Alamat & nama lengkap tidak ditampilkan demi privasi. |
| **Validasi kuota & PO** | Checkout ditolak jika kuota periode sudah penuh atau PO sudah ditutup. |

### Admin (`/admin`)

| Fitur | Keterangan |
|---|---|
| **Dashboard** | Jumlah pesanan per status, total pendapatan (pesanan yang sudah dibayar), daftar pesanan yang perlu diverifikasi, **rekap produksi per menu** untuk periode aktif (misal "Browniecookie: 40 porsi"). |
| **Kelola pesanan** | Daftar dengan filter status & periode, pencarian (kode/nama/no. HP), halaman detail, tombol ubah status sesuai alur, tombol batalkan, link WhatsApp pembeli, dan tombol **Buka di Google Maps** untuk kurir. |
| **Kelola menu** | Tambah/edit/hapus, upload foto (JPG/PNG/WEBP, maks. 2 MB), kategori, toggle aktif/nonaktif. Menu yang sudah pernah dipesan tidak bisa dihapus (cukup dinonaktifkan). |
| **Kelola periode PO** | Tambah/edit/hapus, tanggal buka/tutup/kirim, kuota (porsi), tombol aktifkan/tutup. **Hanya satu periode yang boleh aktif.** |

---

## Teknologi

| Bagian | Teknologi |
|---|---|
| Backend | **Laravel 13** (PHP 8.3+) |
| Database | **MySQL 8** (lokal juga bisa MariaDB) |
| Tampilan | **Blade + Tailwind CSS v4**, *mobile-first*, gaya Gen Z / neo-brutalism dengan palet *Pistachio Cream* |
| Build aset | **Vite 8** (font Bricolage Grotesque & Instrument Sans di-bundle lokal) |
| Peta | **Leaflet** + OpenStreetMap (gratis, tanpa API key) |
| Autentikasi | Auth bawaan Laravel (session), hanya untuk admin |
| Pengujian | PHPUnit (feature test) |

---

## Instalasi lokal

### Prasyarat

- PHP **8.3+** (`composer.json` dikunci ke platform PHP 8.3.6) dengan ekstensi `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `curl`, `zip`, `gd`, `intl`
- Composer 2
- MySQL 8 atau MariaDB
- Node.js **22 LTS** atau lebih baru (Vite 8 butuh Node ≥ 20.19)

> **Windows:** cara paling mudah memakai [Laragon](https://laragon.org) (sudah berisi PHP, Composer, dan MySQL) atau `winget install PHP.PHP.8.4 MariaDB.Server` + Composer dari getcomposer.org.

### Langkah

```bash
# 1. Masuk ke folder proyek, lalu install dependensi
composer install
npm install

# 2. Salin file konfigurasi & buat APP_KEY
cp .env.example .env          # Windows PowerShell: Copy-Item .env.example .env
php artisan key:generate
```

**3. Buat database** (lewat HeidiSQL/phpMyAdmin atau terminal MySQL):

```sql
CREATE DATABASE pist_co CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'pist'@'localhost' IDENTIFIED BY 'password-db-kamu';
GRANT ALL PRIVILEGES ON pist_co.* TO 'pist'@'localhost';
FLUSH PRIVILEGES;
```

**4. Isi `.env`** — minimal bagian ini:

```dotenv
DB_DATABASE=pist_co
DB_USERNAME=pist
DB_PASSWORD=password-db-kamu

ADMIN_EMAIL=admin@pistco.test
ADMIN_PASSWORD=isi-password-admin-kamu
```

```bash
# 5. Buat tabel + data awal (admin, 6 menu + foto, 1 periode PO aktif)
php artisan migrate --seed
php artisan storage:link

# 6. Build CSS/JS lalu jalankan server
npm run build
php artisan serve
```

Buka **http://localhost:8000** (toko) dan **http://localhost:8000/admin** (admin).

> Saat mengedit tampilan, jalankan `npm run dev` di terminal terpisah supaya perubahan CSS langsung terlihat.

### Konfigurasi khusus PIST & CO (`.env`)

| Variabel | Default | Arti |
|---|---|---|
| `ADMIN_NAME`, `ADMIN_EMAIL`, `ADMIN_PASSWORD` | – | Akun admin yang dibuat seeder (**wajib diisi**, tidak ada kredensial di dalam kode) |
| `TOKO_NAMA` | Telkom University | Nama titik asal pengiriman |
| `TOKO_LAT`, `TOKO_LNG` | -6.9734, 107.6303 | Koordinat titik asal (perkiraan lokasi Telkom University) |
| `ONGKIR_GRATIS_KM` | 2 | Jarak gratis ongkir (km) |
| `ONGKIR_PER_KM` | 5000 | Tarif per km setelah jarak gratis (Rp) |
| `ONGKIR_MAX_KM` | 10 | Jarak maksimal pengiriman (km) |

---

## Akun admin demo

Akun admin **dibaca dari `.env`** oleh `AdminSeeder` — tidak ada password yang ditulis di kode. Admin bisa login memakai **username atau email**.

| | |
|---|---|
| URL lokal | `http://localhost:8000/admin` |
| URL live | `https://pistco.dzakyproject.cloud/admin` |
| Username | `admin` (nilai `ADMIN_USERNAME` di `.env`) |
| Email | nilai `ADMIN_EMAIL` di `.env` (contoh: `admin@pistco.test`) |
| Password demo | `admin` (nilai `ADMIN_PASSWORD` di `.env`) |

Mengganti username/password admin: ubah `ADMIN_USERNAME` / `ADMIN_PASSWORD` di `.env`, lalu jalankan

```bash
php artisan db:seed --class=AdminSeeder --force
php artisan optimize        # hanya di server produksi (config di-cache)
```

> ⚠️ `admin` / `admin` sengaja dibuat mudah **untuk presentasi**. Karena situs live bisa diakses siapa pun, **ganti ke password kuat setelah presentasi** dengan cara di atas.

---

## Skenario demo untuk presentasi

Urutan yang disarankan (± 5 menit):

1. **Beranda** → tunjukkan info PO (tanggal tutup, kirim, sisa kuota) dan daftar menu.
2. Tambah 2–3 menu ke **keranjang**, ubah jumlahnya.
3. **Checkout** → pilih *Diantar*, tandai lokasi di peta:
   - titik dekat kampus → **Gratis ongkir**,
   - titik ± 3,2 km → ongkir **Rp10.000** (1,2 km di luar zona gratis, dibulatkan ke atas jadi 2 km × Rp5.000).
4. Buat pesanan → halaman **QRIS simulasi** → tekan **Sudah Bayar** → pop-up terima kasih.
5. **Cek Pesanan** cukup dengan no. HP → semua pesanan nomor itu muncul, status *Menunggu Verifikasi*.
6. Login **admin** → dashboard: pesanan muncul di "Menunggu verifikasi" → buka detail → **Tandai: Lunas**.
7. Kembali ke dashboard → **total pendapatan** & **rekap produksi** bertambah.
8. Tunjukkan **validasi kuota**: di *Periode PO* ubah kuota menjadi kecil / tutup periode → checkout ditolak dan beranda menampilkan "PO sedang ditutup".
9. (Opsional) Jalankan `php artisan test` untuk menunjukkan 66 test otomatis lolos.

---

## Struktur database

```mermaid
erDiagram
    po_periods ||--o{ orders : "memiliki"
    orders ||--|{ order_items : "berisi"
    menus ||--o{ order_items : "dipesan di"

    users {
        bigint id PK
        string name
        string email UK
        string password "hash bcrypt"
    }
    menus {
        bigint id PK
        string nama
        string slug UK
        string kategori
        text deskripsi
        int harga "rupiah"
        string foto "path disk public"
        bool is_active
    }
    po_periods {
        bigint id PK
        string nama
        datetime tanggal_buka
        datetime tanggal_tutup
        date tanggal_kirim
        int kuota "porsi"
        bool is_active "hanya 1 yang true"
    }
    orders {
        bigint id PK
        string kode UK "PIST-YYYYMMDD-NNNN"
        bigint po_period_id FK
        string nama_pembeli
        string no_hp
        string metode "ambil_sendiri | diantar"
        text alamat
        text catatan
        decimal latitude
        decimal longitude
        decimal jarak_km
        int subtotal
        int ongkir
        int total
        string status
        timestamp dibayar_diklik_at
    }
    order_items {
        bigint id PK
        bigint order_id FK
        bigint menu_id FK
        string nama_menu "salinan saat pesan"
        int harga_satuan "salinan saat pesan"
        int jumlah
        int subtotal
    }
```

Catatan desain:

- **`order_items.harga_satuan` dan `nama_menu` adalah salinan** saat pesanan dibuat, sehingga mengubah harga/nama menu tidak mengubah pesanan lama.
- `orders.ongkir` dan `jarak_km` juga disimpan, jadi perubahan tarif di `.env` tidak memengaruhi pesanan lama.
- Foreign key: `order_items.order_id` **cascade** (hapus pesanan → hapus item), `order_items.menu_id` dan `orders.po_period_id` **restrict** (menu/periode yang sudah dipakai tidak bisa dihapus).
- Status disimpan sebagai string dan divalidasi lewat PHP Enum [`App\Enums\OrderStatus`](app/Enums/OrderStatus.php).

---

## Alur status pesanan

```mermaid
stateDiagram-v2
    [*] --> menunggu_pembayaran : checkout
    menunggu_pembayaran --> menunggu_verifikasi : pembeli klik "Sudah Bayar"
    menunggu_verifikasi --> lunas : admin verifikasi
    lunas --> diproses
    diproses --> dikirim
    dikirim --> selesai
    menunggu_pembayaran --> dibatalkan
    menunggu_verifikasi --> dibatalkan
    lunas --> dibatalkan
    diproses --> dibatalkan
    dikirim --> dibatalkan
    selesai --> [*]
    dibatalkan --> [*]
```

- Admin hanya bisa **maju satu langkah** atau **membatalkan** (tidak bisa melompat, misalnya langsung ke `selesai`).
- Pesanan `selesai` atau `dibatalkan` sudah final.
- **Pendapatan** = jumlah `total` pesanan berstatus `lunas`, `diproses`, `dikirim`, `selesai`.

---

## Aturan bisnis

| Aturan | Implementasi |
|---|---|
| PO dianggap **dibuka** jika periode aktif **dan** waktu sekarang di antara tanggal buka & tutup | `PoPeriod::isOpen()` |
| Hanya satu periode aktif | `PoPeriod::activate()` menonaktifkan periode lain dalam satu transaksi |
| **Kuota** dihitung dalam **porsi**, tidak termasuk pesanan dibatalkan | `PoPeriod::porsiTerpakai()` |
| Cek kuota & nomor urut kode aman saat ada checkout bersamaan | `OrderService` memakai transaksi + `lockForUpdate()` |
| **Ongkir**: gratis ≤ 2 km, lalu Rp5.000/km (dibulatkan ke atas), maks. 10 km | `ShippingService` (rumus Haversine). Contoh: 1,5 km → gratis · 2,3 km → Rp5.000 · 3,8 km → Rp10.000 |
| Harga & ongkir selalu dihitung ulang di server | Nilai dari browser tidak dipercaya; keranjang di session hanya menyimpan `menu_id → jumlah` |

---

## Keamanan

- **Password admin di-hash** (bcrypt) melalui cast `hashed` di model `User`.
- **CSRF** aktif di semua form (`@csrf`).
- **Validasi semua input** dengan Form Request ([`app/Http/Requests`](app/Http/Requests)) dan pesan error berbahasa Indonesia ([`lang/id/validation.php`](lang/id/validation.php)).
- **Tidak ada kredensial di kode** — database & akun admin dibaca dari `.env`; tersedia [`.env.example`](.env.example).
- **Route admin dilindungi middleware `auth`**; tidak ada halaman register.
- **Rate limiting**: login admin maks. 5 percobaan gagal/menit, checkout & cek status 10 request/menit.
- **Signed URL** untuk halaman pembayaran & tombol "Sudah Bayar" — link tidak bisa ditebak hanya dari kode pesanan.
- **Cek status** cukup dengan no. HP (dibatasi 10 pencarian/menit); halaman ini sengaja **tidak menampilkan alamat dan nama lengkap**, karena siapa pun yang tahu nomor HP bisa membukanya.
- **Upload foto** dibatasi tipe gambar (JPG/PNG/WEBP) dan ukuran 2 MB.
- Session dibuat ulang setelah login (mencegah *session fixation*).

---

## Struktur folder

```
app/
├── Enums/                  OrderStatus (alur & label status), OrderMethod
├── Exceptions/             CheckoutException (pesan aturan bisnis untuk pembeli)
├── Http/
│   ├── Controllers/        Home, Cart, Checkout, Payment, OrderStatus
│   │   ├── Admin/          Dashboard, Order, Menu, PoPeriod
│   │   └── Auth/           LoginController (login/logout admin)
│   └── Requests/           CheckoutRequest, CekStatusRequest, MenuRequest, PoPeriodRequest
├── Models/                 Menu, PoPeriod, Order, OrderItem, User
├── Services/               CartService, ShippingService, OrderService
├── Support/Phone.php       normalisasi no. HP (+62 / 62 / 08 → 08…)
└── helpers.php             rupiah(15000) → "Rp15.000"
config/pist.php             lokasi toko, aturan ongkir, akun admin (dari .env)
database/
├── migrations/             menus, po_periods, orders, order_items, kategori menu
└── seeders/                AdminSeeder, MenuSeeder (+ images/), PoPeriodSeeder
resources/
├── css/app.css             tema warna pistachio & komponen (card, btn, field, sticker)
├── js/app.js               dialog konfirmasi & anti double-submit
├── js/checkout.js          peta Leaflet + pratinjau ongkir
└── views/
    ├── layouts/            app (pembeli), admin
    ├── shop/               home, cart, checkout, payment, status
    ├── admin/              dashboard, orders/, menus/, periods/
    ├── auth/login.blade.php
    └── errors/             403, 404, 419, 429, 500, 503
routes/web.php              semua route
tests/Feature/              ShopTest, AdminTest, ShippingServiceTest, MenuSeederTest
```

---

## Daftar route

**Pembeli**

| Method | URL | Fungsi |
|---|---|---|
| GET | `/` | Beranda |
| GET | `/keranjang` | Lihat keranjang |
| POST / PATCH / DELETE | `/keranjang/{menu}` | Tambah / ubah jumlah / hapus item |
| GET / POST | `/checkout` | Form checkout / simpan pesanan |
| GET | `/pesanan/{kode}/bayar` | Halaman QRIS simulasi *(signed URL)* |
| POST | `/pesanan/{kode}/sudah-bayar` | Tombol "Sudah Bayar" *(signed URL)* |
| GET / POST | `/cek-pesanan` | Form & hasil cek status |

**Admin** (semua wajib login kecuali halaman login)

| Method | URL | Fungsi |
|---|---|---|
| GET / POST | `/admin/login` | Login |
| POST | `/admin/logout` | Logout |
| GET | `/admin` | Dashboard |
| GET | `/admin/pesanan`, `/admin/pesanan/{kode}` | Daftar & detail pesanan |
| PATCH | `/admin/pesanan/{kode}/status` | Ubah status |
| resource | `/admin/menu` | CRUD menu (+ `PATCH /admin/menu/{id}/toggle`) |
| resource | `/admin/periode` | CRUD periode PO (+ `PATCH /admin/periode/{id}/toggle`) |

Daftar lengkap: `php artisan route:list --except-vendor`.

---

## Pengujian otomatis

```bash
php artisan test
```

**66 test / 217 assertion** memakai database SQLite in-memory (tidak menyentuh database MySQL), meliputi:

- checkout berhasil, kode berurutan, harga satuan tersimpan, kuota penuh, pesanan batal tidak memakai kuota, PO tutup, validasi no. HP;
- ongkir (gratis ≤ 2 km, berbayar, di luar jangkauan) dan rumus jarak;
- halaman bayar wajib signed URL, tombol "Sudah Bayar", pop-up terima kasih, klik ganda;
- login admin, rate limit, dashboard & rekap produksi, transisi status, upload foto, CRUD menu & periode;
- seeder menu (6 menu + foto, tidak menimpa foto upload admin).

---

## Keterbatasan

- **Pembayaran hanya simulasi.** Tidak ada payment gateway; admin memverifikasi secara manual.
- **Jarak ongkir memakai garis lurus** (rumus Haversine), bukan rute jalan. Rute jalan sungguhan membutuhkan API berbayar seperti Google Maps.
- Koordinat Telkom University di `.env` adalah perkiraan; sesuaikan bila perlu.
- Tombol **"Gunakan lokasi saya"** (GPS) hanya bekerja di `localhost` atau HTTPS.
- Tidak ada notifikasi otomatis (email/WhatsApp) ke pembeli; admin bisa menghubungi lewat tombol WhatsApp di detail pesanan.

---

## Deploy ke VPS

Panduan lengkap untuk Ubuntu (Nginx, PHP-FPM, MySQL, SSL, firewall) ada di **[DEPLOY.md](DEPLOY.md)**.

---

## Aplikasi Android (APK)

Folder [`mobile-app/`](mobile-app) berisi aplikasi Android berbasis **Capacitor 9** yang membuka `https://pistco.dzakyproject.cloud` dalam tampilan layar penuh, lengkap dengan ikon & splash screen PIST & CO, izin lokasi (tombol GPS di checkout), upload foto untuk admin, dan halaman *offline* bila tidak ada internet. Semua fitur sama dengan versi web karena memakai server yang sama.

**Install di HP:** salin file `PISTCO-v1.0.apk` ke HP → buka → izinkan *"Install dari sumber tidak dikenal"* bila diminta → Install.

**Build ulang APK** (butuh JDK 21 dan Android SDK):

```powershell
cd mobile-app
npm install
powershell -ExecutionPolicy Bypass -File .\build-apk.ps1   # hasil: mobile-app\dist\PISTCO-v<versi>.apk
```

- Ikon & splash dibuat dari [`mobile-app/scripts/make-assets.mjs`](mobile-app/scripts/make-assets.mjs) → `node scripts/make-assets.mjs && npm run assets`.
- APK ditandatangani dengan kunci di `mobile-app/keystore/` (**tidak** ikut Git). **Simpan cadangan folder itu** — update aplikasi berikutnya wajib memakai kunci yang sama.
- Saat merilis versi baru, naikkan `versionCode` & `versionName` di `mobile-app/android/app/build.gradle`.
