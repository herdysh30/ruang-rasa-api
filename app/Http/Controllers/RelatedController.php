<?php

namespace App\Http\Controllers;

use App\Models\Journal;
use App\Models\Related;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;
use OpenApi\Annotations as OA;

/**
 * @OA\Tag(
 * name="Interactions",
 * description="API Endpoints for User Interactions (Likes, Comments, Reposts, Shares)"
 * )
 */
class RelatedController extends Controller
{
    /**
     * @OA\Post(
     * path="/journals/{id}/toggle-like",
     * operationId="toggleJournalLike",
     * tags={"Interactions", "Journals"},
     * summary="Like or unlike a journal entry",
     * description="Allows a logged-in user to like or unlike a specific journal entry. Toggles the like status (increments/decrements related_count).",
     * security={{"bearerAuth": {}}}, 
     * @OA\Parameter(
     * name="id",
     * in="path",
     * required=true,
     * description="ID of the journal to like/unlike",
     * @OA\Schema(type="integer")
     * ),
     * @OA\Response(
     * response=200,
     * description="Journal unliked successfully",
     * @OA\JsonContent(
     * @OA\Property(property="message", type="string", example="Journal unliked successfully."),
     * @OA\Property(property="journal_id", type="integer", example=1),
     * @OA\Property(property="related_count", type="integer", example=9)
     * )
     * ),
     * @OA\Response(
     * response=201,
     * description="Journal liked successfully",
     * @OA\JsonContent(
     * @OA\Property(property="message", type="string", example="Journal liked successfully."),
     * @OA\Property(property="journal_id", type="integer", example=1),
     * @OA\Property(property="related_count", type="integer", example=10)
     * )
     * ),
     * @OA\Response(
     * response=401,
     * description="Unauthenticated",
     * @OA\JsonContent(
     * @OA\Property(property="message", type="string", example="Anda harus login untuk mengakses ini.")
     * )
     * ),
     * @OA\Response(
     * response=404,
     * description="Journal not found",
     * @OA\JsonContent(
     * @OA\Property(property="message", type="string", example="Journal not found.")
     * )
     * )
     * )
     */
    public function toggleLike(Request $request, $journalId)
    {
        // 1. Pastikan pengguna sudah login
        // (Middleware 'auth:sanctum' akan menangani ini, tapi check di sini untuk klarifikasi respons)
        if (!Auth::check()) {
            return response()->json(['message' => 'Unauthenticated.'], Response::HTTP_UNAUTHORIZED);
        }

        // 2. Cari jurnal berdasarkan ID
        $journal = Journal::find($journalId);

        if (!$journal) {
            return response()->json(['message' => 'Journal not found.'], Response::HTTP_NOT_FOUND);
        }

        $userId = Auth::id(); // Dapatkan ID user yang sedang login

        // 3. Cek apakah user sudah pernah like jurnal ini
        $existingLike = Related::where('journal_id', $journalId)
            ->where('user_id', $userId)
            ->first();

        if ($existingLike) {
            // Jika sudah ada like (berarti user ingin unlike)
            $existingLike->delete(); // Hapus entri like
            $journal->decrement('related_count'); // Kurangi counter
            $message = 'Journal unliked successfully.';
            $status = Response::HTTP_OK; // 200 OK
        } else {
            // Jika belum ada like (berarti user ingin like)
            Related::create([
                'journal_id' => $journalId,
                'user_id' => $userId,
            ]);
            $journal->increment('related_count'); // Tambah counter
            $message = 'Journal liked successfully.';
            $status = Response::HTTP_CREATED; // 201 Created untuk like baru
        }

        // 4. Update journal (penting untuk menyimpan related_count)
        $journal->save();

        return response()->json(['message' => $message, 'journal_id' => $journal->id, 'related_count' => $journal->related_count], $status);
    }

    /**
     * @OA\Get(
     * path="/users/{userId}/liked-journals",
     * operationId="getLikedJournalsByUser",
     * tags={"Interactions", "Users"},
     * summary="Get all journals liked by a specific user",
     * description="Retrieves a list of journal entries that a specific user has liked. Accessible by the user themselves or an admin.",
     * security={{"bearerAuth": {}}},
     * @OA\Parameter(name="userId", in="path", required=true, description="ID of the user", @OA\Schema(type="integer")),
     * @OA\Response(response=200, description="Successful operation", @OA\JsonContent(type="array", @OA\Items(ref="#/components/schemas/Journal"))),
     * @OA\Response(response=401, description="Unauthenticated"),
     * @OA\Response(response=403, description="Forbidden (not the user themselves or admin)"),
     * @OA\Response(response=404, description="User not found")
     * )
     */
    public function getLikedJournalsByUser($userId)
    {
        // Otorisasi: Hanya user itu sendiri atau admin yang bisa melihat
        // Ambil user yang login dan type-hint sebagai App\Models\User
        /** @var \App\Models\User $loggedInUser */ 
        $loggedInUser = Auth::user();

        // Pastikan user memang login sebelum memanggil method isAdmin()
        if (!$loggedInUser) {
            return response()->json(['message' => 'Unauthenticated.'], Response::HTTP_UNAUTHORIZED);
        }

        if ($loggedInUser->id != $userId && !$loggedInUser->isAdmin()) { 
            return response()->json(['message' => 'Forbidden: You are not authorized to view this user\'s liked journals.'], Response::HTTP_FORBIDDEN);
        }

        $user = User::find($userId);
        if (!$user) {
            return response()->json(['message' => 'User not found.'], Response::HTTP_NOT_FOUND);
        }

        $likedJournals = $user->related()->with('journal.user')->get()->map(function ($related) {
            return $related->journal;
        });

        return response()->json($likedJournals, Response::HTTP_OK);
    }

    /**
     * Get all users who liked a specific journal.
     *
     * @OA\Get(
     * path="/journals/{journalId}/likers",
     * operationId="getJournalLikers",
     * tags={"Interactions", "Journals"},
     * summary="Get all users who liked a specific journal",
     * description="Retrieves a list of users who liked a specific journal entry. Accessible by the journal owner or an admin.",
     * security={{"bearerAuth": {}}},
     * @OA\Parameter(name="journalId", in="path", required=true, description="ID of the journal", @OA\Schema(type="integer")),
     * @OA\Response(response=200, description="Successful operation", @OA\JsonContent(type="array", @OA\Items(ref="#/components/schemas/User"))),
     * @OA\Response(response=401, description="Unauthenticated"),
     * @OA\Response(response=403, description="Forbidden (not journal owner or admin)",
     * @OA\JsonContent(@OA\Property(property="message", type="string", example="Forbidden: You are not authorized to view likers for this journal."))
     * ),
     * @OA\Response(response=404, description="Journal not found",
     * @OA\JsonContent(@OA\Property(property="message", type="string", example="Journal not found."))
     * )
     * )
     */
    public function getJournalLikers($journalId)
    {
        /** @var \App\Models\User $loggedInUser */
        $loggedInUser = Auth::user();

        // 1. Pastikan user login
        if (!$loggedInUser) {
            return response()->json(['message' => 'Unauthenticated.'], Response::HTTP_UNAUTHORIZED);
        }

        // 2. Cari jurnal
        $journal = Journal::find($journalId);
        if (!$journal) {
            return response()->json(['message' => 'Journal not found.'], Response::HTTP_NOT_FOUND);
        }

        // 3. Otorisasi: Hanya admin ATAU pemilik jurnal yang bisa melihat
        if (!$loggedInUser->isAdmin() && $loggedInUser->id !== $journal->user_id) {
            return response()->json(['message' => 'Forbidden: You are not authorized to view likers for this journal.'], Response::HTTP_FORBIDDEN);
        }

        // 4. Ambil semua liker
        $likers = $journal->related()->with('user')->get()->map(function ($related) {
            return $related->user; // Hanya kembalikan objek user
        });

        return response()->json($likers, Response::HTTP_OK);
    }
}
