<?php

namespace App\Policies;

use App\Models\Journal;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class JournalPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function before(User $user, string $ability): ?bool
    {
        if ($user->isAdmin()) {
            return true; 
        }
        return null;
    }


    public function update(User $user, Journal $journal): Response
    {
        return $user->id === $journal->user_id
            ? Response::allow()
            : Response::deny('Anda tidak memiliki izin untuk mengubah jurnal ini.');
    }

    public function delete(User $user, Journal $journal): Response
    {
        return $user->id === $journal->user_id
            ? Response::allow()
            : Response::deny('Anda tidak memiliki izin untuk menghapus jurnal ini.');
    }
}
