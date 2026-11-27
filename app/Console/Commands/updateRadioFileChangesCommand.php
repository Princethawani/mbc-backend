<?php

namespace App\Console\Commands;

use App\Models\RadioStreamPrograms;
use Illuminate\Console\Command;

class updateRadioFileChangesCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'update:radio-file-changes';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'check the contents of the live radio programs schedule if it has changed and upd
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
        $latestProgram = RadioStreamPrograms::latest()->first();

        // Compare the latest program with the extracted file contents
        if ($latestProgram && $latestProgram->name !== $fileContents) {
            // Insert the new program into the live_programs table
            $newProgram = new RadioStreamPrograms();
            $newProgram->name = $fileContents;
            $newProgram->save();
        }
        $this->info('File changes checked successfully.');
    }
}
