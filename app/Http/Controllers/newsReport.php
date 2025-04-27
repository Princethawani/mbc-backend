<?php

namespace App\Http\Controllers;

use App\Models\payment;
use App\Models\newsViewers;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class newsReport extends Controller
{
    //
    public function generateNewsReport(Request  $request) {

        $fromDate = $request->input('fromDate');
        $toDate = $request->input('toDate');
        $country = $request->input('country');
        $streamType = $request->input('streamType');

        // Calculate the difference in days between the two dates
        $diffInDays = abs(strtotime($toDate) - strtotime($fromDate)) / (60 * 60 * 24);

        if ($diffInDays <= 31) {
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
            <h1>News Feed Report</h1>
        </div>
    ';
            if ($streamType == 'tv') {

                // Extract the amount for each day within the date range
                $dates = [];
                $tvfrom0_19s = [];
                $tvfrom20_39s = [];
                $tvfrom40_59s = [];
                $tvfrom60_aboves = [];
                $tvmales = [];
                $tvfemales = [];

                $currentDate = strtotime($fromDate);
                $endDate = strtotime($toDate);

                while ($currentDate <= $endDate) {
                    $date = date('Y-m-d', $currentDate);
                    if ($country !== "all") {
                        $tvfrom0_19 =  DB::table('users')
                            ->whereIn('id', function ($query) use ($date) {
                                $query->select('userId')
                                    ->from('tv_streams')
                                    ->whereDate('created_at', $date)
                                    ->distinct();
                            })
                            ->whereBetween('age', [0, 19])
                            ->where('country', $country)
                            ->count();
                        $tvfrom20_39 =   DB::table('users')
                            ->whereIn('id', function ($query) use ($date) {
                                $query->select('userId')
                                    ->from('tv_streams')
                                    ->whereDate('created_at', $date)
                                    ->distinct();
                            })
                            ->whereBetween('age', [20, 39])
                            ->where('country', $country)
                            ->count();

                        $tvfrom40_59 =   DB::table('users')
                            ->whereIn('id', function ($query) use ($date) {
                                $query->select('userId')
                                    ->from('tv_streams')
                                    ->whereDate('created_at', $date)
                                    ->distinct();
                            })
                            ->whereBetween('age', [40, 59])
                            ->where('country', $country)
                            ->count();

                        $tvfrom60_above =  DB::table('users')
                            ->whereIn('id', function ($query) use ($date) {
                                $query->select('userId')
                                    ->from('tv_streams')
                                    ->whereDate('created_at', $date)
                                    ->distinct();
                            })
                            ->whereBetween('age', [60, null])
                            ->where('country', $country)
                            ->count();
                        $tvmale =  DB::table('users')
                            ->whereIn('id', function ($query) use ($date) {
                                $query->select('userId')
                                    ->from('tv_streams')
                                    ->whereDate('created_at', $date)
                                    ->distinct();
                            })
                            ->where('gender', 'male')
                            ->where('country', $country)
                            ->count();
                        $tvfemale =  DB::table('users')
                            ->whereIn('id', function ($query) use ($date) {
                                $query->select('userId')
                                    ->from('tv_streams')
                                    ->whereDate('created_at', $date)
                                    ->distinct();
                            })
                            ->where('gender', 'female')
                            ->where('country', $country)
                            ->count();

                    } else {
                        $tvfrom0_19 =  DB::table('users')
                            ->whereIn('id', function ($query) use ($date) {
                                $query->select('userId')
                                    ->from('tv_streams')
                                    ->whereDate('created_at', $date)
                                    ->distinct();
                            })
                            ->whereBetween('age', [0, 19])
                            ->count();
                        $tvfrom20_39 =   DB::table('users')
                            ->whereIn('id', function ($query) use ($date) {
                                $query->select('userId')
                                    ->from('tv_streams')
                                    ->whereDate('created_at', $date)
                                    ->distinct();
                            })
                            ->whereBetween('age', [20, 39])
                            ->count();

                        $tvfrom40_59 =   DB::table('users')
                            ->whereIn('id', function ($query) use ($date) {
                                $query->select('userId')
                                    ->from('tv_streams')
                                    ->whereDate('created_at', $date)
                                    ->distinct();
                            })
                            ->whereBetween('age', [40, 59])
                            ->count();

                        $tvfrom60_above =  DB::table('users')
                            ->whereIn('id', function ($query) use ($date) {
                                $query->select('userId')
                                    ->from('tv_streams')
                                    ->whereDate('created_at', $date)
                                    ->distinct();
                            })
                            ->whereBetween('age', [60, null])
                            ->count();
                        $tvmale =  DB::table('users')
                            ->whereIn('id', function ($query) use ($date) {
                                $query->select('userId')
                                    ->from('tv_streams')
                                    ->whereDate('created_at', $date)
                                    ->distinct();
                            })
                            ->where('gender', 'male')
                            ->count();
                        $tvfemale =  DB::table('users')
                            ->whereIn('id', function ($query) use ($date) {
                                $query->select('userId')
                                    ->from('tv_streams')
                                    ->whereDate('created_at', $date)
                                    ->distinct();
                            })
                            ->where('gender', 'female')
                            ->count();

                    }

                    $dates[] = $date;
                    $tvfrom0_19s [] = $tvfrom0_19;
                    $tvfrom20_39s[] = $tvfrom20_39;
                    $tvfrom40_59s[] = $tvfrom40_59;
                    $tvfrom60_aboves[] = $tvfrom60_above;
                    $tvmales[] = $tvmale;
                    $tvfemales[] = $tvfemale;

                    $currentDate = strtotime('+1 day', $currentDate);
                }
                $content .= '
        <table class="table">
            <caption>Number of TV streams from ' . $fromDate . ' to ' . $toDate . '</caption>
            <thead>
                <tr>
                    <th>Date</th>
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
                for ($i = 0; $i < count($dates); $i++) {
                    $content .= '
            <tr>
                <td>' . $dates[$i] . '</td>
                <td>' . $tvfrom0_19s[$i] . '</td>
                <td>' . $tvfrom20_39s[$i] . '</td>
                <td>' . $tvfrom40_59s[$i] . '</td>
                <td>' . $tvfrom60_aboves[$i] . '</td>
                <td>' . $tvmales[$i] . '</td>
                <td>' . $tvfemales[$i] . '</td>
            </tr>';
                }

                $content .= '
            </tbody>
            <tfoot>
                <tr>
                    <td><strong>Total</strong></td>
                    <td><strong>' . array_sum($tvfrom0_19s) . '</strong></td>
                    <td><strong>' . array_sum($tvfrom20_39s) . '</strong></td>
                    <td><strong>' . array_sum($tvfrom40_59s) . '</strong></td>
                    <td><strong>' . array_sum($tvfrom60_aboves) . '</strong></td>
                    <td><strong>' . array_sum($tvmales) . '</strong></td>
                    <td><strong>' . array_sum($tvfemales) . '</strong></td>
                </tr>
            </tfoot>
        </table>';

            }
            elseif ($streamType == 'radio') {

                // Extract the amount for each day within the date range
                $dates = [];
                $radiofrom0_19s = [];
                $radiofrom20_39s = [];
                $radiofrom40_59s = [];
                $radiofrom60_aboves = [];
                $radiomales = [];
                $radiofemales = [];

                $currentDate = strtotime($fromDate);
                $endDate = strtotime($toDate);

                while ($currentDate <= $endDate) {
                    $date = date('Y-m-d', $currentDate);
                    if ($country !== "all") {
                        $radiofrom0_19 =  DB::table('users')
                            ->whereIn('id', function ($query) use ($date) {
                                $query->select('userId')
                                    ->from('radio_streams')
                                    ->whereDate('created_at', $date)
                                    ->distinct();
                            })
                            ->whereBetween('age', [0, 19])
                            ->where('country', $country)
                            ->count();
                        $radiofrom20_39 =   DB::table('users')
                            ->whereIn('id', function ($query) use ($date) {
                                $query->select('userId')
                                    ->from('radio_streams')
                                    ->whereDate('created_at', $date)
                                    ->distinct();
                            })
                            ->whereBetween('age', [20, 39])
                            ->where('country', $country)
                            ->count();

                        $radiofrom40_59 =   DB::table('users')
                            ->whereIn('id', function ($query) use ($date) {
                                $query->select('userId')
                                    ->from('radio_streams')
                                    ->whereDate('created_at', $date)
                                    ->distinct();
                            })
                            ->whereBetween('age', [40, 59])
                            ->where('country', $country)
                            ->count();

                        $radiofrom60_above =  DB::table('users')
                            ->whereIn('id', function ($query) use ($date) {
                                $query->select('userId')
                                    ->from('radio_streams')
                                    ->whereDate('created_at', $date)
                                    ->distinct();
                            })
                            ->whereBetween('age', [60, null])
                            ->where('country', $country)
                            ->count();
                        $radiomale =  DB::table('users')
                            ->whereIn('id', function ($query) use ($date) {
                                $query->select('userId')
                                    ->from('radio_streams')
                                    ->whereDate('created_at', $date)
                                    ->distinct();
                            })
                            ->where('gender', 'male')
                            ->where('country', $country)
                            ->count();
                        $radiofemale =  DB::table('users')
                            ->whereIn('id', function ($query) use ($date) {
                                $query->select('userId')
                                    ->from('radio_streams')
                                    ->whereDate('created_at', $date)
                                    ->distinct();
                            })
                            ->where('gender', 'female')
                            ->where('country', $country)
                            ->count();

                    } else {
                        $radiofrom0_19 =  DB::table('users')
                            ->whereIn('id', function ($query) use ($date) {
                                $query->select('userId')
                                    ->from('radio_streams')
                                    ->whereDate('created_at', $date)
                                    ->distinct();
                            })
                            ->whereBetween('age', [0, 19])
                            ->count();
                        $radiofrom20_39 =   DB::table('users')
                            ->whereIn('id', function ($query) use ($date) {
                                $query->select('userId')
                                    ->from('radio_streams')
                                    ->whereDate('created_at', $date)
                                    ->distinct();
                            })
                            ->whereBetween('age', [20, 39])
                            ->count();

                        $radiofrom40_59 =   DB::table('users')
                            ->whereIn('id', function ($query) use ($date) {
                                $query->select('userId')
                                    ->from('radio_streams')
                                    ->whereDate('created_at', $date)
                                    ->distinct();
                            })
                            ->whereBetween('age', [40, 59])
                            ->count();

                        $radiofrom60_above =  DB::table('users')
                            ->whereIn('id', function ($query) use ($date) {
                                $query->select('userId')
                                    ->from('radio_streams')
                                    ->whereDate('created_at', $date)
                                    ->distinct();
                            })
                            ->whereBetween('age', [60, null])
                            ->count();
                        $radiomale =  DB::table('users')
                            ->whereIn('id', function ($query) use ($date) {
                                $query->select('userId')
                                    ->from('radio_streams')
                                    ->whereDate('created_at', $date)
                                    ->distinct();
                            })
                            ->where('gender', 'male')
                            ->count();
                        $radiofemale =  DB::table('users')
                            ->whereIn('id', function ($query) use ($date) {
                                $query->select('userId')
                                    ->from('radio_streams')
                                    ->whereDate('created_at', $date)
                                    ->distinct();
                            })
                            ->where('gender', 'female')
                            ->count();

                    }

                    $dates[] = $date;
                    $radiofrom0_19s [] = $radiofrom0_19;
                    $radiofrom20_39s[] = $radiofrom20_39;
                    $radiofrom40_59s[] = $radiofrom40_59;
                    $radiofrom60_aboves[] = $radiofrom60_above;
                    $radiomales[] = $radiomale;
                    $radiofemales[] = $radiofemale;

                    $currentDate = strtotime('+1 day', $currentDate);
                }
                $content .= '
        <table class="table">
            <caption>Number of Radio streams from ' . $fromDate . ' to ' . $toDate . '</caption>
            <thead>
                <tr>
                    <th>Date</th>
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
                for ($i = 0; $i < count($dates); $i++) {
                    $content .= '
            <tr>
                <td>' . $dates[$i] . '</td>
                <td>' . $radiofrom0_19s[$i] . '</td>
                <td>' . $radiofrom20_39s[$i] . '</td>
                <td>' . $radiofrom40_59s[$i] . '</td>
                <td>' . $radiofrom60_aboves[$i] . '</td>
                <td>' . $radiomales[$i] . '</td>
                <td>' . $radiofemales[$i] . '</td>
            </tr>';
                }

                $content .= '
            </tbody>
            <tfoot>
                <tr>
                    <td><strong>Total</strong></td>
                    <td><strong>' . array_sum($radiofrom0_19s) . '</strong></td>
                    <td><strong>' . array_sum($radiofrom20_39s) . '</strong></td>
                    <td><strong>' . array_sum($radiofrom40_59s) . '</strong></td>
                    <td><strong>' . array_sum($radiofrom60_aboves) . '</strong></td>
                    <td><strong>' . array_sum($radiomales) . '</strong></td>
                    <td><strong>' . array_sum($radiofemales) . '</strong></td>
                </tr>
            </tfoot>
        </table>';

            }
            else {
                // Extract the amount for each day within the date range
                $dates = [];
                $tvfrom0_19s = [];
                $tvfrom20_39s = [];
                $tvfrom40_59s = [];
                $tvfrom60_aboves = [];
                $tvmales = [];
                $tvfemales = [];

                $currentDate = strtotime($fromDate);
                $endDate = strtotime($toDate);

                while ($currentDate <= $endDate) {
                    $date = date('Y-m-d', $currentDate);
                    if ($country !== "all") {
                        $tvfrom0_19 =  DB::table('users')
                            ->whereIn('id', function ($query) use ($date) {
                                $query->select('userId')
                                    ->from('tv_streams')
                                    ->whereDate('created_at', $date)
                                    ->distinct();
                            })
                            ->whereBetween('age', [0, 19])
                            ->where('country', $country)
                            ->count();
                        $tvfrom20_39 =   DB::table('users')
                            ->whereIn('id', function ($query) use ($date) {
                                $query->select('userId')
                                    ->from('tv_streams')
                                    ->whereDate('created_at', $date)
                                    ->distinct();
                            })
                            ->whereBetween('age', [20, 39])
                            ->where('country', $country)
                            ->count();

                        $tvfrom40_59 =   DB::table('users')
                            ->whereIn('id', function ($query) use ($date) {
                                $query->select('userId')
                                    ->from('tv_streams')
                                    ->whereDate('created_at', $date)
                                    ->distinct();
                            })
                            ->whereBetween('age', [40, 59])
                            ->where('country', $country)
                            ->count();

                        $tvfrom60_above =  DB::table('users')
                            ->whereIn('id', function ($query) use ($date) {
                                $query->select('userId')
                                    ->from('tv_streams')
                                    ->whereDate('created_at', $date)
                                    ->distinct();
                            })
                            ->whereBetween('age', [60, null])
                            ->where('country', $country)
                            ->count();
                        $tvmale =  DB::table('users')
                            ->whereIn('id', function ($query) use ($date) {
                                $query->select('userId')
                                    ->from('tv_streams')
                                    ->whereDate('created_at', $date)
                                    ->distinct();
                            })
                            ->where('gender', 'male')
                            ->where('country', $country)
                            ->count();
                        $tvfemale =  DB::table('users')
                            ->whereIn('id', function ($query) use ($date) {
                                $query->select('userId')
                                    ->from('tv_streams')
                                    ->whereDate('created_at', $date)
                                    ->distinct();
                            })
                            ->where('gender', 'female')
                            ->where('country', $country)
                            ->count();

                    } else {
                        $tvfrom0_19 =  DB::table('users')
                            ->whereIn('id', function ($query) use ($date) {
                                $query->select('userId')
                                    ->from('tv_streams')
                                    ->whereDate('created_at', $date)
                                    ->distinct();
                            })
                            ->whereBetween('age', [0, 19])
                            ->count();
                        $tvfrom20_39 =   DB::table('users')
                            ->whereIn('id', function ($query) use ($date) {
                                $query->select('userId')
                                    ->from('tv_streams')
                                    ->whereDate('created_at', $date)
                                    ->distinct();
                            })
                            ->whereBetween('age', [20, 39])
                            ->count();

                        $tvfrom40_59 =   DB::table('users')
                            ->whereIn('id', function ($query) use ($date) {
                                $query->select('userId')
                                    ->from('tv_streams')
                                    ->whereDate('created_at', $date)
                                    ->distinct();
                            })
                            ->whereBetween('age', [40, 59])
                            ->count();

                        $tvfrom60_above =  DB::table('users')
                            ->whereIn('id', function ($query) use ($date) {
                                $query->select('userId')
                                    ->from('tv_streams')
                                    ->whereDate('created_at', $date)
                                    ->distinct();
                            })
                            ->whereBetween('age', [60, null])
                            ->count();
                        $tvmale =  DB::table('users')
                            ->whereIn('id', function ($query) use ($date) {
                                $query->select('userId')
                                    ->from('tv_streams')
                                    ->whereDate('created_at', $date)
                                    ->distinct();
                            })
                            ->where('gender', 'male')
                            ->count();
                        $tvfemale =  DB::table('users')
                            ->whereIn('id', function ($query) use ($date) {
                                $query->select('userId')
                                    ->from('tv_streams')
                                    ->whereDate('created_at', $date)
                                    ->distinct();
                            })
                            ->where('gender', 'female')
                            ->count();

                    }

                    $dates[] = $date;
                    $tvfrom0_19s [] = $tvfrom0_19;
                    $tvfrom20_39s[] = $tvfrom20_39;
                    $tvfrom40_59s[] = $tvfrom40_59;
                    $tvfrom60_aboves[] = $tvfrom60_above;
                    $tvmales[] = $tvmale;
                    $tvfemales[] = $tvfemale;

                    $currentDate = strtotime('+1 day', $currentDate);
                }
                $content .= '
        <table class="table">
            <caption>Number of TV streams from ' . $fromDate . ' to ' . $toDate . '</caption>
            <thead>
                <tr>
                    <th>Date</th>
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
                for ($i = 0; $i < count($dates); $i++) {
                    $content .= '
            <tr>
                <td>' . $dates[$i] . '</td>
                <td>' . $tvfrom0_19s[$i] . '</td>
                <td>' . $tvfrom20_39s[$i] . '</td>
                <td>' . $tvfrom40_59s[$i] . '</td>
                <td>' . $tvfrom60_aboves[$i] . '</td>
                <td>' . $tvmales[$i] . '</td>
                <td>' . $tvfemales[$i] . '</td>
            </tr>';
                }

                $content .= '
            </tbody>
            <tfoot>
                <tr>
                    <td><strong>Total</strong></td>
                    <td><strong>' . array_sum($tvfrom0_19s) . '</strong></td>
                    <td><strong>' . array_sum($tvfrom20_39s) . '</strong></td>
                    <td><strong>' . array_sum($tvfrom40_59s) . '</strong></td>
                    <td><strong>' . array_sum($tvfrom60_aboves) . '</strong></td>
                    <td><strong>' . array_sum($tvmales) . '</strong></td>
                    <td><strong>' . array_sum($tvfemales) . '</strong></td>
                </tr>
            </tfoot>
        </table><br><br>';

                // Extract the amount for each day within the date range
                $dates = [];
                $radiofrom0_19s = [];
                $radiofrom20_39s = [];
                $radiofrom40_59s = [];
                $radiofrom60_aboves = [];
                $radiomales = [];
                $radiofemales = [];

                $currentDate = strtotime($fromDate);
                $endDate = strtotime($toDate);

                while ($currentDate <= $endDate) {
                    $date = date('Y-m-d', $currentDate);
                    if ($country !== "all") {
                        $radiofrom0_19 =  DB::table('users')
                            ->whereIn('id', function ($query) use ($date) {
                                $query->select('userId')
                                    ->from('radio_streams')
                                    ->whereDate('created_at', $date)
                                    ->distinct();
                            })
                            ->whereBetween('age', [0, 19])
                            ->where('country', $country)
                            ->count();
                        $radiofrom20_39 =   DB::table('users')
                            ->whereIn('id', function ($query) use ($date) {
                                $query->select('userId')
                                    ->from('radio_streams')
                                    ->whereDate('created_at', $date)
                                    ->distinct();
                            })
                            ->whereBetween('age', [20, 39])
                            ->where('country', $country)
                            ->count();

                        $radiofrom40_59 =   DB::table('users')
                            ->whereIn('id', function ($query) use ($date) {
                                $query->select('userId')
                                    ->from('radio_streams')
                                    ->whereDate('created_at', $date)
                                    ->distinct();
                            })
                            ->whereBetween('age', [40, 59])
                            ->where('country', $country)
                            ->count();

                        $radiofrom60_above =  DB::table('users')
                            ->whereIn('id', function ($query) use ($date) {
                                $query->select('userId')
                                    ->from('radio_streams')
                                    ->whereDate('created_at', $date)
                                    ->distinct();
                            })
                            ->whereBetween('age', [60, null])
                            ->where('country', $country)
                            ->count();
                        $radiomale =  DB::table('users')
                            ->whereIn('id', function ($query) use ($date) {
                                $query->select('userId')
                                    ->from('radio_streams')
                                    ->whereDate('created_at', $date)
                                    ->distinct();
                            })
                            ->where('gender', 'male')
                            ->where('country', $country)
                            ->count();
                        $radiofemale =  DB::table('users')
                            ->whereIn('id', function ($query) use ($date) {
                                $query->select('userId')
                                    ->from('radio_streams')
                                    ->whereDate('created_at', $date)
                                    ->distinct();
                            })
                            ->where('gender', 'female')
                            ->where('country', $country)
                            ->count();

                    } else {
                        $radiofrom0_19 =  DB::table('users')
                            ->whereIn('id', function ($query) use ($date) {
                                $query->select('userId')
                                    ->from('radio_streams')
                                    ->whereDate('created_at', $date)
                                    ->distinct();
                            })
                            ->whereBetween('age', [0, 19])
                            ->count();
                        $radiofrom20_39 =   DB::table('users')
                            ->whereIn('id', function ($query) use ($date) {
                                $query->select('userId')
                                    ->from('radio_streams')
                                    ->whereDate('created_at', $date)
                                    ->distinct();
                            })
                            ->whereBetween('age', [20, 39])
                            ->count();

                        $radiofrom40_59 =   DB::table('users')
                            ->whereIn('id', function ($query) use ($date) {
                                $query->select('userId')
                                    ->from('radio_streams')
                                    ->whereDate('created_at', $date)
                                    ->distinct();
                            })
                            ->whereBetween('age', [40, 59])
                            ->count();

                        $radiofrom60_above =  DB::table('users')
                            ->whereIn('id', function ($query) use ($date) {
                                $query->select('userId')
                                    ->from('radio_streams')
                                    ->whereDate('created_at', $date)
                                    ->distinct();
                            })
                            ->whereBetween('age', [60, null])
                            ->count();
                        $radiomale =  DB::table('users')
                            ->whereIn('id', function ($query) use ($date) {
                                $query->select('userId')
                                    ->from('radio_streams')
                                    ->whereDate('created_at', $date)
                                    ->distinct();
                            })
                            ->where('gender', 'male')
                            ->count();
                        $radiofemale =  DB::table('users')
                            ->whereIn('id', function ($query) use ($date) {
                                $query->select('userId')
                                    ->from('radio_streams')
                                    ->whereDate('created_at', $date)
                                    ->distinct();
                            })
                            ->where('gender', 'female')
                            ->count();

                    }

                    $dates[] = $date;
                    $radiofrom0_19s [] = $radiofrom0_19;
                    $radiofrom20_39s[] = $radiofrom20_39;
                    $radiofrom40_59s[] = $radiofrom40_59;
                    $radiofrom60_aboves[] = $radiofrom60_above;
                    $radiomales[] = $radiomale;
                    $radiofemales[] = $radiofemale;

                    $currentDate = strtotime('+1 day', $currentDate);
                }
                $content .= '
        <table class="table">
            <caption>Number of Radio streams from ' . $fromDate . ' to ' . $toDate . '</caption>
            <thead>
                <tr>
                    <th>Date</th>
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
                for ($i = 0; $i < count($dates); $i++) {
                    $content .= '
            <tr>
                <td>' . $dates[$i] . '</td>
                <td>' . $radiofrom0_19s[$i] . '</td>
                <td>' . $radiofrom20_39s[$i] . '</td>
                <td>' . $radiofrom40_59s[$i] . '</td>
                <td>' . $radiofrom60_aboves[$i] . '</td>
                <td>' . $radiomales[$i] . '</td>
                <td>' . $radiofemales[$i] . '</td>
            </tr>';
                }

                $content .= '
            </tbody>
            <tfoot>
                <tr>
                    <td><strong>Total</strong></td>
                    <td><strong>' . array_sum($radiofrom0_19s) . '</strong></td>
                    <td><strong>' . array_sum($radiofrom20_39s) . '</strong></td>
                    <td><strong>' . array_sum($radiofrom40_59s) . '</strong></td>
                    <td><strong>' . array_sum($radiofrom60_aboves) . '</strong></td>
                    <td><strong>' . array_sum($radiomales) . '</strong></td>
                    <td><strong>' . array_sum($radiofemales) . '</strong></td>
                </tr>
            </tfoot>
        </table>';


            }
        }
        else {
            if ($streamType == 'tv') {
                // Create a Carbon instance from the input date
                $fromCarbonDate = Carbon::parse($fromDate);
                $toCarbonDate = Carbon::parse($toDate);

                // Extract the year, month, and day
                $fromYear = $fromCarbonDate->year;
                $toYear = $toCarbonDate->year;
                $fromMonth = $fromCarbonDate->month;
                $toMonth = $toCarbonDate->month;
                $fromDay = $fromCarbonDate->day;
                $toDay = $toCarbonDate->day;

                // Initialize an array to store the monthly revenue
                $monthlyRevenue = [];
                $allRevenue = [];
                $tvfrom0_19s = [];
                $tvallfrom0_19s = 0;
                $tvfrom20_39s = [];
                $tvallfrom20_39s = 0;
                $tvfrom40_59s = [];
                $tvallfrom40_59s = 0;
                $tvfrom60_aboves = [];
                $tvallfrom60_aboves = 0;
                $tvmales = [];
                $tvallmales = 0;
                $tvfemales = [];
                $tvallfemales = 0;

                for ($year = $fromYear; $year <= $toYear; $year++) {
                    $startMonth = ($year === $fromYear) ? $fromMonth : 1;
                    $endMonth = ($year === $toYear) ? $toMonth : 12;

                    for ($month = $startMonth; $month <= $endMonth; $month++) {
                        $startOfMonth = $year . '-' . str_pad($month, 2, '0', STR_PAD_LEFT) . '-' . (($year === $fromYear && $month === $fromMonth) ? $fromDay : '01');

                        // Adjust the end of the month based on the year and month
                        if ($year === $toYear && $month === $toMonth) {
                            $endOfMonth = $year . '-' . str_pad($month, 2, '0', STR_PAD_LEFT) . '-' . $toDay;
                        } else {
                            $endOfMonth = $year . '-' . str_pad($month, 2, '0', STR_PAD_LEFT) . '-31';
                        }
                        if ($country != "all") {
                            $revenue = Payment::join('users', 'payments.userId', '=', 'users.id')
                                ->whereBetween('payments.created_at', [$startOfMonth, $endOfMonth])
                                ->where('users.country', $country)
                                ->sum('payments.amount');
                            $tvfrom0_19 =  DB::table('users')
                                ->whereIn('id', function ($query) use ($startOfMonth, $endOfMonth) {
                                    $query->select('userId')
                                        ->from('tv_streams')
                                        ->whereBetween('created_at', [$startOfMonth, $endOfMonth])
                                        ->distinct();
                                })
                                ->whereBetween('age', [0, 19])
                                ->where('country', $country)
                                ->count();
                            $tvfrom20_39 =   DB::table('users')
                                ->whereIn('id', function ($query) use ($startOfMonth, $endOfMonth) {
                                    $query->select('userId')
                                        ->from('tv_streams')
                                        ->whereBetween('created_at', [$startOfMonth, $endOfMonth])
                                        ->distinct();
                                })
                                ->whereBetween('age', [20, 39])
                                ->where('country', $country)
                                ->count();

                            $tvfrom40_59 =   DB::table('users')
                                ->whereIn('id', function ($query) use ($startOfMonth, $endOfMonth) {
                                    $query->select('userId')
                                        ->from('tv_streams')
                                        ->whereBetween('created_at', [$startOfMonth, $endOfMonth])
                                        ->distinct();
                                })
                                ->whereBetween('age', [40, 59])
                                ->where('country', $country)
                                ->count();

                            $tvfrom60_above =  DB::table('users')
                                ->whereIn('id', function ($query) use ($startOfMonth, $endOfMonth) {
                                    $query->select('userId')
                                        ->from('tv_streams')
                                        ->whereBetween('created_at', [$startOfMonth, $endOfMonth])
                                        ->distinct();
                                })
                                ->whereBetween('age', [60, null])
                                ->where('country', $country)
                                ->count();
                            $tvmale =  DB::table('users')
                                ->whereIn('id', function ($query) use ($startOfMonth, $endOfMonth) {
                                    $query->select('userId')
                                        ->from('tv_streams')
                                        ->whereBetween('created_at', [$startOfMonth, $endOfMonth])
                                        ->distinct();
                                })
                                ->where('gender', 'male')
                                ->where('country', $country)
                                ->count();
                            $tvfemale =  DB::table('users')
                                ->whereIn('id', function ($query) use ($startOfMonth, $endOfMonth) {
                                    $query->select('userId')
                                        ->from('tv_streams')
                                        ->whereBetween('created_at', [$startOfMonth, $endOfMonth])
                                        ->distinct();
                                })
                                ->where('gender', 'female')
                                ->where('country', $country)
                                ->count();

                        } else {
                            $revenue = Payment::join('users', 'payments.userId', '=', 'users.id')
                                ->whereBetween('payments.created_at', [$startOfMonth, $endOfMonth])
                                ->where('users.country', $country)
                                ->sum('payments.amount');
                            $tvfrom0_19 =  DB::table('users')
                                ->whereIn('id', function ($query) use ($startOfMonth, $endOfMonth) {
                                    $query->select('userId')
                                        ->from('tv_streams')
                                        ->whereBetween('created_at', [$startOfMonth, $endOfMonth])
                                        ->distinct();
                                })
                                ->whereBetween('age', [0, 19])
                                ->count();
                            $tvfrom20_39 =   DB::table('users')
                                ->whereIn('id', function ($query) use ($startOfMonth, $endOfMonth) {
                                    $query->select('userId')
                                        ->from('tv_streams')
                                        ->whereBetween('created_at', [$startOfMonth, $endOfMonth])
                                        ->distinct();
                                })
                                ->whereBetween('age', [20, 39])
                                ->count();

                            $tvfrom40_59 =   DB::table('users')
                                ->whereIn('id', function ($query) use ($startOfMonth, $endOfMonth) {
                                    $query->select('userId')
                                        ->from('tv_streams')
                                        ->whereBetween('created_at', [$startOfMonth, $endOfMonth])
                                        ->distinct();
                                })
                                ->whereBetween('age', [40, 59])
                                ->count();

                            $tvfrom60_above =  DB::table('users')
                                ->whereIn('id', function ($query) use ($startOfMonth, $endOfMonth) {
                                    $query->select('userId')
                                        ->from('tv_streams')
                                        ->whereBetween('created_at', [$startOfMonth, $endOfMonth])
                                        ->distinct();
                                })
                                ->whereBetween('age', [60, null])
                                ->count();
                            $tvmale =  DB::table('users')
                                ->whereIn('id', function ($query) use ($startOfMonth, $endOfMonth) {
                                    $query->select('userId')
                                        ->from('tv_streams')
                                        ->whereBetween('created_at', [$startOfMonth, $endOfMonth])
                                        ->distinct();
                                })
                                ->where('gender', 'male')
                                ->count();
                            $tvfemale =  DB::table('users')
                                ->whereIn('id', function ($query) use ($startOfMonth, $endOfMonth) {
                                    $query->select('userId')
                                        ->from('tv_streams')
                                        ->whereBetween('created_at', [$startOfMonth, $endOfMonth])
                                        ->distinct();
                                })
                                ->where('gender', 'female')
                                ->count();


                        }


                        $monthlyRevenue[$year][$month] = $revenue;
                        $allRevenue[$month] = $revenue;
                        $tvfrom0_19s[$year][$month] = $tvfrom0_19;
                        $tvallfrom0_19s += $tvfrom0_19;
                        $tvfrom20_39s[$year][$month] = $tvfrom20_39;
                        $tvallfrom20_39s += $tvfrom20_39;
                        $tvfrom40_59s[$year][$month] = $tvfrom40_59;
                        $tvallfrom40_59s += $tvfrom40_59;
                        $tvfrom60_aboves[$year][$month] = $tvfrom60_above;
                        $tvallfrom60_aboves += $tvfrom60_above;
                        $tvmales[$year][$month] = $tvmale;
                        $tvallmales += $tvmale;
                        $tvfemales[$year][$month] = $tvfemale;
                        $tvallfemales += $tvfemale;
                    }
                }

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
        <h1>Streaming  Report</h1>
    </div>
    ';

                $content .= '
    <table class="table">
        <caption>Number of TV streams  from ' . $fromMonth . '/' . $fromYear . ' to ' . $toMonth . '/' . $toYear . '</caption>
        <thead>
            <tr>
                <th>Month</th>
                <th>0-19</th>
                <th>20-39</th>
                <th>40-59</th>
                <th>60-above</th>
                <th>males</th>
                <th>females</th>
            </tr>
        </thead>
        <tbody>';

                // Iterate over the monthly revenue array
                for ($year = $fromYear; $year <= $toYear; $year++) {
                    for ($month = 1; $month <= 12; $month++) {
                        $monthName = date("F", mktime(0, 0, 0, $month, 1));

                        // Check if the current year and month have data
                        if (isset($monthlyRevenue[$year][$month])) {
                            $tvfrom0_19 = isset($tvfrom0_19s[$year][$month]) ? $tvfrom0_19s[$year][$month] : 0;
                            $tvfrom20_39 = isset($tvfrom20_39s[$year][$month]) ? $tvfrom20_39s[$year][$month] : 0;
                            $tvfrom40_59 = isset($tvfrom40_59s[$year][$month]) ? $tvfrom40_59s[$year][$month] : 0;
                            $tvfrom60_above = isset($tvfrom60_aboves[$year][$month]) ? $tvfrom60_aboves[$year][$month] : 0;
                            $tvmaleCount = isset($tvmales[$year][$month]) ? $tvmales[$year][$month] : 0;
                            $tvfemaleCount = isset($tvfemales[$year][$month]) ? $tvfemales[$year][$month] : 0;

                            // Add the table row for the current month's data
                            $content .= '
        <tr>
            <td>' . $monthName . '/' . $year . '</td>
            <td>' . $tvfrom0_19 . '</td>
            <td>' . $tvfrom20_39 . '</td>
            <td>' . $tvfrom40_59 . '</td>
            <td>' . $tvfrom60_above . '</td>
            <td>' . $tvmaleCount . '</td>
            <td>' . $tvfemaleCount . '</td>
        </tr>';
                        }
                    }
                }


                $content .= '</tbody>

            <tfoot>
               <tr>
                    <td><strong>Total</strong></td>
                    <td><strong>'.$tvallfrom0_19s .'</strong></td>
                    <td><strong>'.$tvallfrom20_39s .'</strong></td>
                    <td><strong>'.$tvallfrom40_59s .'</strong></td>
                    <td><strong>'.$tvallfrom60_aboves .'</strong></td>
                    <td><strong>'.$tvallmales .'</strong></td>
                    <td><strong>'.$tvallfemales .'</strong></td>
              </tr>

        </tfoot>
           </table>
         ';



                $content .= '
    </body>
    </html>';


            }
            elseif ($streamType == 'radio') {
                // Create a Carbon instance from the input date
                $fromCarbonDate = Carbon::parse($fromDate);
                $toCarbonDate = Carbon::parse($toDate);

                // Extract the year, month, and day
                $fromYear = $fromCarbonDate->year;
                $toYear = $toCarbonDate->year;
                $fromMonth = $fromCarbonDate->month;
                $toMonth = $toCarbonDate->month;
                $fromDay = $fromCarbonDate->day;
                $toDay = $toCarbonDate->day;

                // Initialize an array to store the monthly revenue
                $monthlyRevenue = [];
                $allRevenue = [];
                $radiofrom0_19s = [];
                $radioallfrom0_19s = 0;
                $radiofrom20_39s = [];
                $radioallfrom20_39s = 0;
                $radiofrom40_59s = [];
                $radioallfrom40_59s = 0;
                $radiofrom60_aboves = [];
                $radioallfrom60_aboves = 0;
                $radiomales = [];
                $radioallmales = 0;
                $radiofemales = [];
                $radioallfemales = 0;

                for ($year = $fromYear; $year <= $toYear; $year++) {
                    $startMonth = ($year === $fromYear) ? $fromMonth : 1;
                    $endMonth = ($year === $toYear) ? $toMonth : 12;

                    for ($month = $startMonth; $month <= $endMonth; $month++) {
                        $startOfMonth = $year . '-' . str_pad($month, 2, '0', STR_PAD_LEFT) . '-' . (($year === $fromYear && $month === $fromMonth) ? $fromDay : '01');

                        // Adjust the end of the month based on the year and month
                        if ($year === $toYear && $month === $toMonth) {
                            $endOfMonth = $year . '-' . str_pad($month, 2, '0', STR_PAD_LEFT) . '-' . $toDay;
                        } else {
                            $endOfMonth = $year . '-' . str_pad($month, 2, '0', STR_PAD_LEFT) . '-31';
                        }
                        if ($country != "all") {
                            $revenue = Payment::join('users', 'payments.userId', '=', 'users.id')
                                ->whereBetween('payments.created_at', [$startOfMonth, $endOfMonth])
                                ->where('users.country', $country)
                                ->sum('payments.amount');
                            $radiofrom0_19 =  DB::table('users')
                                ->whereIn('id', function ($query) use ($startOfMonth, $endOfMonth) {
                                    $query->select('userId')
                                        ->from('radio_streams')
                                        ->whereBetween('created_at', [$startOfMonth, $endOfMonth])
                                        ->distinct();
                                })
                                ->whereBetween('age', [0, 19])
                                ->where('country', $country)
                                ->count();
                            $radiofrom20_39 =   DB::table('users')
                                ->whereIn('id', function ($query) use ($startOfMonth, $endOfMonth) {
                                    $query->select('userId')
                                        ->from('radio_streams')
                                        ->whereBetween('created_at', [$startOfMonth, $endOfMonth])
                                        ->distinct();
                                })
                                ->whereBetween('age', [20, 39])
                                ->where('country', $country)
                                ->count();

                            $radiofrom40_59 =   DB::table('users')
                                ->whereIn('id', function ($query) use ($startOfMonth, $endOfMonth) {
                                    $query->select('userId')
                                        ->from('radio_streams')
                                        ->whereBetween('created_at', [$startOfMonth, $endOfMonth])
                                        ->distinct();
                                })
                                ->whereBetween('age', [40, 59])
                                ->where('country', $country)
                                ->count();

                            $radiofrom60_above =  DB::table('users')
                                ->whereIn('id', function ($query) use ($startOfMonth, $endOfMonth) {
                                    $query->select('userId')
                                        ->from('radio_streams')
                                        ->whereBetween('created_at', [$startOfMonth, $endOfMonth])
                                        ->distinct();
                                })
                                ->whereBetween('age', [60, null])
                                ->where('country', $country)
                                ->count();
                            $radiomale =  DB::table('users')
                                ->whereIn('id', function ($query) use ($startOfMonth, $endOfMonth) {
                                    $query->select('userId')
                                        ->from('radio_streams')
                                        ->whereBetween('created_at', [$startOfMonth, $endOfMonth])
                                        ->distinct();
                                })
                                ->where('gender', 'male')
                                ->where('country', $country)
                                ->count();
                            $radiofemale =  DB::table('users')
                                ->whereIn('id', function ($query) use ($startOfMonth, $endOfMonth) {
                                    $query->select('userId')
                                        ->from('radio_streams')
                                        ->whereBetween('created_at', [$startOfMonth, $endOfMonth])
                                        ->distinct();
                                })
                                ->where('gender', 'female')
                                ->where('country', $country)
                                ->count();

                        } else {
                            $revenue = Payment::join('users', 'payments.userId', '=', 'users.id')
                                ->whereBetween('payments.created_at', [$startOfMonth, $endOfMonth])
                                ->where('users.country', $country)
                                ->sum('payments.amount');
                            $radiofrom0_19 =  DB::table('users')
                                ->whereIn('id', function ($query) use ($startOfMonth, $endOfMonth) {
                                    $query->select('userId')
                                        ->from('radio_streams')
                                        ->whereBetween('created_at', [$startOfMonth, $endOfMonth])
                                        ->distinct();
                                })
                                ->whereBetween('age', [0, 19])
                                ->count();
                            $radiofrom20_39 =   DB::table('users')
                                ->whereIn('id', function ($query) use ($startOfMonth, $endOfMonth) {
                                    $query->select('userId')
                                        ->from('radio_streams')
                                        ->whereBetween('created_at', [$startOfMonth, $endOfMonth])
                                        ->distinct();
                                })
                                ->whereBetween('age', [20, 39])
                                ->count();

                            $radiofrom40_59 =   DB::table('users')
                                ->whereIn('id', function ($query) use ($startOfMonth, $endOfMonth) {
                                    $query->select('userId')
                                        ->from('radio_streams')
                                        ->whereBetween('created_at', [$startOfMonth, $endOfMonth])
                                        ->distinct();
                                })
                                ->whereBetween('age', [40, 59])
                                ->count();

                            $radiofrom60_above =  DB::table('users')
                                ->whereIn('id', function ($query) use ($startOfMonth, $endOfMonth) {
                                    $query->select('userId')
                                        ->from('radio_streams')
                                        ->whereBetween('created_at', [$startOfMonth, $endOfMonth])
                                        ->distinct();
                                })
                                ->whereBetween('age', [60, null])
                                ->count();
                            $radiomale =  DB::table('users')
                                ->whereIn('id', function ($query) use ($startOfMonth, $endOfMonth) {
                                    $query->select('userId')
                                        ->from('radio_streams')
                                        ->whereBetween('created_at', [$startOfMonth, $endOfMonth])
                                        ->distinct();
                                })
                                ->where('gender', 'male')
                                ->count();
                            $radiofemale =  DB::table('users')
                                ->whereIn('id', function ($query) use ($startOfMonth, $endOfMonth) {
                                    $query->select('userId')
                                        ->from('radio_streams')
                                        ->whereBetween('created_at', [$startOfMonth, $endOfMonth])
                                        ->distinct();
                                })
                                ->where('gender', 'female')
                                ->count();


                        }


                        $monthlyRevenue[$year][$month] = $revenue;
                        $allRevenue[$month] = $revenue;
                        $radiofrom0_19s[$year][$month] = $radiofrom0_19;
                        $radioallfrom0_19s += $radiofrom0_19;
                        $radiofrom20_39s[$year][$month] = $radiofrom20_39;
                        $radioallfrom20_39s += $radiofrom20_39;
                        $radiofrom40_59s[$year][$month] = $radiofrom40_59;
                        $radioallfrom40_59s += $radiofrom40_59;
                        $radiofrom60_aboves[$year][$month] = $radiofrom60_above;
                        $radioallfrom60_aboves += $radiofrom60_above;
                        $radiomales[$year][$month] = $radiomale;
                        $radioallmales += $radiomale;
                        $radiofemales[$year][$month] = $radiofemale;
                        $radioallfemales += $radiofemale;
                    }
                }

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
        <h1>Streaming  Report</h1>
    </div>
    ';

                $content .= '
    <table class="table">
        <caption>Number of Radio streams  from ' . $fromMonth . '/' . $fromYear . ' to ' . $toMonth . '/' . $toYear . '</caption>
        <thead>
            <tr>
                <th>Month</th>
                <th>0-19</th>
                <th>20-39</th>
                <th>40-59</th>
                <th>60-above</th>
                <th>males</th>
                <th>females</th>
            </tr>
        </thead>
        <tbody>';

                // Iterate over the monthly revenue array
                for ($year = $fromYear; $year <= $toYear; $year++) {
                    for ($month = 1; $month <= 12; $month++) {
                        $monthName = date("F", mktime(0, 0, 0, $month, 1));

                        // Check if the current year and month have data
                        if (isset($monthlyRevenue[$year][$month])) {
                            $radiofrom0_19 = isset($radiofrom0_19s[$year][$month]) ? $radiofrom0_19s[$year][$month] : 0;
                            $radiofrom20_39 = isset($radiofrom20_39s[$year][$month]) ? $radiofrom20_39s[$year][$month] : 0;
                            $radiofrom40_59 = isset($radiofrom40_59s[$year][$month]) ? $radiofrom40_59s[$year][$month] : 0;
                            $radiofrom60_above = isset($radiofrom60_aboves[$year][$month]) ? $radiofrom60_aboves[$year][$month] : 0;
                            $radiomaleCount = isset($radiomales[$year][$month]) ? $radiomales[$year][$month] : 0;
                            $radiofemaleCount = isset($radiofemales[$year][$month]) ? $radiofemales[$year][$month] : 0;

                            // Add the table row for the current month's data
                            $content .= '
        <tr>
            <td>' . $monthName . '/' . $year . '</td>
            <td>' . $radiofrom0_19 . '</td>
            <td>' . $radiofrom20_39 . '</td>
            <td>' . $radiofrom40_59 . '</td>
            <td>' . $radiofrom60_above . '</td>
            <td>' . $radiomaleCount . '</td>
            <td>' . $radiofemaleCount . '</td>
        </tr>';
                        }
                    }
                }


                $content .= '</tbody>

            <tfoot>
               <tr>
                    <td><strong>Total</strong></td>
                    <td><strong>'.$radioallfrom0_19s .'</strong></td>
                    <td><strong>'.$radioallfrom20_39s .'</strong></td>
                    <td><strong>'.$radioallfrom40_59s .'</strong></td>
                    <td><strong>'.$radioallfrom60_aboves .'</strong></td>
                    <td><strong>'.$radioallmales .'</strong></td>
                    <td><strong>'.$radioallfemales .'</strong></td>
              </tr>

        </tfoot>
           </table>
         ';



                $content .= '
    </body>
    </html>';

            }
            else {

                // Create a Carbon instance from the input date
                $fromCarbonDate = Carbon::parse($fromDate);
                $toCarbonDate = Carbon::parse($toDate);

                // Extract the year, month, and day
                $fromYear = $fromCarbonDate->year;
                $toYear = $toCarbonDate->year;
                $fromMonth = $fromCarbonDate->month;
                $toMonth = $toCarbonDate->month;
                $fromDay = $fromCarbonDate->day;
                $toDay = $toCarbonDate->day;

                // Initialize an array to store the monthly revenue
                $monthlyRevenue = [];
                $allRevenue = [];
                $tvfrom0_19s = [];
                $tvallfrom0_19s = 0;
                $tvfrom20_39s = [];
                $tvallfrom20_39s = 0;
                $tvfrom40_59s = [];
                $tvallfrom40_59s = 0;
                $tvfrom60_aboves = [];
                $tvallfrom60_aboves = 0;
                $tvmales = [];
                $tvallmales = 0;
                $tvfemales = [];
                $tvallfemales = 0;

                for ($year = $fromYear; $year <= $toYear; $year++) {
                    $startMonth = ($year === $fromYear) ? $fromMonth : 1;
                    $endMonth = ($year === $toYear) ? $toMonth : 12;

                    for ($month = $startMonth; $month <= $endMonth; $month++) {
                        $startOfMonth = $year . '-' . str_pad($month, 2, '0', STR_PAD_LEFT) . '-' . (($year === $fromYear && $month === $fromMonth) ? $fromDay : '01');

                        // Adjust the end of the month based on the year and month
                        if ($year === $toYear && $month === $toMonth) {
                            $endOfMonth = $year . '-' . str_pad($month, 2, '0', STR_PAD_LEFT) . '-' . $toDay;
                        } else {
                            $endOfMonth = $year . '-' . str_pad($month, 2, '0', STR_PAD_LEFT) . '-31';
                        }
                        if ($country != "all") {
                            $revenue = Payment::join('users', 'payments.userId', '=', 'users.id')
                                ->whereBetween('payments.created_at', [$startOfMonth, $endOfMonth])
                                ->where('users.country', $country)
                                ->sum('payments.amount');
                            $tvfrom0_19 =  DB::table('users')
                                ->whereIn('id', function ($query) use ($startOfMonth, $endOfMonth) {
                                    $query->select('userId')
                                        ->from('tv_streams')
                                        ->whereBetween('created_at', [$startOfMonth, $endOfMonth])
                                        ->distinct();
                                })
                                ->whereBetween('age', [0, 19])
                                ->where('country', $country)
                                ->count();
                            $tvfrom20_39 =   DB::table('users')
                                ->whereIn('id', function ($query) use ($startOfMonth, $endOfMonth) {
                                    $query->select('userId')
                                        ->from('tv_streams')
                                        ->whereBetween('created_at', [$startOfMonth, $endOfMonth])
                                        ->distinct();
                                })
                                ->whereBetween('age', [20, 39])
                                ->where('country', $country)
                                ->count();

                            $tvfrom40_59 =   DB::table('users')
                                ->whereIn('id', function ($query) use ($startOfMonth, $endOfMonth) {
                                    $query->select('userId')
                                        ->from('tv_streams')
                                        ->whereBetween('created_at', [$startOfMonth, $endOfMonth])
                                        ->distinct();
                                })
                                ->whereBetween('age', [40, 59])
                                ->where('country', $country)
                                ->count();

                            $tvfrom60_above =  DB::table('users')
                                ->whereIn('id', function ($query) use ($startOfMonth, $endOfMonth) {
                                    $query->select('userId')
                                        ->from('tv_streams')
                                        ->whereBetween('created_at', [$startOfMonth, $endOfMonth])
                                        ->distinct();
                                })
                                ->whereBetween('age', [60, null])
                                ->where('country', $country)
                                ->count();
                            $tvmale =  DB::table('users')
                                ->whereIn('id', function ($query) use ($startOfMonth, $endOfMonth) {
                                    $query->select('userId')
                                        ->from('tv_streams')
                                        ->whereBetween('created_at', [$startOfMonth, $endOfMonth])
                                        ->distinct();
                                })
                                ->where('gender', 'male')
                                ->where('country', $country)
                                ->count();
                            $tvfemale =  DB::table('users')
                                ->whereIn('id', function ($query) use ($startOfMonth, $endOfMonth) {
                                    $query->select('userId')
                                        ->from('tv_streams')
                                        ->whereBetween('created_at', [$startOfMonth, $endOfMonth])
                                        ->distinct();
                                })
                                ->where('gender', 'female')
                                ->where('country', $country)
                                ->count();

                        } else {
                            $revenue = Payment::join('users', 'payments.userId', '=', 'users.id')
                                ->whereBetween('payments.created_at', [$startOfMonth, $endOfMonth])
                                ->where('users.country', $country)
                                ->sum('payments.amount');
                            $tvfrom0_19 =  DB::table('users')
                                ->whereIn('id', function ($query) use ($startOfMonth, $endOfMonth) {
                                    $query->select('userId')
                                        ->from('tv_streams')
                                        ->whereBetween('created_at', [$startOfMonth, $endOfMonth])
                                        ->distinct();
                                })
                                ->whereBetween('age', [0, 19])
                                ->count();
                            $tvfrom20_39 =   DB::table('users')
                                ->whereIn('id', function ($query) use ($startOfMonth, $endOfMonth) {
                                    $query->select('userId')
                                        ->from('tv_streams')
                                        ->whereBetween('created_at', [$startOfMonth, $endOfMonth])
                                        ->distinct();
                                })
                                ->whereBetween('age', [20, 39])
                                ->count();

                            $tvfrom40_59 =   DB::table('users')
                                ->whereIn('id', function ($query) use ($startOfMonth, $endOfMonth) {
                                    $query->select('userId')
                                        ->from('tv_streams')
                                        ->whereBetween('created_at', [$startOfMonth, $endOfMonth])
                                        ->distinct();
                                })
                                ->whereBetween('age', [40, 59])
                                ->count();

                            $tvfrom60_above =  DB::table('users')
                                ->whereIn('id', function ($query) use ($startOfMonth, $endOfMonth) {
                                    $query->select('userId')
                                        ->from('tv_streams')
                                        ->whereBetween('created_at', [$startOfMonth, $endOfMonth])
                                        ->distinct();
                                })
                                ->whereBetween('age', [60, null])
                                ->count();
                            $tvmale =  DB::table('users')
                                ->whereIn('id', function ($query) use ($startOfMonth, $endOfMonth) {
                                    $query->select('userId')
                                        ->from('tv_streams')
                                        ->whereBetween('created_at', [$startOfMonth, $endOfMonth])
                                        ->distinct();
                                })
                                ->where('gender', 'male')
                                ->count();
                            $tvfemale =  DB::table('users')
                                ->whereIn('id', function ($query) use ($startOfMonth, $endOfMonth) {
                                    $query->select('userId')
                                        ->from('tv_streams')
                                        ->whereBetween('created_at', [$startOfMonth, $endOfMonth])
                                        ->distinct();
                                })
                                ->where('gender', 'female')
                                ->count();


                        }


                        $monthlyRevenue[$year][$month] = $revenue;
                        $allRevenue[$month] = $revenue;
                        $tvfrom0_19s[$year][$month] = $tvfrom0_19;
                        $tvallfrom0_19s += $tvfrom0_19;
                        $tvfrom20_39s[$year][$month] = $tvfrom20_39;
                        $tvallfrom20_39s += $tvfrom20_39;
                        $tvfrom40_59s[$year][$month] = $tvfrom40_59;
                        $tvallfrom40_59s += $tvfrom40_59;
                        $tvfrom60_aboves[$year][$month] = $tvfrom60_above;
                        $tvallfrom60_aboves += $tvfrom60_above;
                        $tvmales[$year][$month] = $tvmale;
                        $tvallmales += $tvmale;
                        $tvfemales[$year][$month] = $tvfemale;
                        $tvallfemales += $tvfemale;
                    }
                }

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
        <h1>Streaming  Report</h1>
    </div>
    ';

                $content .= '
    <table class="table">
        <caption>Number of TV streams  from ' . $fromMonth . '/' . $fromYear . ' to ' . $toMonth . '/' . $toYear . '</caption>
        <thead>
            <tr>
                <th>Month</th>
                <th>0-19</th>
                <th>20-39</th>
                <th>40-59</th>
                <th>60-above</th>
                <th>males</th>
                <th>females</th>
            </tr>
        </thead>
        <tbody>';

                // Iterate over the monthly revenue array
                for ($year = $fromYear; $year <= $toYear; $year++) {
                    for ($month = 1; $month <= 12; $month++) {
                        $monthName = date("F", mktime(0, 0, 0, $month, 1));

                        // Check if the current year and month have data
                        if (isset($monthlyRevenue[$year][$month])) {
                            $tvfrom0_19 = isset($tvfrom0_19s[$year][$month]) ? $tvfrom0_19s[$year][$month] : 0;
                            $tvfrom20_39 = isset($tvfrom20_39s[$year][$month]) ? $tvfrom20_39s[$year][$month] : 0;
                            $tvfrom40_59 = isset($tvfrom40_59s[$year][$month]) ? $tvfrom40_59s[$year][$month] : 0;
                            $tvfrom60_above = isset($tvfrom60_aboves[$year][$month]) ? $tvfrom60_aboves[$year][$month] : 0;
                            $tvmaleCount = isset($tvmales[$year][$month]) ? $tvmales[$year][$month] : 0;
                            $tvfemaleCount = isset($tvfemales[$year][$month]) ? $tvfemales[$year][$month] : 0;

                            // Add the table row for the current month's data
                            $content .= '
        <tr>
            <td>' . $monthName . '/' . $year . '</td>
            <td>' . $tvfrom0_19 . '</td>
            <td>' . $tvfrom20_39 . '</td>
            <td>' . $tvfrom40_59 . '</td>
            <td>' . $tvfrom60_above . '</td>
            <td>' . $tvmaleCount . '</td>
            <td>' . $tvfemaleCount . '</td>
        </tr>';
                        }
                    }
                }


                $content .= '</tbody>

            <tfoot>
               <tr>
                    <td><strong>Total</strong></td>
                    <td><strong>'.$tvallfrom0_19s .'</strong></td>
                    <td><strong>'.$tvallfrom20_39s .'</strong></td>
                    <td><strong>'.$tvallfrom40_59s .'</strong></td>
                    <td><strong>'.$tvallfrom60_aboves .'</strong></td>
                    <td><strong>'.$tvallmales .'</strong></td>
                    <td><strong>'.$tvallfemales .'</strong></td>
              </tr>

        </tfoot>
           </table><br><br>
         ';

                // Create a Carbon instance from the input date
                $fromCarbonDate = Carbon::parse($fromDate);
                $toCarbonDate = Carbon::parse($toDate);

                // Extract the year, month, and day
                $fromYear = $fromCarbonDate->year;
                $toYear = $toCarbonDate->year;
                $fromMonth = $fromCarbonDate->month;
                $toMonth = $toCarbonDate->month;
                $fromDay = $fromCarbonDate->day;
                $toDay = $toCarbonDate->day;

                // Initialize an array to store the monthly revenue
                $monthlyRevenue = [];
                $allRevenue = [];
                $radiofrom0_19s = [];
                $radioallfrom0_19s = 0;
                $radiofrom20_39s = [];
                $radioallfrom20_39s = 0;
                $radiofrom40_59s = [];
                $radioallfrom40_59s = 0;
                $radiofrom60_aboves = [];
                $radioallfrom60_aboves = 0;
                $radiomales = [];
                $radioallmales = 0;
                $radiofemales = [];
                $radioallfemales = 0;

                for ($year = $fromYear; $year <= $toYear; $year++) {
                    $startMonth = ($year === $fromYear) ? $fromMonth : 1;
                    $endMonth = ($year === $toYear) ? $toMonth : 12;

                    for ($month = $startMonth; $month <= $endMonth; $month++) {
                        $startOfMonth = $year . '-' . str_pad($month, 2, '0', STR_PAD_LEFT) . '-' . (($year === $fromYear && $month === $fromMonth) ? $fromDay : '01');

                        // Adjust the end of the month based on the year and month
                        if ($year === $toYear && $month === $toMonth) {
                            $endOfMonth = $year . '-' . str_pad($month, 2, '0', STR_PAD_LEFT) . '-' . $toDay;
                        } else {
                            $endOfMonth = $year . '-' . str_pad($month, 2, '0', STR_PAD_LEFT) . '-31';
                        }
                        if ($country != "all") {
                            $revenue = Payment::join('users', 'payments.userId', '=', 'users.id')
                                ->whereBetween('payments.created_at', [$startOfMonth, $endOfMonth])
                                ->where('users.country', $country)
                                ->sum('payments.amount');
                            $radiofrom0_19 =  DB::table('users')
                                ->whereIn('id', function ($query) use ($startOfMonth, $endOfMonth) {
                                    $query->select('userId')
                                        ->from('radio_streams')
                                        ->whereBetween('created_at', [$startOfMonth, $endOfMonth])
                                        ->distinct();
                                })
                                ->whereBetween('age', [0, 19])
                                ->where('country', $country)
                                ->count();
                            $radiofrom20_39 =   DB::table('users')
                                ->whereIn('id', function ($query) use ($startOfMonth, $endOfMonth) {
                                    $query->select('userId')
                                        ->from('radio_streams')
                                        ->whereBetween('created_at', [$startOfMonth, $endOfMonth])
                                        ->distinct();
                                })
                                ->whereBetween('age', [20, 39])
                                ->where('country', $country)
                                ->count();

                            $radiofrom40_59 =   DB::table('users')
                                ->whereIn('id', function ($query) use ($startOfMonth, $endOfMonth) {
                                    $query->select('userId')
                                        ->from('radio_streams')
                                        ->whereBetween('created_at', [$startOfMonth, $endOfMonth])
                                        ->distinct();
                                })
                                ->whereBetween('age', [40, 59])
                                ->where('country', $country)
                                ->count();

                            $radiofrom60_above =  DB::table('users')
                                ->whereIn('id', function ($query) use ($startOfMonth, $endOfMonth) {
                                    $query->select('userId')
                                        ->from('radio_streams')
                                        ->whereBetween('created_at', [$startOfMonth, $endOfMonth])
                                        ->distinct();
                                })
                                ->whereBetween('age', [60, null])
                                ->where('country', $country)
                                ->count();
                            $radiomale =  DB::table('users')
                                ->whereIn('id', function ($query) use ($startOfMonth, $endOfMonth) {
                                    $query->select('userId')
                                        ->from('radio_streams')
                                        ->whereBetween('created_at', [$startOfMonth, $endOfMonth])
                                        ->distinct();
                                })
                                ->where('gender', 'male')
                                ->where('country', $country)
                                ->count();
                            $radiofemale =  DB::table('users')
                                ->whereIn('id', function ($query) use ($startOfMonth, $endOfMonth) {
                                    $query->select('userId')
                                        ->from('radio_streams')
                                        ->whereBetween('created_at', [$startOfMonth, $endOfMonth])
                                        ->distinct();
                                })
                                ->where('gender', 'female')
                                ->where('country', $country)
                                ->count();

                        } else {
                            $revenue = Payment::join('users', 'payments.userId', '=', 'users.id')
                                ->whereBetween('payments.created_at', [$startOfMonth, $endOfMonth])
                                ->where('users.country', $country)
                                ->sum('payments.amount');
                            $radiofrom0_19 =  DB::table('users')
                                ->whereIn('id', function ($query) use ($startOfMonth, $endOfMonth) {
                                    $query->select('userId')
                                        ->from('radio_streams')
                                        ->whereBetween('created_at', [$startOfMonth, $endOfMonth])
                                        ->distinct();
                                })
                                ->whereBetween('age', [0, 19])
                                ->count();
                            $radiofrom20_39 =   DB::table('users')
                                ->whereIn('id', function ($query) use ($startOfMonth, $endOfMonth) {
                                    $query->select('userId')
                                        ->from('radio_streams')
                                        ->whereBetween('created_at', [$startOfMonth, $endOfMonth])
                                        ->distinct();
                                })
                                ->whereBetween('age', [20, 39])
                                ->count();

                            $radiofrom40_59 =   DB::table('users')
                                ->whereIn('id', function ($query) use ($startOfMonth, $endOfMonth) {
                                    $query->select('userId')
                                        ->from('radio_streams')
                                        ->whereBetween('created_at', [$startOfMonth, $endOfMonth])
                                        ->distinct();
                                })
                                ->whereBetween('age', [40, 59])
                                ->count();

                            $radiofrom60_above =  DB::table('users')
                                ->whereIn('id', function ($query) use ($startOfMonth, $endOfMonth) {
                                    $query->select('userId')
                                        ->from('radio_streams')
                                        ->whereBetween('created_at', [$startOfMonth, $endOfMonth])
                                        ->distinct();
                                })
                                ->whereBetween('age', [60, null])
                                ->count();
                            $radiomale =  DB::table('users')
                                ->whereIn('id', function ($query) use ($startOfMonth, $endOfMonth) {
                                    $query->select('userId')
                                        ->from('radio_streams')
                                        ->whereBetween('created_at', [$startOfMonth, $endOfMonth])
                                        ->distinct();
                                })
                                ->where('gender', 'male')
                                ->count();
                            $radiofemale =  DB::table('users')
                                ->whereIn('id', function ($query) use ($startOfMonth, $endOfMonth) {
                                    $query->select('userId')
                                        ->from('radio_streams')
                                        ->whereBetween('created_at', [$startOfMonth, $endOfMonth])
                                        ->distinct();
                                })
                                ->where('gender', 'female')
                                ->count();


                        }

                        $monthlyRevenue[$year][$month] = $revenue;
                        $allRevenue[$month] = $revenue;
                        $radiofrom0_19s[$year][$month] = $radiofrom0_19;
                        $radioallfrom0_19s += $radiofrom0_19;
                        $radiofrom20_39s[$year][$month] = $radiofrom20_39;
                        $radioallfrom20_39s += $radiofrom20_39;
                        $radiofrom40_59s[$year][$month] = $radiofrom40_59;
                        $radioallfrom40_59s += $radiofrom40_59;
                        $radiofrom60_aboves[$year][$month] = $radiofrom60_above;
                        $radioallfrom60_aboves += $radiofrom60_above;
                        $radiomales[$year][$month] = $radiomale;
                        $radioallmales += $radiomale;
                        $radiofemales[$year][$month] = $radiofemale;
                        $radioallfemales += $radiofemale;
                    }
                }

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
        <h1>Streaming  Report</h1>
    </div>
    ';

                $content .= '
    <table class="table">
        <caption>Number of Radio streams  from ' . $fromMonth . '/' . $fromYear . ' to ' . $toMonth . '/' . $toYear . '</caption>
        <thead>
            <tr>
                <th>Month</th>
                <th>0-19</th>
                <th>20-39</th>
                <th>40-59</th>
                <th>60-above</th>
                <th>males</th>
                <th>females</th>
            </tr>
        </thead>
        <tbody>';

                // Iterate over the monthly revenue array
                for ($year = $fromYear; $year <= $toYear; $year++) {
                    for ($month = 1; $month <= 12; $month++) {
                        $monthName = date("F", mktime(0, 0, 0, $month, 1));

                        // Check if the current year and month have data
                        if (isset($monthlyRevenue[$year][$month])) {
                            $radiofrom0_19 = isset($radiofrom0_19s[$year][$month]) ? $radiofrom0_19s[$year][$month] : 0;
                            $radiofrom20_39 = isset($radiofrom20_39s[$year][$month]) ? $radiofrom20_39s[$year][$month] : 0;
                            $radiofrom40_59 = isset($radiofrom40_59s[$year][$month]) ? $radiofrom40_59s[$year][$month] : 0;
                            $radiofrom60_above = isset($radiofrom60_aboves[$year][$month]) ? $radiofrom60_aboves[$year][$month] : 0;
                            $radiomaleCount = isset($radiomales[$year][$month]) ? $radiomales[$year][$month] : 0;
                            $radiofemaleCount = isset($radiofemales[$year][$month]) ? $radiofemales[$year][$month] : 0;

                            // Add the table row for the current month's data
                            $content .= '
        <tr>
            <td>' . $monthName . '/' . $year . '</td>
            <td>' . $radiofrom0_19 . '</td>
            <td>' . $radiofrom20_39 . '</td>
            <td>' . $radiofrom40_59 . '</td>
            <td>' . $radiofrom60_above . '</td>
            <td>' . $radiomaleCount . '</td>
            <td>' . $radiofemaleCount . '</td>
        </tr>';
                        }
                    }
                }


                $content .= '</tbody>

            <tfoot>
               <tr>
                    <td><strong>Total</strong></td>
                    <td><strong>'.$radioallfrom0_19s .'</strong></td>
                    <td><strong>'.$radioallfrom20_39s .'</strong></td>
                    <td><strong>'.$radioallfrom40_59s .'</strong></td>
                    <td><strong>'.$radioallfrom60_aboves .'</strong></td>
                    <td><strong>'.$radioallmales .'</strong></td>
                    <td><strong>'.$radioallfemales .'</strong></td>
              </tr>

        </tfoot>
           </table>
         ';



                $content .= '
    </body>
    </html>';
            }
        }

        // Generate the PDF using mpdf
        $mpdf = new Mpdf(['orientation'=>'L']);
        $mpdf->WriteHTML($content);
        $mpdf->setFooter('{PAGENO}');
        $mpdf->WriteHTML('');
        $mpdf->Output();
        exit;

    }
}
