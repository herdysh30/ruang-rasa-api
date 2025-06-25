<?php

namespace App\Http\Controllers;

use App\Models\Journal;
use App\Models\Report;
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
