<?php

namespace App\Http\Controllers;

use App\Models\Voting;
use App\Models\pollOPtions;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Response;

class VotingController extends Controller
{
    public  function  index() {
        $links = Voting::all();
        return view('voting.index', compact('links'));
    }
    public function create() {
        return view("voting.create");
    }
    public function store(Request $request) {
        $validatedData = $request->validate([
            'title' => 'required',
            'link'=>'required',
            'startDate'=>'required',
            'endDate'=>'required',
        ]);
        $title = $validatedData["title"];
        $link = $validatedData["link"];
        $startDate = $validatedData["startDate"];
        $endDate = $validatedData["endDate"];
        $voting = new Voting();
        $user = auth()->user();
        $voting->uploader = $user->id;
        $voting->title = $title;
        $voting->link = $link;
        $voting->startDate = $startDate;
        $voting->endDate = $endDate;
        $voting->save();
        return redirect()->back()->with('success', 'link stored successfully');

    }
    public function  delete($id) {
        $voting = Voting::find($id);
        if ($voting) {
            $voting->delete();
            return response()->json(['success' => 'Link deleted successfully'], 200);
        }
        else {
            return response()->json(['error' => 'link not found'], 404);
        }

    }
    public function  edit($id) {
        $link = Voting::find($id);
        return view("voting.edit", ['link'=>$link]);
    }

    public function update(Request $request, $id)
    {
        $validatedData = $request->validate([
            'title' => 'required',
            'link' => 'required',
            'startDate' => 'required',
            'endDate' => 'required',
        ]);

        $voting = Voting::find($id);

        if (!$voting) {
            return redirect()->back()->with('error', 'link not found.');
        }

        $voting->title = $validatedData['title'];
        $voting->link = $validatedData['link'];
        $voting->startDate = $validatedData['startDate'];
        $voting->endDate = $validatedData['endDate'];

        $voting->save();

        return redirect()->back()->with('success', 'link updated successfully.');
    }

    /** GET /voting/{id} — poll details with its options */
    public function show($id)
    {
        $poll = Voting::findOrFail($id);
        $poll->poll = $poll->title; // the view prints $poll->poll
        $options = pollOPtions::where('pollId', $poll->id)->orderBy('id')->get();

        return view('voting.show', compact('poll', 'options'));
    }

    /** POST /search-poll (dashboard search box) */
    public function search(Request $request)
    {
        $searchText = (string) $request->input('searchText');

        $searchResults = Voting::where('title', 'LIKE', '%' . $searchText . '%')
            ->orWhere('link', 'LIKE', '%' . $searchText . '%')
            ->paginate(6);

        return redirect()->back()->with('searchResults', $searchResults);
    }
}
