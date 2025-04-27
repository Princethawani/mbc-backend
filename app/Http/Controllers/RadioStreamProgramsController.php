<?php

namespace App\Http\Controllers;
use App\Models\RadioStreamPrograms;
use Illuminate\Http\Request;
use PhpOffice\PhpSpreadsheet\IOFactory;

class RadioStreamProgramsController extends Controller
{
    public function index(Request  $request) {

        if ($request->ajax()) {
            $search = $request->get('search');
            $perPage = $request->get('length', 10); // Default to 10 entries per page

            $query = RadioStreamPrograms::query()
                ->select('id','title', 'startTime', 'endTime', 'programDate');

            if ($search) {
                $query->where('title', 'like', "%$search%")
                    ->orWhere('startTime', 'like', "%$search%")
                    ->orWhere('endTime', 'like', "%$search%")
                    ->orWhere('programDate', 'like', "%$search%");
            }

            $programs = $query->paginate($perPage);

            // Add "Actions" column to each program
            $programs->getCollection()->transform(function ($program) {
                $program->actions = '<button type="button" class="btn btn-sm btn-icon item-edit editButton"><i class="bx bxs-edit"></i></button> <button type="button" class="btn btn-sm btn-icon item-trash deleteButton"><i class="bx bxs-trash text-danger"></i></button>';
                return $program;
            });


            return response()->json($programs);
        }


        return view("radio_stream_programs.index");

    }
    public function create() {

        return view("radio_stream_programs.create");
    }
    public function storeRadioStreamPrograms(Request $request)
    {
        // Assuming you have an input file named 'programs.xlsx'
        $file = $request->file('radioStreamPrograms')->getRealPath();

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
            // Create a new RadioProgram record
            RadioStreamPrograms::create([
                'title' => $data[0],
                'startTime' => $data[1],
                'endTime' => $data[2],
                'programDate' => $data[3],
                'uploader' => $user->id,
            ]);
        }

        return redirect()->back()->with('success', 'Radio programs imported successfully.');
    }
    public function  delete($id) {
        $program = RadioStreamPrograms::find($id);
        if ($program) {
            $program->delete();
            return redirect()->back()->with('success', 'program deleted successfully.');
        }
        else {
            return redirect()->back()->with('error', 'Program not found.');
        }

    }
    public function  edit($id) {
        $program = RadioStreamPrograms::find($id);
        return view("radio_stream_programs.edit", compact("program"));
    }
    public function update(Request $request, $id)
    {
        $validatedData = $request->validate([
            'title' => 'required',
            'startTime' => 'required',
            'endTime' => 'required',
            'programDate' => 'required',
        ]);

        $program = RadioStreamPrograms::find($id);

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
}
