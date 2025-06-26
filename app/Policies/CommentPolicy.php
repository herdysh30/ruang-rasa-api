<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Comment;
use Illuminate\Auth\Access\Response; // Import ini

class CommentPolicy
{
    /**
     * Metode ini akan dijalankan sebelum method lain di policy.
     * Ideal untuk memberikan akses penuh kepada admin/moderator.
     */
    public function before(User $user, string $ability): ?bool
    {
        // Jika user adalah admin, izinkan semua aksi
        if ($user->isAdmin()) {
            return true;
        }

        // Jika bukan admin, lanjutkan ke method policy yang spesifik
        return null;
    }

    /**
     * Determine whether the user can update the comment.
     */
    public function update(User $user, Comment $comment): Response
    {
        // User bisa update komentar jika dia pemiliknya
        return $user->id === $comment->user_id
            ? Response::allow()
            : Response::deny('Anda tidak memiliki izin untuk mengubah komentar ini.');
    }

    /**
     * Determine whether the user can delete the comment.
     */
    public function delete(User $user, Comment $comment): Response
    {
        // User bisa menghapus komentar jika dia pemiliknya
        return $user->id === $comment->user_id
            ? Response::allow()
            : Response::deny('Anda tidak memiliki izin untuk menghapus komentar ini.');
    }

}
