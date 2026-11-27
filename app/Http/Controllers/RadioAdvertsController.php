<?php

namespace App\Http\Controllers;

use Exception;
use App\Models\radioAdverts;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Response;

class RadioAdvertsController extends Controller
{
    //
    public function index() {

        $advertisements = radioAdverts::orderBy('created_at', 'desc')->paginate(6);
        return view("radio-adverts.index", compact('advertisements'));
    }
    public function create() {
        return view("radio-adverts.create");
    }
    public function store(Request $request) {
        $validatedData = $request->validate([
            'title' => 'required',
            'startDate' => 'required|date',
            'endDate' => 'required|date|after:startDate',
            'advertAudio' => 'required|mimetypes:audio/mpeg,audio/wav,audio/ogg|max:10240', // Max 10MB
        ]);
    
        $title = $validatedData["title"];
        $startDate = $validatedData["startDate"];
        $endDate = $validatedData["endDate"];
    
        try {
            $file = $request->file('advertAudio');
            $destinationPath = public_path('uploads/audio');
            
            // Generate a unique filename
            $fileName = time() . '.' . \App\Helpers\Helper::SafeUploadExtension($file);
            
            // Move the uploaded file to the destination folder
            $file->move($destinationPath, $fileName);
            
            // Generate the file URL
            $audioUrl = asset('uploads/audio/' . $fileName);
    
            if (!$audioUrl) {
                throw new Exception("Failed to save file");
            }
        } catch (Exception $exception) {
            return Response::json("{$exception->getMessage()}", 400);
        }
    
        // Save to database
        $advertisement = new RadioAdverts();
        $user = auth()->user();
        $advertisement->userId = $user->id;
        $advertisement->title = $title;
        $advertisement->startDate = $startDate;
        $advertisement->endDate = $endDate;
        $advertisement->audioUrl = $audioUrl;
        $advertisement->save();
    
        return redirect()->back()->with('success', 'Advert stored successfully');
    }
    public function  delete($id) {
        $advert = radioAdverts::find($id);
        if ($advert) {
            $advert->delete();
            return response()->json(['message' => 'advert deleted successfully'],200);

        }
        else {
            return response()->json(['error' => 'advert not found'],404);

        }

    }
    public function  edit($id) {
        $advert = radioAdverts::find($id);
        return view("radio-adverts.edit", compact("advert"));
    }
    public function update(Request $request, $id)
    {
        $validatedData = $request->validate([
            'title' => 'required',
            'startDate' => 'required',
            'endDate' => 'required',
            'advertVideo' => 'mimetypes:video/mp4,video/avi,image/gif,video/mpeg,video/quicktime|max:10240000',
        ]);

        $advertisement = radioAdverts::find($id);

        if (!$advertisement) {
            return redirect()->back()->with('error', 'Advert not found.');
        }

        $advertisement->title = $validatedData['title'];
        $advertisement->startDate = $validatedData['startDate'];
        $advertisement->endDate = $validatedData['endDate'];

        if ($request->hasFile('advertVideo')) {
            $file = $request->file('advertVideo');
            $destinationPath = public_path('uploads');

            if ($advertisement->videoUrl) {
                // Delete the existing image file
                $existingVideoPath = public_path($advertisement->videoUrl);
                if (file_exists($existingVideoPath)) {
                    unlink($existingVideoPath);
                }
            }

            $fileName = '_' . time() . '.' . \App\Helpers\Helper::SafeUploadExtension($file);
            $file->move($destinationPath, $fileName);
            $advertisement->videoUrl = 'uploads/' . $fileName;
        }

        $advertisement->save();

        return redirect()->back()->with('success', 'Advert updated successfully.');
    }
    public function search(Request $request)
    {
        $searchText = $request->input('searchText');

        // Perform the search query
        $searchResults = radioAdverts::where(function ($query) use ($searchText) {
            $query->where('title', 'LIKE', '%' . $searchText . '%');
        })->paginate(6);

        // Return the search results back to the view
        return redirect()->back()->with('searchResults', $searchResults);
    }

}

