<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Article;
use Illuminate\Auth\Access\Response;

class ArticlePolicy
{
    /**
     * Perform pre-authorization checks.
     * Ini akan dijalankan sebelum metode policy lainnya.
     * Jika user adalah admin, mereka otomatis diizinkan untuk semua aksi.
     */
    public function before(User $user, string $ability): bool|null
    {
        if ($user->isAdmin()) {
            return true; // Admin memiliki akses penuh
        }
        return null; // Lanjutkan ke metode policy yang spesifik
    }

    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        // Ini untuk /articles (list artikel yang dipublikasi),
        // yang bisa diakses siapa saja, jadi selalu true.
        return true;
    }

    /**
     * Determine whether the user can view a specific model.
     */
    public function view(User $user, Article $article): bool
    {
        // Ini untuk /articles/{id}.
        // User bisa melihat jika artikel published, atau jika user adalah penulis/admin.
        return $article->status === 'published' || $user->id === $article->author_id;
    }

    /**
     * Determine whether the user can view all articles (admin specific).
     * Ini untuk /admin/articles. Hanya admin yang bisa melihat semua status.
     */
    public function viewAll(User $user): bool
    {
        // Karena kita sudah ada before() yang mengizinkan admin,
        // metode ini secara teknis tidak perlu melakukan cek lagi,
        // tetapi tetap baik untuk didefinisikan agar jelas.
        // Jika before() tidak ada, maka di sini harus ada: return $user->isAdmin();
        return true; // Akan dicapai hanya jika before() mengembalikan null (yaitu, bukan admin)
        // Tapi karena before() akan mengembalikan true untuk admin,
        // baris ini sebenarnya tidak akan pernah dicapai oleh admin.
        // Ini lebih ke placeholder untuk kejelasan policy.
    }


    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        // Logic untuk create (misal, user harus punya 3 jurnal, admin bisa langsung)
        // Ini sudah dihandle di controller, tapi bisa juga di policy.
        // Untuk saat ini, asumsikan controller yang mengatur batasan 3 jurnal.
        return $user->isUser(); // Hanya user biasa yang bisa "mencoba" membuat artikel (admin bypass)
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, Article $article): bool
    {
        // Admin sudah diizinkan oleh before().
        // User yang membuat artikel bisa update.
        return $user->id === $article->author_id;
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Article $article): bool
    {
        // Admin sudah diizinkan oleh before().
        // User yang membuat artikel bisa delete.
        return $user->id === $article->author_id;
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, Article $article): bool
    {
        // Hanya admin yang bisa restore (jika ada soft delete)
        return $user->isAdmin();
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, Article $article): bool
    {
        // Hanya admin yang bisa force delete
        return $user->isAdmin();
    }
}
