<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class ImageService
{
    private const ALLOWED = [
        'image/jpeg' => IMAGETYPE_JPEG,
        'image/png' => IMAGETYPE_PNG,
        'image/webp' => IMAGETYPE_WEBP,
    ];

    public function handleProduct(UploadedFile $file, string $slug): string
    {
        if (!$file->isValid()) {
            throw new RuntimeException('The image upload failed. Try a smaller JPG, PNG or WebP file.');
        }
        $tmp = $file->getRealPath();
        $size = $tmp !== false ? filesize($tmp) : false;
        if ($size === false || $size < 1) {
            throw new RuntimeException('The uploaded file is empty.');
        }
        if ($size > 5 * 1024 * 1024) {
            throw new RuntimeException('The image is larger than 5 MB.');
        }

        [$width, $height] = $this->inspect($tmp, 300, 6000, 'Product images need to be at least 300 × 300 pixels.', 'Product images must be 6000 pixels or smaller.');

        $filename = rb_slugify($slug, 'treasure') . '-' . bin2hex(random_bytes(4)) . '.webp';
        $dir = public_path('assets/images/products');
        $this->save($tmp, $dir, $filename, 1200, $width, $height);

        return $filename;
    }

    public function deleteProduct(?string $filename): void
    {
        if (!is_string($filename) || !preg_match('/^[a-z0-9-]+-[a-f0-9]{8}\.webp$/', $filename)) {
            return;
        }
        $path = public_path('assets/images/products/' . $filename);
        if (is_file($path)) {
            @unlink($path);
        }
        DB::table('media')->where('filename', $filename)->delete();
    }

    public function handleProfile(UploadedFile $file, int $userId, string $kind): string
    {
        if (!in_array($kind, ['avatar', 'cover'], true)) {
            throw new RuntimeException('Unknown profile image type.');
        }

        if (!$file->isValid()) {
            throw new RuntimeException('The upload failed. Please try again.');
        }
        $limit = rb_profile_upload_limit();
        $tmp = $file->getRealPath();
        $size = $tmp !== false ? filesize($tmp) : false;
        if ($size === false || $size < 1) {
            throw new RuntimeException('The uploaded file is empty.');
        }
        if ($size > $limit) {
            throw new RuntimeException('That image is larger than ' . rb_format_bytes($limit) . '. Pick a smaller file.');
        }

        [$width, $height] = $this->inspect($tmp, 200, 5000, 'Use an image at least 200 × 200 pixels.', 'That image is too large. Keep it under 5000 pixels.');

        $filename = 'u' . $userId . '-' . $kind . '-' . bin2hex(random_bytes(4)) . '.webp';
        $dir = public_path('assets/images/profiles');
        $max = $kind === 'avatar' ? 900 : 1800;

        $this->save($tmp, $dir, $filename, $max, $width, $height, true);

        return $filename;
    }

    public function deleteProfile(?string $filename): void
    {
        if (!is_string($filename) || !preg_match('/^u\d+-(?:avatar|cover)-[a-f0-9]{8}\.webp$/', $filename)) {
            return;
        }
        $path = public_path('assets/images/profiles/' . $filename);
        if (is_file($path)) {
            @unlink($path);
        }
        DB::table('media')->where('filename', $filename)->delete();
    }

    /**
     * @return array{0: int, 1: int}
     */
    private function inspect(string $tmp, int $min, int $maxSide, string $minMessage, string $maxMessage): array
    {
        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($tmp);
        if (!is_string($mime) || !isset(self::ALLOWED[$mime])) {
            throw new RuntimeException('Only JPG, PNG or WebP images are allowed.');
        }

        $info = @getimagesize($tmp);
        if ($info === false || !isset($info[0], $info[1], $info[2])) {
            throw new RuntimeException('That file is not a readable image.');
        }
        if ($info[2] !== self::ALLOWED[$mime]) {
            throw new RuntimeException('The image type does not match its contents.');
        }

        [$width, $height] = $info;
        if ($width < $min || $height < $min) {
            throw new RuntimeException($minMessage);
        }
        if ($width > $maxSide || $height > $maxSide) {
            throw new RuntimeException($maxMessage);
        }

        if (!function_exists('imagewebp') || !function_exists('imagecreatefromstring')) {
            throw new RuntimeException('The PHP GD extension with WebP support is required for uploads.');
        }

        return [$width, $height];
    }

    private function save(string $tmp, string $dir, string $filename, int $maxSide, int $width, int $height, bool $withExif = false): void
    {
        $raw = file_get_contents($tmp);
        $source = $raw !== false ? @imagecreatefromstring($raw) : false;
        if (!$source) {
            throw new RuntimeException('The image could not be processed.');
        }

        if ($withExif && function_exists('exif_read_data')) {
            $exif = @exif_read_data($tmp);
            $angle = match ((int) ($exif['Orientation'] ?? 1)) {
                3 => 180,
                6 => -90,
                8 => 90,
                default => 0,
            };
            if ($angle !== 0) {
                $rotated = @imagerotate($source, $angle, 0);
                if ($rotated !== false) {
                    imagedestroy($source);
                    $source = $rotated;
                    $width = imagesx($source);
                    $height = imagesy($source);
                }
            }
        }

        $scale = min(1, $maxSide / max($width, $height));
        $newW = max(1, (int) round($width * $scale));
        $newH = max(1, (int) round($height * $scale));
        $canvas = imagecreatetruecolor($newW, $newH);
        imagealphablending($canvas, false);
        imagesavealpha($canvas, true);
        imagefill($canvas, 0, 0, imagecolorallocatealpha($canvas, 0, 0, 0, 127));
        imagealphablending($canvas, true);
        imagecopyresampled($canvas, $source, 0, 0, 0, 0, $newW, $newH, $width, $height);
        imagedestroy($source);

        if (!is_dir($dir) && !@mkdir($dir, 0755, true) && !is_dir($dir)) {
            imagedestroy($canvas);
            throw new RuntimeException('The image folder could not be created.');
        }
        if (!is_writable($dir)) {
            imagedestroy($canvas);
            throw new RuntimeException('The image folder is not writable. Check folder permissions.');
        }

        $destination = rtrim($dir, '/\\') . DIRECTORY_SEPARATOR . $filename;
        $saved = imagewebp($canvas, $destination, 86);
        imagedestroy($canvas);
        if (!$saved) {
            throw new RuntimeException('The image could not be saved.');
        }
        @chmod($destination, 0644);

        $bytes = file_get_contents($destination);
        if ($bytes === false || $bytes === '') {
            throw new RuntimeException('The image could not be saved.');
        }
        DB::table('media')->updateOrInsert(
            ['filename' => $filename],
            [
                'mime' => 'image/webp',
                'size' => strlen($bytes),
                'data' => $bytes,
                'created_at' => now(),
            ]
        );
    }
}
