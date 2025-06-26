<?php

namespace App\Http\Controllers;

use App\Models\Journal;
use App\Models\Repost;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response; 
use OpenApi\Annotations as OA;

/**
 * @OA\Tag(
 * name="Repost",
 * description="API Endpoints for Repost"
 * )
 * @OA\Tag(
 * name="Admin",
 * description="API Endpoints for Administrator actions"
 * )
 */

class RepostController extends Controller
{
    /**
     * Store or delete a 'repost' entry for a journal.
     * If a repost already exists, it will be removed (unrepost).
     * If no repost exists, a new one will be created (repost).
     *
     * @OA\Post(
     * path="/journals/{id}/toggle-repost",
     * operationId="toggleJournalRepost",
     * tags={"Repost", "Journals"},
     * summary="Repost or unrepost a journal entry",
     * description="Allows a logged-in user to repost or unrepost a specific journal entry. Toggles the repost status (increments/decrements repost_count).",
     * security={{"bearerAuth": {}}}, 
     * @OA\Parameter(
     * name="id",
     * in="path",
     * required=true,
     * description="ID of the journal to repost/unrepost",
     * @OA\Schema(type="integer")
     * ),
     * @OA\Response(
     * response=200,
     * description="Journal unreposted successfully",
     * @OA\JsonContent(
     * @OA\Property(property="message", type="string", example="Journal unreposted successfully."),
     * @OA\Property(property="journal_id", type="integer", example=1),
     * @OA\Property(property="repost_count", type="integer", example=9)
     * )
     * ),
     * @OA\Response(
     * response=201,
     * description="Journal reposted successfully",
     * @OA\JsonContent(
     * @OA\Property(property="message", type="string", example="Journal reposted successfully."),
     * @OA\Property(property="journal_id", type="integer", example=1),
     * @OA\Property(property="repost_count", type="integer", example=10)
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
    public function toggleRepost(Request $request, $journalId)
    {
        $userId = Auth::id();

        $journal = Journal::find($journalId);

        if (!$journal) {
            return response()->json(['message' => 'Journal not found.'], Response::HTTP_NOT_FOUND);
        }

        $existingRepost = Repost::where('journal_id', $journalId)
            ->where('user_id', $userId)
            ->first();

        if ($existingRepost) {
            $existingRepost->delete(); 
            $journal->decrement('repost_count');
            $message = 'Journal unreposted successfully.';
            $status = Response::HTTP_OK;
        } else {
            Repost::create([
                'journal_id' => $journalId,
                'user_id' => $userId,
            ]);
            $journal->increment('repost_count'); 
            $message = 'Journal reposted successfully.';
            $status = Response::HTTP_CREATED; 
        }

        $journal->save();

        return response()->json(['message' => $message, 'journal_id' => $journal->id, 'repost_count' => $journal->repost_count], $status);
    }

    /**
     * Get all journal entries reposted by a specific user.
     *
     * @OA\Get(
     * path="/users/{userId}/reposted-journals",
     * operationId="getRepostedJournalsByUser",
     * tags={"Interactions", "Users"},
     * summary="Get all journals reposted by a specific user",
     * description="Retrieves a list of journal entries that a specific user has reposted. Accessible by the user themselves or an admin.",
     * security={{"bearerAuth": {}}}, 
     * @OA\Parameter(
     * name="userId",
     * in="path",
     * required=true,
     * description="ID of the user",
     * @OA\Schema(type="integer")
     * ),
     * @OA\Response(
     * response=200,
     * description="Successful operation",
     * @OA\JsonContent(type="array", @OA\Items(ref="#/components/schemas/Journal"))
     * ),
     * @OA\Response(
     * response=401,
     * description="Unauthenticated",
     * @OA\JsonContent(@OA\Property(property="message", type="string", example="Anda harus login untuk mengakses ini."))
     * ),
     * @OA\Response(
     * response=403,
     * description="Forbidden (not the user themselves or admin)",
     * @OA\JsonContent(@OA\Property(property="message", type="string", example="Forbidden: You are not authorized to view this user's reposted journals."))
     * ),
     * @OA\Response(
     * response=404,
     * description="User not found",
     * @OA\JsonContent(@OA\Property(property="message", type="string", example="User not found."))
     * )
     * )
     */
    public function getRepostedJournalsByUser($userId)
    {
        // 1. Pastikan pengguna sudah login (dijamin oleh middleware 'auth:sanctum')
        /** @var \App\Models\User $loggedInUser */
        $loggedInUser = Auth::user();

        // 2. Otorisasi: Hanya user itu sendiri atau admin yang bisa melihat daftar repost
        if (!$loggedInUser || ($loggedInUser->id != $userId && !$loggedInUser->isAdmin())) {
            return response()->json(['message' => 'Forbidden: You are not authorized to view this user\'s reposted journals.'], Response::HTTP_FORBIDDEN);
        }

        // 3. Cari user target
        $user = User::find($userId);
        if (!$user) {
            return response()->json(['message' => 'User not found.'], Response::HTTP_NOT_FOUND);
        }

        // 4. Ambil semua repost user tersebut dan eager load jurnalnya
        // Juga eager load relasi jurnal (comments, related, etc.) untuk tampilan lengkap
        $repostedJournals = $user->reposts()->with([
            'journal' => function ($query) use ($loggedInUser) {
                $query->with(['comments.user', 'related', 'reposts', 'shares', 'user']);
                if ($loggedInUser) {
                    $query->when($loggedInUser, function ($q) use ($loggedInUser) {
                        $q->withExists(['related as is_liked_by_current_user' => function ($q2) use ($loggedInUser) {
                            $q2->where('user_id', $loggedInUser->id);
                        }]);
                        $q->withExists(['reposts as is_reposted_by_current_user' => function ($q2) use ($loggedInUser) {
                            $q2->where('user_id', $loggedInUser->id);
                        }]);
                    });
                }
            }
        ])->get()->map(function ($repost) {
            return $repost->journal;
        });

        return response()->json($repostedJournals, Response::HTTP_OK);
    }

    /**
     * Get all users who reposted a specific journal.
     *
     * @OA\Get(
     * path="/journals/{journalId}/reposters",
     * operationId="getJournalReposters",
     * tags={"Interactions", "Journals"},
     * summary="Get all users who reposted a specific journal",
     * description="Retrieves a list of users who reposted a specific journal entry. Accessible by the journal owner or an admin.",
     * security={{"bearerAuth": {}}},
     * @OA\Parameter(name="journalId", in="path", required=true, description="ID of the journal", @OA\Schema(type="integer")),
     * @OA\Response(response=200, description="Successful operation", @OA\JsonContent(type="array", @OA\Items(ref="#/components/schemas/User"))),
     * @OA\Response(response=401, description="Unauthenticated"),
     * @OA\Response(response=403, description="Forbidden (not journal owner or admin)",
     * @OA\JsonContent(@OA\Property(property="message", type="string", example="Forbidden: You are not authorized to view reposters for this journal."))
     * ),
     * @OA\Response(response=404, description="Journal not found",
     * @OA\JsonContent(@OA\Property(property="message", type="string", example="Journal not found."))
     * )
     * )
     */
    public function getJournalReposters($journalId)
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
            return response()->json(['message' => 'Forbidden: You are not authorized to view reposters for this journal.'], Response::HTTP_FORBIDDEN);
        }

        // 4. Ambil semua reposter
        $reposters = $journal->reposts()->with('user')->get()->map(function ($repost) {
            return $repost->user; // Hanya kembalikan objek user
        });

        return response()->json($reposters, Response::HTTP_OK);
    }

    /**
     * Get all reposts entries (for admin/moderation).
     *
     * @OA\Get(
     * path="/reposts",
     * operationId="getAllReposts",
     * tags={"Admin", "Reports"},
     * summary="Get all reposted journal entries (Admin/Moderator View)",
     * description="Returns a list of all repost activities across all journal entries. Accessible only by administrators.",
     * security={{"bearerAuth": {}}},
     * @OA\Response(
     * response=200,
     * description="Successful operation",
     * @OA\JsonContent(type="array", @OA\Items(ref="#/components/schemas/Repost")) // Assuming a Repost schema exists
     * ),
     * @OA\Response(
     * response=401,
     * description="Unauthenticated",
     * @OA\JsonContent(@OA\Property(property="message", type="string", example="Anda harus login untuk mengakses ini."))
     * ),
     * @OA\Response(
     * response=403,
     * description="Forbidden (Admin role required)",
     * @OA\JsonContent(@OA\Property(property="message", type="string", example="Forbidden: You do not have the required role."))
     * )
     * )
     */
    public function getAllReposts()
    {
        // Otorisasi: Hanya admin yang bisa melihat daftar reposts
        // Middleware 'auth:sanctum' dan 'role:admin' akan menangani ini
        $reposts = Repost::with(['journal.user', 'user'])->get(); // Eager load journal dan user yang merepost

        return response()->json($reposts, Response::HTTP_OK);
    }
}
