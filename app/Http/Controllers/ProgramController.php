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

    public function index(Request $request) {
        $search = trim((string) $request->query('q', ''));
        $categoryId = $request->query('category');

        $programs = program::with('category')
            ->withCount(['viewers as viewer_count' => function ($query) {
                $query->select(DB::raw('count(distinct userId)'));
            }])
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('title', 'LIKE', "%{$search}%")
                        ->orWhere('description', 'LIKE', "%{$search}%");
                });
            })
            ->when($categoryId, fn ($query) => $query->where('categoryId', $categoryId))
            ->orderBy('created_at', 'desc')
            ->paginate(12)
            ->withQueryString();

        $categories = Category::orderBy('name')->get(['id', 'name']);
        $agg = DB::selectOne(sprintf(
            'SELECT (SELECT COUNT(*) FROM %s) AS programs, (SELECT COUNT(DISTINCT userId) FROM vod_viewers) AS viewers',
            (new program)->getTable()
        ));
        $stats = [
            'programs'   => (int) $agg->programs,
            'categories' => $categories->count(),
            'viewers'    => (int) $agg->viewers,
        ];

        return view("programs.index", compact('programs', 'categories', 'stats', 'search', 'categoryId'));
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


public function store(Request $request)
{
    ini_set("max_execution_time", 3600);
    ini_set("post_max_size", '1024M');

    $validatedData = $request->validate([
        'title' => 'required',
        'description' => 'required',
        'category' => 'required',
        'subcategory' => 'sometimes',
        'season' => 'sometimes',
        'thumbnail' => 'required|image|mimes:jpeg,png,jpg,gif|max:11048',
        'video' => 'required|mimetypes:video/mp4,video/avi,video/mpeg,video/quicktime|max:512000',
    ]);
//	dd($validatedData->());
	

    try {
        $thumbnail = $request->file('thumbnail');
        if (!$thumbnail->isValid()) {
            return back()->withErrors(['thumbnail' => 'Invalid thumbnail file']);
        }
        $video = $request->file('video');
        if (!$video->isValid()) {
            return back()->withErrors(['video' => 'Invalid video file']);
        }

        $destinationPath = public_path('uploads');

        $thumbNailName = '_' . time() . '.' . \App\Helpers\Helper::SafeUploadExtension($thumbnail);
        $thumbnail_success = $thumbnail->move($destinationPath, $thumbNailName);
        $thumbnailUrl = asset('uploads/' . $thumbNailName);

        $videoName = '_' . time() . '.' . \App\Helpers\Helper::SafeUploadExtension($video);
        $video_success = $video->move($destinationPath, $videoName);
        $videoUrl = asset('uploads/' . $videoName);

        if (!$video_success || !$thumbnail_success) {
            throw new \Exception("Failed to save files");
        }

    } catch (\Exception $exception) {
        return redirect()->back()->withErrors(['upload_error' => $exception->getMessage()]);
    }

    $program = new program();
    $user = auth()->user();
    $program->categoryId = $validatedData["category"];
    $program->subcategoryId = $validatedData["subcategory"] ?? null;
    $program->seasonId = $validatedData["season"] ?? null;
    $program->userId = $user->id;
    $program->title = $validatedData["title"];
    $program->description = $validatedData["description"];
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

            $thumbNailName = '_' . time() . '.' . \App\Helpers\Helper::SafeUploadExtension($file);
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

            $videoName = '_' . time() . '.' . \App\Helpers\Helper::SafeUploadExtension($file);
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
        // Search now lives on the index as ?q= so results can be paginated and bookmarked.
        return redirect()->route('programs', ['q' => $request->input('searchText')]);
    }
	public function destroy($id)
{
    $category = CategoryApp::findOrFail($id);
    $category->delete();

    return response()->json(['message' => 'Category deleted successfully.']);
}

}
