<?php

namespace Tests\Unit;

require_once __DIR__ . '/../TestCase.php';

use App\Services\ReturnPhotoService;
use Exception;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ReturnPhotoServiceTest extends TestCase
{
    public function test_valid_images_are_stored_under_safe_uuid_paths(): void
    {
        Storage::fake(ReturnPhotoService::DISK);
        $service = new ReturnPhotoService();

        $file = UploadedFile::fake()->image('../../evil-name.jpg', 120, 120);
        $paths = $service->validateAndStoreBatch([$file], 'RMA-TEST01');

        $this->assertCount(1, $paths);
        $this->assertStringStartsWith('return-photos/RMA-TEST01/', $paths[0]);
        $this->assertStringNotContainsString('evil-name', $paths[0]);
        $this->assertStringNotContainsString('..', $paths[0]);
        Storage::disk(ReturnPhotoService::DISK)->assertExists($paths[0]);
    }

    public function test_fake_php_script_disguised_as_jpg_is_rejected(): void
    {
        Storage::fake(ReturnPhotoService::DISK);
        $service = new ReturnPhotoService();

        $malicious = UploadedFile::fake()->createWithContent('shell.jpg', '<?php system($_GET["c"]); ?>', 'image/jpeg');

        $this->expectException(Exception::class);
        $service->validateAndStoreBatch([$malicious], 'RMA-TEST02');
    }

    public function test_partial_batch_failure_cleans_up_previously_stored_files(): void
    {
        Storage::fake(ReturnPhotoService::DISK);
        $service = new ReturnPhotoService();

        $valid = UploadedFile::fake()->image('good.png', 100, 100);
        $bad = UploadedFile::fake()->createWithContent('bad.png', '<svg onload=alert(1)></svg>', 'image/png');

        try {
            $service->validateAndStoreBatch([$valid, $bad], 'RMA-CLEANUP');
            $this->fail('Expected exception for invalid second file.');
        } catch (Exception) {
            // Expected
        }

        $remaining = Storage::disk(ReturnPhotoService::DISK)->allFiles('return-photos/RMA-CLEANUP');
        $this->assertCount(0, $remaining);
    }

    public function test_path_traversal_checks_reject_unsafe_paths(): void
    {
        $service = new ReturnPhotoService();

        $this->assertTrue($service->isSafeRelativePath('return-photos/RMA-1/abc.jpg'));
        $this->assertFalse($service->isSafeRelativePath('../etc/passwd'));
        $this->assertFalse($service->isSafeRelativePath('return-photos/../secret.jpg'));
        $this->assertFalse($service->isSafeRelativePath('bank-proofs/123.jpg'));
        $this->assertFalse($service->isSafeRelativePath("return-photos/RMA-1/a.jpg\0.png"));
    }
}
