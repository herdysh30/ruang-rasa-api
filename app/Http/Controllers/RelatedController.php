<?php

namespace App\Http\Controllers;

use App\Models\Journal;
use App\Models\Article;
use App\Models\Related;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;
use OpenApi\Annotations as OA;

/**
 * @OA\Tag(
 * name="Related",
 * description="API Endpoints for Journal Related"
 * )
 */
class RelatedController extends Controller
{
    /**
     * Store or delete a 'related' (like) entry for a resource (Journal or Article).
     *
     * @OA\Post(
     * path="/{likableType}/{id}/toggle-like", 
     * operationId="toggleResourceLike",
     * tags={"Related"},
     * summary="Like or unlike a resource (Journal or Article)",
     * description="Allows a logged-in user to like or unlike a specific journal or article. Toggles the like status (increments/decrements related_count on the likable resource).",
     * security={{"bearerAuth": {}}},
     * @OA\Parameter(
     * name="likableType",
     * in="path",
     * required=true,
     * description="Type of resource (e.g., 'journals', 'articles')",
     * @OA\Schema(type="string", enum={"journals", "articles"})
     * ),
     * @OA\Parameter(
     * name="id",
     * in="path",
     * required=true,
     * description="ID of the resource to like/unlike",
     * @OA\Schema(type="integer")
     * ),
     * @OA\Response(
     * response=200,
     * description="Resource unliked successfully",
     * @OA\JsonContent(
     * @OA\Property(property="message", type="string", example="Journal/Article unliked successfully."),
     * @OA\Property(property="likable_id", type="integer", example=1),
     * @OA\Property(property="related_count", type="integer", example=9)
     * )
     * ),
     * @OA\Response(
     * response=201,
     * description="Resource liked successfully",
     * @OA\JsonContent(
     * @OA\Property(property="message", type="string", example="Journal/Article liked successfully."),
     * @OA\Property(property="likable_id", type="integer", example=1),
     * @OA\Property(property="related_count", type="integer", example=10)
     * )
     * ),
     * @OA\Response(
     * response=401,
     * description="Unauthenticated"),
     * @OA\Response(
     * response=404,
     * description="Resource not found",
     * @OA\JsonContent(
     * @OA\Property(property="message", type="string", example="Resource not found.")
     * )
     * )
     * )
     */
    public function toggleLike(Request $request, string $likableType, $id) // <-- Perbarui parameter
    {
        if (!Auth::check()) {
            return response()->json(['message' => 'Unauthenticated.'], Response::HTTP_UNAUTHORIZED);
        }

        $userId = Auth::id();

        // Tentukan model yang tepat berdasarkan likableType
        $modelClass = null;
        if ($likableType === 'journals') {
            $modelClass = Journal::class;
        } elseif ($likableType === 'articles') {
            $modelClass = Article::class;
        } else {
            return response()->json(['message' => 'Invalid likable type.'], Response::HTTP_BAD_REQUEST);
        }

        $likable = $modelClass::find($id); // Temukan jurnal atau artikel
        if (!$likable) {
            return response()->json(['message' => ucfirst($likableType) . ' not found.'], Response::HTTP_NOT_FOUND);
        }

        // Cek apakah user sudah pernah like resource ini
        $existingLike = Related::where('likable_id', $id)
            ->where('likable_type', $modelClass)
            ->where('user_id', $userId)
            ->first();

        if ($existingLike) {
            $existingLike->delete();
            $likable->decrement('related_count'); // Pastikan kedua model (Journal & Article) punya related_count
            $message = ucfirst($likableType) . ' unliked successfully.';
            $status = Response::HTTP_OK;
        } else {
            Related::create([
                'likable_id' => $id,
                'likable_type' => $modelClass, // Simpan nama kelas model
                'user_id' => $userId,
            ]);
            $likable->increment('related_count');
            $message = ucfirst($likableType) . ' liked successfully.';
            $status = Response::HTTP_CREATED;
        }

        $likable->save(); // Simpan perubahan related_count

        return response()->json(['message' => $message, 'likable_id' => $likable->id, 'related_count' => $likable->related_count], $status);
    }

    /**
     * @OA\Get(
     * path="/users/{userId}/liked-journals",
     * operationId="getLikedJournalsByUser",
     * tags={"Related", "Users"},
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
     * tags={"Related", "Journals"},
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
