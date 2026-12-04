<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\SubCategory;
use App\Services\MediaStorage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Response;
use Illuminate\Pagination\Paginator;

class CategoryController extends Controller
{
    //
    //
    public function index(Request $request) {
        $search = trim((string) $request->query('q', ''));

        $categories = Category::withCount(['programs', 'subcategories'])
            ->when($search !== '', fn ($query) => $query->where('name', 'LIKE', "%{$search}%"))
            ->orderBy('created_at', 'desc')
            ->paginate(12)
            ->withQueryString();

        $agg = \Illuminate\Support\Facades\DB::selectOne(sprintf(
            'SELECT (SELECT COUNT(*) FROM %s) AS categories, (SELECT COUNT(*) FROM %s) AS subcategories',
            (new Category)->getTable(), (new SubCategory)->getTable()
        ));
        $stats = ['categories' => (int) $agg->categories, 'subcategories' => (int) $agg->subcategories];

        return view("categories.index", compact('categories', 'stats', 'search'));
    }




    public function create() {
        return view("categories.create");
    }

    



    /**
     * Store a newly created category in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request) {
        $validatedData = $request->validate([
            'name' => 'required',
            'image' => 'required|image|mimes:jpeg,png,jpg,gif|max:11048',
        ]);

//        dd($validatedData);
        $name = $validatedData["name"];
        try {
            $imageUrl = MediaStorage::store($request->file('image'), 'categories');
        }
        catch (\Throwable $exception) {
            return Response::json("{$exception->getMessage()}", 400);
        }
        $Category = new Category();
        $user = auth()->user();
        $Category->uploader = $user->id;
        $Category->name = $name;
        $Category->thumbnailUrl = $imageUrl;
        $Category->save();
        return redirect()->back()->with('success', 'Category stored successfully');

    }

    /**
     * Delete a category
     *
     * @param int $id
     * @return \Illuminate\Http\JsonResponse
     */

    public function  delete($id) {
        $category = Category::find($id);
        if ($category) {
            MediaStorage::delete($category->thumbnailUrl);
            $category->delete();
            return response()->json(['message' => 'category deleted successfully'],200);

        }
        else {
            return response()->json(['error' => 'category not found'],404);

        }

    }
    public function  edit($id) {
        $category = Category::find($id);
        return view("categories.edit", compact("category"));
    }

    

    /**
     * Display the specified resource.
     *
     * @param int $id
     * @return \Illuminate\Http\Response
     */
    

    public function  show($id) {
        $category = Category::findOrFail($id);
        $subCategories = SubCategory::with(['seasons' => function ($q) {
                $q->orderByRaw('season_number IS NULL, season_number')->orderBy('id');
            }])
            ->where('categoryId', $id)
            ->orderBy('name')
            ->get();

        // Program counts per subcategory and per season (two grouped queries)
        $subIds = $subCategories->pluck('id');
        $programsPerSub = \DB::table('programs')->whereIn('subcategoryId', $subIds)
            ->selectRaw('subcategoryId, COUNT(*) as total')->groupBy('subcategoryId')->pluck('total', 'subcategoryId');
        $programsPerSeason = \DB::table('programs')->whereIn('seasonId', $subCategories->flatMap->seasons->pluck('id'))
            ->selectRaw('seasonId, COUNT(*) as total')->groupBy('seasonId')->pluck('total', 'seasonId');

        $stats = [
            'subcategories' => $subCategories->count(),
            'seasons'       => $subCategories->sum(fn ($s) => $s->seasons->count()),
            'programs'      => \DB::table('programs')->where('categoryId', $id)->count(),
        ];

        return view("categories.show", compact("category", "subCategories", "programsPerSub", "programsPerSeason", "stats"));
    }




    public function update(Request $request, $id)
    {
        $validatedData = $request->validate([
            'name' => 'required',
            'image' => 'image|mimes:jpeg,png,jpg,gif|max:11048',
        ]);

        $category = Category::find($id);

        if (!$category) {
            return redirect()->back()->with('error', 'category not found.');
        }

        $category->name = $validatedData['name'];

        $oldUrl = null;
        if ($request->hasFile('image')) {
            $oldUrl = $category->thumbnailUrl;
            $category->thumbnailUrl = MediaStorage::store($request->file('image'), 'categories');
        }

        $category->save();
        MediaStorage::delete($oldUrl);

        return redirect()->back()->with('success', 'category updated successfully.');
    }
    public function search(Request $request)
    {
        // Search now lives on the index as ?q= so results can be paginated and bookmarked.
        return redirect()->route('categories', ['q' => $request->input('searchText')]);
    }

    /**
     * DELETE /categories/{id} — used by the delete button on the categories page (AJAX).
     */
    public function destroy($id)
    {
        return $this->delete($id);
    }
}
