<?php

namespace App\Http\Controllers;
use Mpdf\Mpdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use DateTime;

class TimesReport extends Controller

{
    //
    public function generateTimesReport(Request  $request)
    {

        $country = $request->input('country');
        $streamType = $request->input('streamType');

            // Generate the content for the PDF
            $content = '
    <html>
    <head>
    <style>
        .header {
            text-align: center;
            margin-bottom: 10px;
        }
        .logo {
            margin-top: -40px;
            width: 100px;
            height: auto;
        }
        .table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
            autosize:2.4;
        }
        .table th,
        .table td {
            border: 1px solid #000;
            padding: 8px;
        }
        h1{
            margin-top: -5px;
        }
        caption {
            font-size: 20px;
        }
        tfoot{
            margin-top: -70px;
        }
    </style>
    </head>
    <body>
        <div class="header">
            <img src="public/logo-horizontal.png" alt="Company Logo" class="logo">
            <h1>Time Vs Views Report</h1>
            <h3>Country: ' . $country . '</h3>
        </div>
    ';

            $totalViewers = [];
            $from0_19s = [];
            $from20_39s = [];
            $from40_59s = [];
            $from60_aboves = [];
            $males = [];
            $females = [];

            $timeRanges = [];
            $startTime = strtotime('00:00');
            $endTime = strtotime('23:59');

            while ($startTime <= $endTime) {
                $startTimeRange = date('H:i', $startTime);
                $endTimeRange = date('H:i', strtotime('+1 hour', $startTime));
                $timeRanges[] = $startTimeRange . '-' . $endTimeRange;
                $startTime = strtotime('+1 hour', $startTime);
            }
            foreach ($timeRanges as $timeRange) {

                // Perform the necessary query based on the time range and demographics
                [$startTime, $endTime] = explode('-', $timeRange);

                if ($country !== "all") {
                    $totalViewersCount = DB::table('users')
                        ->whereIn('id', function ($query) use ($startTime, $endTime) {
                            $query->select('userId')
                                ->from('stream_views')
                                ->whereRaw("TIME_FORMAT(created_at, '%h:%i %p')  BETWEEN '".$startTime."' AND '".$endTime."'");
                        })
                        ->where('country', $country)
                        ->count();

                    $from0_19sCount = DB::table('users')
                        ->whereIn('id', function ($query) use ($startTime, $endTime) {
                            $query->select('userId')
                                ->from('stream_views')
                                ->whereRaw("TIME_FORMAT(created_at, '%h:%i %p')  BETWEEN '".$startTime."' AND '".$endTime."'");
                        })
                        ->where('country', $country)
                        ->whereBetween('age',[0, 19])
                        ->count();

                    $from20_39sCount = DB::table('users')
                        ->whereIn('id', function ($query) use ($startTime, $endTime) {
                            $query->select('userId')
                                ->from('stream_views')
                                ->whereRaw("TIME_FORMAT(created_at, '%h:%i %p') BETWEEN '".$startTime."' AND '".$endTime."'");
                        })
                        ->where('country', $country)
                        ->whereBetween('age',[20, 39])
                        ->count();

                    $from40_59sCount = DB::table('users')
                        ->whereIn('id', function ($query) use ($startTime, $endTime) {
                            $query->select('userId')
                                ->from('stream_views')
                                ->whereRaw("TIME_FORMAT(created_at, '%h:%i %p')  BETWEEN '".$startTime."' AND '".$endTime."'");
                        })
                        ->where('country', $country)
                        ->whereBetween('age',[40, 59])
                        ->count();
                    $from60_abovesCount = DB::table('users')
                        ->whereIn('id', function ($query) use ($startTime, $endTime) {
                            $query->select('userId')
                                ->from('stream_views')
                                ->whereRaw("TIME_FORMAT(created_at, '%h:%i %p')  BETWEEN '".$startTime."' AND '".$endTime."'");
                        })
                        ->where('country', $country)
                        ->whereBetween('age',[60, null])
                        ->count();
                    $malesCount = DB::table('users')
                        ->whereIn('id', function ($query) use ($startTime, $endTime) {
                            $query->select('userId')
                                ->from('stream_views')
                                ->whereRaw("TIME_FORMAT(created_at, '%h:%i %p')  BETWEEN '".$startTime."' AND '".$endTime."'");
                        })
                        ->where('country', $country)
                        ->where('gender','male')
                        ->count();

                    $femalesCount = DB::table('users')
                        ->whereIn('id', function ($query) use ($startTime, $endTime) {
                            $query->select('userId')
                                ->from('stream_views')
                                ->whereRaw("TIME_FORMAT(created_at, '%h:%i %p')  BETWEEN '".$startTime."' AND '".$endTime."'");
                        })
                        ->where('country', $country)
                        ->where('gender','female')
                        ->count();

                }
                else {


                    $totalViewersCount = DB::table('users')
                        ->whereIn('id', function ($query) use ($startTime, $endTime) {
                            $query->select('userId')
                                ->from('stream_views')
                                ->whereRaw("TIME_FORMAT(created_at, '%h:%i %p')  BETWEEN '".$startTime."' AND '".$endTime."'");
                        })
                        ->count();

                    $from0_19sCount = DB::table('users')
                        ->whereIn('id', function ($query) use ($startTime, $endTime) {
                            $query->select('userId')
                                ->from('stream_views')
                                ->whereRaw("TIME_FORMAT(created_at, '%h:%i %p')  BETWEEN '".$startTime."' AND '".$endTime."'");
                        })
                        ->whereBetween('age',[0, 19])
                        ->count();

                    $from20_39sCount = DB::table('users')
                        ->whereIn('id', function ($query) use ($startTime, $endTime) {
                            $query->select('userId')
                                ->from('stream_views')
                                ->whereRaw("TIME_FORMAT(created_at, '%h:%i %p')  BETWEEN '".$startTime."' AND '".$endTime."'");
                        })
                        ->whereBetween('age',[20, 39])
                        ->count();

                    $from40_59sCount = DB::table('users')
                        ->whereIn('id', function ($query) use ($startTime, $endTime) {
                            $query->select('userId')
                                ->from('stream_views')
                                ->whereRaw("TIME_FORMAT(created_at, '%h:%i %p')  BETWEEN '".$startTime."' AND '".$endTime."'");
                        })
                        ->whereBetween('age',[40, 59])
                        ->count();
                    $from60_abovesCount = DB::table('users')
                        ->whereIn('id', function ($query) use ($startTime, $endTime) {
                            $query->select('userId')
                                ->from('stream_views')
                                ->whereRaw("TIME_FORMAT(created_at, '%h:%i %p')  BETWEEN '".$startTime."' AND '".$endTime."'");
                        })
                        ->whereBetween('age',[60, null])
                        ->count();
                    $malesCount = DB::table('users')
                        ->whereIn('id', function ($query) use ($startTime, $endTime) {
                            $query->select('userId')
                                ->from('stream_views')
                                ->whereRaw("TIME_FORMAT(created_at, '%h:%i %p')  BETWEEN '".$startTime."' AND '".$endTime."'");
                        })
                        ->where('gender','male')
                        ->count();

                    $femalesCount = DB::table('users')
                        ->whereIn('id', function ($query) use ($startTime, $endTime) {
                            $query->select('userId')
                                ->from('stream_views')
                                ->whereRaw("TIME_FORMAT(created_at, '%h:%i %p')  BETWEEN '".$startTime."' AND '".$endTime."'");
                        })
                        ->where('gender','female')
                        ->count();

                }

                $totalViewers[] = $totalViewersCount;
                $from0_19s[] = $from0_19sCount;
                $from20_39s[] = $from20_39sCount;
                $from40_59s[] = $from40_59sCount;
                $from60_aboves[] = $from60_abovesCount;
                $males[] = $malesCount;
                $females[] = $femalesCount;

            }

            $content .= '
        <table class="table">
            <caption>Time vs number of viewers on live stream</caption>
            <thead>
                <tr>
                    <th>Time</th>
                    <th>Total views</th>
                    <th>0-19</th>
                    <th>20-39</th>
                    <th>40-59</th>
                    <th>60-above</th>
                    <th>males</th>
                    <th>females</th>
                </tr>
            </thead>
            <tbody>';

            // Iterate over the dates and display the data
            for ($i = 0; $i < count($timeRanges); $i++) {
                $content .= '
            <tr>
                <td>' . $timeRanges[$i] . '</td>
                <td>' . $totalViewers[$i] . '</td>
                <td>'.$from0_19s[$i].'</td>
                <td>'.$from20_39s[$i].'</td>
                <td>'.$from40_59s[$i].'</td>
                <td>'.$from60_aboves[$i].'</td>
                <td>' . $males[$i] . '</td>
                <td>' . $females[$i] . '</td>
            </tr>';
            }

            $content .= '
            </tbody>
            <tfoot>

            </tfoot>
        </table>
    </body>
    </html>';



        // Generate the PDF using mpdf
        $mpdf = new Mpdf(['orientation'=>'L']);
        $mpdf->WriteHTML($content);
        $mpdf->setFooter('{PAGENO}');
        $mpdf->WriteHTML('');
        $mpdf->Output();
        exit;
    }
}
