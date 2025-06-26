<?php

namespace App\Http\Controllers;

use App\Models\Journal;
use App\Models\Report;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;

class JournalController extends Controller
{
    use AuthorizesRequests;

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

        $journal = Journal::create([
            'category' => $request->category,
            'content' => $request->content,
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

    public function index()
    {
        $journals = Journal::with(['comments', 'related', 'reposts', 'shares', 'user'])->get();
        return response()->json($journals);
    }

    public function show($id)
    {
        $journal = Journal::with(['comments', 'related', 'reposts', 'shares', 'user'])->find($id);

        if (!$journal) {
            return response()->json(['message' => 'Journal not found'], 404);
        }

        return response()->json($journal);
    }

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
            $updateData['category'] = $request->category;
        }
        if ($request->has('content')) {
            $updateData['content'] = $request->content;
        }
        $updateData['images'] = $imagePaths;

        $journal->update($updateData);

        return response()->json($journal, 200);
    }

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

    public function getCategories()
    {
        $categories = Journal::select('category')->distinct()->get();

        return response()->json($categories);
    }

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

    public function getReports($id)
    {
        $journal = Journal::find($id);

        if (!$journal) {
            return response()->json(['message' => 'Journal not found'], 404);
        }

        $reports = $journal->reports;

        return response()->json($reports);
    }

    public function getAllReports()
    {
        $reports = Report::with('journal')->get();

        return response()->json($reports);
    }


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
