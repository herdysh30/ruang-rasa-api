<h1 align="center">⚙️ Backend: Ruang Rasa API</h1>

<p align="center">
  <strong>REST API Service (Laravel 12) yang menjadi tulang punggung untuk aplikasi papan jurnal anonim mahasiswa "Ruang Rasa".</strong>
  <br />
  <em>Dibangun sebagai proyek kompetisi tim — saya berperan sebagai Backend Developer.</em>
</p>

<div align="center">

![Status Proyek](https://img.shields.io/badge/status-archived%20(competition)-blue)
[![Lisensi](https://img.shields.io/badge/license-MIT-blue)](/LICENSE)
![Laravel](https://img.shields.io/badge/Laravel-12-FF2D20?logo=laravel&logoColor=white)
![PHP](https://img.shields.io/badge/PHP-8.2+-777BB4?logo=php&logoColor=white)

</div>

---

### **📜 Daftar Isi**

1. [Fungsi Utama API](#-fungsi-utama-api)
2. [🛡️ Lapisan Keamanan](#-lapisan-keamanan)
3. [🛠️ Tumpukan Teknologi (Tech Stack)](#-tumpukan-teknologi-tech-stack)
4. [🚀 Cara Menjalankan Proyek](#-cara-menjalankan-proyek)
5. [📖 Dokumentasi API (Swagger)](#-dokumentasi-api-swagger)
6. [🧑‍💻 Tim Pengembang](#-tim-pengembang)

### ✨ Fungsi Utama API

API ini bertanggung jawab untuk:

-   ✅ **Jurnal Anonim & Terautentikasi:** Posting dan akses jurnal secara anonim maupun menggunakan akun terdaftar melalui middleware `OptionalSanctumAuth`.
-   ✅ **Interaksi Polymorphic (Relate & Komentar):** Sistem *like/relate* dan komentar bersarang (*nested replies*) yang mendukung lintas entitas (`Journal` dan `Article`).
-   ✅ **Repost, Share & Artikel:** Mendukung fitur repost jurnal, pencatatan share, serta pengelolaan artikel dengan alur persetujuan status oleh admin.
-   ✅ **Moderasi & Pelaporan Admin:** Endpoint laporan konten (*report*) dari pengguna serta moderasi admin (`pull` jurnal bermasalah, update status artikel).
-   ✅ **Manajemen Akun:** Registrasi, login/logout, update profil, ubah password, dan generator username acak.

### 🛡️ Lapisan Keamanan

Keamanan adalah prioritas. API ini mengimplementasikan beberapa lapisan perlindungan:

-   **🔑 Autentikasi & Otorisasi:** Menggunakan **Laravel Sanctum** (Bearer Token), middleware role admin (`CheckUserRole`), serta **Laravel Policies** (`JournalPolicy`, `ArticlePolicy`, `CommentPolicy`, `UserPolicy`).
-   **🔐 Validasi & Sanitasi Input:** Membersihkan input HTML menggunakan `mews/purifier` untuk mencegah serangan XSS serta validasi upload gambar.
-   **⏱️ Rate Limiting:** Membatasi frekuensi permintaan per fitur (`post-journal`, `post-comment`, `post-article`) untuk mencegah spam dan *flooding*.
-   **🚨 Sistem Pelaporan:** Menyediakan endpoint pelaporan jurnal dan komentar untuk moderasi konten berbasis komunitas.

### 🛠️ Tumpukan Teknologi (Tech Stack)

![Laravel](https://img.shields.io/badge/Laravel-FF2D20?style=for-the-badge&logo=laravel&logoColor=white)
![PHP](https://img.shields.io/badge/PHP-777BB4?style=for-the-badge&logo=php&logoColor=white)
![Sanctum](https://img.shields.io/badge/Laravel_Sanctum-FF2D20?style=for-the-badge&logo=laravel&logoColor=white)
![Swagger](https://img.shields.io/badge/Swagger-85EA2D?style=for-the-badge&logo=swagger&logoColor=black)
![SQLite](https://img.shields.io/badge/SQLite-003B57?style=for-the-badge&logo=sqlite&logoColor=white)

### 🚀 Cara Menjalankan Proyek

<details>
  <summary>Klik di sini untuk melihat panduan instalasi lokal.</summary>

**1. Clone Repository**

```bash
git clone https://github.com/herdysh30/ruang-rasa-api.git
cd ruang-rasa-api
```

**2. Instal Dependencies (Composer)**

```bash
composer install
```

**3. Konfigurasi Environment Variable**
Salin file `.env.example` menjadi `.env`.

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

**6. (Opsional) Generate Dokumentasi Swagger**

```bash
php artisan l5-swagger:generate
```

**7. Jalankan Server Development**

```bash
php artisan serve
```

API berjalan di `http://127.0.0.1:8000`.

Repository Frontend Ruang Rasa tersedia di [aldiipratama/ruang-rasa](https://github.com/aldiipratama/ruang-rasa).

</details>

### 📖 Dokumentasi API (Swagger & Teknis)

* Dokumentasi teknis lengkap (arsitektur, skema database, rate limiting, dan tabel endpoint) tersedia di [DOCS.md](/DOCS.md).
* Dokumentasi interaktif OpenAPI/Swagger tersedia secara lokal setelah server berjalan di:

```text
http://127.0.0.1:8000/api/documentation
```

### 🧑‍💻 Tim Pengembang

| Peran                      | Nama                                                            | gambar                                                        |
| -------------------------- | --------------------------------------------------------------- | ------------------------------------------------------------- |
| Project Lead, Frontend, QA | [Muhamad Rinaldi Agus Pratama](https://github.com/aldiipratama) | <img src="https://github.com/aldiipratama.png" width="100" /> |
| UI/UX & Content Manager    | [Candra Kirana](https://github.com/chandafa)                    | <img src="https://github.com/chandafa.png" width="100" />     |
| Backend Developer          | [Herdy Sya'banul Hakim](https://github.com/HerdySH30)           | <img src="https://github.com/HerdySH30.png" width="100" />    |
| Database & Content Manager | [Dicky Dwi Dermawan](https://github.com/DickyDD6)               | <img src="https://github.com/DickyDD6.png" width="100" />     |
