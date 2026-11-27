<?php

namespace App\Http\Controllers;

use App\Models\promoAdverts;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Response;

class PromoAdvertsController extends Controller{

    public function index() {
        $advertisements = promoAdverts::orderBy('created_at', 'desc')->paginate(6);
        return view("promo-adverts.index", compact('advertisements'));
    }

    public function create() {
        return view("promo-adverts.create");
    }
    public function store(Request $request) {
        $validatedData = $request->validate([
            'title' => 'required',
            'startDate' => 'required',
            'endDate' => 'required',
            'advertVideo' => 'mimetypes:video/mp4,video/avi,video/mpeg,video/quicktime|max:10240000',
        ]);
        $title = $validatedData["title"];
        $startDate = $validatedData["startDate"];
        $endDate = $validatedData["endDate"];
        try {
            $file = $request->file('advertVideo');
            $destinationPath = public_path().'/uploads';
            // If the uploads fail due to file system, you can try doing public_path().'/uploads'
            $fileName = '_' . time() . '.'. \App\Helpers\Helper::SafeUploadExtension($file);
            $type = $file->getClientMimeType();
            $size = $file->getSize();
            $destinationPath = public_path('uploads');

            $upload_success = $file->move($destinationPath, $fileName);
//            $videoUrl = asset('uploads/' . $fileName);
            $videoUrl = trim('uploads/' . $fileName);

            if(!$upload_success ) {
                throw new Exception("failed to save file");
            }
        }
        catch (Exception $exception) {
            return Response::json("{$exception->getMessage()}", 400);
        }
        $advertisement = new promoAdverts();
        $user = auth()->user();
        $advertisement->userId = $user->id;
        $advertisement->title = $title;
        $advertisement->startDate = $startDate;
        $advertisement->endDate = $endDate;
        $advertisement->videoUrl = $videoUrl;
        $advertisement->save();
        return redirect()->back()->with('success', 'Advert stored successfully');

    }
    public function  delete($id) {
        $advert = promoAdverts::find($id);
        if ($advert) {
            $existingVideoPath = public_path($advert->videoUrl);
            if (is_file($existingVideoPath)) {
                unlink($existingVideoPath);
            }
            $advert->delete();
            return response()->json(['message' => 'advert deleted successfully'],200);

        }
        else {
            return response()->json(['error' => 'advert not found'],404);

        }

    }
    public function  edit($id) {
        $advert = promoAdverts::find($id);
        return view("promo-adverts.edit", compact("advert"));
    }
    public function update(Request $request, $id)
    {
        $validatedData = $request->validate([
            'title' => 'required',
            'startDate' => 'required',
            'endDate' => 'required',
            'advertVideo' => 'mimetypes:video/mp4,video/avi,video/mpeg,video/quicktime|max:10240000',
        ]);

        $advertisement = promoAdverts::find($id);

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
                if (is_file($existingVideoPath)) {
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
        $searchResults = promoAdverts::where(function ($query) use ($searchText) {
            $query->where('title', 'LIKE', '%' . $searchText . '%');
        })->paginate(6);

        // Return the search results back to the view
        return redirect()->back()->with('searchResults', $searchResults);
    }


}
