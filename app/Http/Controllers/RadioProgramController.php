<?php

namespace App\Http\Controllers;


use App\Http\Events\NewProgram;
use App\Models\RadioStreamProgram;
use Illuminate\Http\Request;

class RadioProgramController extends Controller
{
    public function create(Request $request)
    {
        // Create a new radio stream program entry in the database
        $program = new RadioStreamProgram();
        $program->name = $request->input('name');
        // Set other properties as needed
        $program->save();

        // Dispatch the NewProgram event
        event(new NewProgram());

        // Return a response or perform any other actions
        return response()->json(['message' => 'Radio stream program created successfully']);
    }
}
