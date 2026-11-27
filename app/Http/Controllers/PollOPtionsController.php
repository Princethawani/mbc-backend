<?php

namespace App\Http\Controllers;

use App\Models\pollOPtions;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Response;

class PollOPtionsController extends Controller
{
    //

    public function create($pollId) {
        return view("poll-options.create", ["pollId" =>$pollId]);
    }
    public function store(Request $request) {
        $validatedData = $request->validate([
            'pollId' => 'required',
            'option'=>'required',
        ]);
        $optionName = $validatedData["option"];
        $pollId = $validatedData["pollId"];
        $option = new pollOPtions();
        $user = auth()->user();
        $option->uploader = $user->id;
        $option->option = $optionName;
        $option->pollId = $pollId;
        $option->save();
        return redirect()->back()->with('success', 'option stored successfully');

    }
    public function  delete($id) {
        $option = pollOPtions::find($id);
        if ($option) {
            $option->delete();
            return response()->json(['message' => 'option deleted successfully'],200);
        }
        else {
            return response()->json(['error' => 'option not found'], 404);
        }

    }
    public function get($id)
    {

        // Retrieve the options based on the selected poll
        $options = pollOPtions::where('pollId', $id)->get();

        // Return the options as a JSON response
        return response()->json($options);
    }
    public function  edit($id) {
        $option = pollOPtions::find($id);
        return view("poll-options.edit", compact("option"));
    }

    public function update(Request $request, $id)
    {
        $validatedData = $request->validate([
            'option' => 'required',
        ]);

        $option = pollOPtions::find($id);

        if (!$option) {
            return redirect()->back()->with('error', 'poll option not found.');
        }

        $option->option = $validatedData['option'];

        $option->save();

        return redirect()->back()->with('success', 'poll-option updated successfully.');
    }
}
