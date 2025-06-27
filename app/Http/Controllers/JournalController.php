<?php

namespace App\Http\Controllers;

use App\Models\Journal;
use App\Models\Report;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use OpenApi\Annotations as OA;
use Illuminate\Validation\ValidationException;
use Mews\Purifier\Facades\Purifier;


/**
 * @OA\Info(
 * version="1.0.0",
 * title="Ruang Rasa API Documentation",
 * description="API endpoints for the Ruang Rasa anonymous digital board for students.",
 * @OA\Contact(
 * email="support@ruangrasa.com"
 * )
 * )
 *
 * @OA\Server(
 * url=L5_SWAGGER_CONST_HOST,
 * description="Main API Server"
 * )
 *
 * @OA\Tag(
 * name="Journals",
 * description="API Endpoints for Journal Management"
 * )
 */
class JournalController extends Controller
{
    use AuthorizesRequests;

    /**
     * @OA\Get(
     * path="/journals",
     * operationId="getJournalsList",
     * tags={"Journals"},
     * summary="Get list of all journal entries",
     * description="Returns list of journal entries. Accessible by anyone. If an authentication token is provided, the 'is_liked_by_current_user' field will reflect the logged-in user's like status.",
     * @OA\Response(
     * response=200,
     * description="Successful operation",
     * @OA\JsonContent(type="array", @OA\Items(ref="#/components/schemas/Journal"))
     * ),
     * @OA\Response(
     * response=401,
     * description="Unauthenticated (if an invalid token is provided)",
     * @OA\JsonContent(
     * @OA\Property(property="message", type="string", example="Anda harus login untuk mengakses ini.")
     * )
     * ),
     * @OA\Response(
     * response=404,
     * description="No journals found (though usually 200 with empty array)"
     * )
     * )
     */
    public function index()
    {
        $journals = Journal::with(['comments', 'related', 'reposts', 'shares', 'user'])->get();
        return response()->json($journals);
    }

    /**
     * @OA\Post(
     * path="/journals",
     * operationId="storeJournal",
     * tags={"Journals"},
     * summary="Create a new journal entry",
     * description="Creates a new journal entry. Can be done anonymously or by a logged-in user. If authenticated, user_id is automatically assigned. If anonymous, anonymous_username and anonymous_avatar_url are used from the request. This endpoint uses optional authentication.",
     * @OA\RequestBody(
     * required=true,
     * @OA\MediaType(
     * mediaType="multipart/form-data",
     * @OA\Schema(
     * @OA\Property(property="category", type="string", description="The journal category."),
     * @OA\Property(property="content", type="string", description="The main content of the journal."),
     * @OA\Property(property="images[]", type="array", @OA\Items(type="string", format="binary"), description="Optional array of image files.", nullable=true),
     * @OA\Property(property="anonymous_username", type="string", nullable=true, description="Username for anonymous journals (required if not authenticated)."),
     * @OA\Property(property="anonymous_avatar_url", type="string", nullable=true, description="Avatar URL for anonymous journals (required if not authenticated)."),
     * )
     * )
     * ),
     * @OA\Response(
     * response=201,
     * description="Journal created successfully",
     * @OA\JsonContent(ref="#/components/schemas/Journal")
     * ),
     * @OA\Response(
     * response=422,
     * description="Validation error",
     * @OA\JsonContent(
     * @OA\Property(property="message", type="string", example="The given data was invalid."),
     * @OA\Property(property="errors", type="object")
     * )
     * )
     * )
     */
    public function store(Request $request)
    {
        $request->validate([
            'category' => 'required|string',
            'content' => 'required|string',
            'images' => 'nullable|array',
            'images.*' => 'nullable|image|mimes:jpeg,png,jpg,gif,svg|max:2048',
            'anonymous_username' => 'nullable|string|max:255',
            'anonymous_avatar_url' => 'nullable|url|max:255', 
        ]);

        $imagePaths = [];
        if ($request->hasFile('images')) {
            foreach ($request->file('images') as $image) {
                $imagePaths[] = $image->store('images', 'public');
            }
        }

        $userId = Auth::check() ? Auth::id() : null;
        $journalUsername = null;
        $journalAvatarUrl = null;

        if ($userId) {
            // Jika user login, gunakan username dan avatar dari user yang login
            $loggedInUser = Auth::user();
            $journalUsername = $loggedInUser->username;
            $journalAvatarUrl = $loggedInUser->avatar_url;
        } else {
            // Jika user anonim, gunakan username dan avatar dari request frontend
            $journalUsername = $request->anonymous_username;
            $journalAvatarUrl = $request->anonymous_avatar_url;
            // Penting: Pastikan ada nilai default jika frontend tidak mengirimnya (meskipun harusnya mengirim)
            if (empty($journalUsername)) {
                $journalUsername = 'Anonim Pengelana';
            }
            if (empty($journalAvatarUrl)) {
                $journalAvatarUrl = 'https://api.dicebear.com/8.x/initials/svg?seed=Anon';
            }
        }

        $sanitizedCategory = Purifier::clean($request->category);
        $sanitizedContent = Purifier::clean($request->content);

        $journal = Journal::create([
            'category' => $sanitizedCategory,
            'content' => $sanitizedContent,
            'status' => $request->status ?? 'published',
            'images' => $imagePaths,
            'related_count' => 0,
            'comment_count' => 0,
            'repost_count' => 0,
            'share_count' => 0,
            'user_id' => $userId,
            'anonymous_username' => $journalUsername,
            'anonymous_avatar_url' => $journalAvatarUrl,
        ]);

        return response()->json($journal, 201);
    }

    /**
     * @OA\Get(
     * path="/journals/{id}",
     * operationId="getJournalById",
     * tags={"Journals"},
     * summary="Get a single journal entry by ID",
     * description="Returns a single journal entry based on its ID. Accessible by anyone. If an authentication token is provided, the 'is_liked_by_current_user' field will reflect the logged-in user's like status.",
     * @OA\Parameter(
     * name="id",
     * in="path",
     * required=true,
     * description="ID of the journal to retrieve",
     * @OA\Schema(type="integer")
     * ),
     * @OA\Response(
     * response=200,
     * description="Successful operation",
     * @OA\JsonContent(ref="#/components/schemas/Journal")
     * ),
     * @OA\Response(
     * response=401,
     * description="Unauthenticated (if an invalid token is provided)",
     * @OA\JsonContent(
     * @OA\Property(property="message", type="string", example="Anda harus login untuk mengakses ini.")
     * )
     * ),
     * @OA\Response(
     * response=404,
     * description="Journal not found",
     * @OA\JsonContent(
     * @OA\Property(property="message", type="string", example="Journal not found")
     * )
     * )
     * )
     */
    public function show($id)
    {
        $journal = Journal::with([
            'comments' => function ($query) {
                $query->whereNull('parent_id')
                    ->with(['user', 'replies.user', 'replies.replies.user'])
                    ->orderBy('created_at', 'desc')
                    ->paginate(10);
            },
            'related',
            'reposts',
            'shares',
            'user'
        ])->find($id);

        if (!$journal) {
            return response()->json(['message' => 'Journal not found'], 404);
        }

        return response()->json($journal);
    }

    /**
     * @OA\Post(
     * path="/journals/{id}",
     * operationId="updateJournal",
     * tags={"Journals"},
     * summary="Update an existing journal entry",
     * description="Updates a journal entry. Only the owner or an admin can update a journal. Karena PUT error jika menggunakan auth sanctum, jadinya POST tapi di body override menjadi PUT (di hidden)",
     * security={{"bearerAuth": {}}},
     * @OA\Parameter(
     * name="id",
     * in="path",
     * required=true,
     * description="ID of the journal to update",
     * @OA\Schema(type="integer")
     * ),
     * @OA\RequestBody(
     * required=true,
     * @OA\MediaType(
     * mediaType="multipart/form-data",
     * @OA\Schema(
     * @OA\Property(property="_method", type="string", default="PUT", description="Override method for PUT request", enum={"PUT"}),
     * @OA\Property(property="category", type="string", nullable=true, description="Updated journal category."),
     * @OA\Property(property="content", type="string", nullable=true, description="Updated journal content."),
     * @OA\Property(property="images[]", type="array", @OA\Items(type="string", format="binary"), nullable=true, description="New image files to upload."),
     * @OA\Property(property="images_to_delete[]", type="array", @OA\Items(type="string"), nullable=true, description="Array of image paths to delete from storage. Contoh images/file_to_delete_1.jpg "),
     * )
     * )
     * ),
     * @OA\Response(
     * response=200,
     * description="Journal updated successfully",
     * @OA\JsonContent(ref="#/components/schemas/Journal")
     * ),
     * @OA\Response(
     * response=401,
     * description="Unauthenticated",
     * @OA\JsonContent(
     * @OA\Property(property="message", type="string", example="Anda harus login untuk mengakses ini.")
     * )
     * ),
     * @OA\Response(
     * response=403,
     * description="Forbidden (not owner or admin)",
     * @OA\JsonContent(
     * @OA\Property(property="message", type="string", example="Anda tidak memiliki izin untuk mengubah jurnal ini.")
     * )
     * ),
     * @OA\Response(
     * response=404,
     * description="Journal not found",
     * @OA\JsonContent(
     * @OA\Property(property="message", type="string", example="Journal not found")
     * )
     * ),
     * @OA\Response(
     * response=422,
     * description="Validation error",
     * @OA\JsonContent(
     * @OA\Property(property="message", type="string", example="The given data was invalid."),
     * @OA\Property(property="errors", type="object")
     * )
     * )
     * )
     */
    public function update(Request $request, $id)
    {
        $journal = Journal::find($id);

        if (!$journal) {
            return response()->json(['message' => 'Journal not found'], 404);
        }

        $this->authorize('update', $journal);

        $request->validate([
            'category' => 'sometimes|string',
            'content' => 'sometimes|string',
            'images' => 'nullable|array',
            'images.*' => 'nullable|image|mimes:jpeg,png,jpg,gif,svg|max:2048',
            'images_to_delete' => 'nullable|array', 
        ]);
        
        $existingImages = $journal->images ?? [];
        
        $imagePaths = $existingImages;  
        if ($request->hasFile('images')) {
            foreach ($request->file('images') as $image) {
                $imagePaths[] = $image->store('images', 'public');
            }
        }

        if ($request->has('images_to_delete')) {
            $imagesToDelete = $request->images_to_delete; 

            foreach ($imagesToDelete as $imageToDelete) {
                if (in_array($imageToDelete, $imagePaths)) {
                    if (Storage::disk('public')->exists($imageToDelete)) {
                        Storage::disk('public')->delete($imageToDelete);
                    }
                    $imagePaths = array_filter($imagePaths, fn($path) => $path !== $imageToDelete);
                }
            }
            $imagePaths = array_values($imagePaths);
        }

        $updateData = [];
        if ($request->has('category')) {
            $updateData['category'] = Purifier::clean($request->category);
        }
        if ($request->has('content')) {
            $updateData['content'] = Purifier::clean($request->content);
        }
        $updateData['images'] = $imagePaths;

        $journal->update($updateData);

        return response()->json($journal, 200);
    }

    /**
     * @OA\Delete(
     * path="/journals/{id}",
     * operationId="deleteJournal",
     * tags={"Journals"},
     * summary="Delete a journal entry",
     * description="Deletes a journal entry. Only the owner or an admin can delete a journal.",
     * security={{"bearerAuth": {}}}, 
     * @OA\Parameter(
     * name="id",
     * in="path",
     * required=true,
     * description="ID of the journal to delete",
     * @OA\Schema(type="integer")
     * ),
     * @OA\Response(
     * response=200,
     * description="Journal deleted successfully",
     * @OA\JsonContent(
     * @OA\Property(property="message", type="string", example="Journal deleted successfully")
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
     * response=403,
     * description="Forbidden (not owner or admin)",
     * @OA\JsonContent(
     * @OA\Property(property="message", type="string", example="Anda tidak memiliki izin untuk menghapus jurnal ini.")
     * )
     * ),
     * @OA\Response(
     * response=404,
     * description="Journal not found",
     * @OA\JsonContent(
     * @OA\Property(property="message", type="string", example="Journal not found")
     * )
     * )
     * )
     */
    public function destroy($id)
    {
        $journal = Journal::find($id);

        if (!$journal) {
            return response()->json(['message' => 'Journal not found'], 404);
        }

        $this->authorize('delete', $journal);

        if ($journal->images) { 
            foreach ($journal->images as $imagePath) {
                if (Storage::disk('public')->exists($imagePath)) {
                    Storage::disk('public')->delete($imagePath);
                }
            }
        }

        $journal->delete();

        return response()->json(['message' => 'Journal deleted successfully'], 200);
    }

    /**
     * @OA\Get(
     * path="/journals/filter",
     * operationId="filterJournalsByCategory",
     * tags={"Journals"},
     * summary="Filter journal entries by category",
     * description="Returns a list of journal entries filtered by a specific category. Accessible by anyone.",
     * @OA\Parameter(
     * name="category",
     * in="query",
     * required=false,
     * description="Category to filter journals by (e.g., 'Stres Ujian')",
     * @OA\Schema(type="string")
     * ),
     * @OA\Response(
     * response=200,
     * description="Successful operation",
     * @OA\JsonContent(type="array", @OA\Items(ref="#/components/schemas/Journal"))
     * ),
     * @OA\Response(
     * response=404,
     * description="No journals found for this category",
     * @OA\JsonContent(
     * @OA\Property(property="message", type="string", example="No journals found for this category")
     * )
     * )
     * )
     */
    public function filterByCategory(Request $request)
    {
        $category = $request->input('category');
        $query = Journal::query(); 

        if ($category) {
            $query->where('category', $category);
        }

        $journals = $query->with(['comments', 'related', 'reposts', 'shares', 'user'])->get(); 

        return response()->json($journals, 200);
    }

    /**
     * @OA\Get(
     * path="/journals/categories",
     * operationId="getAllCategories",
     * tags={"Journals"},
     * summary="Get list of all unique journal categories",
     * description="Returns a list of all unique categories used in journals. Accessible by anyone.",
     * @OA\Response(
     * response=200,
     * description="Successful operation",
     * @OA\JsonContent(type="array", @OA\Items(type="object", @OA\Property(property="category", type="string", example="Stres Ujian")))
     * )
     * )
     */
    public function getCategories()
    {
        $categories = Journal::select('category')->distinct()->get();

        return response()->json($categories);
    }

    /**
     * @OA\Post(
     * path="/journals/{id}/report",
     * operationId="reportJournal",
     * tags={"Reports"},
     * summary="Report a journal entry for inappropriate content",
     * description="Submits a report for a specific journal entry. Can be done anonymously. Requires a reason.",
     * @OA\Parameter(
     * name="id",
     * in="path",
     * required=true,
     * description="ID of the journal to report",
     * @OA\Schema(type="integer")
     * ),
     * @OA\RequestBody(
     * required=true,
     * @OA\JsonContent(
     * @OA\Property(property="reason", type="string", example="Konten ini mengandung ujaran kebencian.")
     * )
     * ),
     * @OA\Response(
     * response=200,
     * description="Journal reported successfully",
     * @OA\JsonContent(
     * @OA\Property(property="message", type="string", example="Journal reported successfully")
     * )
     * ),
     * @OA\Response(
     * response=400,
     * description="Journal already pulled",
     * @OA\JsonContent(
     * @OA\Property(property="message", type="string", example="Journal already pulled and cannot be reported again")
     * )
     * ),
     * @OA\Response(
     * response=404,
     * description="Journal not found",
     * @OA\JsonContent(
     * @OA\Property(property="message", type="string", example="Journal not found")
     * )
     * ),
     * @OA\Response(
     * response=422,
     * description="Validation error",
     * @OA\JsonContent(
     * @OA\Property(property="message", type="string", example="The given data was invalid."),
     * @OA\Property(property="errors", type="object")
     * )
     * )
     * )
     */
    public function report($id, Request $request)
    {
        $request->validate([
            'reason' => 'required|string|min:10',
        ]);

        $journal = Journal::find($id);

        if (!$journal) {
            return response()->json(['message' => 'Journal not found'], 404);
        }

        if ($journal->status === 'pulled') {
            return response()->json(['message' => 'Journal already pulled and cannot be reported again'], 400);
        }

        $report = new Report();
        $report->reason = $request->input('reason');
        $report->journal_id = $journal->id;
        $report->save();

        return response()->json(['message' => 'Journal reported successfully'], 200);
    }

    /**
     * @OA\Get(
     * path="/journals/{id}/reports",
     * operationId="getReportsForJournal",
     * tags={"Reports"},
     * summary="Get all reports for a specific journal",
     * description="Returns a list of reports for a given journal ID. This endpoint is typically for moderation purposes and may require admin role.",
     * security={{"bearerAuth": {}}},
     * @OA\Parameter(
     * name="id",
     * in="path",
     * required=true,
     * description="ID of the journal to get reports for",
     * @OA\Schema(type="integer")
     * ),
     * @OA\Response(
     * response=200,
     * description="Successful operation",
     * @OA\JsonContent(type="array", @OA\Items(ref="#/components/schemas/Report"))
     * ),
     * @OA\Response(
     * response=401,
     * description="Unauthenticated",
     * @OA\JsonContent(
     * @OA\Property(property="message", type="string", example="Anda harus login untuk mengakses ini.")
     * )
     * ),
     * @OA\Response(
     * response=403,
     * description="Forbidden (Insufficient role)",
     * @OA\JsonContent(
     * @OA\Property(property="message", type="string", example="Anda tidak memiliki izin.")
     * )
     * ),
     * @OA\Response(
     * response=404,
     * description="Journal not found",
     * @OA\JsonContent(
     * @OA\Property(property="message", type="string", example="Journal not found")
     * )
     * )
     * )
     */
    public function getReports($id)
    {
        $journal = Journal::find($id);

        if (!$journal) {
            return response()->json(['message' => 'Journal not found'], 404);
        }

        $reports = $journal->reports;

        return response()->json($reports);
    }

    /**
     * @OA\Get(
     * path="/reports",
     * operationId="getAllReports",
     * tags={"Reports"},
     * summary="Get all reported journal entries",
     * description="Returns a list of all reports across all journal entries. Accessible only by administrators.",
     * security={{"bearerAuth": {}}},
     * @OA\Response(
     * response=200,
     * description="Successful operation",
     * @OA\JsonContent(type="array", @OA\Items(ref="#/components/schemas/Report"))
     * ),
     * @OA\Response(
     * response=401,
     * description="Unauthenticated",
     * @OA\JsonContent(
     * @OA\Property(property="message", type="string", example="Anda harus login untuk mengakses ini.")
     * )
     * ),
     * @OA\Response(
     * response=403,
     * description="Forbidden (Admin role required)",
     * @OA\JsonContent(
     * @OA\Property(property="message", type="string", example="Forbidden: You do not have the required role.")
     * )
     * )
     * )
     */
    public function getAllReports()
    {
        $reports = Report::with('journal')->get();

        return response()->json($reports);
    }

    /**
     * @OA\Put(
     * path="/journals/{id}/pull",
     * operationId="pullJournal",
     * tags={"Journals", "Reports"},
     * summary="Change journal status to 'pulled'",
     * description="Sets the status of a journal entry to 'pulled', typically used for moderation. Accessible only by administrators.",
     * security={{"bearerAuth": {}}},
     * @OA\Parameter(
     * name="id",
     * in="path",
     * required=true,
     * description="ID of the journal to pull",
     * @OA\Schema(type="integer")
     * ),
     * @OA\Response(
     * response=200,
     * description="Journal pulled successfully",
     * @OA\JsonContent(
     * @OA\Property(property="message", type="string", example="Journal pulled successfully")
     * )
     * ),
     * @OA\Response(
     * response=400,
     * description="Journal already pulled",
     * @OA\JsonContent(
     * @OA\Property(property="message", type="string", example="Journal already pulled")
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
     * response=403,
     * description="Forbidden (Admin role required)",
     * @OA\JsonContent(
     * @OA\Property(property="message", type="string", example="Forbidden: You do not have the required role.")
     * )
     * ),
     * @OA\Response(
     * response=404,
     * description="Journal not found",
     * @OA\JsonContent(
     * @OA\Property(property="message", type="string", example="Journal not found")
     * )
     * )
     * )
     */
    public function pullJournal($id)
    {
        $journal = Journal::find($id);

        if (!$journal) {
            return response()->json(['message' => 'Journal not found'], 404);
        }

        if ($journal->status === 'pulled') {
            return response()->json(['message' => 'Journal already pulled'], 400);
        }

        $journal->status = 'pulled';
        $journal->save();

        return response()->json(['message' => 'Journal pulled successfully'], 200);
    }
}
