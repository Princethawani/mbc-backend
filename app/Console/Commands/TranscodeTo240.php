<?php

namespace App\Console\Commands;
use Symfony\Component\Process\Process;
use Illuminate\Console\Command;

class TranscodeTo240 extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'hls240:generate240';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'a command that generate the 240 resolution files for live tv streaming application';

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

        $streamUrl = 'http://167.99.92.105:8000/mibawastudios/hls/live_tv.m3u8';
        $outputPath = '/home/imosys_dev/public_html/mibawa/public/streamUrls/240/VbPonxjjgLZJMcsD3OmT.m3u8';

        $ffmpegCommand = "/usr/bin/ffmpeg -i $streamUrl -vf scale=426x240 -c:a copy $outputPath";
        exec($ffmpegCommand, $output, $returnValue);

        if ($returnValue !== 0) {
            $this->error('Transcoding failed');
        } else {
            $this->info('Transcoding completed');
        }
    }
}
