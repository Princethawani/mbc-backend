<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\SubcategoryApp;
use App\Models\CategoryApp;
use App\Helpers\Helper;

class SubcategoryAppController extends Controller
{
    

    /**
     * Fetch all categories and their subcategories that have associated programs.
     *
     * This method retrieves all categories from the database and checks for subcategories
     * within each category that have programs associated with them. If no categories
     * are found, it returns an error response. Otherwise, it returns a successful
     * response containing the categories and their subcategories.
     *
     * @return \Illuminate\Http\Response JSON response with the categories and subcategories data
     */


    public function index()
    {
        // Fetch all categories
        $categories = CategoryApp::all();

        // If no categories are found, return an error response
        if ($categories->isEmpty()) {
            return Helper::APIResponse(0, 'No categories found', 404);
        }

        // Fetch subcategories that have programs associated with them, grouped by category
        $categoriesWithSubcategories = $categories->map(function ($category) {
            // For each category, get its subcategories with associated programs
            $subcategories = SubcategoryApp::where('categoryId', $category->id)
                ->whereHas('programs')
                ->get();

            // Return the category and its subcategories
            return [
                'id' => $category->id,
                'category' => $category->name,
                'thumbnail' => $category->thumbnailUrl,
                'subcategory' => $subcategories->map(function ($subcategory) {
                    return [
                        'id' => $subcategory->id,
                        'name' => $subcategory->name,
                        'thumbnail' => $subcategory->thumbnailUrl,
                    ];
                }),
            ];
        });
        

        // Return the response with all categories and their subcategories
        return Helper::APIResponse(1, 'Categories fetched successfully', 200, $categoriesWithSubcategories->toArray());
    }









    /**
     * 
     * Fetch a category by its id and its associated subcategories that have programs.
     * The response will be in the format of an array with one element, containing
     * the category and its subcategories.
     *
     * @param int $categoryId The id of the category to fetch.
     *
     * @return \Illuminate\Http\Response
     */

    public function index2($categoryId)
    {
        // Fetch the category by categoryId
        $category = CategoryApp::find($categoryId);

        // If the category doesn't exist, return an error response
        if (!$category) {
            return Helper::APIResponse(0, 'Category not found', 404);
        }

        // Fetch subcategories that belong to the category and have programs associated with them
        $subcategories = SubcategoryApp::where('categoryId', $categoryId)
            ->whereHas('programs')
            ->get();

        // If no subcategories are found, return a response indicating no subcategories
        if ($subcategories->isEmpty()) {
            return Helper::APIResponse(0, 'No subcategories found for this category', 404);
        }

        // Prepare the response data with subcategories under the category
        return Helper::APIResponse(1, 'Category fetched successfully', 200, [
            [
                'id' => $category->id,
                'category' => $category->name,
                'subcategory' => $subcategories->map(function ($subcategory) {
                    return [
                        'id' => $subcategory->id,
                        'name' => $subcategory->name,
                        'thumbnail' => $subcategory->thumbnailUrl,
                    ];
                }),
            ]
        ]);
    }



    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        //
    }

    /**
     * Display the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function edit($id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, $id)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        //
    }
}
