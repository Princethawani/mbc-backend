<?php

namespace App\Http\Controllers;

use Exception;
use App\Models\radioAdverts;
use App\Services\MediaStorage;
use App\Services\Approvals;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Response;
use App\Http\Controllers\Concerns\ListsScheduledAdverts;

class RadioAdvertsController extends Controller
{
    use ListsScheduledAdverts;

    //
    public function index(Request $request) {
        return view("radio-adverts.index", $this->scheduledAdvertListing(radioAdverts::class, $request));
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
            $audioUrl = MediaStorage::store($request->file('advertAudio'), 'adverts/radio');
        } catch (\Throwable $exception) {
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
        $approval = Approvals::submit('radio_advert', $advertisement, 'create');
    
        return redirect()->back()->with('success', Approvals::message($approval, 'Advert stored successfully'));
    }
    public function  delete($id) {
        $advert = radioAdverts::find($id);
        if ($advert) {
            MediaStorage::delete($advert->audioUrl);
            Approvals::withdraw('radio_advert', (int) $advert->id);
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
            // Radio adverts are audio (column audioUrl); same rules as when creating one.
            'advertAudio' => 'nullable|mimetypes:audio/mpeg,audio/wav,audio/ogg|max:10240',
        ]);

        $advertisement = radioAdverts::find($id);

        if (!$advertisement) {
            return redirect()->back()->with('error', 'Advert not found.');
        }

        $advertisement->title = $validatedData['title'];
        $advertisement->startDate = $validatedData['startDate'];
        $advertisement->endDate = $validatedData['endDate'];

        $oldUrl = null;
        if ($request->hasFile('advertAudio')) {
            $oldUrl = $advertisement->audioUrl;
            $advertisement->audioUrl = MediaStorage::store($request->file('advertAudio'), 'adverts/radio');
        }

        $changes = Approvals::diff($advertisement);
        $advertisement->save();
        $approval = Approvals::submit('radio_advert', $advertisement, 'update', $changes);
        MediaStorage::delete($oldUrl);

        return redirect()->back()->with('success', Approvals::message($approval, 'Advert updated successfully.'));
    }
    public function search(Request $request)
    {
        // Search now lives on the index as ?q= so results can be paginated and bookmarked.
        return redirect()->route('radio-adverts', ['q' => $request->input('searchText')]);
    }

}

