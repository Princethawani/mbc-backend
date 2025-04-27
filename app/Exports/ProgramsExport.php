<?php

namespace App\Exports;

use App\Models\LiveStreamSetting; // Assuming LiveStreamSetting is your model for live_stream_settings
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;

class ProgramsExport implements FromCollection, WithHeadings, WithTitle
{
/**
* @return \Illuminate\Support\Collection
*/
public function collection()
{
// Query to get program data with most comments
return \DB::table('comments')
->join('live_stream_settings', 'comments.programid', '=', 'live_stream_settings.programId')
->select(
'comments.programid',
'live_stream_settings.channel',
\DB::raw('COUNT(comments.id) as comment_count')
)
->groupBy('comments.programid', 'live_stream_settings.channel')
->orderByDesc('comment_count')
->get();
}

/**
* Define headings for the Excel file.
*
* @return array
*/
public function headings(): array
{
return ['Program ID', 'Channel', 'Number of Comments'];
}

/**
* Define the title for the sheet in Excel.
*
* @return string
*/
public function title(): string
{
return 'Programs with Most Comments';
}
}
