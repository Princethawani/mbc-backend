<?php

namespace App\Http\Controllers;
use App\Models\program;
use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Response;
use App\Models\SubCategory;
use App\Models\Season;


class ProgramController extends Controller
{

    public function index() {
        $programs = program::with('category','viewers')->orderBy('created_at', 'desc')->paginate(6);
        $programs->loadCount(['viewers as viewer_count' => function ($query) {
            $query->select(DB::raw('count(distinct userId)'));
        }]);
        return view("programs.index", compact('programs'));
    }
    public function create2() {
        $categories = Category::all();
        $subcategories = []; // Default empty
        $seasons = []; // Default empty

        // Check if categories exist
        if ($categories->isNotEmpty()) {
            $subcategories = $categories->first()->subcategories; // Assuming Category has a `subcategories()` relation
        }

        return view("programs.create", [
            "categories" => $categories,
            "subcategories" => $subcategories,
            "seasons" => $seasons
        ]);
    }

    public function create() {
        $categories = Category::all(); // Fetch all categories

        return view("programs.create", [
            "categories" => $categories,
        ]);
    }

    public function getSubcategories($categoryId)
    {
        // Fetch subcategories for the given category
        $subcategories = SubCategory::where('category_id', $categoryId)->get();
        return response()->json($subcategories);
    }

    public function getSeasons($subcategoryId)
    {
        // Fetch seasons for the given subcategory
        $seasons = Season::where('subcategory_id', $subcategoryId)->get();
        return response()->json($seasons);
    }


    public function store(Request $request) {
//        dd($request->all());
        ini_set("max_execution_time", 3600);
        ini_set("post_max_size", '1024M');
        $validatedData = $request->validate([
            'title' => 'required',
            'description' => 'required',
            'category' => 'required',
            'subcategory' => 'sometimes',
            'season' => 'sometimes',
            'thumbnail' => 'image|mimes:jpeg,png,jpg,gif|max:11048',
            'video' => 'mimetypes:video/mp4,video/avi,video/mpeg,video/quicktime',
        ]);
        $categoryId = $validatedData["category"];
        $subcategoryId = $validatedData["subcategory"];
        $seasonId = $validatedData["season"];
        $title = $validatedData["title"];
        $description = $validatedData["description"];;
        try {
            $thumbnail = $request->file('thumbnail');
            $destinationPath = public_path().'/uploads';
            // If the uploads fail due to file system, you can try doing public_path().'/uploads'
            $thumbNailName = '_' . time() . '.'. $thumbnail->extension();
            $thumbNailType = $thumbnail->getClientMimeType();
            $thumbNailSize = $thumbnail->getSize();
            $destinationPath = public_path('uploads');
            $thumbnail_success = $thumbnail->move($destinationPath, $thumbNailName);
            $thumbnailUrl = asset('uploads/' . $thumbNailName);

            $video = $request->file("video");
            $videoName = '_' . time() . '.'. $video->extension();
            $videoType = $video->getClientMimeType();
            $videoSize = $video->getSize();
            $video_success = $video->move($destinationPath, $videoName);
            $videoUrl = asset('uploads/' . $videoName);
            if(!$video_success || !$thumbnail_success) {
                throw new Exception("failed to save files");
            }
        }
        catch (Exception $exception) {
            return Response::json("{$exception->getMessage()}", 400);
        }
        $program = new program();
        $user = auth()->user();
        $program->categoryId = $categoryId;
        $program->subcategoryId = $subcategoryId;
        $program->seasonId = $seasonId;
        $program->userId = $user->id;
        $program->title = $title;
        $program->description = $description;
        $program->thumbnailUrl = $thumbnailUrl;
        $program->videoUrl = $videoUrl;
        $program->save();
        return redirect()->back()->with('success', 'Program stored successfully');

    }


    public function update(Request $request, $id)
    {
        $validatedData = $request->validate([
            'title' => 'required',
            'description' => 'required',
            'category' => 'required',
            'subcategory' => 'sometimes',
            'season' => 'sometimes',
            'thumbnail' => 'image|mimes:jpeg,png,jpg,gif|max:11048',
            'video' => 'mimetypes:video/mp4,video/avi,video/mpeg,video/quicktime|max:80480',
        ]);

        $program = program::find($id);

        if (!$program) {
            return redirect()->back()->with('error', 'Program not found.');
        }

        $program->title = $validatedData['title'];
        $program->description = $validatedData['description'];
        $program->categoryId = $validatedData['category'];
        if (isset($validatedData['subcategory'])) {
            $program->subcategoryId = $validatedData['subcategory'];
        }

        if (isset($validatedData['season'])) {
            $program->seasonId = $validatedData['season'];
        }

        if ($request->hasFile('thumbnail')) {
            $file = $request->file('thumbnail');
            $destinationPath = public_path('uploads');

            if ($program->thumbnailUrl) {
                // Delete the existing image file
                $existingThumbnailPath = public_path($program->imageUrl);
                if (file_exists($existingThumbnailPath)) {
                    unlink($existingThumbnailPath);
                }
            }

            $thumbNailName = '_' . time() . '.' . $file->getClientOriginalExtension();
            $file->move($destinationPath, $thumbNailName);
            $program->thumbnailUrl = 'uploads/' . $thumbNailName;
        }
        if ($request->hasFile('video')) {
            $file = $request->file('video');
            $destinationPath = public_path('uploads');

            if ($program->videoUrl) {
                // Delete the existing image file
                $existingVideoPath = public_path($program->videoUrl);
                if (file_exists($existingVideoPath)) {
                    unlink($existingVideoPath);
                }
            }

            $videoName = '_' . time() . '.' . $file->getClientOriginalExtension();
            $file->move($destinationPath, $videoName);
            $program->vidoeUrl = 'uploads/' . $videoName;
        }

        $program->save();

        return redirect()->back()->with('success', 'Program updated successfully.');
    }

    
    public function delete($id)
    {
        $program = program::find($id);
        if ($program) {
            $program->delete();
            return response()->json(['message' => 'program deleted successfully'],200);

        } else {
            return response()->json(['error' => 'program not found'],404);

        }
    }


    public function  edit($id) {
        $program = program::with('category')->find($id);
        $categories = Category::all();
        return view("programs.edit", compact("program","categories"));
    }
    public function search(Request $request)
    {
        $searchText = $request->input('searchText');

        // Perform the search query
        $searchResults =  program::with('category','viewers')->where(function ($query) use ($searchText) {
            $query->where('title', 'LIKE', '%' . $searchText . '%')
                ->orWhere('description', 'LIKE', '%' . $searchText . '%');
        })->paginate(6);
        $searchResults->loadCount(['viewers as viewer_count' => function ($query) {
            $query->select(DB::raw('count(distinct userId)'));
        }]);

        // Return the search results back to the view
        return redirect()->back()->with('searchResults', $searchResults);
    }
}
