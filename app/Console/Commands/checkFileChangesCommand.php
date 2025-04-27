<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use App\Models\TvStreamPrograms;

class checkFileChangesCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'check:file-changes';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'check the contents of the live programs schedule if it has changed and upd
    and updates the database accordingly';

    /**
     * Create a new command instance.
     *
     * @return void
     */
    public function __construct()
    {
        parent::__construct();
    }

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        $fileContents = file_get_contents(public_path('programs.txt'));

        // Retrieve the most recent program from the database
        $latestProgram = TvStreamPrograms::latest()->first();

        // Compare the latest program with the extracted file contents
        if ($latestProgram && $latestProgram->name !== $fileContents) {
            // Insert the new program into the live_programs table
            $newProgram = new TvStreamPrograms();
            $newProgram->name = $fileContents;
            $newProgram->save();
        }
        $this->info('File changes checked successfully.');
    }
}
