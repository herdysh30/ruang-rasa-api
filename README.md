<p align="center">
  <!-- Ganti dengan URL logo yang sudah kalian buat dan upload -->
  <img src="https://placehold.co/500x250/E8E2E2/4D4C7D?text=Logo+Ruang+Rasa" alt="Logo Ruang Rasa" width="400"/>
</p>

<h1 align="center">⚙️ Backend: Ruang Rasa</h1>

<p align="center">
  <strong>API Service yang menjadi tulang punggung untuk aplikasi "Ruang Rasa".</strong>
  <br />
  <em>Menjaga keamanan, mengelola data, dan memastikan semua berjalan lancar di balik layar.</em>
</p>

<div align="center">

![Status Proyek](https://img.shields.io/badge/status-in%20development-yellow)
[![Lisensi](https://img.shields.io/badge/license-MIT-blue)](/LICENSE.md)

</div>

---

### **📜 Daftar Isi**

1. [Fungsi Utama API](#-fungsi-utama-api)
2. [🛡️ Lapisan Keamanan](#-lapisan-keamanan)
3. [🛠️ Tumpukan Teknologi (Tech Stack)](#-tumpukan-teknologi-tech-stack)
4. [🚀 Cara Menjalankan Proyek](#-cara-menjalankan-proyek)
5. [🧑‍💻 Tim Pengembang](#-tim-pengembang)

### ✨ Fungsi Utama API

API ini bertanggung jawab untuk:

-   ✅ Mengelola operasi CRUD untuk Jurnal, Komentar, dan Artikel.
-   ✅ Menangani logika untuk fitur "Relate" (suka).
-   ✅ Memproses dan memvalidasi permintaan dari sisi frontend.

### 🛡️ Lapisan Keamanan

Keamanan adalah prioritas. Kami mengimplementasikan beberapa lapisan perlindungan:

-   **🔐 Validasi & Sanitasi Input:** Membersihkan semua data yang masuk untuk mencegah injeksi kode (XSS).
-   **⏱️ Rate Limiting:** Mencegah spam dan serangan _flooding_ dengan membatasi frekuensi permintaan.
-   **🚨 Sistem Pelaporan:** Menyediakan endpoint untuk moderasi konten berbasis komunitas.

### 🛠️ Tumpukan Teknologi (Tech Stack)

Dibangun di atas fondasi yang kokoh dan teruji di industri.

![Laravel](https://img.shields.io/badge/Laravel-FF2D20?style=for-the-badge&logo=laravel&logoColor=white)
![PHP](https://img.shields.io/badge/PHP-777BB4?style=for-the-badge&logo=php&logoColor=white)
![SQLite](https://img.shields.io/badge/SQLite-003B57?style=for-the-badge&logo=sqlite&logoColor=white)

### 🚀 Cara Menjalankan Proyek

<details>
  <summary>Klik di sini untuk melihat panduan instalasi lokal.</summary>

**1. Clone Repository**

```bash
git clone https://github.com/aldiipratama/ruang-rasa-api.git
cd ruang-rasa-api
```

**2. Instal Dependencies (Composer)**

```bash
composer install
```

**3. Konfigurasi Environment Variable**
Salin file .env.example menjadi .env.

```bash
cp .env.example .env
```

**4. Generate Application Key**

```bash
php artisan key:generate
```

**5. Jalankan Migrasi Database**

```bash
php artisan migrate
```

**6. Jalankan Server Development**

```bash
php artisan serve
```

API Anda sekarang berjalan di http://127.0.0.1:8000.

Jika API sudah berjalan di lokal, silahkan clone Ruang Rasa Frontend nya [disini](https://github.com/aldiipratama/ruang-rasa.git)

</details>
<br />

### 🧑‍💻 Tim Pengembang

| Peran                      | Nama                                                            | gambar                                                        |
| -------------------------- | --------------------------------------------------------------- | ------------------------------------------------------------- |
| Project Lead, Frontend, QA | [Muhamad Rinaldi Agus Pratama](https://github.com/aldiipratama) | <img src="https://github.com/aldiipratama.png" width="100" /> |
| UI/UX & Content Manager    | [Candra Kirana](https://github.com/chandafa)                    | <img src="https://github.com/chandafa.png" width="100" />     |
| Backend Developer          | [Herdy Sya'banul Hakim](https://github.com/HerdySH30)           | <img src="https://github.com/HerdySH30.png" width="100" />    |
| Database & Content Manager | [Dicky Dwi Dermawan](https://github.com/DickyDD6)               | <img src="https://github.com/DickyDD6.png" width="100" />     |
