<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\advertisement;
use App\Services\MediaStorage;
use App\Services\Approvals;
use Illuminate\Support\Facades\Response;
use App\Http\Controllers\Concerns\ListsScheduledAdverts;

class AdvertisementController extends Controller
{
    use ListsScheduledAdverts;

    //
    public function index(Request $request) {
        return view("advertisements.index", $this->scheduledAdvertListing(advertisement::class, $request));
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
            $videoUrl = MediaStorage::store($request->file('advertVideo'), 'adverts/video');
        } catch (\Throwable $exception) {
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
        $approval = Approvals::submit('advert', $advertisement, 'create');

        // Redirect back with success message
        return redirect()->back()->with('success', Approvals::message($approval, 'Advert stored successfully'));
    }
    public function  delete($id) {
        $advert = advertisement::find($id);
        if ($advert) {
            MediaStorage::delete($advert->videoUrl);
            Approvals::withdraw('advert', (int) $advert->id);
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

        $oldUrl = null;
        if ($request->hasFile('advertVideo')) {
            $oldUrl = $advertisement->videoUrl;
            $advertisement->videoUrl = MediaStorage::store($request->file('advertVideo'), 'adverts/video');
        }

        $changes = Approvals::diff($advertisement);
        $advertisement->save();
        $approval = Approvals::submit('advert', $advertisement, 'update', $changes);
        MediaStorage::delete($oldUrl); // only once the new file is safely recorded

        return redirect()->back()->with('success', Approvals::message($approval, 'Advert updated successfully.'));
    }
    public function search(Request $request)
    {
        // Search now lives on the index as ?q= so results can be paginated and bookmarked.
        return redirect()->route('advertisements', ['q' => $request->input('searchText')]);
    }

}
