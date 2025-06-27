<?php

namespace App\Http\Controllers;

use App\Models\Journal;
use App\Models\Article;
use App\Models\Comment;
use App\Models\Report;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Validation\ValidationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;
use OpenApi\Annotations as OA; 
use Mews\Purifier\Facades\Purifier;

/**
 * @OA\Tag(
 * name="Comments",
 * description="API Endpoints for Journal Comments"
 * )
 */
class CommentController extends Controller
{
    use AuthorizesRequests;

    /**
     * Store a new comment or a reply to an existing comment.
     *
     * @OA\Post(
     * path="/{commentableType}/{id}/comments",
     * operationId="storeComment",
     * tags={"Comments"},
     * summary="Add a new comment to a resource (Journal or Article) or reply to another comment",
     * description="Allows a logged-in user to add a new comment to a specific journal or article, or reply to an existing comment. Supports optional image uploads. Increments resource's comment_count.",
     * security={{"bearerAuth": {}}},
     * @OA\Parameter(
     * name="commentableType",
     * in="path",
     * required=true,
     * description="Type of resource (e.g., 'journals', 'articles')",
     * @OA\Schema(type="string", enum={"journals", "articles"})
     * ),
     * @OA\Parameter(
     * name="id",
     * in="path",
     * required=true,
     * description="ID of the resource to comment on",
     * @OA\Schema(type="integer")
     * ),
     * @OA\RequestBody(
     * required=true,
     * @OA\MediaType(
     * mediaType="multipart/form-data",
     * @OA\Schema(
     * @OA\Property(property="comment", type="string", description="The comment text.", minLength=3, example="Komentar saya untuk artikel ini."),
     * @OA\Property(property="images[]", type="array", @OA\Items(type="string", format="binary"), description="Optional array of image files for the comment.", nullable=true),
     * @OA\Property(property="parent_id", type="integer", nullable=true, description="ID of the parent comment if this is a reply.", example=1),
     * )
     * )
     * ),
     * @OA\Response(
     * response=201,
     * description="Comment created successfully",
     * @OA\JsonContent(ref="#/components/schemas/Comment")
     * ),
     * @OA\Response(
     * response=401,
     * description="Unauthenticated"),
     * @OA\Response(
     * response=404,
     * description="Resource or parent comment not found",
     * @OA\JsonContent(
     * @OA\Property(property="message", type="string", example="Resource/Parent comment not found.")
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
    public function store(Request $request, string $commentableType, $id)
    {
        $request->validate([
            'comment' => 'required|string|min:3',
            'images' => 'nullable|array',
            'images.*' => 'nullable|image|mimes:jpeg,png,jpg,gif,svg|max:2048',
            'parent_id' => 'nullable|exists:comments,id',
        ]);

        $modelClass = null;
        if ($commentableType === 'journals') {
            $modelClass = Journal::class;
        } elseif ($commentableType === 'articles') {
            $modelClass = Article::class;
        } else {
            return response()->json(['message' => 'Invalid commentable type.'], Response::HTTP_BAD_REQUEST);
        }

        $commentable = $modelClass::find($id); 
        if (!$commentable) {
            return response()->json(['message' => ucfirst($commentableType) . ' not found.'], Response::HTTP_NOT_FOUND);
        }

        if ($request->has('parent_id') && $request->parent_id !== null) {
            $parentComment = Comment::find($request->parent_id);

            if (
                !$parentComment ||
                $parentComment->commentable_id !== $commentable->id ||
                $parentComment->commentable_type !== $modelClass
            )
            {
                throw ValidationException::withMessages([
                    'parent_id' => ['Parent comment must belong to the same resource.']
                ]);
            }
        }

        $sanitizedComment = Purifier::clean($request->comment);

        $imagePaths = [];
        if ($request->hasFile('images')) {
            foreach ($request->file('images') as $image) {
                $path = $image->store('comments_images', 'public');
                if ($path) {
                    $imagePaths[] = $path;
                } else {
                    return response()->json(['message' => 'Failed to upload comment image.'], Response::HTTP_INTERNAL_SERVER_ERROR);
                }
            }
        }

        $comment = Comment::create([
            'commentable_id' => $id,
            'commentable_type' => $modelClass,
            'user_id' => Auth::id(),
            'comment' => $sanitizedComment,
            'images' => $imagePaths,
            'parent_id' => $request->parent_id,
        ]);

        $commentable->increment('comment_count');
        $commentable->save();

        $comment->load(['user', 'replies']);
        if ($comment->parent_id) {
            $comment->load('parent.user');
        }

        return response()->json($comment, Response::HTTP_CREATED);
    }

    /**
     * Update an existing comment.
     *
     * @OA\PUT(
     * path="/comments/{id}",
     * operationId="updateComment",
     * tags={"Comments"},
     * summary="Update an existing comment",
     * description="Allows the owner of a comment to update its text and associated images. Supports adding new images and deleting existing ones.",
     * security={{"bearerAuth": {}}},
     * @OA\Parameter(
     * name="id",
     * in="path",
     * required=true,
     * description="ID of the comment to update",
     * @OA\Schema(type="integer")
     * ),
     * @OA\RequestBody(
     * required=true,
     * @OA\MediaType(
     * mediaType="multipart/form-data",
     * @OA\Schema(
     * @OA\Property(property="_method", type="string", default="PUT", description="Override method for PUT request", enum={"PUT"}),
     * @OA\Property(property="comment", type="string", nullable=true, description="Updated comment text.", minLength=3),
     * @OA\Property(property="images[]", type="array", @OA\Items(type="string", format="binary"), nullable=true, description="New image files to upload for the comment."),
     * @OA\Property(property="images_to_delete[]", type="array", @OA\Items(type="string"), nullable=true, description="Array of image paths to delete from comment storage. Contoh comments_images/file_to_delete_1.jpg"),
     * )
     * )
     * ),
     * @OA\Response(
     * response=200,
     * description="Comment updated successfully",
     * @OA\JsonContent(ref="#/components/schemas/Comment")
     * ),
     * @OA\Response(
     * response=401,
     * description="Unauthenticated"),
     * @OA\Response(
     * response=403,
     * description="Forbidden (not owner)",
     * @OA\JsonContent(
     * @OA\Property(property="message", type="string", example="Anda tidak memiliki izin untuk mengubah komentar ini.")
     * )
     * ),
     * @OA\Response(
     * response=404,
     * description="Comment not found",
     * @OA\JsonContent(
     * @OA\Property(property="message", type="string", example="Comment not found")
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
        $comment = Comment::find($id);
        if (!$comment) {
            return response()->json(['message' => 'Comment not found.'], Response::HTTP_NOT_FOUND);
        }

        $this->authorize('update', $comment); 

        $request->validate([
            'comment' => 'sometimes|string|min:3',
            'images' => 'nullable|array',
            'images.*' => 'nullable|image|mimes:jpeg,png,jpg,gif,svg|max:2048',
            'images_to_delete' => 'nullable|array',
        ]);

        $existingImages = $comment->images ?? [];
        $imagePaths = $existingImages;

        if ($request->hasFile('images')) {
            foreach ($request->file('images') as $image) {
                $path = $image->store('comments_images', 'public');
                if ($path) {
                    $imagePaths[] = $path;
                }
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
        if ($request->has('comment')) {
            $updateData['comment'] = Purifier::clean($request->comment);
        }
        $updateData['images'] = $imagePaths;

        $comment->update($updateData);

        $comment->load('user');
        return response()->json($comment, Response::HTTP_OK);
    }

    /**
     * Delete an existing comment.
     *
     * @OA\Delete(
     * path="/comments/{id}",
     * operationId="deleteComment",
     * tags={"Comments"},
     * summary="Delete an existing comment",
     * description="Allows the owner of a comment or an admin to delete it. Decrements resource's comment_count. Deletes associated image files from storage.",
     * security={{"bearerAuth": {}}},
     * @OA\Parameter(
     * name="id",
     * in="path",
     * required=true,
     * description="ID of the comment to delete",
     * @OA\Schema(type="integer")
     * ),
     * @OA\Response(
     * response=200,
     * description="Comment deleted successfully",
     * @OA\JsonContent(
     * @OA\Property(property="message", type="string", example="Comment deleted successfully")
     * )
     * ),
     * @OA\Response(
     * response=401,
     * description="Unauthenticated"),
     * @OA\Response(
     * response=403,
     * description="Forbidden (not owner or admin)",
     * @OA\JsonContent(
     * @OA\Property(property="message", type="string", example="Anda tidak memiliki izin untuk menghapus komentar ini.")
     * )
     * ),
     * @OA\Response(
     * response=404,
     * description="Comment not found",
     * @OA\JsonContent(
     * @OA\Property(property="message", type="string", example="Comment not found")
     * )
     * )
     * )
     */
    public function destroy($id)
    {
        $comment = Comment::find($id);
        if (!$comment) {
            return response()->json(['message' => 'Comment not found.'], Response::HTTP_NOT_FOUND);
        }

        $this->authorize('delete', $comment);

        $commentable = $comment->commentable;

        if ($comment->images) {
            foreach ($comment->images as $imagePath) {
                if (Storage::disk('public')->exists($imagePath)) {
                    Storage::disk('public')->delete($imagePath);
                }
            }
        }

        $comment->delete();

        if ($commentable) {
            $commentable->decrement('comment_count');
            $commentable->save();
        }

        return response()->json(['message' => 'Comment deleted successfully.'], Response::HTTP_OK);
    }

    /**
     * Get a single comment by ID.
     *
     * @OA\Get(
     * path="/comments/{id}",
     * operationId="getCommentById",
     * tags={"Comments"},
     * summary="Get a single comment entry by ID",
     * description="Returns a single comment entry based on its ID, with nested replies up to a certain depth. Includes its parent resource (journal or article) if loaded. Accessible by anyone.", 
     * @OA\Parameter(
     * name="id",
     * in="path",
     * required=true,
     * description="ID of the comment to retrieve",
     * @OA\Schema(type="integer")
     * ),
     * @OA\Response(
     * response=200,
     * description="Successful operation",
     * @OA\JsonContent(ref="#/components/schemas/Comment")
     * ),
     * @OA\Response(
     * response=404,
     * description="Comment not found",
     * @OA\JsonContent(
     * @OA\Property(property="message", type="string", example="Comment not found")
     * )
     * )
     * )
     */
    public function show($id)
    {
        $comment = Comment::with([
            'user',
            'parent.user',
            'replies' => function ($query) {
                $query->with(['user', 'replies.user']);
            },
            'commentable'
        ])->find($id);

        if (!$comment) {
            return response()->json(['message' => 'Comment not found'], Response::HTTP_NOT_FOUND);
        }

        return response()->json($comment, Response::HTTP_OK);
    }

    /**
     * @OA\Get(
     * path="/comments/{id}/replies",
     * operationId="getCommentReplies",
     * tags={"Comments"},
     * summary="Get replies for a specific comment",
     * description="Retrieves a list of direct replies to a given comment ID. Accessible by anyone.",
     * @OA\Parameter(
     * name="id",
     * in="path",
     * required=true,
     * description="ID of the parent comment",
     * @OA\Schema(type="integer")
     * ),
     * @OA\Response(
     * response=200,
     * description="Successful operation",
     * @OA\JsonContent(type="array", @OA\Items(ref="#/components/schemas/Comment"))
     * ),
     * @OA\Response(
     * response=404,
     * description="Comment not found",
     * @OA\JsonContent(
     * @OA\Property(property="message", type="string", example="Comment not found")
     * )
     * )
     * )
     */
    public function getReplies($id)
    {
        $comment = Comment::find($id);
        if (!$comment) {
            return response()->json(['message' => 'Comment not found.'], Response::HTTP_NOT_FOUND);
        }

        $replies = $comment->replies()->with(['user', 'replies.user'])->get(); 

        return response()->json($replies, Response::HTTP_OK);
    }

    /**
     * Report a comment for inappropriate content.
     *
     * @OA\Post(
     * path="/comments/{id}/report",
     * operationId="reportComment",
     * tags={"Comments", "Reports"},
     * summary="Report a comment entry for inappropriate content",
     * description="Submits a report for a specific comment entry. Can be done anonymously. Requires a reason.",
     * @OA\Parameter(
     * name="id",
     * in="path",
     * required=true,
     * description="ID of the comment to report",
     * @OA\Schema(type="integer")
     * ),
     * @OA\RequestBody(
     * required=true,
     * @OA\JsonContent(
     * @OA\Property(property="reason", type="string", example="Komentar ini mengandung ujaran kebencian.")
     * )
     * ),
     * @OA\Response(
     * response=200,
     * description="Comment reported successfully",
     * @OA\JsonContent(
     * @OA\Property(property="message", type="string", example="Comment reported successfully")
     * )
     * ),
     * @OA\Response(
     * response=400,
     * description="Comment already pulled (or similar status)",
     * @OA\JsonContent(
     * @OA\Property(property="message", type="string", example="Comment already hidden/pulled and cannot be reported again")
     * )
     * ),
     * @OA\Response(
     * response=404,
     * description="Comment not found",
     * @OA\JsonContent(
     * @OA\Property(property="message", type="string", example="Comment not found")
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
    public function reportComment(Request $request, $id)
    {
        $request->validate([
            'reason' => 'required|string|min:10',
        ]);

        $comment = Comment::find($id);

        if (!$comment) {
            return response()->json(['message' => 'Comment not found'], Response::HTTP_NOT_FOUND);
        }

        $report = new Report();
        $report->reason = $request->input('reason');
        $report->comment_id = $comment->id;
        if ($comment->commentable_type === Journal::class) {
            $report->journal_id = $comment->commentable_id;
        } else {
            $report->journal_id = null;
        }
        $report->save();

        return response()->json(['message' => 'Comment reported successfully'], Response::HTTP_OK);
    }
}
