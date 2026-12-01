# Dokumentasi Teknis — Ruang Rasa API

Dokumentasi arsitektur, skema database, keamanan, dan daftar endpoint untuk **Ruang Rasa API** (Backend REST API berbasis Laravel 12).

---

## 1. Ringkasan Arsitektur

Ruang Rasa API dirancang sebagai backend *stateless* untuk aplikasi papan jurnal anonim mahasiswa dengan struktur standar Laravel:

```text
app/
├── Http/
│   ├── Controllers/          # Controller per resource (Auth, Journal, Article, Comment, Related, Repost, Share)
│   └── Middleware/
│       ├── OptionalSanctumAuth.php   # Autentikasi opsional (mendukung akses anonim & user login)
│       └── CheckUserRole.php         # Guard role untuk endpoint admin
├── Models/                   # Eloquent models (User, Journal, Article, Comment, Related, Repost, Share, Report)
├── Policies/                 # Authorization policies (Journal, Article, Comment, User)
└── Providers/
    └── AppServiceProvider.php # Registrasi Gate Policies & Rate Limiter
routes/
└── api.php                   # Definisi seluruh endpoint API (/api/*)
database/
└── migrations/               # Skema tabel & relasi polymorphic
```

---

## 2. Skema Database & Relasi

Berdasarkan migrasi di `database/migrations/`, entitas utama meliputi:

* **`users`**: Menyimpan akun pengguna, `role` (`user` / `admin`), dan `username_change_count`.
* **`journals`**: Menyimpan entri jurnal dengan dukungan posting terautentikasi (`user_id`) maupun anonim (`anonymous_username`, `anonymous_avatar_url`), kategori, konten, dan lampiran gambar.
* **`articles`**: Menyimpan artikel edukasi/informasi beserta status moderasi, `related_count`, dan `comment_count`.
* **`comments`** *(Polymorphic)*: Mendukung komentar dan balasan (*nested replies*) lintas entitas (`Journal` dan `Article`).
* **`related`** *(Polymorphic)*: Menyimpan aksi *like/relate* pengguna lintas entitas (`Journal` dan `Article`).
* **`reposts` & `shares`**: Mencatat aktivitas repost oleh pengguna terdaftar dan pencatatan share jurnal.
* **`reports`**: Menyimpan laporan konten bermasalah (jurnal atau komentar) untuk ditinjau admin.
* **`personal_access_tokens`**: Token autentikasi Laravel Sanctum.

---

## 3. Autentikasi, Otorisasi & Keamanan

### Autentikasi & Middleware
* **Laravel Sanctum (`auth:sanctum`)**: Menggunakan Bearer Token untuk endpoint privat (profil, edit/hapus konten, like, komentar, repost, buat artikel).
* **Optional Auth (`optional_auth` / `OptionalSanctumAuth`)**: Dipakai pada `GET /api/journals`, `GET /api/journals/{id}`, dan `POST /api/journals` agar pengguna dapat membaca atau membuat jurnal secara **anonim** maupun **terautentikasi**.
* **Role Guard (`role:admin` / `CheckUserRole`)**: Membatasi akses endpoint moderasi khusus admin.

### Policies & Sanitasi
* **Policies**: `JournalPolicy`, `ArticlePolicy`, `CommentPolicy`, dan `UserPolicy` didaftarkan di `AppServiceProvider` untuk memverifikasi kepemilikan resource saat update/delete.
* **Sanitasi XSS**: Menggunakan `mews/purifier` untuk membersihkan input HTML sebelum disimpan.

### Rate Limiting
Dikonfigurasi di `AppServiceProvider`:
* `api`: **60 permintaan / menit** (per user ID atau IP)
* `post-journal`: **5 permintaan / menit**
* `post-comment`: **10 permintaan / menit**
* `post-article`: **3 permintaan / menit**

---

## 4. Daftar Endpoint API (`/api`)

### Status & Autentikasi
| Method | Endpoint | Middleware | Deskripsi |
| :--- | :--- | :--- | :--- |
| `GET` | `/api/status` | - | Cek status kesehatan API |
| `POST` | `/api/register` | - | Registrasi akun baru |
| `POST` | `/api/login` | - | Login dan generate Sanctum token |
| `POST` | `/api/logout` | `auth:sanctum` | Logout & cabut token |
| `GET` | `/api/user` | `auth:sanctum` | Ambil data user yang sedang login |
| `PUT` | `/api/user/profile` | `auth:sanctum` | Update profil pengguna |
| `POST` | `/api/user/generate-username` | `auth:sanctum` | Generate username acak baru |
| `PUT` | `/api/user/password` | `auth:sanctum` | Ubah password |

### Journals
| Method | Endpoint | Middleware | Deskripsi |
| :--- | :--- | :--- | :--- |
| `GET` | `/api/journals` | `optional_auth` | Daftar seluruh jurnal |
| `GET` | `/api/journals/{id}` | `optional_auth` | Detail jurnal |
| `POST` | `/api/journals` | `optional_auth`, `throttle:post-journal` | Buat jurnal (anonim atau login) |
| `GET` | `/api/journals/filter` | - | Filter jurnal berdasarkan kategori |
| `GET` | `/api/journals/categories` | - | Daftar kategori jurnal |
| `PUT/PATCH/DELETE` | `/api/journals/{journal}` | `auth:sanctum` | Update / hapus jurnal (pemilik via Policy) |
| `POST` | `/api/journals/{id}/report` | - | Laporkan jurnal |
| `GET` | `/api/journals/{id}/reports` | - | Lihat laporan pada jurnal |
| `POST` | `/api/journals/{id}/share` | - | Catat aksi share jurnal |

### Comments, Related (Like) & Reposts
| Method | Endpoint | Middleware | Deskripsi |
| :--- | :--- | :--- | :--- |
| `GET` | `/api/comments/{id}` | - | Detail komentar |
| `GET` | `/api/comments/{id}/replies` | - | Daftar balasan komentar |
| `POST` | `/api/comments/{id}/report` | - | Laporkan komentar |
| `POST` | `/api/{commentableType}/{id}/comments` | `auth:sanctum`, `throttle:post-comment` | Tambah komentar (polymorphic) |
| `PUT` | `/api/comments/{id}` | `auth:sanctum` | Update komentar |
| `DELETE` | `/api/comments/{id}` | `auth:sanctum` | Hapus komentar |
| `POST` | `/api/{likableType}/{id}/toggle-like` | `auth:sanctum` | Toggle like/relate (polymorphic) |
| `GET` | `/api/users/{userId}/liked-journals` | `auth:sanctum` | Daftar jurnal yang di-like user |
| `GET` | `/api/journals/{journalId}/likers` | `auth:sanctum` | Daftar user yang me-like jurnal |
| `POST` | `/api/journals/{id}/toggle-repost` | `auth:sanctum` | Toggle repost jurnal |
| `GET` | `/api/users/{userId}/reposted-journals` | `auth:sanctum` | Daftar jurnal yang di-repost user |
| `GET` | `/api/journals/{journalId}/reposters` | `auth:sanctum` | Daftar user yang me-repost jurnal |

### Articles
| Method | Endpoint | Middleware | Deskripsi |
| :--- | :--- | :--- | :--- |
| `GET` | `/api/articles` | - | Daftar artikel publik |
| `GET` | `/api/articles/{id}` | - | Detail artikel |
| `GET` | `/api/articles/categories` | - | Daftar kategori artikel |
| `GET` | `/api/articles/filter` | - | Filter artikel berdasarkan kategori |
| `POST` | `/api/articles` | `auth:sanctum`, `throttle:post-article` | Buat artikel baru |
| `PUT/PATCH/DELETE` | `/api/articles/{article}` | `auth:sanctum` | Update / hapus artikel |

### Admin Moderation
| Method | Endpoint | Middleware | Deskripsi |
| :--- | :--- | :--- | :--- |
| `GET` | `/api/reports` | `auth:sanctum`, `role:admin` | Lihat seluruh laporan masuk |
| `PUT` | `/api/journals/{id}/pull` | `auth:sanctum`, `role:admin` | Tarik (*pull*) jurnal bermasalah |
| `GET` | `/api/reposts` | `auth:sanctum`, `role:admin` | Lihat seluruh data repost |
| `GET` | `/api/admin/articles` | `auth:sanctum`, `role:admin` | Daftar artikel untuk moderasi admin |
| `PUT` | `/api/articles/{id}/status` | `auth:sanctum`, `role:admin` | Ubah status persetujuan artikel |

---

## 5. Dokumentasi Interaktif (Swagger / OpenAPI)

Dokumentasi skema request/response dan uji coba endpoint tersedia melalui `darkaonline/l5-swagger`:

```bash
php artisan l5-swagger:generate
php artisan serve
```

Buka di browser: `http://127.0.0.1:8000/api/documentation`
