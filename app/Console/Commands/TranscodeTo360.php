<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Symfony\Component\Process\Process;

class TranscodeTo360 extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'hls360:generate360';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'this task generate hls files to 360 resolution';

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
        $outputPath = '/home/imosys_dev/public_html/mibawa/public/streamUrls/360/VbPonxjjgLZJMcsD3OmT.m3u8';

        $ffmpegCommand = "/usr/bin/ffmpeg -i $streamUrl -vf scale=640x360 -c:a copy $outputPath";
        exec($ffmpegCommand, $output, $returnValue);

        if ($returnValue !== 0) {
            $this->error('Transcoding failed');
        } else {
            $this->info('Transcoding completed');
        }
    }
}
