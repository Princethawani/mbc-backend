<?php

namespace App\Console\Commands;

use App\Services\MediaStorage;
use Illuminate\Console\Command;
use Illuminate\Http\File;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Copy media that still lives in public/uploads to the S3 bucket and point the
 * database at the CloudFront URLs.
 *
 *   php artisan media:migrate-to-s3 --dry-run   # report only, changes nothing
 *   php artisan media:migrate-to-s3             # copy files + update URLs
 *
 * Safe to re-run: rows already on S3 are skipped. Local files are NOT deleted
 * (keep them as a backup until you've checked the apps).
 * Run it on the server that holds the files (where public/uploads is populated).
 */
class MigrateMediaToS3 extends Command
{
    protected $signature = 'media:migrate-to-s3
                            {--dry-run : Show what would be copied without changing anything}
                            {--table= : Only migrate one table (e.g. news)}';

    protected $description = 'Move media from public/uploads to S3 and update stored URLs';

    /** table => [column => S3 folder] */
    private const MEDIA_COLUMNS = [
        'users'          => ['profile_photo_path' => 'users/avatars'],
        'news'           => ['attachmentUrl' => 'news', 'attachmentUrl2' => 'news', 'attachmentUrl3' => 'news'],
        'category'       => ['thumbnailUrl' => 'categories'],
        'sub_category'   => ['thumbnailUrl' => 'subcategories'],
        'programs'       => ['thumbnailUrl' => 'programs/thumbnails', 'videoUrl' => 'programs/videos'],
        'advertisements' => ['videoUrl' => 'adverts/video'],
        'radio_adverts'  => ['audioUrl' => 'adverts/radio'],
        'promo_adverts'  => ['videoUrl' => 'adverts/promo'],
    ];

    public function handle(): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $s3Base = rtrim((string) config('filesystems.disks.s3.url'), '/');

        foreach (['key', 'secret', 'region', 'bucket'] as $setting) {
            if (empty(config("filesystems.disks.s3.$setting"))) {
                $this->error("S3 is not configured: set AWS_* in .env (missing filesystems.disks.s3.$setting).");
                return self::FAILURE;
            }
        }
        if ($s3Base === '') {
            $this->error('Set AWS_URL to the CloudFront address before migrating.');
            return self::FAILURE;
        }

        $tables = self::MEDIA_COLUMNS;
        if ($only = $this->option('table')) {
            if (!isset($tables[$only])) {
                $this->error("Unknown table '$only'. Choose one of: " . implode(', ', array_keys($tables)));
                return self::FAILURE;
            }
            $tables = [$only => $tables[$only]];
        }

        $this->info(($dryRun ? '[DRY RUN] ' : '') . "Migrating media to s3://" . config('filesystems.disks.s3.bucket') . " → $s3Base");

        $totals = ['copied' => 0, 'already_s3' => 0, 'missing' => 0, 'external' => 0, 'failed' => 0];
        $local = Storage::disk('uploads');

        foreach ($tables as $table => $columns) {
            foreach ($columns as $column => $folder) {
                $rows = DB::table($table)->select('id', $column)
                    ->whereNotNull($column)->where($column, '<>', '')
                    ->orderBy('id')->get();

                foreach ($rows as $row) {
                    $stored = (string) $row->{$column};
                    $label = "$table#{$row->id}.$column";

                    if (Str::startsWith($stored, $s3Base . '/')) {
                        $totals['already_s3']++;
                        continue;
                    }

                    $relative = $this->localRelativePath($stored);
                    if ($relative === null) {
                        // e.g. a default image or a file hosted elsewhere: leave untouched
                        $totals['external']++;
                        $this->line("  skip (not an uploads path) $label: $stored", null, 'v');
                        continue;
                    }

                    if (!$local->exists($relative)) {
                        $totals['missing']++;
                        $this->warn("  missing locally $label: uploads/$relative");
                        continue;
                    }

                    $name = basename($relative);
                    $url = $s3Base . '/' . $folder . '/' . $name;

                    if ($dryRun) {
                        $totals['copied']++;
                        $this->line("  would copy $label: uploads/$relative → $folder/$name");
                        continue;
                    }

                    try {
                        $path = Storage::disk('s3')->putFileAs($folder, new File($local->path($relative)), $name);
                        if (!$path) {
                            throw new \RuntimeException('upload returned false');
                        }
                        DB::table($table)->where('id', $row->id)->update([$column => MediaStorage::url($path, 's3')]);
                        $totals['copied']++;
                        $this->line("  copied $label → $url");
                    } catch (\Throwable $e) {
                        $totals['failed']++;
                        $this->error("  FAILED $label: " . $e->getMessage());
                    }
                }
            }
        }

        $this->newLine();
        $this->table(['Result', 'Count'], [
            [$dryRun ? 'Would copy' : 'Copied', $totals['copied']],
            ['Already on S3', $totals['already_s3']],
            ['Missing on this server', $totals['missing']],
            ['Not an uploads path (left as is)', $totals['external']],
            ['Failed', $totals['failed']],
        ]);

        if ($totals['missing'] > 0) {
            $this->warn('Some files are not on this server. Run the command on the server that holds them, or re-upload them.');
        }

        return $totals['failed'] > 0 ? self::FAILURE : self::SUCCESS;
    }

    /** "uploads/x", "/uploads/x", "https://host/prefix/uploads/x" → "x"; anything else → null. */
    private function localRelativePath(string $stored): ?string
    {
        $path = parse_url($stored, PHP_URL_PATH) ?? $stored;
        if (!preg_match('~(?:^|/)uploads/(.+)$~', $path, $m)) {
            return null;
        }
        $relative = rawurldecode($m[1]);

        return (str_contains($relative, '..') || str_starts_with($relative, '/')) ? null : $relative;
    }
}
