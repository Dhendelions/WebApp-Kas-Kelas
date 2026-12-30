# Kas Kita

<p align="center">
  <img src="public/images/logo.png" alt="Kas Kita Logo" width="110">
</p>

<h3 align="center">Ruang obrolan grup dan pencatatan kas kelas yang transparan.</h3>

<p align="center">
  Aplikasi berbasis web untuk membantu pengelolaan keuangan kelas menjadi lebih mudah, terstruktur, dan transparan.
</p>

<p align="center">
  <img src="https://img.shields.io/badge/Status-Development-blue?style=for-the-badge" alt="Development">
  <img src="https://img.shields.io/badge/Version-1.0-green?style=for-the-badge" alt="Version">
  <img src="https://img.shields.io/badge/Platform-Web%20App-orange?style=for-the-badge" alt="Platform">
</p>

---

## 📖 Tentang Kas Kita

**Kas Kita** merupakan aplikasi pengelolaan kas kelas berbasis web yang dirancang untuk mempermudah proses pencatatan, pemantauan, dan pelaporan keuangan kelas.

Aplikasi ini mengintegrasikan pencatatan keuangan dengan komunikasi antaranggota kelas dalam satu platform. Dengan demikian, setiap aktivitas keuangan dapat dikelola secara lebih sistematis dan informasi keuangan dapat diakses secara transparan oleh anggota yang memiliki akses.

Kas Kita dikembangkan dengan pendekatan **Human-Centered Design**, yaitu mengutamakan kebutuhan, kenyamanan, dan kemudahan pengguna dalam menggunakan aplikasi.

## ✨ Fitur Utama

| Fitur | Deskripsi |
|---|---|
| 💬 Chat Grup | Sarana komunikasi dan diskusi antaranggota kelas dalam satu ruang percakapan. |
| 📊 Laporan Keuangan | Menampilkan ringkasan kondisi keuangan kelas, termasuk pemasukan, pengeluaran, dan saldo. |
| 💰 Pencatatan Kas | Memudahkan pengelola dalam mencatat aktivitas pemasukan dan pengeluaran kas. |
| 🧾 Pencatatan Transaksi | Menyediakan formulir pencatatan transaksi agar setiap aktivitas keuangan terdokumentasi. |
| 🌐 Komunitas | Menjadi ruang interaksi dan keterhubungan antaranggota dalam lingkungan aplikasi. |
| 📋 Log Aktivitas | Menampilkan riwayat aktivitas untuk membantu pemantauan perubahan dan pengelolaan data. |

## 👥 Hak Akses Pengguna

Kas Kita memiliki dua jenis peran pengguna:

**1. Admin**
- Mengelola informasi grup kelas.
- Mengelola pencatatan keuangan.
- Melakukan pengelolaan transaksi.
- Mengakses fitur administrasi sesuai kewenangan.
- Memantau aktivitas dalam grup.

**2. Member**
- Melihat laporan keuangan kelas.
- Melihat informasi pencatatan kas.
- Menggunakan fitur komunikasi grup.
- Mengakses informasi sesuai hak akses anggota.

## 🛠️ Teknologi

Kas Kita dikembangkan menggunakan teknologi web modern dengan fokus pada performa, kemudahan pemeliharaan, dan pengalaman pengguna.

- **Backend:** Laravel
- **Frontend:** Blade
- **Styling:** Tailwind CSS
- **Interaktivitas:** Livewire dan Alpine.js
- **Database:** MySQL
- **Platform:** Progressive Web App (PWA)

## 🎨 Prinsip Pengembangan

Pengembangan Kas Kita mengacu pada beberapa prinsip utama:

- **Transparency:** Mendorong keterbukaan informasi keuangan kelas.
- **Accessibility:** Memudahkan pengguna mengakses informasi melalui perangkat yang berbeda.
- **Usability:** Mengutamakan antarmuka yang sederhana dan mudah dipahami.
- **Accountability:** Mendukung pencatatan aktivitas keuangan yang terstruktur.
- **Human-Centered:** Mengutamakan kebutuhan dan pengalaman pengguna.

## 🚀 Instalasi dan Menjalankan Project

Pastikan perangkat telah memiliki:

- PHP sesuai versi Laravel yang digunakan.
- Composer.
- Node.js dan NPM.
- MySQL.
- Git.

**1. Clone repository**

```bash
git clone https://github.com/USERNAME/REPOSITORY.git
```

**2. Masuk ke direktori project**

```bash
cd nama-project
```

**3. Install dependencies**

```bash
composer install
npm install
```

**4. Buat file environment**

```bash
cp .env.example .env
```

**5. Generate application key**

```bash
php artisan key:generate
```

**6. Konfigurasikan database**

Sesuaikan konfigurasi database pada file `.env`:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=kas_kita
DB_USERNAME=root
DB_PASSWORD=
```

**7. Jalankan migrasi database**

```bash
php artisan migrate
```

**8. Jalankan aplikasi**

Terminal pertama:

```bash
npm run dev
```

Terminal kedua:

```bash
php artisan serve
```

Aplikasi dapat diakses melalui:

```text
http://127.0.0.1:8000
```

## 📱 Platform

Kas Kita dirancang dengan pendekatan **Mobile First**, sehingga tampilan dan pengalaman pengguna dioptimalkan untuk perangkat mobile, sekaligus tetap mendukung penggunaan melalui desktop.

## 🔒 Keamanan dan Privasi

Kas Kita menerapkan pembagian hak akses berdasarkan peran pengguna untuk membantu menjaga keamanan informasi dan membatasi pengelolaan data sesuai kewenangan masing-masing.

Informasi akun dan data keuangan perlu dikelola secara bertanggung jawab.

## 📌 Status Pengembangan

Project ini dikembangkan sebagai bagian dari perancangan dan implementasi aplikasi pencatatan kas kelas berbasis web dengan pendekatan UI/UX Human-Centered Design.

**Versi:** 1.0

**Status:** Development

## 👨‍💻 Developer

Dikembangkan oleh:

**Crissencio Dheni**

Project: **Kas Kita**

---

<p align="center">
  <strong>Kas Kita — Kelola Bersama, Transparan Selamanya.</strong>
</p>
