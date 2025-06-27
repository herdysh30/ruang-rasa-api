<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Auth\Access\Response;

class UserPolicy
{
    /**
     * Determine whether the user can update the model.
     */
    public function update(User $currentUser, User $targetUser): Response
    {
        // Pengguna yang sedang login ($currentUser) hanya bisa mengupdate profilnya sendiri ($targetUser)
        return $currentUser->id === $targetUser->id
            ? Response::allow()
            : Response::deny('Anda tidak memiliki izin untuk mengubah profil pengguna ini.');
    }

    /**
     * Determine whether the user can generate a new username.
     * Ini adalah metode terpisah karena logikanya berbeda (batasan 1x gratis)
     */
    public function generateNewUsername(User $currentUser, User $targetUser): Response
    {
        // Pastikan pengguna yang mencoba generate username adalah dirinya sendiri
        if ($currentUser->id !== $targetUser->id) {
            return Response::deny('Anda tidak memiliki izin untuk mengubah profil pengguna lain.');
        }

        // Batasan 1x ganti username gratis
        $freeChangeLimit = 1;
        if ($targetUser->username_change_count >= $freeChangeLimit) {
            return Response::deny('Anda telah mencapai batas maksimal ganti username gratis. Fitur ini selanjutnya berbayar.');
        }

        return Response::allow();
    }
}
