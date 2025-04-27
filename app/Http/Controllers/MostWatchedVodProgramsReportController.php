<?php

namespace App\Http\Controllers;
use Mpdf\Mpdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MostWatchedVodProgramsReportController extends Controller
{
    //
    public  function  generateReport(Request  $request) {

        $category = $request->input('category');
        $entries = $request->input('entries');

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
            <h1>Most Watched Programs Report</h1>
            <h3>Video on Demand</h3>
        </div>
    ';
        $topPrograms = DB::table('vod_viewers')
            ->join('programs', 'vod_viewers.programId', '=', 'programs.id')
            ->select(
                'programs.title',
                DB::raw('COUNT(DISTINCT vod_viewers.userId) AS views')
            )
            ->where('programs.categoryId', '=', $category)
            ->groupBy('programs.title')
            ->orderByDesc('views')
            ->limit($entries)
            ->get();


            $content .= '
        <table class="table">
            <caption>most streamed programs on live Tv </caption>
            <thead>
                <tr>
                    <th>No</th>
                    <th>Tv show title</th>
                    <th>Total streams</th>
                </tr>
            </thead>
            <tbody>';
            $no = 1;
            foreach ($topPrograms as $program) {
                $content .= '<tr>';
                $content .= '<td>' . $no . '</td>';
                $content .= '<td>' . $program->title . '</td>';
                $content .= '<td>' . $program->views . '</td>';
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


        // Generate the PDF using mpdf
        $mpdf = new Mpdf(['orientation'=>'L']);
        $mpdf->WriteHTML($content);
        $mpdf->setFooter('{PAGENO}');
        $mpdf->WriteHTML('');
        $mpdf->Output();
        exit;
    }
}
