<?php

namespace App\Http\Controllers;
use App\Models\SubCategory;
use App\Services\MediaStorage;
use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Response;

class SubCategoryController extends Controller
{
    
    public function __construct()
    {
        $this->middleware('auth:sanctum');
    }

    public function create($categoryId) {
        return view("sub-categories.create", ["categoryId" =>$categoryId]);
    }
    public function store(Request $request) {
        $validatedData = $request->validate([
            'name' => 'required',
            'categoryId'=>'required',
            'description'=>'required',
            'thumbnail' => 'required|image|mimes:jpeg,png,jpg,gif|max:11048',
        ]);
        $name = $validatedData["name"];
        $categoryId = $validatedData["categoryId"];
        $description = $validatedData["description"];
        try {
            $thumbnailUrl = MediaStorage::store($request->file('thumbnail'), 'subcategories');
        }
        catch (\Throwable $exception) {
            return Response::json("{$exception->getMessage()}", 400);
        }
        $subCategory = new SubCategory();
        $user = auth()->user();
        $subCategory->uploader = $user->id;
        $subCategory->name = $name;
        $subCategory->categoryId = $categoryId;
        $subCategory->description = $description;
        $subCategory->thumbnailUrl = $thumbnailUrl;
        $subCategory->save();
        return redirect()->back()->with('success', 'Category stored successfully');

    }
    public function  delete($id) {
        $subCategory = SubCategory::find($id);
        if ($subCategory) {
            MediaStorage::delete($subCategory->thumbnailUrl);
            $subCategory->delete();
            return response()->json(['message' => 'Subcategory deleted successfully'],200);
        }
        else {
            return response()->json(['error' => 'Subcategory not found'], 404);
        }

    }
    public function get($id)
    {

        // Retrieve the subcategories based on the selected category
        $subcategories = SubCategory::with('seasons')->where('categoryId', $id)->get();

        // Return the subcategories as a JSON response
        return response()->json($subcategories);
    }
    public function  edit($id) {
        $subCategory = SubCategory::find($id);
        return view("sub-categories.edit", compact("subCategory"));
    }

    public function update(Request $request, $id)
    {
        $validatedData = $request->validate([
            'name' => 'required',
            'description' => 'required',
            'thumbnail' => 'image|mimes:jpeg,png,jpg,gif|max:11048',
        ]);

        $subCategory = SubCategory::find($id);

        if (!$subCategory) {
            return redirect()->back()->with('error', 'sub category not found.');
        }

        $subCategory->name = $validatedData['name'];
        $subCategory->description = $validatedData['description'];

        $oldUrl = null;
        if ($request->hasFile('thumbnail')) {
            $oldUrl = $subCategory->thumbnailUrl;
            $subCategory->thumbnailUrl = MediaStorage::store($request->file('thumbnail'), 'subcategories');
        }

        $subCategory->save();
        MediaStorage::delete($oldUrl);

        return redirect()->back()->with('success', 'sub category updated successfully.');
    }
}
