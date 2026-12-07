<?php

namespace App\Services;

use Exception;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class ReturnPhotoService
{
    public const DISK = 'local';
    public const MAX_PHOTOS_PER_ITEM = 5;
    public const MAX_FILE_SIZE_KB = 5120;

    private const ALLOWED_IMAGE_TYPES = [
        IMAGETYPE_JPEG => ['ext' => 'jpg', 'mime' => 'image/jpeg'],
        IMAGETYPE_PNG => ['ext' => 'png', 'mime' => 'image/png'],
        IMAGETYPE_WEBP => ['ext' => 'webp', 'mime' => 'image/webp'],
    ];

    /**
     * Validate actual image bytes and store files safely under return-photos/{rmaNumber}/{uuid}.{ext}.
     * Cleans up any files written in the batch if any file fails verification or storage.
     *
     * @param  array<int, UploadedFile>  $files
     * @return array<int, string> Relative storage paths on self::DISK
     */
    public function validateAndStoreBatch(array $files, string $rmaNumber): array
    {
        $safeRma = preg_replace('/[^A-Za-z0-9_-]/', '', $rmaNumber) ?: 'RMA';
        $directory = 'return-photos/' . $safeRma;
        $storedPaths = [];

        try {
            foreach ($files as $file) {
                if (! $file instanceof UploadedFile || ! $file->isValid()) {
                    throw new Exception('One or more uploaded return photos is invalid.');
                }

                $ext = $this->verifyImageBytesAndGetExtension($file);
                $filename = Str::uuid()->toString() . '.' . $ext;
                $path = Storage::disk(self::DISK)->putFileAs($directory, $file, $filename);

                if (! $path) {
                    throw new Exception('Failed to store return photo securely.');
                }

                $storedPaths[] = $path;
            }

            return $storedPaths;
        } catch (Throwable $e) {
            $this->cleanupPaths($storedPaths);
            throw $e;
        }
    }

    /**
     * Verify actual image headers/dimensions via getimagesize() so renamed executables/SVGs are rejected.
     */
    public function verifyImageBytesAndGetExtension(UploadedFile $file): string
    {
        $realPath = $file->getRealPath();
        if (! $realPath || ! is_readable($realPath)) {
            throw new Exception('Uploaded return photo could not be read for verification.');
        }

        $imageInfo = @getimagesize($realPath);
        if (! is_array($imageInfo) || empty($imageInfo[0]) || empty($imageInfo[1]) || empty($imageInfo[2])) {
            throw new Exception('Uploaded file is not a valid JPEG, PNG, or WEBP image.');
        }

        $imageType = (int) $imageInfo[2];
        if (! isset(self::ALLOWED_IMAGE_TYPES[$imageType])) {
            throw new Exception('Only JPEG, PNG, and WEBP return photos are permitted.');
        }

        return self::ALLOWED_IMAGE_TYPES[$imageType]['ext'];
    }

    /**
     * Delete stored return photo paths (used when validation or DB transaction fails).
     *
     * @param  array<int, string>  $paths
     */
    public function cleanupPaths(array $paths): void
    {
        foreach ($paths as $path) {
            if (is_string($path) && $this->isSafeRelativePath($path)) {
                Storage::disk(self::DISK)->delete($path);
            }
        }
    }

    public function isSafeRelativePath(string $path): bool
    {
        if ($path === '' || str_contains($path, "\0") || str_contains($path, '..')) {
            return false;
        }

        return str_starts_with($path, 'return-photos/');
    }
}
