# 🛍️ TokoKita — E-Commerce UMKM

\<p align="center">   \<strong>Platform E-Commerce untuk Mendukung Digitalisasi UMKM\</strong> \</p>

\<p align="center">   Laravel 10 • PHP 8.2 • MySQL • Tailwind CSS • Vite \</p>

---

## 📖 Tentang TokoKita

**TokoKita** merupakan aplikasi e-commerce berbasis web yang dikembangkan untuk membantu pelaku Usaha Mikro, Kecil, dan Menengah (UMKM) dalam mengelola toko serta memasarkan produk secara digital.

Aplikasi ini dirancang dengan sistem multi-role yang memberikan hak akses berbeda kepada Admin, Seller, dan Buyer sesuai kebutuhan masing-masing pengguna.

TokoKita dikembangkan menggunakan framework Laravel dengan struktur aplikasi yang modular, pengelolaan database terstruktur, serta penerapan sistem autentikasi dan otorisasi.

## ✨ Fitur Utama

- **Multi-Role Authentication** — Sistem autentikasi untuk Admin, Seller, dan Buyer.
- **Dashboard** — Dashboard berdasarkan peran pengguna.
- **Manajemen Kategori** — Pengelolaan kategori produk.
- **Manajemen Toko** — Pengelolaan informasi dan data toko.
- **Manajemen Produk** — Pengelolaan data produk.
- **Role Authorization** — Pembatasan akses menggunakan Middleware dan Policies.
- **User Management** — Pengelolaan akun dan status pengguna.
- **Feature Testing** — Pengujian fitur untuk memastikan sistem berjalan sesuai kebutuhan.

## 🛠️ Teknologi

| Teknologi      | Keterangan                 |
| -------------- | -------------------------- |
| PHP 8.2        | Bahasa pemrograman         |
| Laravel 10     | Backend framework          |
| MySQL          | Database                   |
| Tailwind CSS   | CSS framework              |
| Vite           | Asset bundler              |
| Laravel Breeze | Authentication             |
| PHPUnit        | Testing                    |
| Composer       | Dependency manager         |
| NPM            | JavaScript package manager |

## 📂 Struktur Proyek

```text
toko-umkm-app/
├── app/
│   ├── Http/
│   ├── Models/
│   └── Policies/
├── bootstrap/
├── config/
├── database/
│   ├── factories/
│   ├── migrations/
│   └── seeders/
├── docs/
│   └── database/
├── public/
├── resources/
│   ├── css/
│   ├── js/
│   └── views/
├── routes/
├── storage/
├── tests/
├── .env.example
├── artisan
├── composer.json
├── package.json
└── README.md
```

## ⚙️ Instalasi

### 1. Clone Repository

```bash
git clone https://github.com/ftr28/toko-umkm-app.git
```

### 2. Masuk ke Direktori

```bash
cd toko-umkm-app
```

### 3. Install Dependencies

```bash
composer install
npm install
```

### 4. Konfigurasi Environment

Salin `.env.example` menjadi `.env`.

```bash
cp .env.example .env
```

Sesuaikan konfigurasi database pada file `.env` dengan database lokal.

### 5. Generate Application Key

```bash
php artisan key:generate
```

### 6. Migrasi Database

```bash
php artisan migrate
```

### 7. Build Frontend Assets

```bash
npm run build
```

### 8. Jalankan Aplikasi

```bash
php artisan serve
```

Akses aplikasi melalui:

```text
http://127.0.0.1:8000
```

## 🧪 Pengujian Sistem

Untuk menjalankan seluruh pengujian:

```bash
php artisan test
```

Pengujian dilakukan untuk memeriksa fungsionalitas aplikasi, autentikasi, otorisasi, serta pengelolaan data.

## 👥 Kontributor

Proyek TokoKita dikembangkan secara kolaboratif oleh dua anggota.

| Kontributor | GitHub                             |
| ----------- | ---------------------------------- |
| Fathur      | [@ftr28](https://github.com/ftr28) |
| Anggota 2   | [Tambahkan username GitHub]        |

## 📌 Pengembangan

TokoKita dikembangkan secara bertahap dengan fokus pada pengembangan fitur, pengelolaan database, keamanan akses, dan peningkatan kualitas aplikasi.

---

\<p align="center">   \<strong>TokoKita\</strong>\<br>   \<i>Empowering UMKM Through Digital Commerce.\</i> \</p>
