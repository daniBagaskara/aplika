<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ProfilePhotoService
{
    private const MAX_WIDTH = 400;
    private const MAX_HEIGHT = 533;
    private const JPEG_QUALITY = 82;

    public function storeUploadedPhoto(UploadedFile $file, string $directory): string
    {
        $bytes = file_get_contents($file->getRealPath());

        return $this->storeCompressedBytes($bytes !== false ? $bytes : '', $directory, $file);
    }

    public function storeFromLocalPath(string $localPath, string $directory): ?string
    {
        if (! Storage::disk('local')->exists($localPath)) {
            return null;
        }

        $bytes = Storage::disk('local')->get($localPath);
        if ($bytes === '') {
            return null;
        }

        $info = @getimagesizefromstring($bytes);
        if ($info === false) {
            return null;
        }

        return $this->storeCompressedBytes($bytes, $directory);
    }

    public function delete(?string $path): void
    {
        if (! empty($path) && Storage::disk('local')->exists($path)) {
            Storage::disk('local')->delete($path);
        }
    }

    public function response(?string $path): StreamedResponse
    {
        if (empty($path) || ! Storage::disk('local')->exists($path)) {
            abort(404);
        }

        $mime = Storage::disk('local')->mimeType($path) ?: 'image/jpeg';
        $safeMime = in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)
            ? $mime
            : 'application/octet-stream';

        return Storage::disk('local')->response($path, null, [
            'Content-Type' => $safeMime,
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, max-age=3600',
        ]);
    }

    public function dataUri(?string $path): ?string
    {
        if (empty($path) || ! Storage::disk('local')->exists($path)) {
            return null;
        }

        $bytes = Storage::disk('local')->get($path);
        $mime = Storage::disk('local')->mimeType($path) ?: 'image/jpeg';

        return 'data:'.$mime.';base64,'.base64_encode($bytes);
    }

    private function storeCompressedBytes(string $rawBytes, string $directory, ?UploadedFile $fallbackFile = null): string
    {
        if (function_exists('imagecreatefromstring') && $rawBytes !== '') {
            $source = @imagecreatefromstring($rawBytes);
            if ($source !== false) {
                $srcW = imagesx($source);
                $srcH = imagesy($source);

                if ($srcW > 0 && $srcH > 0) {
                    $scale = min(1.0, self::MAX_WIDTH / $srcW, self::MAX_HEIGHT / $srcH);
                    $dstW = max(1, (int) round($srcW * $scale));
                    $dstH = max(1, (int) round($srcH * $scale));

                    $canvas = imagecreatetruecolor($dstW, $dstH);
                    $white = imagecolorallocate($canvas, 255, 255, 255);
                    imagefilledrectangle($canvas, 0, 0, $dstW, $dstH, $white);
                    imagecopyresampled($canvas, $source, 0, 0, 0, 0, $dstW, $dstH, $srcW, $srcH);

                    ob_start();
                    imagejpeg($canvas, null, self::JPEG_QUALITY);
                    $jpegBytes = ob_get_clean();

                    imagedestroy($source);
                    imagedestroy($canvas);

                    if ($jpegBytes !== false && $jpegBytes !== '') {
                        $path = trim($directory, '/').'/'.Str::uuid().'.jpg';
                        Storage::disk('local')->put($path, $jpegBytes);

                        return $path;
                    }
                } else {
                    imagedestroy($source);
                }
            }
        }

        if ($fallbackFile !== null) {
            return $fallbackFile->store(trim($directory, '/'), 'local');
        }

        $path = trim($directory, '/').'/'.Str::uuid().'.jpg';
        Storage::disk('local')->put($path, $rawBytes);

        return $path;
    }
}
