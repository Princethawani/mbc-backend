<?php

namespace App\Http\Controllers;

use Mpdf\Mpdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MostViewedProgramsReportController extends Controller
{
    //
    public function generateReport(Request  $request) {
        $channel = $request->input('channel');
        $entries = $request->input('entries');

        $content = ''; // Initialize $content to avoid undefined variable error.

        if ($channel == 'tv') {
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
            <h1>Most Streamed Programs Report</h1>
            <h3>Live TV</h3>
        </div>
    ';
            $topPrograms = DB::table('program_views')
                // Join the programs table to get the program title
                ->join('programs', 'program_views.programId', '=', 'programs.id')
                // Join the comments table to count comments related to each program
                ->leftJoin('comments', 'program_views.programId', '=', 'comments.programId')
                // Join the reactions table to count reactions related to each comment
                ->leftJoin('reactions', 'comments.id', '=', 'reactions.commentId')
                ->select(
                    'programs.title',  // Get the title of the program from the programs table
                    DB::raw('COUNT(DISTINCT program_views.userId) AS views'), // Count distinct users who viewed the program
                    DB::raw('COUNT(DISTINCT CASE WHEN comments.content IS NOT NULL THEN comments.id END) AS commentCount'), // Count comments
                    DB::raw('COUNT(DISTINCT reactions.id) AS reactionCount')  // Count reactions
                )
                ->groupBy('programs.title')  // Group by program title
                ->orderByDesc('views')  // Order by views in descending order
                ->limit($entries)  // Limit the number of results
                ->get();

                dd($topPrograms);
                
            $content .= '
        <table class="table">
            <caption>most streamed programs on live Tv </caption>
            <thead>
                <tr>
                    <th>No</th>
                    <th>program name</th>
                    <th>Total streams</th>
                    <th>comments</th>
                    <th>reactions</th>
                </tr>
            </thead>
            <tbody>';
            $no = 1;
            foreach ($topPrograms as $program) {
                $content .= '<tr>';
                $content .= '<td>' . $no . '</td>';
                $content .= '<td>' . $program->title . '</td>';
                $content .= '<td>' . $program->views . '</td>';
                $content .= '<td>' . $program->commentCount . '</td>';
                $content .= '<td>' . $program->reactionCount . '</td>';
                $content .= '</tr>';
                $no = $no + 1;
            }

            $content .= '
            </tbody>
            <tfoot>

            </tfoot>
        </table>
    </body>
    </html>';


        }
        // Generate the PDF using mpdf
        $mpdf = new Mpdf(['orientation' => 'L']);
        $mpdf->WriteHTML($content);
        $mpdf->setFooter('{PAGENO}');
        $mpdf->WriteHTML('');
        $mpdf->Output();
        exit;
    }

}
