<?php

namespace App\Http\Controllers;

use App\Events\NewProgram;
use Illuminate\Http\Request;
use App\Models\TvStreamProgram;
use App\Models\TvStreamPrograms;
use App\Models\RadioStreamPrograms;
use PhpOffice\PhpSpreadsheet\IOFactory;

class TvStreamProgramsController extends Controller
{

    public function index(Request  $request) {

        if ($request->ajax()) {
            $search = $request->get('search');
            $perPage = $request->get('length', 10); // Default to 10 entries per page

            $query = TvStreamPrograms::query()
                ->select('id','title', 'startTime', 'endTime', 'programDate');

            if ($search) {
                $query->where('title', 'like', "%$search%")
                    ->orWhere('startTime', 'like', "%$search%")
                    ->orWhere('endTime', 'like', "%$search%")
                    ->orWhere('programDate', 'like', "%$search%");
            }

            $programs = $query->paginate($perPage);
            \Log::info($programs);
            // Add "Actions" column to each program
            $programs->getCollection()->transform(function ($program) {
                $program->actions = '<button type="button" class="btn btn-sm btn-icon item-edit editButton"><i class="bx bxs-edit"></i></button> <button type="button" class="btn btn-sm btn-icon item-trash deleteButton"><i class="bx bxs-trash text-danger"></i></button>';
                return $program;
            });

            return response()->json($programs);
        }


        return view("tv_stream_programs.index");

    }
    public function create() {

        return view("tv_stream_programs.create");
    }
    public function storeTvStreamPrograms(Request $request)
    {
        // Assuming you have an input file named 'programs.xlsx'
        $file = $request->file('tvStreamPrograms')->getRealPath();

        $spreadsheet = IOFactory::load($file);
        $worksheet = $spreadsheet->getActiveSheet();
        $expectedHeader = ['title', 'startTime', 'endTime', 'programDate']; // Adjust the expected header values
        $firstRow = true;
        foreach ($worksheet->getRowIterator() as $row) {
            $data = [];
            $cellIterator = $row->getCellIterator();
            $cellIterator->setIterateOnlyExistingCells(false);

            foreach ($cellIterator as $cell) {
                $data[] = $cell->getFormattedValue();
            }

            if ($firstRow) {
                // Check if the values match the expected header
                if (array_diff($data, $expectedHeader) === []) {
                    $firstRow = false;
                    continue; // Skip the first row (header row)
                }
            }
            $user = auth()->user();
            // Convert date format from dd-mm-yyyy to yyyy-mm-dd

            // Create a new TvProgram record
            TvStreamPrograms::create([
                'title' => $data[0],
                'startTime' => $data[1],
                'endTime' => $data[2],
                'programDate' => $data[3],
                'uploader' => $user->id,
            ]);
        }

        return redirect()->back()->with('success', 'TV programs imported successfully.');
    }
    public function  delete($id) {
        $program = TvStreamPrograms::find($id);
        if ($program) {
            $program->delete();
            return redirect()->back()->with('success', 'program deleted successfully.');
        }
        else {
            return redirect()->back()->with('error', 'Program not found.');
        }

    }

    
    public function  edit($id) {
        $program = TvStreamPrograms::find($id);
        return view("tv_stream_programs.edit", compact("program"));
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
        $validatedData = $request->validate([
            'title' => 'required',
            'startTime' => 'required',
            'endTime' => 'required',
            'programDate' => 'required',
        ]);

        $program = TvStreamPrograms::find($id);

        if (!$program) {
            return redirect()->back()->with('error', 'Program not found.');
        }

        $program->title = $validatedData['title'];
        $program->startTime = $validatedData['startTime'];
        $program->endTime = $validatedData['endTime'];
        $program->programDate = $validatedData['programDate'];
        $program->save();

        return redirect()->back()->with('success', 'program updated successfully.');
    }






/**
 * Store a live program and trigger an event if there is a new program.
 *
 * This function retrieves the program name from the request and compares it
 * with the latest program in the database. If the program name is different,
 * it creates new entries in both the TV and radio stream programs databases
 * and triggers the NewProgram event. If the program name is the same, no
 * changes are made.
 *
 * @param \Illuminate\Http\Request $request The request object containing the program name.
 * @return \Illuminate\Http\JsonResponse JSON response indicating the outcome of the operation.
 */    
    public function storeLiveProgram(Request $request)
    {
        $programName = $request->input('program-name');
    
        // Query the database for the current program name
        $latestProgram = TvStreamPrograms::latest()->first();
    
        // Compare the latest program with the extracted file contents
        if ($latestProgram && $latestProgram->name !== $programName) {
            // Insert the new program into the live_programs table
            $tvNewProgram = new TvStreamPrograms();
            $tvNewProgram->name = $programName;
            $tvNewProgram->save();
    
            $radioNewProgram = new RadioStreamPrograms();
            $radioNewProgram->name = $programName;
            $radioNewProgram->save();
    
            // Trigger the NewProgram event and pass the program name and ID
            event(new NewProgram($programName, $tvNewProgram->id));
    
            return response()->json(['message' => 'Program name updated successfully'], 200);
        }
    
        return response()->json(['message' => 'Program name is the same'], 200);
    }


    




    /**
     * Retrieve the most recent TV stream program.
     *
     * Fetches the latest TV stream program from the database and returns its details in JSON format.
     * If no program is found, a JSON response with an error message is returned.
     *
     * @return \Illuminate\Http\JsonResponse JSON response containing the program details or an error message.
     */
    public function getCurrentProgram()
    {
        $latestProgram = TvStreamPrograms::latest()->first();

        if($latestProgram) {
            return response()->json(['message' => 'No program found'], 404);
        }

        return response()->json([
            'id' => $latestProgram->id,
            'name' => $latestProgram->name,
            'created_at' => $latestProgram->formatted_created_at,
            'updated_at' => $latestProgram->formatted_updated_at
        ]);
    } 
}
