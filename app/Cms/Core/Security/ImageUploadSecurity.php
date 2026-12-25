<?php

namespace App\Cms\Core\Security;

use GdImage;
use Illuminate\Validation\ValidationException;

final class ImageUploadSecurity
{
    public const EXTENSIONS = ['image/jpeg' => ['jpg', 'jpeg'], 'image/png' => ['png'], 'image/webp' => ['webp']];

    private function reject(): never
    {
        throw ValidationException::withMessages(['upload' => 'Ảnh không hợp lệ hoặc vượt giới hạn JPG/PNG/WebP 20 MB, 16 MP.']);
    }

    /** Read a bounded stream before running any image decoder. */
    public function readBounded($stream): string
    {
        if (!is_resource($stream)) $this->reject();
        try {
            $bytes = stream_get_contents($stream, config('security.uploads.max_bytes') + 1);
            if (!is_string($bytes) || $bytes === '' || strlen($bytes) > config('security.uploads.max_bytes')) $this->reject();
            return $bytes;
        } finally {
            fclose($stream);
        }
    }

    /** Validate content independently of client MIME. Also used on thumbnail input. */
    public function decode(string $bytes, string $extension): array
    {
        if ($bytes === '' || strlen($bytes) > config('security.uploads.max_bytes')) $this->reject();
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->buffer($bytes);
        $info = @getimagesizefromstring($bytes);
        if (!$info || !isset(self::EXTENSIONS[$mime]) || !in_array(strtolower($extension), self::EXTENSIONS[$mime], true)
            || $info['mime'] !== $mime || min($info[0], $info[1]) < 1
            || max($info[0], $info[1]) > config('security.uploads.max_side')
            || $info[0] * $info[1] > config('security.uploads.max_pixels')) $this->reject();
        // Reject before decoder if PHP memory budget cannot accommodate raster + buffers.
        $limit = ini_get('memory_limit');
        if ($limit !== '-1') {
            $unit = strtolower(substr($limit, -1));
            $cap = (int) $limit * match($unit) {'g'=>1024**3,'m'=>1024**2,'k'=>1024,default=>1};
            if ($cap > 0 && memory_get_usage(true) + $info[0]*$info[1]*12 + strlen($bytes)*3 + 16*1024*1024 > $cap) $this->reject();
        }
        $image = @imagecreatefromstring($bytes);
        if (!$image instanceof GdImage) $this->reject();
        return [$image, $mime];
    }

    /** Re-encode image; original byte stream and metadata never become a delivery object. */
    public function normalize(string $bytes, string $extension, string $localPath): array
    {
        [$image, $mime] = $this->decode($bytes, $extension);
        try {
            if ($mime === 'image/jpeg') {
                // EXIF is read solely for orientation; metadata is dropped by GD encoding.
                if (!function_exists('exif_read_data')) $this->reject();
                $exif = @exif_read_data($localPath);
                $orientation = (int) ($exif['Orientation'] ?? 1);
                if (in_array($orientation, [2, 5, 7], true)) imageflip($image, IMG_FLIP_HORIZONTAL);
                if ($orientation === 4) imageflip($image, IMG_FLIP_VERTICAL);
                $angle = match($orientation) {3=>180,5=>90,6=>-90,7=>-90,8=>90,default=>0};
                if ($angle !== 0) {
                    $rotated = imagerotate($image, $angle, 0);
                    if (!$rotated instanceof GdImage) $this->reject();
                    imagedestroy($image);
                    $image = $rotated;
                }
            } else {
                imagealphablending($image, false);
                imagesavealpha($image, true);
            }
            if ($mime === 'image/webp' && !function_exists('imagewebp')) $this->reject();
            ob_start();
            try {
                $ok = match($mime) {
                    'image/jpeg' => imagejpeg($image, null, 92),
                    'image/png' => imagepng($image, null, 6),
                    'image/webp' => imagewebp($image, null, 92),
                };
                $output = ob_get_contents();
            } finally {
                ob_end_clean();
            }
            if (!$ok || !is_string($output) || $output === '' || strlen($output) > config('security.uploads.max_bytes')) $this->reject();
            return ['bytes'=>$output,'mime'=>$mime,'extension'=>self::EXTENSIONS[$mime][0],'width'=>imagesx($image),'height'=>imagesy($image)];
        } finally {
            imagedestroy($image);
        }
    }
}
