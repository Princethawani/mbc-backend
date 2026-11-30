<?php

namespace App\Services;

use App\Helpers\Helper;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Single place where uploaded media is saved, addressed and deleted.
 *
 * - store() saves an upload and returns the full public URL to keep in the database.
 * - delete() removes a file given the URL (or legacy path) stored in the database.
 *
 * Where files go is set by MEDIA_DISK (config/filesystems.php "media_disk"):
 *   uploads → public/uploads on this server (legacy behaviour)
 *   s3      → the S3 bucket; URLs use AWS_URL (CloudFront)
 *
 * Folders in use: users/avatars, news, programs/videos, programs/thumbnails,
 * categories, subcategories, adverts/video, adverts/radio, adverts/promo.
 */
class MediaStorage
{
    /** The disk new uploads are written to. */
    public static function diskName(): string
    {
        $disk = (string) config('filesystems.media_disk', 'uploads');

        return in_array($disk, ['uploads', 's3'], true) ? $disk : 'uploads';
    }

    /**
     * Save an uploaded file under $folder with a unique name and return its public URL.
     *
     * @param string      $folder  e.g. "news", "users/avatars" (no leading/trailing slash)
     * @param string|null $prefix  optional readable prefix, e.g. the user id for avatars
     */
    public static function store(UploadedFile $file, string $folder, ?string $prefix = null): string
    {
        $folder = trim($folder, '/');
        $name = ($prefix !== null && $prefix !== '' ? Str::slug($prefix) . '-' : '')
            . Str::lower(Str::random(24)) . '.' . Helper::SafeUploadExtension($file);

        $disk = self::diskName();
        $path = Storage::disk($disk)->putFileAs($folder, $file, $name);

        if (!$path) {
            throw new RuntimeException("Failed to save {$folder} file.");
        }

        return self::url($path, $disk);
    }

    /** Public URL for a stored path on the given disk. */
    public static function url(string $path, ?string $disk = null): string
    {
        $disk = $disk ?? self::diskName();
        $path = ltrim($path, '/');

        if ($disk === 's3') {
            $base = rtrim((string) config('filesystems.disks.s3.url'), '/');
            if ($base === '') {
                throw new RuntimeException('AWS_URL must be set (CloudFront address) when MEDIA_DISK=s3.');
            }
            return $base . '/' . $path;
        }

        // Same as the legacy asset('uploads/...') URLs, so local mode keeps working behind the nginx prefix.
        return asset('uploads/' . $path);
    }

    /**
     * Delete the file behind a stored URL/path. Safe to call with null, unknown or
     * external URLs: it only deletes files that live in our bucket or in public/uploads.
     */
    public static function delete(?string $stored): bool
    {
        if ($stored === null || trim($stored) === '') {
            return false;
        }

        try {
            // 1. Our S3 bucket (stored as a CloudFront URL).
            $s3Base = rtrim((string) config('filesystems.disks.s3.url'), '/');
            if ($s3Base !== '' && Str::startsWith($stored, $s3Base . '/')) {
                $key = rawurldecode(substr(parse_url($stored, PHP_URL_PATH) ?? '', strlen((string) parse_url($s3Base, PHP_URL_PATH)) + 1));
                return $key !== '' && self::isSafeRelative($key) && Storage::disk('s3')->delete($key);
            }

            // 2. Legacy local files: "uploads/x", "/uploads/x" or "https://host/.../uploads/x".
            $path = parse_url($stored, PHP_URL_PATH) ?? $stored;
            if (preg_match('~(?:^|/)uploads/(.+)$~', $path, $m)) {
                $relative = rawurldecode($m[1]);
                if (!self::isSafeRelative($relative)) {
                    return false;
                }
                $disk = Storage::disk('uploads');
                return $disk->exists($relative) && $disk->delete($relative);
            }
        } catch (\Throwable $e) {
            // A missing or undeletable old file must never break saving the new one.
            Log::warning('MediaStorage: could not delete media', ['stored' => $stored, 'error' => $e->getMessage()]);
        }

        return false;
    }

    /** Reject traversal or absolute paths so a stored value can never delete outside our folders. */
    private static function isSafeRelative(string $path): bool
    {
        return $path !== ''
            && !Str::startsWith($path, ['/', '\\'])
            && !preg_match('~(^|[/\\\\])\.\.([/\\\\]|$)~', $path)
            && strpos($path, "\0") === false;
    }
}
