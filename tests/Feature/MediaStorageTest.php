<?php

namespace Tests\Feature;

use App\Services\MediaStorage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Uploads are saved with unique names and their full URL; deletes stay inside our storage. */
class MediaStorageTest extends TestCase
{
    public function test_local_uploads_get_unique_names_full_urls_and_can_be_deleted()
    {
        Storage::fake('uploads');
        config(['filesystems.media_disk' => 'uploads']);

        $first = MediaStorage::store(UploadedFile::fake()->image('photo.png'), 'users/avatars', '42');
        $second = MediaStorage::store(UploadedFile::fake()->image('photo.png'), 'users/avatars', '42');

        $this->assertNotSame($first, $second, 'two uploads must never share a name');
        $this->assertStringStartsWith(url('uploads/users/avatars/42-'), $first);

        $path = substr($first, strpos($first, '/uploads/') + 9);
        Storage::disk('uploads')->assertExists($path);
        $this->assertTrue(MediaStorage::delete($first));
        Storage::disk('uploads')->assertMissing($path);
    }

    public function test_s3_uploads_use_the_cloudfront_url()
    {
        Storage::fake('s3');
        config(['filesystems.media_disk' => 's3', 'filesystems.disks.s3.url' => 'https://cdn.example.test']);

        $url = MediaStorage::store(UploadedFile::fake()->image('a.jpg'), 'news');

        $this->assertMatchesRegularExpression('~^https://cdn\.example\.test/news/[a-z0-9]{24}\.jpg$~', $url);
        Storage::disk('s3')->assertExists(substr($url, strlen('https://cdn.example.test/')));
        $this->assertTrue(MediaStorage::delete($url));
    }

    public function test_delete_never_leaves_our_folders()
    {
        Storage::fake('uploads');
        $this->assertFalse(MediaStorage::delete('uploads/../index.php'));
        $this->assertFalse(MediaStorage::delete('https://example.com/someone-else/file.jpg'));
        $this->assertFalse(MediaStorage::delete(null));
        $this->assertFileExists(public_path('index.php'));
    }
}
