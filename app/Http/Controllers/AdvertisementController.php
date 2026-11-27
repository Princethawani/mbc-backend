<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\advertisement;
use Illuminate\Support\Facades\Response;

class AdvertisementController extends Controller
{
    //
    public function index() {

        $advertisements = Advertisement::orderBy('created_at', 'desc')->paginate(6);
        return view("advertisements.index", compact('advertisements'));
    }
    public function create() {
        return view("advertisements.create");
    }


    public function store(Request $request) {
     //   dd($request->all());
        ini_set("max_execution_time", 3600);
        ini_set("post_max_size", '1024M');
        // Validate the request
        $validatedData = $request->validate([
            'title' => 'required',
            'startDate' => 'required',
            'endDate' => 'required',
            'advertVideo' => 'required|mimetypes:video/mp4,video/avi,video/mpeg,video/quicktime|max:102400000', // Increase the size limit
        ]);

        // Extract validated data
        $title = $validatedData["title"];
        $startDate = $validatedData["startDate"];
        $endDate = $validatedData["endDate"];

        try {
            // File upload
            $file = $request->file('advertVideo');
            $destinationPath = public_path('uploads'); // Use correct destination path
            $fileName = '_' . time() . '.' . \App\Helpers\Helper::SafeUploadExtension($file); // Create a unique file name
            $upload_success = $file->move($destinationPath, $fileName); // Move the file to the uploads folder
            $videoUrl = asset('uploads/' . $fileName); // Get the URL of the uploaded file

            // Check if the upload was successful
            if (!$upload_success) {
                throw new Exception("Failed to save file");
            }
        } catch (Exception $exception) {
            return Response::json(["error" => $exception->getMessage()], 400); // Return error message in case of failure
        }

        // Create and save the advertisement record
        $advertisement = new Advertisement();
        $user = auth()->user();
        $advertisement->userId = $user->id;
        $advertisement->title = $title;
        $advertisement->startDate = $startDate;
        $advertisement->endDate = $endDate;
        $advertisement->videoUrl = $videoUrl;
        $advertisement->save();

        // Redirect back with success message
        return redirect()->back()->with('success', 'Advert stored successfully');
    }
    public function  delete($id) {
        $advert = advertisement::find($id);
        if ($advert) {
            $advert->delete();
            return response()->json(['message' => 'advert deleted successfully'],200);

        }
        else {
            return response()->json(['error' => 'advert not found'],404);

        }

    }
    public function  edit($id) {
        $advert = advertisement::find($id);
        return view("advertisements.edit", compact("advert"));
    }
    public function update(Request $request, $id)
    {
        $validatedData = $request->validate([
            'title' => 'required',
            'startDate' => 'required',
            'endDate' => 'required',
            'advertVideo' => 'mimetypes:video/mp4,video/avi,video/mpeg,video/quicktime|max:10240000',
        ]);

        $advertisement = Advertisement::find($id);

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
        $searchResults = advertisement::where(function ($query) use ($searchText) {
            $query->where('title', 'LIKE', '%' . $searchText . '%');
        })->paginate(6);

        // Return the search results back to the view
        return redirect()->back()->with('searchResults', $searchResults);
    }

}
