<?php

namespace App\Http\Controllers;

use App\Models\promoAdverts;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Response;
use App\Services\MediaStorage;
use App\Services\Approvals;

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
            'advertVideo' => 'required|mimetypes:video/mp4,video/avi,video/mpeg,video/quicktime|max:10240000',
        ]);
        $title = $validatedData["title"];
        $startDate = $validatedData["startDate"];
        $endDate = $validatedData["endDate"];
        try {
            $videoUrl = MediaStorage::store($request->file('advertVideo'), 'adverts/promo');
        }
        catch (\Throwable $exception) {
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
        $approval = Approvals::submit('promo_advert', $advertisement, 'create');
        return redirect()->back()->with('success', Approvals::message($approval, 'Advert stored successfully'));

    }
    public function  delete($id) {
        $advert = promoAdverts::find($id);
        if ($advert) {
            MediaStorage::delete($advert->videoUrl);
            Approvals::withdraw('promo_advert', (int) $advert->id);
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

        $oldUrl = null;
        if ($request->hasFile('advertVideo')) {
            $oldUrl = $advertisement->videoUrl;
            $advertisement->videoUrl = MediaStorage::store($request->file('advertVideo'), 'adverts/promo');
        }

        $changes = Approvals::diff($advertisement);
        $advertisement->save();
        $approval = Approvals::submit('promo_advert', $advertisement, 'update', $changes);
        MediaStorage::delete($oldUrl);

        return redirect()->back()->with('success', Approvals::message($approval, 'Advert updated successfully.'));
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
