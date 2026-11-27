<?php

namespace App\Http\Controllers;
use App\Models\SubCategory;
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
            'thumbnailUrl' => 'image|mimes:jpeg,png,jpg,gif|max:11048',
        ]);
        $name = $validatedData["name"];
        $categoryId = $validatedData["categoryId"];
        $description = $validatedData["description"];
        try {
            $file = $request->file('thumbnail');
            $destinationPath = public_path().'/uploads';
            // If the uploads fail due to file system, you can try doing public_path().'/uploads'
            $fileName = '_' . time() . '.'. \App\Helpers\Helper::SafeUploadExtension($file);
            $type = $file->getClientMimeType();
            $size = $file->getSize();
            $destinationPath = public_path('uploads');

            $upload_success = $file->move($destinationPath, $fileName);
            $thumbnailUrl = asset('uploads/' . $fileName);


            if(!$upload_success ) {
                throw new Exception("failed to save file");
            }
        }
        catch (Exception $exception) {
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

        if ($request->hasFile('thumbnail')) {
            $file = $request->file('thumbnail');
            $destinationPath = public_path('uploads');

            if ($subCategory->thumbnailUrl) {
                // Delete the existing image file
                $existingImagePath = public_path($subCategory->thumbnailUrl);
                if (file_exists($existingImagePath)) {
                    unlink($existingImagePath);
                }
            }

            $fileName = '_' . time() . '.' . \App\Helpers\Helper::SafeUploadExtension($file);
            $file->move($destinationPath, $fileName);
            $subCategory->thumbnailUrl = 'uploads/' . $fileName;
        }

        $subCategory->save();

        return redirect()->back()->with('success', 'sub category updated successfully.');
    }
}
