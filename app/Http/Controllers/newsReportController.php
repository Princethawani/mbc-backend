<?php

namespace App\Http\Controllers;

use App\Models\payment;
use Carbon\Carbon;
use Mpdf\Mpdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class newsReportController extends Controller
{
    //
    public function generateNewsReport(Request  $request)
    {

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
            <h3>Country: ' . $country . '</h3>
        </div>
    ';

            // Extract the amount for each day within the date range
            $dates = [];
            $totalPosteds = [];
            $totalReads = [];
            $males = [];
            $females = [];

            $currentDate = strtotime($fromDate);
            $endDate = strtotime($toDate);

            while ($currentDate <= $endDate) {
                $date = date('Y-m-d', $currentDate);
                if ($country !== "all") {
                    $totalPosted = DB::table('news')
                        ->whereDate('created_at', $date)
                        ->count();

                    $totalRead = DB::table('users')
                        ->whereIn('id', function ($query) use ($date) {
                            $query->select('userId')
                                ->from('news_viewers')
                                ->whereDate('created_at', $date)
                                ->distinct();
                        })
                        ->where('country', $country)
                        ->count();

                    $male = DB::table('users')
                        ->whereIn('id', function ($query) use ($date) {
                            $query->select('userId')
                                ->from('news_viewers')
                                ->whereDate('created_at', $date)
                                ->distinct();
                        })
                        ->where('gender', 'male')
                        ->where('country', $country)
                        ->count();
                    $female = DB::table('users')
                        ->whereIn('id', function ($query) use ($date) {
                            $query->select('userId')
                                ->from('news_viewers')
                                ->whereDate('created_at', $date)
                                ->distinct();
                        })
                        ->where('gender', 'female')
                        ->where('country', $country)
                        ->count();

                } else {
                    $totalPosted = DB::table('news')
                        ->whereDate('created_at', $date)
                        ->count();

                    $totalRead = DB::table('users')
                        ->whereIn('id', function ($query) use ($date) {
                            $query->select('userId')
                                ->from('news_viewers')
                                ->whereDate('created_at', $date)
                                ->distinct();
                        })
                        ->count();

                    $male = DB::table('users')
                        ->whereIn('id', function ($query) use ($date) {
                            $query->select('userId')
                                ->from('news_viewers')
                                ->whereDate('created_at', $date)
                                ->distinct();
                        })
                        ->where('gender', 'male')
                        ->count();
                    $female = DB::table('users')
                        ->whereIn('id', function ($query) use ($date) {
                            $query->select('userId')
                                ->from('news_viewers')
                                ->whereDate('created_at', $date)
                                ->distinct();
                        })
                        ->where('gender', 'female')
                        ->count();

                }

                $dates[] = $date;
                $totalPosteds[] = $totalPosted;
                $totalReads[] = $totalRead;
                $males[] = $male;
                $females[] = $female;

                $currentDate = strtotime('+1 day', $currentDate);
            }
            $mostWatchedArticleTitle = DB::table('news')
                ->join('news_viewers', 'news.id', '=', 'news_viewers.newsId')
                ->select('news.title')
                ->whereBetween('news_viewers.created_at', [$fromDate, $toDate])
                ->groupBy('news.title')
                ->orderByRaw('COUNT(news_viewers.userId) DESC')
                ->first();

            $content .= '
        <table class="table">
            <caption>News articles reads from ' . $fromDate . ' to ' . $toDate . '</caption>
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Total Posted</th>
                    <th>Total Reads</th>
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
                <td>' . $totalPosteds[$i] . '</td>
                <td>' . $totalReads[$i] . '</td>
                <td>' . $males[$i] . '</td>
                <td>' . $females[$i] . '</td>
            </tr>';
            }

            $content .= '
            </tbody>
            <tfoot>
                <tr>
                    <td><strong>Total</strong></td>
                    <td><strong>' . array_sum($totalPosteds) . '</strong></td>
                    <td><strong>' . array_sum($totalReads) . '</strong></td>
                    <td><strong>' . array_sum($males) . '</strong></td>
                    <td><strong>' . array_sum($females) . '</strong></td>
                </tr>
            </tfoot>
        </table>
        <h4>Most read news article: ' . $mostWatchedArticleTitle . '</h4>';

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

            $totalPosteds = [];
            $alltotalPosteds = 0;
            $totalReads = [];
            $alltotalReads = 0;
            $males = [];
            $allmales = 0;
            $females = [];
            $allfemales = 0;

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
                        $totalPosted = DB::table('news')
                            ->whereBetween('created_at', [$startOfMonth,$endOfMonth])
                            ->count();

                        $totalRead = DB::table('users')
                            ->whereIn('id', function ($query) use ($startOfMonth,$endOfMonth) {
                                $query->select('userId')
                                    ->from('news_viewers')
                                    ->whereBetween('created_at', [$startOfMonth, $endOfMonth])
                                    ->distinct();
                            })
                            ->where('country', $country)
                            ->count();

                        $male = DB::table('users')
                            ->whereIn('id', function ($query) use ($startOfMonth,$endOfMonth) {
                                $query->select('userId')
                                    ->from('news_viewers')
                                    ->whereBetween('created_at', [$startOfMonth, $endOfMonth])
                                    ->distinct();
                            })
                            ->where('gender', 'male')
                            ->where('country', $country)
                            ->count();
                        $female = DB::table('users')
                            ->whereIn('id', function ($query) use ($startOfMonth,$endOfMonth) {
                                $query->select('userId')
                                    ->from('news_viewers')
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
                        $totalPosted = DB::table('news')
                            ->whereBetween('created_at', [$startOfMonth, $endOfMonth])
                            ->count();

                        $totalRead = DB::table('users')
                            ->whereIn('id', function ($query) use ($startOfMonth,$endOfMonth) {
                                $query->select('userId')
                                    ->from('news_viewers')
                                    ->whereBetween('created_at', [$startOfMonth, $endOfMonth])
                                    ->distinct();
                            })
                            ->count();

                        $male = DB::table('users')
                            ->whereIn('id', function ($query) use ($startOfMonth,$endOfMonth) {
                                $query->select('userId')
                                    ->from('news_viewers')
                                    ->whereBetween('created_at', [$startOfMonth, $endOfMonth])
                                    ->distinct();
                            })
                            ->where('gender', 'male')
                            ->count();
                        $female = DB::table('users')
                            ->whereIn('id', function ($query) use ($startOfMonth,$endOfMonth) {
                                $query->select('userId')
                                    ->from('news_viewers')
                                    ->whereBetween('created_at', [$startOfMonth, $endOfMonth])
                                    ->distinct();
                            })
                            ->where('gender', 'female')
                            ->count();

                    }

                    $allRevenue[$year][$month] = $revenue;
                    $monthlyRevenue[$year][$month] =$revenue;
                    $totalPosteds[$year][$month] = $totalPosted;
                    $alltotalPosteds  += $totalPosted;
                    $totalReads[$year][$month]= $totalRead;
                    $alltotalReads += $totalRead;
                    $males[$year][$month] = $male;
                    $allmales += $male;
                    $females[$year][$month] = $female;
                    $allfemales += $female;

                }
            }
            $mostWatchedArticleTitle = DB::table('news')
                ->join('news_viewers', 'news.id', '=', 'news_viewers.newsId')
                ->select('news.title')
                ->whereBetween('news_viewers.created_at',[$fromDate, $toDate])
                ->groupBy('news.title')
                ->orderByRaw('COUNT(news_viewers.userId) DESC')
                ->first();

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
        <h1>News Feed  Report</h1>
      <h3>Country: ' . $country . '</h3>

    </div>
    ';

            $content .= '
    <table class="table">
        <caption>News articles read  from ' . $fromMonth . '/' . $fromYear . ' to ' . $toMonth . '/' . $toYear . '</caption>
        <thead>
            <tr>
                <th>Month</th>
                <th>Total Posted</th>
                <th>Total Reads</th>
                <th>Males</th>
                <th>Females</th>
            </tr>
        </thead>
        <tbody>';

            // Iterate over the monthly revenue array
            for ($year = $fromYear; $year <= $toYear; $year++) {
                for ($month = 1; $month <= 12; $month++) {
                    $monthName = date("F", mktime(0, 0, 0, $month, 1));

                    // Check if the current year and month have data
                    if (isset($monthlyRevenue[$year][$month])) {
                        $totalPosted = isset($totalPosteds[$year][$month]) ? $totalPosteds[$year][$month] : 0;
                        $totalRead = isset($totalReads[$year][$month]) ? $totalReads[$year][$month] : 0;
                        $male = isset($males[$year][$month]) ? $males[$year][$month] : 0;
                        $female = isset($females[$year][$month]) ? $females[$year][$month] : 0;

                        // Add the table row for the current month's data
                        $content .= '
                    <tr>
                        <td>' . $monthName . '/' . $year . '</td>
                        <td>' . $totalPosted . '</td>
                        <td>' . $totalRead . '</td>
                        <td>' . $male . '</td>
                        <td>' . $female . '</td>
                    </tr>';
                    }
                }
            }


            $content .= '
<tfoot>
    <tr>
        <td><strong>Total</strong></td>
        <td><strong>' . ($alltotalPosteds ?? 0) . '</strong></td>
        <td><strong>' . ($alltotalReads ?? 0) . '</strong></td>
        <td><strong>' . ($allmales ?? 0) . '</strong></td>
        <td><strong>' . ($allfemales ?? 0) . '</strong></td>
    </tr>
</tfoot>
</table>
<h4>Most read news article: ' . ($mostWatchedArticleTitle->title ?? 'N/A') . '</h4>';




            $content .= '
    </body>
    </html>';




        }
        // Generate the PDF using mpdf
        $mpdf = new Mpdf();
        $mpdf->WriteHTML($content);
        $mpdf->setFooter('{PAGENO}');
        $mpdf->WriteHTML('');
        $mpdf->Output();
        exit;
    }
}
