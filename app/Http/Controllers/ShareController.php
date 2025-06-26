<?php

namespace App\Http\Controllers;

use App\Models\Journal;
use App\Models\Share; // Model Share tetap digunakan untuk mencatat aktivitas
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth; // Mungkin tidak perlu Auth jika benar-benar publik
use Symfony\Component\HttpFoundation\Response;
use OpenApi\Annotations as OA;

/**
 * @OA\Tag(
 * name="Share",
 * description="API Endpoints for Shares"
 * )
 */
class ShareController extends Controller
{
    /**
     * Record a 'share' activity for a journal (e.g., copy link, share to external app).
     * This action is public and increments the journal's share_count.
     *
     * @OA\Post(
     * path="/journals/{id}/share",
     * operationId="recordJournalShare",
     * tags={"Share", "Journals"},
     * summary="Record a share activity for a journal entry (public)",
     * description="Records that a journal entry has been shared (e.g., link copied, shared to external platform). This action is public and increments the journal's share_count each time it's called.",
     * @OA\Parameter(
     * name="id",
     * in="path",
     * required=true,
     * description="ID of the journal to record share for",
     * @OA\Schema(type="integer")
     * ),
     * @OA\Response(
     * response=200,
     * description="Journal share recorded successfully",
     * @OA\JsonContent(
     * @OA\Property(property="message", type="string", example="Journal share recorded successfully."),
     * @OA\Property(property="journal_id", type="integer", example=1),
     * @OA\Property(property="share_count", type="integer", example=1),
     * @OA\Property(property="shareable_url", type="string", example="http://localhost:3000/journals/1")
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
    public function recordShare(Request $request, $journalId)
    {
        $journal = Journal::find($journalId);
        if (!$journal) {
            return response()->json(['message' => 'Journal not found.'], Response::HTTP_NOT_FOUND);
        }

        $journal->increment('share_count');
        $journal->save();

        Share::create([
            'journal_id' => $journalId,
            'user_id' => Auth::id() ?? null,
        ]);

        $shareableUrl = env('APP_FRONTEND_URL', 'http://localhost:3000') . '/journals/' . $journal->id;

        return response()->json([
            'message' => 'Journal share recorded successfully.',
            'journal_id' => $journal->id,
            'share_count' => $journal->share_count,
            'shareable_url' => $shareableUrl,
        ], Response::HTTP_OK);
    }

}
