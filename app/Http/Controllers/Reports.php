<?php

namespace App\Http\Controllers;
use App\Models\User;
use App\Models\payment;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use Carbon\Carbon;
use Mpdf\Mpdf;

class Reports extends Controller
{
    //
    public function index()
    {
        $countries = Payment::join('users', 'payments.userId', '=', 'users.id')
            ->select('users.country')
            ->distinct()
            ->get();
        return view('reports.index', compact('countries'));
    }

    public function generateUsersReport()
    {
        $ageRanges = [
            '0-20' => [0, 20],
            '20-30' => [20, 30],
            '30-40' => [30, 40],
            '40-50' => [40, 50],
            '50-60' => [50, 60],
            '60-above' => [60, null],
        ];

        // Initialize an array to store the counts for each age range
        $ageRangeCounts = [];

        // Retrieve the number of users for each age range
        foreach ($ageRanges as $range => $limits) {
            $query = User::whereBetween('age', $limits);
            $count = $query->count();
            $ageRangeCounts[$range] = $count;
        }

        $countryCounts = [];

        // Retrieve the users and count by country
        $users = User::all();
        foreach ($users as $user) {
            $country = $user->country;

            if (!isset($countryCounts[$country])) {
                $countryCounts[$country] = 0;
            }

            $countryCounts[$country]++;
        }
        $maleCount = DB::table('users')->where('gender', 'male')->count();
        $femaleCount = DB::table('users')->where('gender', 'female')->count();
        $usersCount = DB::table('users')->count();


        // Generate the content for the PDF
        $content = '
        <html>
        <head>
            <style>
                .header {
                    text-align: center;
                    margin-bottom: 3px;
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
                }
                .table th,
                .table td {
                    border: 1px solid #000;
                    padding: 8px;
                }
                h1{
                margin-top: -5px;
                }
            </style>
        </head>
        <body>
            <div class="header">
                <img src="public/logo-horizontal.png" alt="Company Logo" class="logo">
                <h1>Users Report</h1>
            </div>
            <div style="margin-left: 120px;">
               <h4>Total: <span style="color:blue; margin-right: 30px;">' . $usersCount . ' users</span> Male: <span style="color: blue; margin-right: 30px;">' . $maleCount . ' users</span> Female: <span style="color: blue; margin-right: 9px;">' . $femaleCount . ' users</span></h4>
           </div>

            <table class="table">
            <caption> summary of number of users based on the age range</caption>
                <thead>
                    <tr>
                        <th>Age range(years)</th>
                        <th>number of users</th>
                    </tr>
                </thead>
                <tbody>';

        // Iterate over the users and populate the table rows
        foreach ($ageRangeCounts as $range => $count) {
            $content .= '
            <tr>
                <td>' . $range . '</td>
                <td>' . $count . '</td>

            </tr>';
        }
        $content .= '
                </tbody>
            </table>';
        $content .= '<br>
       <table class="table">
            <caption> summary of number of users based on the location(country)</caption>
                <thead>
                    <tr>
                        <th>Country</th>
                        <th>number of users</th>
                    </tr>
                </thead>
                <tbody>';

        // Iterate over the users and populate the table rows
        foreach ($countryCounts as $country => $count) {
            $content .= '
            <tr>
                <td>' . $country . '</td>
                <td>' . $count . '</td>

            </tr>';
        }

        $content .= '
                </tbody>
            </table>
        </body>
        </html>';

        // Generate the PDF using mpdf
        $mpdf = new Mpdf();
        $mpdf->WriteHTML($content);
        $mpdf->setFooter('{PAGENO}');
        $mpdf->WriteHTML('');
        $mpdf->Output();
        exit;
    }

    public function generateTransactionsReport(Request $request)
    {
        $fromDate = $request->input('fromDate');
        $toDate = $request->input('toDate');
        $transactionType = $request->input('transactionType');
        $country = $request->input('country');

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
            <h1>Transactions Report</h1>
        </div>
    ';

            // Extract the amount for each day within the date range
            $dates = [];
            $amounts = [];
            $failedsAmount = [];
            $failedsCount = [];
            $successesAmount = [];
            $successesCount = [];
            $all = [];
            $airtelMoneySuccessesAmount = [];
            $tnmMpambaSuccessesAmount = [];
            $mukuruSuccessesAmount = [];
            $airtelMoneyFailedsAmount = [];
            $tnmMpambaFailedsAmount = [];
            $mukuruFailedsAmount = [];

            $currentDate = strtotime($fromDate);
            $endDate = strtotime($toDate);

            while ($currentDate <= $endDate) {
                $date = date('Y-m-d', $currentDate);
                if ($country !== "all") {
                    $amount = Payment::join('users', 'payments.userId', '=', 'users.id')
                        ->whereDate('payments.created_at', $date)
                        ->where('payments.status', 'success')
                        ->where('users.country', $country)
                        ->sum('payments.amount');
                    $allCount = Payment::join('users', 'payments.userId', '=', 'users.id')
                        ->whereDate('payments.created_at', $date)
                        ->where('users.country', $country)
                        ->count();
                    $failedAmount = Payment::join('users', 'payments.userId', '=', 'users.id')
                        ->whereDate('payments.created_at', $date)
                        ->where('payments.status', 'failed')
                        ->where('users.country', $country)
                        ->sum('payments.amount');
                    $failedCount = Payment::join('users', 'payments.userId', '=', 'users.id')
                        ->whereDate('payments.created_at', $date)
                        ->where('payments.status', 'failed')
                        ->where('users.country', $country)
                        ->count();
                    $successAmount = Payment::join('users', 'payments.userId', '=', 'users.id')
                        ->whereDate('payments.created_at', $date)
                        ->where('payments.status', 'success')
                        ->where('users.country', $country)
                        ->sum('payments.amount');
                    $successCount = Payment::join('users', 'payments.userId', '=', 'users.id')
                        ->whereDate('payments.created_at', $date)
                        ->where('users.country', $country)
                        ->where('payments.status', 'success')
                        ->count();

                    $airtelMoneySuccessAmount = Payment::join('users', 'payments.userId', '=', 'users.id')
                        ->whereDate('payments.created_at', $date)
                        ->where('payments.status', 'success')
                        ->where('users.country', $country)
                        ->where('payments.paymentMethod', 'airtel money')
                        ->sum('payments.amount');
                    $tnmMpambaSuccessAmount = Payment::join('users', 'payments.userId', '=', 'users.id')
                        ->whereDate('payments.created_at', $date)
                        ->where('payments.status', 'success')
                        ->where('payments.paymentMethod', 'tnm mpamba')
                        ->where('users.country', $country)
                        ->sum('payments.amount');
                    $mukuruSuccessAmount = Payment::join('users', 'payments.userId', '=', 'users.id')
                        ->whereDate('payments.created_at', $date)
                        ->where('payments.status', 'success')
                        ->where('payments.paymentMethod', 'mukuru')
                        ->where('users.country', $country)
                        ->sum('payments.amount');
                    $airtelMoneyFailedAmount = Payment::join('users', 'payments.userId', '=', 'users.id')
                        ->whereDate('payments.created_at', $date)
                        ->where('payments.status', 'failed')
                        ->where('payments.paymentMethod', 'airtel money')
                        ->where('users.country', $country)
                        ->sum('payments.amount');
                    $tnmMpambaFailedAmount = Payment::join('users', 'payments.userId', '=', 'users.id')
                        ->whereDate('payments.created_at', $date)
                        ->where('payments.status', 'failed')
                        ->where('payments.paymentMethod', 'tnm mpamba')
                        ->where('users.country', $country)
                        ->sum('payments.amount');
                    $mukuruFailedAmount = Payment::join('users', 'payments.userId', '=', 'users.id')
                        ->whereDate('payments.created_at', $date)
                        ->where('payments.status', 'failed')
                        ->where('payments.paymentMethod', 'mukuru')
                        ->where('users.country', $country)
                        ->sum('payments.amount');
                } else {
                    $amount = DB::table('payments')
                        ->whereDate('created_at', $date)
                        ->where('status', 'success')
                        ->sum('amount');
                    $allCount = DB::table('payments')
                        ->whereDate('created_at', $date)
                        ->count();
                    $failedAmount = DB::table('payments')
                        ->whereDate('created_at', $date)
                        ->where('status', 'failed')
                        ->sum('amount');
                    $failedCount = DB::table('payments')
                        ->whereDate('created_at', $date)
                        ->where('status', 'failed')
                        ->count();
                    $successAmount = DB::table('payments')
                        ->whereDate('created_at', $date)
                        ->where('status', 'success')
                        ->sum('amount');
                    $successCount = DB::table('payments')
                        ->whereDate('created_at', $date)
                        ->where('status', 'success')
                        ->count();

                    $airtelMoneySuccessAmount = DB::table('payments')
                        ->whereDate('created_at', $date)
                        ->where('status', 'success')
                        ->where('paymentMethod', 'airtel money')
                        ->sum('amount');
                    $tnmMpambaSuccessAmount = DB::table('payments')
                        ->whereDate('created_at', $date)
                        ->where('status', 'success')
                        ->where('paymentMethod', 'tnm mpamba')
                        ->sum('amount');
                    $mukuruSuccessAmount = DB::table('payments')
                        ->whereDate('created_at', $date)
                        ->where('status', 'success')
                        ->where('paymentMethod', 'mukuru')
                        ->sum('amount');
                    $airtelMoneyFailedAmount = DB::table('payments')
                        ->whereDate('created_at', $date)
                        ->where('status', 'failed')
                        ->where('paymentMethod', 'airtel money')
                        ->sum('amount');
                    $tnmMpambaFailedAmount = DB::table('payments')
                        ->whereDate('created_at', $date)
                        ->where('status', 'failed')
                        ->where('paymentMethod', 'tnm mpamba')
                        ->sum('amount');
                    $mukuruFailedAmount = DB::table('payments')
                        ->whereDate('created_at', $date)
                        ->where('status', 'failed')
                        ->where('paymentMethod', 'mukuru')
                        ->sum('amount');
                }

                $dates[] = $date;
                $amounts[] = $amount;
                $failedsAmount[] = $failedAmount;
                $failedsCount[] = $failedCount;
                $successesAmount[] = $successAmount;
                $successesCount[] = $successCount;
                $all[] = $allCount;
                $airtelMoneySuccessesAmount [] = $airtelMoneySuccessAmount;
                $tnmMpambaSuccessesAmount [] = $tnmMpambaSuccessAmount;
                $mukuruSuccessesAmount [] = $mukuruSuccessAmount;

                $airtelMoneyFailedsAmount [] = $airtelMoneyFailedAmount;
                $tnmMpambaFailedsAmount [] = $tnmMpambaFailedAmount;
                $mukuruFailedsAmount [] = $mukuruFailedAmount;

                $currentDate = strtotime('+1 day', $currentDate);
            }

            if ($transactionType === 'all') {
                $content .= '
        <table class="table">
            <caption>Revenue generated from ' . $fromDate . ' to ' . $toDate . '</caption>
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Total transactions</th>
                    <th>Successful transactions</th>
                    <th>Failed transactions</th>
                    <th>Revenue generated(Kwacha)</th>
                </tr>
            </thead>
            <tbody>';

                // Iterate over the dates and display the data
                for ($i = 0; $i < count($dates); $i++) {
                    $content .= '
            <tr>
                <td>' . $dates[$i] . '</td>
                <td>' . $all[$i] . '</td>
                <td>MWK' . $successesAmount[$i] . '</td>
                <td>MWK' . $failedsAmount[$i] . '</td>
                <td>MWK' . $amounts[$i] . '</td>
            </tr>';
                }

                $content .= '
            </tbody>
            <tfoot>
                <tr>
                    <td><strong>Total</strong></td>
                    <td><strong>' . array_sum($all) . '</strong></td>
                    <td><strong>MWK' . array_sum($successesAmount) . '</strong></td>
                    <td><strong>MWK' . array_sum($failedsAmount) . '</strong></td>
                    <td><strong>MWK' . array_sum($amounts) . '</strong></td>
                </tr>
            </tfoot>
        </table>';
                //  success transactions

                $content .= '
        <table class="table">
            <caption><strong>Successful</strong> transactions generated from ' . $fromDate . ' to ' . $toDate . '</caption>
            <thead>
                <tr>
                    <th>Date</th>
                    <th>airtel money</th>
                    <th>tnm mpamba</th>
                    <th>mukuru</th>
                </tr>
            </thead>
            <tbody>';

                // Iterate over the dates and display the data
                for ($i = 1; $i < count($dates); $i++) {
                    $content .= '
            <tr>
                <td>' . $dates[$i] . '</td>
                <td>MKW' . $airtelMoneySuccessesAmount[$i] . '</td>
                <td>MWK' . $tnmMpambaSuccessesAmount[$i] . '</td>
                <td>MWK' . $mukuruSuccessesAmount[$i] . '</td>
            </tr>';
                }
                $content .= '
            </tbody>
            <tfoot>
                <tr>
                    <td><strong>Total</strong></td>
                    <td><strong>MKW' . array_sum($airtelMoneySuccessesAmount) . '</strong></td>
                    <td><strong>MWK' . array_sum($tnmMpambaSuccessesAmount) . '</strong></td>
                    <td><strong>MWK' . array_sum($mukuruSuccessesAmount) . '</strong></td>
                </tr>
            </tfoot>
        </table>';

                //  failed transactions

                $content .= '
        <table class="table">
            <caption><strong>Failed</strong> Transactions made from ' . $fromDate . ' to ' . $toDate . '</caption>
            <thead>
                <tr>
                    <th>Date</th>
                    <th>airtel money</th>
                    <th>tnm mpamba</th>
                    <th>mukuru</th>
                </tr>
            </thead>
            <tbody>';

                // Iterate over the dates and display the data
                for ($i = 0; $i < count($dates); $i++) {
                    $content .= '
            <tr>
                <td>' . $dates[$i] . '</td>
                <td>MKW' . $airtelMoneyFailedsAmount[$i] . '</td>
                <td>MWK' . $tnmMpambaFailedsAmount[$i] . '</td>
                <td>MWK' . $mukuruFailedsAmount[$i] . '</td>
            </tr>';
                }

                $content .= '
            </tbody>
            <tfoot>
                <tr>
                    <td><strong>Total</strong></td>
                    <td><strong>MKW' . array_sum($airtelMoneyFailedsAmount) . '</strong></td>
                    <td><strong>MWK' . array_sum($tnmMpambaFailedsAmount) . '</strong></td>
                    <td><strong>MWK' . array_sum($mukuruFailedsAmount) . '</strong></td>
                </tr>
            </tfoot>
        </table>';
            } else if ($transactionType === 'success') {
                //  success transactions


                $content .= '
        <table class="table">
            <caption><strong>Successful</strong> transactions  generated from ' . $fromDate . ' to ' . $toDate . '</caption>
            <thead>
                <tr>
                    <th>Date</th>
                    <th>airtel money</th>
                    <th>tnm mpamba</th>
                    <th>mukuru</th>
                </tr>
            </thead>
            <tbody>';

                // Iterate over the dates and display the data
                for ($i = 0; $i < count($dates); $i++) {
                    $content .= '
            <tr>
                <td>' . $dates[$i] . '</td>
                <td>MKW' . $airtelMoneySuccessesAmount[$i] . '</td>
                <td>MWK' . $tnmMpambaSuccessesAmount[$i] . '</td>
                <td>MWK' . $mukuruSuccessesAmount[$i] . '</td>
            </tr>';
                }

                $content .= '
            </tbody>
            <tfoot>
                <tr>
                    <td><strong>Total</strong></td>
                    <td><strong>MKW' . array_sum($airtelMoneySuccessesAmount) . '</strong></td>
                    <td><strong>MWK' . array_sum($tnmMpambaSuccessesAmount) . '</strong></td>
                    <td><strong>MWK' . array_sum($mukuruSuccessesAmount) . '</strong></td>
                </tr>
            </tfoot>
        </table>';
            } else if ($transactionType === 'failed') {

                //  failed transactions

                $content .= '
        <table class="table">
            <caption><strong>Failed</strong> Transactions made  from ' . $fromDate . ' to ' . $toDate . '</caption>
            <thead>
                <tr>
                    <th>Date</th>
                    <th>airtel money</th>
                    <th>tnm mpamba</th>
                    <th>mukuru</th>
                </tr>
            </thead>
            <tbody>';

                // Iterate over the dates and display the data
                for ($i = 0; $i < count($dates); $i++) {
                    $content .= '
            <tr>
                <td>' . $dates[$i] . '</td>
                <td>MKW' . $airtelMoneyFailedsAmount[$i] . '</td>
                <td>MWK' . $tnmMpambaFailedsAmount[$i] . '</td>
                <td>MWK' . $mukuruFailedsAmount[$i] . '</td>
            </tr>';
                }

                $content .= '
            </tbody>
            <tfoot>
                <tr>
                    <td><strong>Total</strong></td>
                    <td><strong>MKW' . array_sum($airtelMoneyFailedsAmount) . '</strong></td>
                    <td><strong>MWK' . array_sum($tnmMpambaFailedsAmount) . '</strong></td>
                    <td><strong>MWK' . array_sum($mukuruFailedsAmount) . '</strong></td>
                </tr>
            </tfoot>
        </table>';
            }

        } else {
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
                    if ($country !== "all") {
                        $revenue = Payment::join('users', 'payments.userId', '=', 'users.id')
                            ->whereBetween('payments.created_at', [$startOfMonth, $endOfMonth])
                            ->where('users.country', $country)
                            ->sum('payments.amount');

                    } else {
                        $revenue = DB::table('payments')
                            ->whereBetween('created_at', [$startOfMonth, $endOfMonth])
                            ->sum('amount');
                    }


                    $monthlyRevenue[$year][$month] = $revenue;
                    $allRevenue[$month] = $revenue;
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
        <h1>Transactions Report</h1>
    </div>
    ';
            if ($transactionType === 'all') {
                $content .= '
    <table class="table">
        <caption>Revenue generated from ' . $fromMonth . '/' . $fromYear . ' to ' . $toMonth . '/' . $toYear . '</caption>
        <thead>
            <tr>
                <th>Month</th>
                <th>Total transactions</th>
                <th>Successful transactions</th>
                <th>Failed transactions</th>
                <th>Revenue (Kwacha)</th>
            </tr>
        </thead>
        <tbody>';

                // Iterate over the monthly revenue array
                foreach ($monthlyRevenue as $year => $yearRevenue) {
                    foreach ($yearRevenue as $month => $revenue) {
                        // Get the month name based on the month number
                        $monthName = date("F", mktime(0, 0, 0, $month, 1));

                        // Get the number of transactions, failed transactions, and successful transactions
                        $transactionsCount = DB::table('payments')
                            ->whereMonth('created_at', $month)
                            ->whereYear('created_at', $year)
                            ->count();

                        $failedTransactionsCount = DB::table('payments')
                            ->whereMonth('created_at', $month)
                            ->whereYear('created_at', $year)
                            ->where('status', 'failed')
                            ->count();
                        $failedTransactionsAmount = DB::table('payments')
                            ->whereMonth('created_at', $month)
                            ->whereYear('created_at', $year)
                            ->where('status', 'failed')
                            ->sum('amount');

                        $successfulTransactionsCount = DB::table('payments')
                            ->whereMonth('created_at', $month)
                            ->whereYear('created_at', $year)
                            ->where('status', 'success')
                            ->count();
                        $successTransactionsAmount = DB::table('payments')
                            ->whereMonth('created_at', $month)
                            ->whereYear('created_at', $year)
                            ->where('status', 'success')
                            ->sum('amount');

                        $content .= '
        <tr>
            <td>' . $monthName . ' ' . $year . '</td>
            <td>' . $transactionsCount . '</td>
            <td>MWK' . $successTransactionsAmount . '</td>
            <td>MWK' . $failedTransactionsAmount . '</td>
            <td>MWK ' . $revenue . '</td>
        </tr>
     ';
                    }
                }
                $content .= '</tbody>
           </table>
            <tfoot>
           <p>Total amount generated from ' . $fromMonth . '/' . $fromYear . ' to ' . $toMonth . '/' . $toYear . ':<strong> MWK ' . array_sum($allRevenue) . '</strong></p>
        </tfoot>
         ';

                // successful transactions
                $content .= '<br>
    <table class="table">
       <caption>Successful transactions made from ' . $fromMonth . '/' . $fromYear . ' to ' . $toMonth . '/' . $toYear . '</caption>
        <thead>
            <tr>
                <th>Month</th>
                <th>Airtel money</th>
                <th>Tnm Mpamba</th>
                <th>Mukuru</th>
            </tr>
        </thead>
        <tbody>';

                // Iterate over the monthly revenue array
                foreach ($monthlyRevenue as $year => $yearRevenue) {
                    $allSucceedAmount = [];
                    foreach ($yearRevenue as $month => $revenue) {

                        // Get the month name based on the month number
                        $monthName = date("F", mktime(0, 0, 0, $month, 1));

                        // Get the number of failed transactions and amount for Airtel Money, Tnm Mpamba, and Mukuru
                        // Airtel Money
                        $airtelMoneySucceedTransactionsCount = DB::table('payments')
                            ->whereMonth('created_at', $month)
                            ->whereYear('created_at', $year)
                            ->where('paymentMethod', 'airtel money')
                            ->where('status', 'success')
                            ->count();
                        $airtelMoneySucceedTransactionsAmount = DB::table('payments')
                            ->whereMonth('created_at', $month)
                            ->whereYear('created_at', $year)
                            ->where('paymentMethod', 'airtel money')
                            ->where('status', 'success')
                            ->sum('amount');
                        // Tnm Mpamba
                        $tnmMpambaSucceedTransactionsCount = DB::table('payments')
                            ->whereMonth('created_at', $month)
                            ->whereYear('created_at', $year)
                            ->where('paymentMethod', 'tnm mpamba')
                            ->where('status', 'success')
                            ->count();
                        $tnmMpambaSucceedTransactionsAmount = DB::table('payments')
                            ->whereMonth('created_at', $month)
                            ->whereYear('created_at', $year)
                            ->where('paymentMethod', 'tnm mpamba')
                            ->where('status', 'success')
                            ->sum('amount');

                        // Mukuru
                        $mukuruSucceedTransactionsCount = DB::table('payments')
                            ->whereMonth('created_at', $month)
                            ->whereYear('created_at', $year)
                            ->where('paymentMethod', 'mukuru')
                            ->where('status', 'success')
                            ->count();
                        $mukuruSucceedTransactionsAmount = DB::table('payments')
                            ->whereMonth('created_at', $month)
                            ->whereYear('created_at', $year)
                            ->where('paymentMethod', 'mukuru')
                            ->where('status', 'success')
                            ->sum('amount');
                        $successRevenue = $airtelMoneySucceedTransactionsAmount + $tnmMpambaSucceedTransactionsAmount + $mukuruSucceedTransactionsAmount;
                        $allSucceedAmount[$month] = $successRevenue;

                        $content .= '
            <tr>
                <td>' . $monthName . ' ' . $year . '</td>
                <td>MWK' . $airtelMoneySucceedTransactionsAmount . '</td>
                <td>MWK' . $tnmMpambaSucceedTransactionsAmount . '</td>
                <td>MWK' . $mukuruSucceedTransactionsAmount . '</td>
            </tr>';
                    }
                }
                $content .= '</tbody>
           </table>
          <tfoot>
           <p>Total amount made in successful transactions from  ' . $fromMonth . '/' . $fromYear . ' to ' . $toMonth . '/' . $toYear . ':<strong> MWK ' . array_sum($allSucceedAmount) . '</strong></p>
        </tfoot>
         ';
                // failed transactions

                $content .= '<br>
    <table class="table">
       <caption>Failed transactions made from ' . $fromMonth . '/' . $fromYear . ' to ' . $toMonth . '/' . $toYear . '</caption>
        <thead>
            <tr>
                <th>Month</th>
                <th>Airtel money</th>
                <th>Tnm Mpamba</th>
                <th>Mukuru</th>
            </tr>
        </thead>
        <tbody>';

                // Iterate over the monthly revenue array
                foreach ($monthlyRevenue as $year => $yearRevenue) {
                    $allFailedAmount = [];
                    foreach ($yearRevenue as $month => $revenue) {
                        // Get the month name based on the month number
                        $monthName = date("F", mktime(0, 0, 0, $month, 1));

                        // Get the number of failed transactions and amount for Airtel Money, Tnm Mpamba, and Mukuru
                        // Airtel Money
                        $airtelMoneyTransactionsCount = DB::table('payments')
                            ->whereMonth('created_at', $month)
                            ->whereYear('created_at', $year)
                            ->where('paymentMethod', 'airtel money')
                            ->where('status', 'failed')
                            ->count();
                        $airtelMoneyTransactionsAmount = DB::table('payments')
                            ->whereMonth('created_at', $month)
                            ->whereYear('created_at', $year)
                            ->where('paymentMethod', 'airtel money')
                            ->where('status', 'failed')
                            ->sum('amount');
                        // Tnm Mpamba
                        $tnmMpambaTransactionsCount = DB::table('payments')
                            ->whereMonth('created_at', $month)
                            ->whereYear('created_at', $year)
                            ->where('paymentMethod', 'tnm mpamba')
                            ->where('status', 'failed')
                            ->count();
                        $tnmMpambaTransactionsAmount = DB::table('payments')
                            ->whereMonth('created_at', $month)
                            ->whereYear('created_at', $year)
                            ->where('paymentMethod', 'tnm mpamba')
                            ->where('status', 'failed')
                            ->sum('amount');

                        // Mukuru
                        $mukuruTransactionsCount = DB::table('payments')
                            ->whereMonth('created_at', $month)
                            ->whereYear('created_at', $year)
                            ->where('paymentMethod', 'mukuru')
                            ->where('status', 'failed')
                            ->count();
                        $mukuruTransactionsAmount = DB::table('payments')
                            ->whereMonth('created_at', $month)
                            ->whereYear('created_at', $year)
                            ->where('paymentMethod', 'mukuru')
                            ->where('status', 'failed')
                            ->sum('amount');
                        $failedRevenue = $airtelMoneyTransactionsAmount + $tnmMpambaTransactionsAmount + $mukuruTransactionsAmount;
                        $allFailedAmount[$month] = $failedRevenue;

                        $content .= '
            <tr>
                <td>' . $monthName . ' ' . $year . '</td>
                <td>MWK' . $airtelMoneyTransactionsAmount . '</td>
                <td>MWK' . $tnmMpambaTransactionsAmount . ' </td>
                <td>MWK' . $mukuruTransactionsAmount . '</td>
            </tr>';
                    }
                }
                $content .= '</tbody>
           </table>
          <tfoot>
           <p>Total amount lost in failed transactions from  ' . $fromMonth . '/' . $fromYear . ' to ' . $toMonth . '/' . $toYear . ':<strong> MWK ' . array_sum($allFailedAmount) . '</strong></p>
        </tfoot>
         ';

            } elseif ($transactionType == "failed") {
                $content .= '<br>
    <table class="table">
       <caption>Failed transactions made from ' . $fromMonth . '/' . $fromYear . ' to ' . $toMonth . '/' . $toYear . '</caption>
        <thead>
            <tr>
                <th>Month</th>
                <th>Airtel money</th>
                <th>Tnm Mpamba</th>
                <th>Mukuru</th>
            </tr>
        </thead>
        <tbody>';

                // Iterate over the monthly revenue array
                foreach ($monthlyRevenue as $year => $yearRevenue) {
                    $allFailedAmount = [];
                    foreach ($yearRevenue as $month => $revenue) {
                        // Get the month name based on the month number
                        $monthName = date("F", mktime(0, 0, 0, $month, 1));

                        // Get the number of failed transactions and amount for Airtel Money, Tnm Mpamba, and Mukuru
                        // Airtel Money
                        $airtelMoneyTransactionsCount = DB::table('payments')
                            ->whereMonth('created_at', $month)
                            ->whereYear('created_at', $year)
                            ->where('paymentMethod', 'airtel money')
                            ->where('status', 'failed')
                            ->count();
                        $airtelMoneyTransactionsAmount = DB::table('payments')
                            ->whereMonth('created_at', $month)
                            ->whereYear('created_at', $year)
                            ->where('paymentMethod', 'airtel money')
                            ->where('status', 'failed')
                            ->sum('amount');
                        // Tnm Mpamba
                        $tnmMpambaTransactionsCount = DB::table('payments')
                            ->whereMonth('created_at', $month)
                            ->whereYear('created_at', $year)
                            ->where('paymentMethod', 'tnm mpamba')
                            ->where('status', 'failed')
                            ->count();
                        $tnmMpambaTransactionsAmount = DB::table('payments')
                            ->whereMonth('created_at', $month)
                            ->whereYear('created_at', $year)
                            ->where('paymentMethod', 'tnm mpamba')
                            ->where('status', 'failed')
                            ->sum('amount');

                        // Mukuru
                        $mukuruTransactionsCount = DB::table('payments')
                            ->whereMonth('created_at', $month)
                            ->whereYear('created_at', $year)
                            ->where('paymentMethod', 'mukuru')
                            ->where('status', 'failed')
                            ->count();
                        $mukuruTransactionsAmount = DB::table('payments')
                            ->whereMonth('created_at', $month)
                            ->whereYear('created_at', $year)
                            ->where('paymentMethod', 'mukuru')
                            ->where('status', 'failed')
                            ->sum('amount');
                        $failedRevenue = $airtelMoneyTransactionsAmount + $tnmMpambaTransactionsAmount + $mukuruTransactionsAmount;
                        $allFailedAmount[$month] = $failedRevenue;

                        $content .= '
            <tr>
                <td>' . $monthName . ' ' . $year . '</td>
                <td>MKW' . $airtelMoneyTransactionsAmount . '</td>
                <td>MKW' . $tnmMpambaTransactionsAmount . '</td>
                <td>MKW' . $mukuruTransactionsAmount . '</td>
            </tr>';
                    }
                }
                $content .= '</tbody>
           </table>
          <tfoot>
           <p>Total amount lost in failed transactions from  ' . $fromMonth . '/' . $fromYear . ' to ' . $toMonth . '/' . $toYear . ':<strong> MKW ' . array_sum($allFailedAmount) . '</strong></p>
        </tfoot>
         ';

            } elseif ($transactionType === "success") {

                $content .= '<br>
    <table class="table">
       <caption>Successful transactions made from ' . $fromMonth . '/' . $fromYear . ' to ' . $toMonth . '/' . $toYear . '</caption>
        <thead>
            <tr>
                <th>Month</th>
                <th>Airtel money</th>
                <th>Tnm Mpamba</th>
                <th>Mukuru</th>
            </tr>
        </thead>
        <tbody>';
                // Iterate over the monthly revenue array
                foreach ($monthlyRevenue as $year => $yearRevenue) {
                    $allSucceedAmount = [];
                    foreach ($yearRevenue as $month => $revenue) {
                        // Get the month name based on the month number
                        $monthName = date("F", mktime(0, 0, 0, $month, 1));

                        // Get the number of failed transactions and amount for Airtel Money, Tnm Mpamba, and Mukuru
                        // Airtel Money
                        $airtelMoneySucceedTransactionsCount = DB::table('payments')
                            ->whereMonth('created_at', $month)
                            ->whereYear('created_at', $year)
                            ->where('paymentMethod', 'airtel money')
                            ->where('status', 'success')
                            ->count();
                        $airtelMoneySucceedTransactionsAmount = DB::table('payments')
                            ->whereMonth('created_at', $month)
                            ->whereYear('created_at', $year)
                            ->where('paymentMethod', 'airtel money')
                            ->where('status', 'success')
                            ->sum('amount');
                        // Tnm Mpamba
                        $tnmMpambaSucceedTransactionsCount = DB::table('payments')
                            ->whereMonth('created_at', $month)
                            ->whereYear('created_at', $year)
                            ->where('paymentMethod', 'tnm mpamba')
                            ->where('status', 'success')
                            ->count();
                        $tnmMpambaSucceedTransactionsAmount = DB::table('payments')
                            ->whereMonth('created_at', $month)
                            ->whereYear('created_at', $year)
                            ->where('paymentMethod', 'tnm mpamba')
                            ->where('status', 'success')
                            ->sum('amount');

                        // Mukuru
                        $mukuruSucceedTransactionsCount = DB::table('payments')
                            ->whereMonth('created_at', $month)
                            ->whereYear('created_at', $year)
                            ->where('paymentMethod', 'mukuru')
                            ->where('status', 'success')
                            ->count();
                        $mukuruSucceedTransactionsAmount = DB::table('payments')
                            ->whereMonth('created_at', $month)
                            ->whereYear('created_at', $year)
                            ->where('paymentMethod', 'mukuru')
                            ->where('status', 'success')
                            ->sum('amount');
                        $successRevenue = $airtelMoneySucceedTransactionsAmount + $tnmMpambaSucceedTransactionsAmount + $mukuruSucceedTransactionsAmount;
                        $allSucceedAmount[$month] = $successRevenue;

                        $content .= '
            <tr>
                <td>' . $monthName . ' ' . $year . '</td>
                <td>MWK' . $airtelMoneySucceedTransactionsAmount . '</td>
                <td>MWK' . $tnmMpambaSucceedTransactionsAmount . '</td>
                <td>MWK' . $mukuruSucceedTransactionsAmount . '</td>
            </tr>';
                    }
                }
                $content .= '</tbody>
           </table>
          <tfoot>
           <p>Total amount made in successful transactions from  ' . $fromMonth . '/' . $fromYear . ' to ' . $toMonth . '/' . $toYear . ':<strong> MWK' . array_sum($allSucceedAmount) . '</strong></p>
        </tfoot>
         ';

            }

        }

        $content .= '
    </body>
    </html>';


        // Generate the PDF using mpdf
        $mpdf = new Mpdf();
        $mpdf->WriteHTML($content);
        $mpdf->setFooter('{PAGENO}');
        $mpdf->WriteHTML('');
        $mpdf->Output();
        exit;
    }


    /// subscribers report


    public function generateSubscribersReport(Request $request)
    {
        $fromDate = $request->input('fromDate');
        $toDate = $request->input('toDate');
        $country = $request->input('country');
        $userCategory = $request->input('userCategory');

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
            <h1>Subscribers Report</h1>
        </div>
    ';
            if ($userCategory == 'paid') {

                // Extract the amount for each day within the date range
                $dates = [];
                $from0_19s = [];
                $from20_39s = [];
                $from40_59s = [];
                $from60_aboves = [];
                $males = [];
                $females = [];

                $currentDate = strtotime($fromDate);
                $endDate = strtotime($toDate);

                while ($currentDate <= $endDate) {
                    $date = date('Y-m-d', $currentDate);
                    if ($country !== "all") {
                        $from0_19 = DB::table('users')
                            ->whereIn('id', function ($query) {
                                $query->select('userId')
                                    ->from('payments')
                                    ->distinct();
                            })
                            ->whereDate('created_at', $date)
                            ->where('country', $country)
                            ->whereBetween('age', [0, 19])
                            ->count();
                        $from20_39 = DB::table('users')
                            ->whereIn('id', function ($query) {
                                $query->select('userId')
                                    ->from('payments')
                                    ->distinct();
                            })
                            ->whereDate('created_at', $date)
                            ->where('country', $country)
                            ->whereBetween('age', [20, 39])
                            ->count();

                        $from40_59 = DB::table('users')
                            ->whereIn('id', function ($query) {
                                $query->select('userId')
                                    ->from('payments')
                                    ->distinct();
                            })
                            ->whereDate('created_at', $date)
                            ->where('country', $country)
                            ->whereBetween('age', [40, 59])
                            ->count();

                        $from60_above = DB::table('users')
                            ->whereIn('id', function ($query) {
                                $query->select('userId')
                                    ->from('payments')
                                    ->distinct();
                            })
                            ->whereDate('created_at', $date)
                            ->where('country', $country)
                            ->whereBetween('age', [60, null])
                            ->count();
                        $male = DB::table('users')
                            ->whereIn('id', function ($query) {
                                $query->select('userId')
                                    ->from('payments')
                                    ->distinct();
                            })
                            ->whereDate('created_at', $date)
                            ->where('country', $country)
                            ->where('gender', 'male')
                            ->count();
                        $female = DB::table('users')
                            ->whereIn('id', function ($query) {
                                $query->select('userId')
                                    ->from('payments')
                                    ->distinct();
                            })
                            ->whereDate('created_at', $date)
                            ->where('country', $country)
                            ->where('gender', 'female')
                            ->count();

                    } else {
                        $from0_19 = DB::table('users')
                            ->whereIn('id', function ($query) {
                                $query->select('userId')
                                    ->from('payments')
                                    ->distinct();
                            })
                            ->whereDate('created_at', $date)
                            ->whereBetween('age', [0, 19])
                            ->count();

                        $from20_39 = DB::table('users')
                            ->whereIn('id', function ($query) {
                                $query->select('userId')
                                    ->from('payments')
                                    ->distinct();
                            })
                            ->whereDate('created_at', $date)
                            ->whereBetween('age', [20, 39])
                            ->count();

                        $from40_59 = DB::table('users')
                            ->whereIn('id', function ($query) {
                                $query->select('userId')
                                    ->from('payments')
                                    ->distinct();
                            })
                            ->whereDate('created_at', $date)
                            ->whereBetween('age', [40, 59])
                            ->count();

                        $from60_above = DB::table('users')
                            ->whereIn('id', function ($query) {
                                $query->select('userId')
                                    ->from('payments')
                                    ->distinct();
                            })
                            ->whereDate('created_at', $date)
                            ->whereBetween('age', [60, null])
                            ->count();
                        $male = DB::table('users')
                            ->whereIn('id', function ($query) {
                                $query->select('userId')
                                    ->from('payments')
                                    ->distinct();
                            })
                            ->whereDate('created_at', $date)
                            ->where('gender', 'male')
                            ->count();
                        $female = DB::table('users')
                            ->whereIn('id', function ($query) {
                                $query->select('userId')
                                    ->from('payments')
                                    ->distinct();
                            })
                            ->whereDate('created_at', $date)
                            ->where('gender', 'female')
                            ->count();

                    }

                    $dates[] = $date;
                    $from0_19s [] = $from0_19;
                    $from20_39s[] = $from20_39;
                    $from40_59s[] = $from40_59;
                    $from60_aboves[] = $from60_above;
                    $males[] = $male;
                    $females[] = $female;

                    $currentDate = strtotime('+1 day', $currentDate);
                }
                $content .= '
        <table class="table">
            <caption>paid users from ' . $fromDate . ' to ' . $toDate . '</caption>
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
                <td>' . $from0_19s[$i] . '</td>
                <td>' . $from20_39s[$i] . '</td>
                <td>' . $from40_59s[$i] . '</td>
                <td>' . $from60_aboves[$i] . '</td>
                <td>' . $males[$i] . '</td>
                <td>' . $females[$i] . '</td>
            </tr>';
                }

                $content .= '
            </tbody>
            <tfoot>
                <tr>
                    <td><strong>Total</strong></td>
                    <td><strong>' . array_sum($from0_19s) . '</strong></td>
                    <td><strong>' . array_sum($from20_39s) . '</strong></td>
                    <td><strong>' . array_sum($from40_59s) . '</strong></td>
                    <td><strong>' . array_sum($from60_aboves) . '</strong></td>
                    <td><strong>' . array_sum($males) . '</strong></td>
                    <td><strong>' . array_sum($females) . '</strong></td>
                </tr>
            </tfoot>
        </table>';

            } elseif ($userCategory == 'free') {

                // Extract the amount for each day within the date range
                $dates = [];
                $from0_19s = [];
                $from20_39s = [];
                $from40_59s = [];
                $from60_aboves = [];
                $males = [];
                $females = [];

                $currentDate = strtotime($fromDate);
                $endDate = strtotime($toDate);

                while ($currentDate <= $endDate) {
                    $date = date('Y-m-d', $currentDate);
                    if ($country !== "all") {
                        $from0_19 = DB::table('users')
                            ->whereNotIn('id', function ($query) {
                                $query->select('userId')
                                    ->from('payments')
                                    ->distinct();
                            })
                            ->whereDate('created_at', $date)
                            ->where('country', $country)
                            ->whereBetween('age', [0, 19])
                            ->count();
                        $from20_39 = DB::table('users')
                            ->whereNotIn('id', function ($query) {
                                $query->select('userId')
                                    ->from('payments')
                                    ->distinct();
                            })
                            ->whereDate('created_at', $date)
                            ->where('country', $country)
                            ->whereBetween('age', [20, 39])
                            ->count();

                        $from40_59 = DB::table('users')
                            ->whereNotIn('id', function ($query) {
                                $query->select('userId')
                                    ->from('payments')
                                    ->distinct();
                            })
                            ->whereDate('created_at', $date)
                            ->where('country', $country)
                            ->whereBetween('age', [40, 59])
                            ->count();

                        $from60_above = DB::table('users')
                            ->whereNotIn('id', function ($query) {
                                $query->select('userId')
                                    ->from('payments')
                                    ->distinct();
                            })
                            ->whereDate('created_at', $date)
                            ->where('country', $country)
                            ->whereBetween('age', [60, null])
                            ->count();
                        $male = DB::table('users')
                            ->whereNotIn('id', function ($query) {
                                $query->select('userId')
                                    ->from('payments')
                                    ->distinct();
                            })
                            ->whereDate('created_at', $date)
                            ->where('country', $country)
                            ->where('gender', 'male')
                            ->count();
                        $female = DB::table('users')
                            ->whereNotIn('id', function ($query) {
                                $query->select('userId')
                                    ->from('payments')
                                    ->distinct();
                            })
                            ->whereDate('created_at', $date)
                            ->where('country', $country)
                            ->where('gender', 'female')
                            ->count();

                    } else {
                        $from0_19 = DB::table('users')
                            ->whereNotIn('id', function ($query) {
                                $query->select('userId')
                                    ->from('payments')
                                    ->distinct();
                            })
                            ->whereDate('created_at', $date)
                            ->whereBetween('age', [0, 19])
                            ->count();

                        $from20_39 = DB::table('users')
                            ->whereNotIn('id', function ($query) {
                                $query->select('userId')
                                    ->from('payments')
                                    ->distinct();
                            })
                            ->whereDate('created_at', $date)
                            ->whereBetween('age', [20, 39])
                            ->count();

                        $from40_59 = DB::table('users')
                            ->whereNotIn('id', function ($query) {
                                $query->select('userId')
                                    ->from('payments')
                                    ->distinct();
                            })
                            ->whereDate('created_at', $date)
                            ->whereBetween('age', [40, 59])
                            ->count();

                        $from60_above = DB::table('users')
                            ->whereNotIn('id', function ($query) {
                                $query->select('userId')
                                    ->from('payments')
                                    ->distinct();
                            })
                            ->whereDate('created_at', $date)
                            ->whereBetween('age', [60, null])
                            ->count();
                        $male = DB::table('users')
                            ->whereNotIn('id', function ($query) {
                                $query->select('userId')
                                    ->from('payments')
                                    ->distinct();
                            })
                            ->whereDate('created_at', $date)
                            ->where('gender', 'male')
                            ->count();
                        $female = DB::table('users')
                            ->whereNotIn('id', function ($query) {
                                $query->select('userId')
                                    ->from('payments')
                                    ->distinct();
                            })
                            ->whereDate('created_at', $date)
                            ->where('gender', 'female')
                            ->count();

                    }

                    $dates[] = $date;
                    $from0_19s [] = $from0_19;
                    $from20_39s[] = $from20_39;
                    $from40_59s[] = $from40_59;
                    $from60_aboves[] = $from60_above;
                    $males[] = $male;
                    $females[] = $female;

                    $currentDate = strtotime('+1 day', $currentDate);
                }
                $content .= '
        <table class="table">
            <caption>Free users from ' . $fromDate . ' to ' . $toDate . '</caption>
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
                <td>' . $from0_19s[$i] . '</td>
                <td>' . $from20_39s[$i] . '</td>
                <td>' . $from40_59s[$i] . '</td>
                <td>' . $from60_aboves[$i] . '</td>
                <td>' . $males[$i] . '</td>
                <td>' . $females[$i] . '</td>
            </tr>';
                }

                $content .= '
            </tbody>
            <tfoot>
                <tr>
                    <td><strong>Total</strong></td>
                    <td><strong>' . array_sum($from0_19s) . '</strong></td>
                    <td><strong>' . array_sum($from20_39s) . '</strong></td>
                    <td><strong>' . array_sum($from40_59s) . '</strong></td>
                    <td><strong>' . array_sum($from60_aboves) . '</strong></td>
                    <td><strong>' . array_sum($males) . '</strong></td>
                    <td><strong>' . array_sum($females) . '</strong></td>
                </tr>
            </tfoot>
        </table>';

            } else {

// Extract the amount for each day within the date range
                $dates = [];
                $from0_19s = [];
                $from20_39s = [];
                $from40_59s = [];
                $paids = [];
                $frees = [];
                $from60_aboves = [];
                $males = [];
                $females = [];

                $currentDate = strtotime($fromDate);
                $endDate = strtotime($toDate);

                while ($currentDate <= $endDate) {
                    $date = date('Y-m-d', $currentDate);
                    if ($country !== "all") {
                        $from0_19 = DB::table('users')
                            ->whereDate('created_at', $date)
                            ->where('country', $country)
                            ->whereBetween('age', [0, 19])
                            ->count();

                        $from20_39 = DB::table('users')
                            ->whereDate('created_at', $date)
                            ->where('country', $country)
                            ->whereBetween('age', [20, 39])
                            ->count();

                        $from40_59 = DB::table('users')
                            ->whereDate('created_at', $date)
                            ->where('country', $country)
                            ->whereBetween('age', [40, 59])
                            ->count();

                        $paid = DB::table('users')
                            ->whereIn('id', function ($query) {
                                $query->select('userId')
                                    ->from('payments')
                                    ->distinct();
                            })
                            ->whereDate('created_at', $date)
                            ->where('country', $country)
                            ->count();
                        $free = DB::table('users')
                            ->whereNotIn('id', function ($query) {
                                $query->select('userId')
                                    ->from('payments')
                                    ->distinct();
                            })
                            ->whereDate('created_at', $date)
                            ->where('country', $country)
                            ->count();

                        $from60_above = DB::table('users')
                            ->whereDate('created_at', $date)
                            ->where('country', $country)
                            ->whereBetween('age', [60, null])
                            ->count();
                        $male = DB::table('users')
                            ->whereDate('created_at', $date)
                            ->where('country', $country)
                            ->where('gender', 'male')
                            ->count();
                        $female = DB::table('users')
                            ->whereDate('created_at', $date)
                            ->where('country', $country)
                            ->where('gender', 'female')
                            ->count();

                    } else {
                        $from0_19 = DB::table('users')
                            ->whereDate('created_at', $date)
                            ->whereBetween('age', [0, 19])
                            ->count();

                        $from20_39 = DB::table('users')
                            ->whereDate('created_at', $date)
                            ->whereBetween('age', [20, 39])
                            ->count();

                        $from40_59 = DB::table('users')
                            ->whereDate('created_at', $date)
                            ->whereBetween('age', [40, 59])
                            ->count();
                        $paid = DB::table('users')
                            ->whereIn('id', function ($query) {
                                $query->select('userId')
                                    ->from('payments')
                                    ->distinct();
                            })
                            ->whereDate('created_at', $date)
                            ->count();
                        $free = DB::table('users')
                            ->whereNotIn('id', function ($query) {
                                $query->select('userId')
                                    ->from('payments')
                                    ->distinct();
                            })
                            ->whereDate('created_at', $date)
                            ->count();

                        $from60_above = DB::table('users')
                            ->whereDate('created_at', $date)
                            ->whereBetween('age', [60, null])
                            ->count();
                        $male = DB::table('users')
                            ->whereDate('created_at', $date)
                            ->where('gender', 'male')
                            ->count();
                        $female = DB::table('users')
                            ->whereDate('created_at', $date)
                            ->where('gender', 'female')
                            ->count();

                    }

                    $dates[] = $date;
                    $from0_19s [] = $from0_19;
                    $from20_39s[] = $from20_39;
                    $from40_59s[] = $from40_59;
                    $paids[] = $paid;
                    $frees[] = $free;
                    $from60_aboves[] = $from60_above;
                    $males[] = $male;
                    $females[] = $female;

                    $currentDate = strtotime('+1 day', $currentDate);
                }
                $content .= '
        <table class="table">
            <caption>Subscriptions from ' . $fromDate . ' to ' . $toDate . '</caption>
            <thead>
                <tr>
                    <th>Date</th>
                    <th>0-19</th>
                    <th>20-39</th>
                    <th>40-59</th>
                    <th>60-above</th>
                    <th>paid</th>
                    <th>free</th>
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
                <td>' . $from0_19s[$i] . '</td>
                <td>' . $from20_39s[$i] . '</td>
                <td>' . $from40_59s[$i] . '</td>
                <td>' . $from60_aboves[$i] . '</td>
                <td>' . $paids[$i] . '</td>
                <td>' . $frees[$i] . '</td>
                <td>' . $males[$i] . '</td>
                <td>' . $females[$i] . '</td>
            </tr>';
                }

                $content .= '
            </tbody>
            <tfoot>
                <tr>
                    <td><strong>Total</strong></td>
                    <td><strong>' . array_sum($from0_19s) . '</strong></td>
                    <td><strong>' . array_sum($from20_39s) . '</strong></td>
                    <td><strong>' . array_sum($from40_59s) . '</strong></td>
                    <td><strong>' . array_sum($from60_aboves) . '</strong></td>
                    <td><strong>' . array_sum($paids) . '</strong></td>
                    <td><strong>' . array_sum($frees) . '</strong></td>
                    <td><strong>' . array_sum($males) . '</strong></td>
                    <td><strong>' . array_sum($females) . '</strong></td>
                </tr>
            </tfoot>
        </table>';

            }
        }
else {
    if ($userCategory == 'free') {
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
        $from0_19s = [];
        $allfrom0_19s = 0;
        $from20_39s = [];
        $allfrom20_39s = 0;
        $from40_59s = [];
        $allfrom40_59s = 0;
        $frees = [];
        $from60_aboves = [];
        $allfrom60_aboves = 0;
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
                    $from0_19 = DB::table('users')
                        ->whereNotIn('id', function ($query) {
                            $query->select('userId')
                                ->from('payments')
                                ->distinct();
                        })
                        ->whereBetween('created_at', [$startOfMonth, $endOfMonth])
                        ->whereBetween('age', [0, 19])
                        ->where('country', $country)
                        ->count();
                    $from20_39 = DB::table('users')
                        ->whereNotIn('id', function ($query) {
                            $query->select('userId')
                                ->from('payments')
                                ->distinct();
                        })
                        ->whereBetween('created_at', [$startOfMonth, $endOfMonth])
                        ->whereBetween('age', [20, 39])
                        ->where('country', $country)
                        ->count();
                    $from40_59 = DB::table('users')
                        ->whereNotIn('id', function ($query) {
                            $query->select('userId')
                                ->from('payments')
                                ->distinct();
                        })
                        ->whereBetween('created_at', [$startOfMonth, $endOfMonth])
                        ->whereBetween('age', [40, 59])
                        ->where('country', $country)
                        ->count();

                    $from60_above = DB::table('users')
                        ->whereNotIn('id', function ($query) {
                            $query->select('userId')
                                ->from('payments')
                                ->distinct();
                        })
                        ->whereBetween('created_at', [$startOfMonth, $endOfMonth])
                        ->whereBetween('age', [60, null])
                        ->where('country', $country)
                        ->count();
                    $male = DB::table('users')
                        ->whereNotIn('id', function ($query) {
                            $query->select('userId')
                                ->from('payments')
                                ->distinct();
                        })
                        ->whereBetween('created_at', [$startOfMonth, $endOfMonth])
                        ->where('gender', "male")
                        ->where('country', $country)
                        ->count();
                    $female =DB::table('users')
                        ->whereNotIn('id', function ($query) {
                            $query->select('userId')
                                ->from('payments')
                                ->distinct();
                        })
                        ->whereBetween('created_at', [$startOfMonth, $endOfMonth])
                        ->where('gender', "female")
                        ->where('country', $country)
                        ->count();

                }
                else {
                    $revenue = Payment::join('users', 'payments.userId', '=', 'users.id')
                        ->whereBetween('payments.created_at', [$startOfMonth, $endOfMonth])
                        ->sum('payments.amount');
                    $from0_19 = DB::table('users')
                        ->whereNotIn('id', function ($query) {
                            $query->select('userId')
                                ->from('payments')
                                ->distinct();
                        })
                        ->whereBetween('created_at', [$startOfMonth, $endOfMonth])
                        ->whereBetween('age', [0, 19])
                        ->count();
                    $from20_39 = DB::table('users')
                        ->whereNotIn('id', function ($query) {
                            $query->select('userId')
                                ->from('payments')
                                ->distinct();
                        })
                        ->whereBetween('created_at', [$startOfMonth, $endOfMonth])
                        ->whereBetween('age', [20, 39])
                        ->count();
                    $from40_59 = DB::table('users')
                        ->whereNotIn('id', function ($query) {
                            $query->select('userId')
                                ->from('payments')
                                ->distinct();
                        })
                        ->whereBetween('created_at', [$startOfMonth, $endOfMonth])
                        ->whereBetween('age', [40, 59])
                        ->count();

                    $from60_above = DB::table('users')
                        ->whereNotIn('id', function ($query) {
                            $query->select('userId')
                                ->from('payments')
                                ->distinct();
                        })
                        ->whereBetween('created_at', [$startOfMonth, $endOfMonth])
                        ->whereBetween('age', [60, null])
                        ->count();
                    $male = DB::table('users')
                        ->whereNotIn('id', function ($query) {
                            $query->select('userId')
                                ->from('payments')
                                ->distinct();
                        })
                        ->whereBetween('created_at', [$startOfMonth, $endOfMonth])
                        ->where('gender', 'male')
                        ->count();
                    $female = DB::table('users')
                        ->whereNotIn('id', function ($query) {
                            $query->select('userId')
                                ->from('payments')
                                ->distinct();
                        })
                        ->whereBetween('created_at', [$startOfMonth, $endOfMonth])
                        ->where('gender', 'female')
                        ->count();
                }


                $monthlyRevenue[$year][$month] = $revenue;
                $allRevenue[$month] = $revenue;
                $from0_19s[$year][$month] = $from0_19;
                $allfrom0_19s += $from0_19;
                $from20_39s[$year][$month] = $from20_39;
                $allfrom20_39s += $from20_39;
                $from40_59s[$year][$month] = $from40_59;
                $allfrom40_59s += $from40_59;
                $from60_aboves[$year][$month] = $from60_above;
                $allfrom60_aboves += $from60_above;
                $males[$year][$month] = $male;
                $allmales += $male;
                $females[$year][$month] = $female;
                $allfemales += $female;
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
        <h1>Subscribers Report</h1>
    </div>
    ';

        $content .= '
    <table class="table">
        <caption>Free users  from ' . $fromMonth . '/' . $fromYear . ' to ' . $toMonth . '/' . $toYear . '</caption>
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
                    $from0_19 = isset($from0_19s[$year][$month]) ? $from0_19s[$year][$month] : 0;
                    $from20_39 = isset($from20_39s[$year][$month]) ? $from20_39s[$year][$month] : 0;
                    $from40_59 = isset($from40_59s[$year][$month]) ? $from40_59s[$year][$month] : 0;
                    $paid = isset($paids[$year][$month]) ? $paids[$year][$month] : 0;
                    $free = isset($frees[$year][$month]) ? $frees[$year][$month] : 0;
                    $from60_above = isset($from60_aboves[$year][$month]) ? $from60_aboves[$year][$month] : 0;
                    $maleCount = isset($males[$year][$month]) ? $males[$year][$month] : 0;
                    $femaleCount = isset($females[$year][$month]) ? $females[$year][$month] : 0;

                    // Add the table row for the current month's data
                    $content .= '
        <tr>
            <td>' . $monthName . '/' . $year . '</td>
            <td>' . $from0_19 . '</td>
            <td>' . $from20_39 . '</td>
            <td>' . $from40_59 . '</td>
            <td>' . $from60_above . '</td>
            <td>' . $maleCount . '</td>
            <td>' . $femaleCount . '</td>
        </tr>';
                }
            }
        }


        $content .= '</tbody>

            <tfoot>
               <tr>
                    <td><strong>Total</strong></td>
                    <td><strong>'.$allfrom0_19s .'</strong></td>
                    <td><strong>'.$allfrom20_39s .'</strong></td>
                    <td><strong>'.$allfrom40_59s .'</strong></td>
                    <td><strong>'.$allfrom60_aboves .'</strong></td>
                    <td><strong>'.$allmales .'</strong></td>
                    <td><strong>'.$allfemales .'</strong></td>
              </tr>

        </tfoot>
           </table>
         ';



        $content .= '
    </body>
    </html>';


    }
    elseif ($userCategory == 'paid') {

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
        $from0_19s = [];
        $allfrom0_19s = 0;
        $from20_39s = [];
        $allfrom20_39s = 0;
        $from40_59s = [];
        $allfrom40_59s = 0;
        $frees = [];
        $from60_aboves = [];
        $allfrom60_aboves = 0;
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
                    $from0_19 = DB::table('users')
                        ->whereIn('id', function ($query) {
                            $query->select('userId')
                                ->from('payments')
                                ->distinct();
                        })
                        ->whereBetween('created_at', [$startOfMonth, $endOfMonth])
                        ->whereBetween('age', [0, 19])
                        ->where('country', $country)
                        ->count();
                    $from20_39 = DB::table('users')
                        ->whereIn('id', function ($query) {
                            $query->select('userId')
                                ->from('payments')
                                ->distinct();
                        })
                        ->whereBetween('created_at', [$startOfMonth, $endOfMonth])
                        ->whereBetween('age', [20, 39])
                        ->where('country', $country)
                        ->count();
                    $from40_59 = DB::table('users')
                        ->whereIn('id', function ($query) {
                            $query->select('userId')
                                ->from('payments')
                                ->distinct();
                        })
                        ->whereBetween('created_at', [$startOfMonth, $endOfMonth])
                        ->whereBetween('age', [40, 59])
                        ->where('country', $country)
                        ->count();

                    $from60_above = DB::table('users')
                        ->whereIn('id', function ($query) {
                            $query->select('userId')
                                ->from('payments')
                                ->distinct();
                        })
                        ->whereBetween('created_at', [$startOfMonth, $endOfMonth])
                        ->whereBetween('age', [60, null])
                        ->where('country', $country)
                        ->count();
                    $male = DB::table('users')
                        ->whereIn('id', function ($query) {
                            $query->select('userId')
                                ->from('payments')
                                ->distinct();
                        })
                        ->whereBetween('created_at', [$startOfMonth, $endOfMonth])
                        ->where('gender', "male")
                        ->where('country', $country)
                        ->count();
                    $female =DB::table('users')
                        ->whereIn('id', function ($query) {
                            $query->select('userId')
                                ->from('payments')
                                ->distinct();
                        })
                        ->whereBetween('created_at', [$startOfMonth, $endOfMonth])
                        ->where('gender', "female")
                        ->where('country', $country)
                        ->count();

                }
                else {
                    $revenue = Payment::join('users', 'payments.userId', '=', 'users.id')
                        ->whereBetween('payments.created_at', [$startOfMonth, $endOfMonth])
                        ->sum('payments.amount');
                    $from0_19 = DB::table('users')
                        ->whereIn('id', function ($query) {
                            $query->select('userId')
                                ->from('payments')
                                ->distinct();
                        })
                        ->whereBetween('created_at', [$startOfMonth, $endOfMonth])
                        ->whereBetween('age', [0, 19])
                        ->count();
                    $from20_39 = DB::table('users')
                        ->whereIn('id', function ($query) {
                            $query->select('userId')
                                ->from('payments')
                                ->distinct();
                        })
                        ->whereBetween('created_at', [$startOfMonth, $endOfMonth])
                        ->whereBetween('age', [20, 39])
                        ->count();
                    $from40_59 = DB::table('users')
                        ->whereIn('id', function ($query) {
                            $query->select('userId')
                                ->from('payments')
                                ->distinct();
                        })
                        ->whereBetween('created_at', [$startOfMonth, $endOfMonth])
                        ->whereBetween('age', [40, 59])
                        ->count();

                    $from60_above = DB::table('users')
                        ->whereIn('id', function ($query) {
                            $query->select('userId')
                                ->from('payments')
                                ->distinct();
                        })
                        ->whereBetween('created_at', [$startOfMonth, $endOfMonth])
                        ->whereBetween('age', [60, null])
                        ->count();
                    $male = DB::table('users')
                        ->whereIn('id', function ($query) {
                            $query->select('userId')
                                ->from('payments')
                                ->distinct();
                        })
                        ->whereBetween('created_at', [$startOfMonth, $endOfMonth])
                        ->where('gender', 'male')
                        ->count();
                    $female = DB::table('users')
                        ->whereIn('id', function ($query) {
                            $query->select('userId')
                                ->from('payments')
                                ->distinct();
                        })
                        ->whereBetween('created_at', [$startOfMonth, $endOfMonth])
                        ->where('gender', 'female')
                        ->count();
                }


                $monthlyRevenue[$year][$month] = $revenue;
                $allRevenue[$month] = $revenue;
                $from0_19s[$year][$month] = $from0_19;
                $allfrom0_19s += $from0_19;
                $from20_39s[$year][$month] = $from20_39;
                $allfrom20_39s += $from20_39;
                $from40_59s[$year][$month] = $from40_59;
                $allfrom40_59s += $from40_59;
                $from60_aboves[$year][$month] = $from60_above;
                $allfrom60_aboves += $from60_above;
                $males[$year][$month] = $male;
                $allmales += $male;
                $females[$year][$month] = $female;
                $allfemales += $female;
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
        <h1>Subscribers Report</h1>
    </div>
    ';

        $content .= '
    <table class="table">
        <caption>Paid users  from ' . $fromMonth . '/' . $fromYear . ' to ' . $toMonth . '/' . $toYear . '</caption>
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
                    $from0_19 = isset($from0_19s[$year][$month]) ? $from0_19s[$year][$month] : 0;
                    $from20_39 = isset($from20_39s[$year][$month]) ? $from20_39s[$year][$month] : 0;
                    $from40_59 = isset($from40_59s[$year][$month]) ? $from40_59s[$year][$month] : 0;
                    $from60_above = isset($from60_aboves[$year][$month]) ? $from60_aboves[$year][$month] : 0;
                    $maleCount = isset($males[$year][$month]) ? $males[$year][$month] : 0;
                    $femaleCount = isset($females[$year][$month]) ? $females[$year][$month] : 0;

                    // Add the table row for the current month's data
                    $content .= '
        <tr>
            <td>' . $monthName . '/' . $year . '</td>
            <td>' . $from0_19 . '</td>
            <td>' . $from20_39 . '</td>
            <td>' . $from40_59 . '</td>
            <td>' . $from60_above . '</td>
            <td>' . $maleCount . '</td>
            <td>' . $femaleCount . '</td>
        </tr>';
                }
            }
        }


        $content .= '</tbody>

            <tfoot>
               <tr>
                    <td><strong>Total</strong></td>
                    <td><strong>'.$allfrom0_19s .'</strong></td>
                    <td><strong>'.$allfrom20_39s .'</strong></td>
                    <td><strong>'.$allfrom40_59s .'</strong></td>
                    <td><strong>'.$allfrom60_aboves .'</strong></td>
                    <td><strong>'.$allmales .'</strong></td>
                    <td><strong>'.$allfemales .'</strong></td>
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
        $from0_19s = [];
        $allfrom0_19s = 0;
        $from20_39s = [];
        $allfrom20_39s = 0;
        $from40_59s = [];
        $allfrom40_59s = 0;
        $paids = [];
        $allpaids = 0;
        $frees = [];
        $allfrees = 0;
        $from60_aboves = [];
        $allfrom60_aboves = 0;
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
                    $from0_19 = DB::table('users')
                        ->whereBetween('created_at', [$startOfMonth, $endOfMonth])
                        ->whereBetween('age', [0, 19])
                        ->where('country', $country)
                        ->count();
                    $from20_39 = DB::table('users')
                        ->whereBetween('created_at', [$startOfMonth, $endOfMonth])
                        ->whereBetween('age', [20, 39])
                        ->where('country', $country)
                        ->count();
                    $from40_59 = DB::table('users')
                        ->whereBetween('created_at', [$startOfMonth, $endOfMonth])
                        ->whereBetween('age', [40, 59])
                        ->where('country', $country)
                        ->count();

                    $paid = DB::table('users')
                        ->whereIn('id', function ($query) {
                            $query->select('userId')
                                ->from('payments')
                                ->distinct();
                        })
                        ->whereBetween('created_at', [$startOfMonth, $endOfMonth])
                        ->where('country', $country)
                        ->count();
                    $free = DB::table('users')
                        ->whereNotIn('id', function ($query) {
                            $query->select('userId')
                                ->from('payments')
                                ->distinct();
                        })
                        ->whereBetween('created_at', [$startOfMonth, $endOfMonth])
                        ->where('country', $country)
                        ->count();

                    $from60_above = DB::table('users')
                        ->whereBetween('created_at', [$startOfMonth, $endOfMonth])
                        ->whereBetween('age', [60, null])
                        ->where('country', $country)
                        ->count();
                    $male = DB::table('users')
                        ->whereBetween('created_at', [$startOfMonth, $endOfMonth])
                        ->where('gender', "male")
                        ->where('country', $country)
                        ->count();
                    $female = DB::table('users')
                        ->whereBetween('created_at', [$startOfMonth, $endOfMonth])
                        ->where('gender', "female")
                        ->where('country', $country)
                        ->count();

                } else {
                    $revenue = Payment::join('users', 'payments.userId', '=', 'users.id')
                        ->whereBetween('payments.created_at', [$startOfMonth, $endOfMonth])
                        ->sum('payments.amount');
                    $from0_19 = DB::table('users')
                        ->whereBetween('created_at', [$startOfMonth, $endOfMonth])
                        ->whereBetween('age', [0, 19])
                        ->count();
                    $from20_39 = DB::table('users')
                        ->whereBetween('created_at', [$startOfMonth, $endOfMonth])
                        ->whereBetween('age', [20, 39])
                        ->count();
                    $from40_59 = DB::table('users')
                        ->whereBetween('created_at', [$startOfMonth, $endOfMonth])
                        ->whereBetween('age', [40, 59])
                        ->count();
                    $paid = DB::table('users')
                        ->whereIn('id', function ($query) {
                            $query->select('userId')
                                ->from('payments')
                                ->distinct();
                        })
                        ->whereBetween('created_at', [$startOfMonth, $endOfMonth])
                        ->count();
                    $free = DB::table('users')
                        ->whereNotIn('id', function ($query) {
                            $query->select('userId')
                                ->from('payments')
                                ->distinct();
                        })
                        ->whereBetween('created_at', [$startOfMonth, $endOfMonth])
                        ->count();
                    $from60_above = DB::table('users')
                        ->whereBetween('created_at', [$startOfMonth, $endOfMonth])
                        ->whereBetween('age', [60, null])
                        ->count();
                    $male = DB::table('users')
                        ->whereBetween('created_at', [$startOfMonth, $endOfMonth])
                        ->where('gender', 'male')
                        ->count();
                    $female = DB::table('users')
                        ->whereBetween('created_at', [$startOfMonth, $endOfMonth])
                        ->where('gender', 'female')
                        ->count();


                }


                $monthlyRevenue[$year][$month] = $revenue;
                $allRevenue[$month] = $revenue;
                $from0_19s[$year][$month] = $from0_19;
                $allfrom0_19s += $from0_19;
                $from20_39s[$year][$month] = $from20_39;
                $allfrom20_39s += $from20_39;
                $from40_59s[$year][$month] = $from40_59;
                $allfrom40_59s += $from40_59;
                $paids[$year][$month] = $paid;
                $allpaids += $paid;
                $frees[$year][$month] = $free;
                $allfrees += $free;
                $from60_aboves[$year][$month] = $from60_above;
                $allfrom60_aboves += $from60_above;
                $males[$year][$month] = $male;
                $allmales += $male;
                $females[$year][$month] = $female;
                $allfemales += $female;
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
        <h1>Subscribers Report</h1>
    </div>
    ';

        $content .= '
    <table class="table">
        <caption>subscription  from ' . $fromMonth . '/' . $fromYear . ' to ' . $toMonth . '/' . $toYear . '</caption>
        <thead>
            <tr>
                <th>Month</th>
                <th>0-19</th>
                <th>20-39</th>
                <th>40-59</th>
                <th>60-above</th>
                <th>paid</th>
                <th>free</th>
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
                    $from0_19 = isset($from0_19s[$year][$month]) ? $from0_19s[$year][$month] : 0;
                    $from20_39 = isset($from20_39s[$year][$month]) ? $from20_39s[$year][$month] : 0;
                    $from40_59 = isset($from40_59s[$year][$month]) ? $from40_59s[$year][$month] : 0;
                    $paid = isset($paids[$year][$month]) ? $paids[$year][$month] : 0;
                    $free = isset($frees[$year][$month]) ? $frees[$year][$month] : 0;
                    $from60_above = isset($from60_aboves[$year][$month]) ? $from60_aboves[$year][$month] : 0;
                    $maleCount = isset($males[$year][$month]) ? $males[$year][$month] : 0;
                    $femaleCount = isset($females[$year][$month]) ? $females[$year][$month] : 0;

                    // Add the table row for the current month's data
                    $content .= '
        <tr>
            <td>' . $monthName . '/' . $year . '</td>
            <td>' . $from0_19 . '</td>
            <td>' . $from20_39 . '</td>
            <td>' . $from40_59 . '</td>
            <td>' . $from60_above . '</td>
            <td>' . $paid . '</td>
            <td>' . $free . '</td>
            <td>' . $maleCount . '</td>
            <td>' . $femaleCount . '</td>
        </tr>';
                }
            }
        }


        $content .= '</tbody>

            <tfoot>
               <tr>
                    <td><strong>Total</strong></td>
                    <td><strong>' . $allfrom0_19s . '</strong></td>
                    <td><strong>' . $allfrom20_39s . '</strong></td>
                    <td><strong>' . $allfrom40_59s . '</strong></td>
                    <td><strong>' . $allfrom60_aboves . '</strong></td>
                    <td><strong>' . $allpaids . '</strong></td>
                    <td><strong>' . $allfrees . '</strong></td>
                    <td><strong>' . $allmales . '</strong></td>
                    <td><strong>' . $allfemales . '</strong></td>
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
        $mpdf = new Mpdf();
        $mpdf->WriteHTML($content);
        $mpdf->setFooter('{PAGENO}');
        $mpdf->WriteHTML('');
        $mpdf->Output();
        exit;

    }

    public function generateStreamsReport(Request  $request) {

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
            <h1>Streaming Report</h1>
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
        $mpdf = new Mpdf();
        $mpdf->WriteHTML($content);
        $mpdf->setFooter('{PAGENO}');
        $mpdf->WriteHTML('');
        $mpdf->Output();
        exit;

    }
}
