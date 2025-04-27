<?php

namespace App\Http\Controllers;

use App\Models\RadioProgramStream;
use Illuminate\Http\Request;


class RadioProgramStreamController extends Controller
{
    /**
 * Retrieves the latest radio program from the database.
 *
 * This method queries the RadioProgramStream model to get the most recent program entry.
 * If a program is found, it returns a JSON response with the program's ID, name, creation date, 
 * and update date. If no program is found, it returns a JSON response with a 'No program found' 
 * message and a 404 status code.
 *
 * @return \Illuminate\Http\JsonResponse A JSON response with program details or a not found message.
 */

 public function latestProgram()
 {
     $latestProgram = RadioProgramStream::latest()->first();

     if($latestProgram){
         return response()->json([
             'message' => 'No program found'], 404);
     }
     else{
         return response()->json([
             'id' => $latestProgram->id,
             'name' => $latestProgram->name,
             'created_at' => $latestProgram->formatted_created_at,
             'updated_at' => $latestProgram->formatted_updated_at
         ]);

     }
    

 }
    
}
