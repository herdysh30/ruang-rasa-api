<?php

namespace App\Http\Controllers;

use App\Models\Journal;
use Illuminate\Http\Request;

class JournalController extends Controller
{
    public function store(Request $request)
    {
        $request->validate([
            'category' => 'required|string',
            'content' => 'required|string',
            'feeling' => 'required|in:happy,sad,neutral',
        ]);

        $journal = Journal::create([
            'category' => $request->category,
            'content' => $request->content,
            'feeling' => $request->feeling,
        ]);

        return response()->json($journal, 201);
    }

    public function index()
    {
        $journals = Journal::all();
        return response()->json($journals);
    }

    public function show($id)
    {
        $journal = Journal::find($id);

        if (!$journal) {
            return response()->json(['message' => 'Journal not found'], 404);
        }

        return response()->json($journal);
    }

    public function update(Request $request, $id)
    {
        $request->validate([
            'category' => 'required|string',
            'content' => 'required|string',
            'feeling' => 'required|in:happy,sad,neutral',
        ]);

        $journal = Journal::find($id);

        if (!$journal) {
            return response()->json(['message' => 'Journal not found'], 404);
        }

        $journal->category = $request->input('category');
        $journal->content = $request->input('content');
        $journal->feeling = $request->input('feeling');
        $journal->save();

        return response()->json($journal);
    }

    public function destroy($id)
    {
        $journal = Journal::find($id);

        if (!$journal) {
            return response()->json(['message' => 'Journal not found'], 404);
        }

        $journal->delete();

        return response()->json(['message' => 'Journal deleted successfully'], 200);
    }

    public function filterByCategory(Request $request)
    {

        $category = $request->input('category');

        if ($category) {
            $journals = Journal::where('category', $category)->get();
        } else {
            $journals = Journal::all();
        }

        if ($journals->isEmpty()) {
            return response()->json(['message' => 'No journals found for this category'], 404);
        }

        return response()->json($journals);
    }

    public function getCategories()
    {
        $categories = Journal::select('category')->distinct()->get();

        return response()->json($categories);
    }
}
