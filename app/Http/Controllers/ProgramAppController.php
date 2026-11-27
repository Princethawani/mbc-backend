<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\ProgramApp;
use App\Models\SubcategoryApp;
use App\Helpers\Helper;
use App\Models\Season;

class ProgramAppController extends Controller
{   public function __construct()
    {
        $this->middleware('auth:sanctum');
    }
    

    

/**
 * Display a listing of programs for a given subcategory.
 *
 * Retrieves all programs associated with the specified subcategory ID and groups them 
 * into seasons and episodes. Returns detailed program information, including 
 * category and subcategory names, season details, and program attributes.
 * If the subcategory does not exist, an error response is returned.
 *
 * @param int $subcategoryId The ID of the subcategory for which programs are to be fetched.
 * @return \Illuminate\Http\Response A JSON response containing the structured list of programs,
 *                                   grouped by seasons and episodes, or an error message if the 
 *                                   subcategory is not found.
 */

    public function index($subcategoryId)
    {
        // Fetch the programs by subcategoryId
        $programs = ProgramApp::where('subcategoryId', $subcategoryId)->get();
   

        // Get the subcategory and category names
        $subcategory = SubcategoryApp::find($subcategoryId);
        $categoryName = $subcategory ? $subcategory->category->name : null;
        $subcategoryName = $subcategory ? $subcategory->name : null;

        // If subcategory not found, return error response
        if (!$subcategory) {
            return Helper::APIResponse(0, 'Subcategory not found', 404);
        }

        // Group programs by 'Seasons' or 'Episodes'
        $groupedPrograms = $programs->groupBy(function ($program) {
            return $program->seasonId ? 'Seasons' : 'Episodes';
        })->map(function ($group) {
            return $group->groupBy('seasonId')->map(function ($seasonGroup) {
                return $seasonGroup->values();
            });
        });

        // Get seasons and episodes with only id, title, thumbnail, season_name, and season_number
        $seasons = $groupedPrograms->get('Seasons', collect())->map(function ($seasonGroup, $seasonId) {
            // Retrieve the season details from the seasons table
            $season = Season::find($seasonId);

            return [
                'seasonId' => $seasonId,
                'season_name' => $season ? $season->name : null,  // Add season name
                'season_number' => $season ? $season->season_number : null,  // Add season number
                'programs' => $seasonGroup->flatten(1)->map(function ($program) {
                    return [
                        'id' => $program->id,
                        'title' => $program->title,
                        'description' => $program->description,
                        'thumbnail' => $program->thumbnailUrl,
                        'videoUrl' => $program->videoUrl,
                    ];
                })->values()->toArray(),
             
            ];
        })
      
            // Sort the seasons by 'season_number' in ascending order
            ->sortBy(function ($season) {
                $seasonModel = Season::find($season['seasonId']);
                return $seasonModel ? $seasonModel->season_number : 0; // Default to 0 if season_number not found
            })
            ->values()
            ->toArray();

        // Get the episodes with the necessary details
        $episodes = $groupedPrograms->get('Episodes', collect())->flatten(1)->map(function ($program) {
            return [
                'id' => $program->id,
                'title' => $program->title,
                'description' => $program->description,
                'thumbnail' => $program->thumbnailUrl,
                'videoUrl' => $program->videoUrl,

            ];
        })->toArray();

        // Handle null cases for empty seasons and episodes
        $seasons = empty($seasons) ? null : $seasons;
        $episodes = empty($episodes) ? null : $episodes;

        // Prepare the output structure with proper nesting
        $output = [
            'Category' => $categoryName,
            'Subcategory' => [
                'name' => $subcategoryName,
                'seasons' => $seasons,
                'episodes' => $episodes,
            ]
        ];

        // Return the response in the desired format
        return Helper::APIResponse(1, 'Programs fetched successfully', 200, [
            [
                'id' => $subcategory->id,
                'category' => $categoryName,
                'subcategory' => $output['Subcategory']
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

    /**
     * GET /api/programs-data
     * All programs (newest first, paginated ?page=N) with their category / subcategory names.
     */
    public function getProgramData(Request $request)
    {
        $programs = ProgramApp::with(['category:id,name', 'subcategory:id,name'])
            ->orderByDesc('created_at')
            ->paginate(20);

        $items = collect($programs->items())->map(function ($program) {
            return [
                'id' => $program->id,
                'title' => $program->title,
                'description' => $program->description,
                'thumbnail' => $program->thumbnailUrl,
                'videoUrl' => $program->videoUrl,
                'category' => optional($program->category)->name,
                'subcategory' => optional($program->subcategory)->name,
                'seasonId' => $program->seasonId,
                'created_at' => $program->created_at,
            ];
        });

        return Helper::APIResponse(1, 'Programs fetched successfully', 200, [
            'programs' => $items,
            'current_page' => $programs->currentPage(),
            'last_page' => $programs->lastPage(),
            'total' => $programs->total(),
        ]);
    }

    /**
     * GET /api/get-programs-data
     * All subcategories that have programs, with their category and program count.
     */
    public function getSubcategories()
    {
        $subcategories = SubcategoryApp::with('category:id,name')
            ->withCount('programs')
            ->having('programs_count', '>', 0)
            ->orderBy('name')
            ->get()
            ->map(function ($subcategory) {
                return [
                    'id' => $subcategory->id,
                    'name' => $subcategory->name,
                    'thumbnail' => $subcategory->thumbnailUrl,
                    'category' => optional($subcategory->category)->name,
                    'categoryId' => $subcategory->categoryId,
                    'programs_count' => $subcategory->programs_count,
                ];
            });

        return Helper::APIResponse(1, 'Subcategories fetched successfully', 200, $subcategories->toArray());
    }
}
