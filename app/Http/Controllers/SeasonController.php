<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Response;
use App\Models\Season;

class SeasonController extends Controller
{
    //
    public function store(Request $request) {
        $validatedData = $request->validate([
            'name' => 'required|string|max:100',
            'season_number' => 'required|integer|min:1',
            'subcategoryId'=>'required|integer|exists:sub_category,id',
        ]);
        $name = $validatedData["name"];
        $season_number = $validatedData["season_number"];
        $subcategoryId = $validatedData["subcategoryId"];

        $season = new Season();
        $user = auth()->user();
        $season->uploader = $user->id;
        $season->season_number = $season_number;
        $season->name = $name;
        $season->subcategoryId =$subcategoryId;
        $season->save();
        return redirect()->back()->with('success', 'Season added.');

    }
    public function  delete($id) {
        $season = Season::find($id);
        if ($season) {
            $season->delete();
            return response()->json(['message' => 'Season deleted successfully'],200);
        }
        else {
            return response()->json(['error' => 'season not found'], 404);
        }

    }
    public function get($id)
    {

        // Retrieve the subcategories based on the selected category
        $seasons = Season::where('subcategoryId', $id)->get();

        // Return the subcategories as a JSON response
        return response()->json($seasons);
    }
    public function  edit($id) {
        $season = Season::find($id);
        return view("seasons.edit", compact("season"));
    }

    public function update(Request $request, $id)
    {
        $validatedData = $request->validate([
            'name' => 'required'
        ]);

        $season = Season::find($id);

        if (!$season) {
            return redirect()->back()->with('error', 'season not found.');
        }

        $season->name = $validatedData['name'];

        $season->save();

        return redirect()->back()->with('success', 'season updated successfully.');
    }
}
