<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Models\Journal;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests; 
use OpenApi\Annotations as OA; 
use Mews\Purifier\Facades\Purifier;

/**
 * @OA\Tag(
 * name="Articles",
 * description="API Endpoints for 'Pojok Tenang' Articles"
 * )
 */
class ArticleController extends Controller
{
    use AuthorizesRequests;

    /**
     * Display a listing of articles.
     * Accessible by anyone, only displays 'published' articles.
     *
     * @OA\Get(
     * path="/articles",
     * operationId="getArticlesList",
     * tags={"Articles"},
     * summary="Get list of all published articles",
     * description="Returns a list of all articles in 'Pojok Tenang' section that are published. Accessible by anyone.",
     * @OA\Parameter(name="category", in="query", description="Filter by article category.", @OA\Schema(type="string")),
     * @OA\Response(
     * response=200,
     * description="Successful operation",
     * @OA\JsonContent(type="array", @OA\Items(ref="#/components/schemas/Article"))
     * )
     * )
     */
    public function index(Request $request)
    {
        $query = Article::where('status', 'published')->orderBy('published_at', 'desc')->orderBy('created_at', 'desc');

        if ($request->has('category')) {
            $query->where('category', $request->category);
        }

        $articles = $query->with('author')->get(); // eager load author

        return response()->json($articles);
    }

    /**
     * Display a listing of ALL articles for administrators.
     * Includes articles with 'draft', 'published', and 'pulled' status.
     *
     * @OA\Get(
     * path="/admin/articles",
     * operationId="getAllArticlesForAdmin",
     * tags={"Admin", "Articles"},
     * summary="Get a list of all articles (Admin Only)",
     * description="Retrieves a list of all articles, regardless of their status (draft, published, pulled). Accessible only by administrators.",
     * security={{"bearerAuth": {}}},
     * @OA\Response(
     * response=200,
     * description="Successfully retrieved all articles for admin",
     * @OA\JsonContent(
     * type="array",
     * @OA\Items(ref="#/components/schemas/Article")
     * )
     * ),
     * @OA\Response(response=401, description="Unauthenticated"),
     * @OA\Response(response=403, description="Forbidden (Admin role required)")
     * )
     */
    public function indexAdmin()
    {
        // Panggil policy untuk memastikan hanya admin yang bisa mengakses
        $this->authorize('viewAll', Article::class);

        $articles = Article::all(); // Ambil semua artikel tanpa filter status
        return response()->json($articles, Response::HTTP_OK);
    }

    /**
     * Display a specific article.
     * Accessible by anyone, only displays 'published' articles.
     * Increments views_count.
     *
     * @OA\Get(
     * path="/articles/{id}",
     * operationId="getArticleById",
     * tags={"Articles"},
     * summary="Get a single published article by ID",
     * description="Returns a single article from 'Pojok Tenang' section. Only published articles are accessible. Increments views count.",
     * @OA\Parameter(name="id", in="path", required=true, description="ID of the article to retrieve", @OA\Schema(type="integer")),
     * @OA\Response(response=200, description="Successful operation", @OA\JsonContent(ref="#/components/schemas/Article")),
     * @OA\Response(response=404, description="Article not found or not published",
     * @OA\JsonContent(@OA\Property(property="message", type="string", example="Article not found or not published."))
     * )
     * )
     */
    public function show($id)
    {
        $article = Article::where('id', $id)
            ->where('status', 'published') // Hanya tampilkan yang sudah dipublikasi
            ->with('author')
            ->first();

        if (!$article) {
            return response()->json(['message' => 'Article not found or not published.'], Response::HTTP_NOT_FOUND);
        }

        $article->increment('views_count'); // Increment views count
        $article->save();

        return response()->json($article);
    }

    /**
     * Store a new article.
     * Accessible only by logged-in users. Logged-in non-admin users must have created at least 3 previous journals.
     * Admin users are exempt from the journal count limit.
     * Articles created by non-admin users will default to 'draft' status, requiring admin approval to be published.
     *
     * @OA\Post(
     * path="/articles",
     * operationId="storeArticle",
     * tags={"Articles"},
     * summary="Create a new article",
     * description="Creates a new article for 'Pojok Tenang' section. Only logged-in users can create articles. Logged-in non-admin users must have made at least 3 journals to post. Admin users are exempt from this limit. Articles by non-admins default to 'draft' status (requiring approval). Supports image uploads.",
     * security={{"bearerAuth": {}}},
     * @OA\RequestBody(
     * required=true,
     * @OA\MediaType(
     * mediaType="multipart/form-data",
     * @OA\Schema(
     * @OA\Property(property="title", type="string", description="Title of the article.", example="Tips Jitu Mengatasi Stres"),
     * @OA\Property(property="category", type="string", description="Category of the article (e.g., 'Manajemen Stres').", example="Manajemen Stres"),
     * @OA\Property(property="content", type="string", description="Full content of the article.", example="Isi lengkap artikel tentang manajemen stres..."),
     * @OA\Property(property="images[]", type="array", @OA\Items(type="string", format="binary"), description="Optional array of image files for the article.", nullable=true),
     * @OA\Property(property="status", type="string", description="Status of the article. Admin can set freely, others default to 'draft'.", enum={"draft", "published", "pulled"}, default="draft"),
     * @OA\Property(property="author_name", type="string", nullable=true, description="Optional custom author name. If not provided, defaults to user's registered username.", example="Penulis Misterius"),
     * @OA\Property(property="published_at", type="string", format="date-time", nullable=true, description="Optional date-time for publishing. Only effective if status is 'published' and user is admin.", example="2023-01-01T10:00:00.000000Z"),
     * )
     * )
     * ),
     * @OA\Response(response=201, description="Article created successfully", @OA\JsonContent(ref="#/components/schemas/Article")),
     * @OA\Response(
     * response=403,
     * description="Forbidden (User has not met posting requirements)",
     * @OA\JsonContent(@OA\Property(property="message", type="string", example="Anda harus membuat setidaknya 3 jurnal terlebih dahulu sebelum dapat membuat artikel baru.")
     * )
     * ),
     * @OA\Response(response=422, description="Validation error")
     * )
     */
    public function store(Request $request)
    {
        // Otorisasi: Ditangani oleh middleware role:admin di route.
        // Jika user bukan admin, middleware akan menghentikan request.
        // Jadi, kode di bawah ini hanya dijalankan jika user adalah admin.

        /** @var \App\Models\User $loggedInUser */
        $loggedInUser = Auth::user();

        if (!$loggedInUser->isAdmin()) { 
            $userJournalCount = Journal::where('user_id', $loggedInUser->id)->count();
            $requiredJournals = 3;
            if ($userJournalCount < $requiredJournals) {
                return response()->json(
                    ['message' => 'Anda harus membuat setidaknya ' . $requiredJournals . ' jurnal terlebih dahulu sebelum dapat membuat artikel baru.'],
                    Response::HTTP_FORBIDDEN
                );
            }
        }

        $request->validate([
            'title' => 'required|string|max:255',
            'category' => 'required|string|max:255',
            'content' => 'required|string',
            'images' => 'nullable|array',
            'images.*' => 'nullable|image|mimes:jpeg,png,jpg,gif,svg|max:2048',
            'status' => 'nullable|string|in:draft,published,pulled',
            'author_name' => 'nullable|string|max:255',
            'published_at' => 'nullable|date',
        ]);

        $imagePaths = [];
        if ($request->hasFile('images')) {
            foreach ($request->file('images') as $image) {
                $path = $image->store('article_images', 'public');
                if ($path) {
                    $imagePaths[] = $path;
                } else {
                    return response()->json(['message' => 'Failed to upload article image.'], Response::HTTP_INTERNAL_SERVER_ERROR);
                }
            }
        }

        $authorId = $loggedInUser->id; 
        $authorName = $request->author_name ?? $loggedInUser->username;

        $articleStatus = 'draft'; 
        $articlePublishedAt = null;

        if ($loggedInUser->isAdmin()) {
            $articleStatus = $request->status ?? 'published';
            if ($articleStatus === 'published' && ($request->has('published_at') && $request->published_at !== null)) {
                $articlePublishedAt = $request->published_at;
            } elseif ($articleStatus === 'published') {
                $articlePublishedAt = now();
            }
        }

        $sanitizedTitle = Purifier::clean($request->title);
        $sanitizedCategory = Purifier::clean($request->category);
        $sanitizedContent = Purifier::clean($request->content);
        $sanitizedAuthorName = Purifier::clean($request->author_name);

        $article = Article::create([
            'title' => $sanitizedTitle,
            'category' => $sanitizedCategory,
            'content' => $sanitizedContent,
            'images' => $imagePaths,
            'status' => $articleStatus,
            'author_id' => $authorId,
            'author_name' => $authorName,
            'views_count' => 0,
            'published_at' => $articlePublishedAt,
        ]);

        return response()->json($article, Response::HTTP_CREATED);
    }

    /**
     * Update an existing article.
     * Accessible by the article author or administrators.
     *
     * @OA\Post(
     * path="/articles/{id}",
     * operationId="updateArticle",
     * tags={"Articles", "Admin"},
     * summary="Update an existing article (Author or Admin)",
     * description="Updates an existing article in 'Pojok Tenang' section. Only the author of the article or an administrator can perform this action. Supports image uploads and deletions.",
     * security={{"bearerAuth": {}}},
     * @OA\Parameter(name="id", in="path", required=true, description="ID of the article to update", @OA\Schema(type="integer")),
     * @OA\RequestBody(
     * required=true,
     * @OA\MediaType(
     * mediaType="multipart/form-data",
     * @OA\Schema(
     * @OA\Property(property="_method", type="string", default="PUT", description="Override method for PUT request", enum={"PUT"}),
     * @OA\Property(property="title", type="string", nullable=true, description="Updated article title."),
     * @OA\Property(property="category", type="string", nullable=true, description="Updated article category."),
     * @OA\Property(property="content", type="string", nullable=true, description="Updated article content."),
     * @OA\Property(property="images[]", type="array", @OA\Items(type="string", format="binary"), nullable=true, description="New image files to upload."),
     * @OA\Property(property="images_to_delete[]", type="array", @OA\Items(type="string", example="article_images/file.jpg"), nullable=true, description="Array of image paths to delete."),
     * @OA\Property(property="status", type="string", nullable=true, description="Updated status of the article.", enum={"draft", "published", "pulled"}),
     * @OA\Property(property="author_name", type="string", nullable=true, description="Optional custom author name."),
     * @OA\Property(property="published_at", type="string", format="date-time", nullable=true, description="Optional date-time for publishing."),
     * )
     * )
     * ),
     * @OA\Response(response=200, description="Article updated successfully", @OA\JsonContent(ref="#/components/schemas/Article")),
     * @OA\Response(response=401, description="Unauthenticated"),
     * @OA\Response(response=403, description="Forbidden (Not author or admin)"),
     * @OA\Response(response=404, description="Article not found")
     * )
     */
    public function update(Request $request, $id)
    {
        $article = Article::find($id);
        if (!$article) {
            return response()->json(['message' => 'Article not found.'], Response::HTTP_NOT_FOUND);
        }

        $this->authorize('update', $article);

        $request->validate([
            'title' => 'sometimes|string|max:255',
            'category' => 'sometimes|string|max:255',
            'content' => 'sometimes|string',
            'images' => 'nullable|array',
            'images.*' => 'nullable|image|mimes:jpeg,png,jpg,gif,svg|max:2048',
            'images_to_delete' => 'nullable|array',
            'status' => 'sometimes|string|in:draft,published,pulled',
            'author_name' => 'nullable|string|max:255',
            'published_at' => 'nullable|date',
        ]);

        $imagePaths = $article->images ?? [];
        if ($request->hasFile('images')) {
            foreach ($request->file('images') as $image) {
                $path = $image->store('article_images', 'public');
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

        $updateData = $request->only(['title', 'category', 'content', 'status', 'author_name', 'published_at']);
        foreach ($updateData as $key => $value) {
            if (is_string($value)) { 
                $updateData[$key] = Purifier::clean($value);
            }
        }

        $updateData['images'] = $imagePaths;

        // Set published_at jika status diubah menjadi published dan published_at masih null
        if (isset($updateData['status']) && $updateData['status'] === 'published' && !$article->published_at && !isset($updateData['published_at'])) {
            $updateData['published_at'] = now();
        }

        $article->update($updateData);

        return response()->json($article, Response::HTTP_OK);
    }

    /**
     * Delete an article.
     * Accessible only by administrators.
     *
     * @OA\Delete(
     * path="/articles/{id}",
     * operationId="deleteArticle",
     * tags={"Articles", "Admin"},
     * summary="Delete an article (Author or Admin)",
     * description="Deletes an article from 'Pojok Tenang' section. Only author or administrators can perform this action. Deletes associated image files.",
     * security={{"bearerAuth": {}}},
     * @OA\Parameter(name="id", in="path", required=true, description="ID of the article to delete", @OA\Schema(type="integer")),
     * @OA\Response(response=200, description="Article deleted successfully",
     * @OA\JsonContent(@OA\Property(property="message", type="string", example="Article deleted successfully."))
     * ),
     * @OA\Response(response=401, description="Unauthenticated"),
     * @OA\Response(response=403, description="Forbidden (Admin role required)"),
     * @OA\Response(response=404, description="Article not found")
     * )
     */
    public function destroy($id)
    {
        $article = Article::find($id);
        if (!$article) {
            return response()->json(['message' => 'Article not found.'], Response::HTTP_NOT_FOUND);
        }

        $this->authorize('delete', $article);

        // Hapus gambar terkait artikel dari storage
        if ($article->images) {
            foreach ($article->images as $imagePath) {
                if (Storage::disk('public')->exists($imagePath)) {
                    Storage::disk('public')->delete($imagePath);
                }
            }
        }

        $article->delete();

        return response()->json(['message' => 'Article deleted successfully.'], Response::HTTP_OK);
    }

    /**
     * Filter article entries by category.
     * Accessible by anyone, only displays 'published' articles.
     *
     * @OA\Get(
     * path="/articles/filter",
     * operationId="filterArticlesByCategory",
     * tags={"Articles"},
     * summary="Filter article entries by category",
     * description="Returns a list of 'published' articles filtered by a specific category. Accessible by anyone.",
     * @OA\Parameter(
     * name="category",
     * in="query",
     * required=false,
     * description="Category to filter articles by (e.g., 'Manajemen Stres')",
     * @OA\Schema(type="string")
     * ),
     * @OA\Response(
     * response=200,
     * description="Successful operation",
     * @OA\JsonContent(type="array", @OA\Items(ref="#/components/schemas/Article"))
     * ),
     * @OA\Response(
     * response=404,
     * description="No articles found for this category or status",
     * @OA\JsonContent(
     * @OA\Property(property="message", type="string", example="No articles found for this category.")
     * )
     * )
     * )
     */
    public function filterByCategory(Request $request)
    {
        $category = $request->input('category');
        $query = Article::where('status', 'published');

        if ($category) {
            $query->where('category', $category);
        }

        $articles = $query->with('author')->get();

        if ($articles->isEmpty()) {
            return response()->json(['message' => 'No articles found for this category.'], Response::HTTP_NOT_FOUND);
        }

        return response()->json($articles, Response::HTTP_OK);
    }

    /**
     * Get all unique categories for articles.
     *
     * @OA\Get(
     * path="/articles/categories",
     * operationId="getArticleCategories",
     * tags={"Articles"},
     * summary="Get list of all unique article categories",
     * description="Returns a list of all unique categories used in articles. Accessible by anyone.",
     * @OA\Response(
     * response=200,
     * description="Successful operation",
     * @OA\JsonContent(
     * type="array",
     * @OA\Items(type="string", example="Manajemen Stres")
     * )
     * )
     * )
     */
    public function getCategories()
    {
        $categories = Article::select('category')->distinct()->pluck('category');
        return response()->json($categories);
    }

    /**
     * Update the status of an article.
     * Accessible only by administrators.
     *
     * @OA\Put(
     * path="/articles/{id}/status",
     * operationId="updateArticleStatus",
     * tags={"Articles", "Admin"},
     * summary="Update the status of an article (Admin only)",
     * description="Changes the status of an article (e.g., from draft to published, or published to pulled). Only administrators can perform this action. Automatically sets 'published_at' if status changes to 'published' and it's null.",
     * security={{"bearerAuth": {}}},
     * @OA\Parameter(name="id", in="path", required=true, description="ID of the article to update status", @OA\Schema(type="integer")),
     * @OA\RequestBody(
     * required=true,
     * @OA\JsonContent(
     * @OA\Property(property="status", type="string", description="New status for the article.", enum={"draft", "pending_review", "published", "archived", "pulled"}, example="published")
     * )
     * ),
     * @OA\Response(response=200, description="Article status updated successfully", @OA\JsonContent(ref="#/components/schemas/Article")),
     * @OA\Response(response=401, description="Unauthenticated"),
     * @OA\Response(response=403, description="Forbidden (Admin role required)"),
     * @OA\Response(response=404, description="Article not found"),
     * @OA\Response(response=422, description="Validation error")
     * )
     */
    public function updateStatus(Request $request, $id)
    {
        $request->validate([
            'status' => 'required|string|in:draft,published,pulled',
        ]);

        $article = Article::find($id);
        if (!$article) {
            return response()->json(['message' => 'Article not found.'], Response::HTTP_NOT_FOUND);
        }

        $oldStatus = $article->status;
        $newStatus = $request->status;

        $article->status = $newStatus;

        if ($oldStatus !== 'published' && $newStatus === 'published' && !$article->published_at) {
            $article->published_at = now();
        }

        $article->save();

        return response()->json($article, Response::HTTP_OK);
    }
}
