<?php

namespace App\Services;

use App\Exceptions\ConversionException;
use GdImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use ZipArchive;

class ImageConverterService
{
    private const MAX_DIMENSION = 8000;

    private const MAX_INPUT_DIMENSION = 10000;

    private const MAX_INPUT_PIXELS = 40_000_000;

    /**
     * Daftar format output yang didukung oleh ekstensi GD di PHP aktif.
     *
     * @return array<string, array{label: string, mime: string, ext: string, supports_quality: bool, supports_alpha: bool}>
     */
    public function supportedOutputFormats(): array
    {
        $formats = [
            'jpg' => [
                'label' => 'JPG / JPEG',
                'mime' => 'image/jpeg',
                'ext' => 'jpg',
                'supports_quality' => true,
                'supports_alpha' => false,
            ],
            'png' => [
                'label' => 'PNG',
                'mime' => 'image/png',
                'ext' => 'png',
                'supports_quality' => true,
                'supports_alpha' => true,
            ],
            'webp' => [
                'label' => 'WebP',
                'mime' => 'image/webp',
                'ext' => 'webp',
                'supports_quality' => true,
                'supports_alpha' => true,
            ],
            'gif' => [
                'label' => 'GIF',
                'mime' => 'image/gif',
                'ext' => 'gif',
                'supports_quality' => false,
                'supports_alpha' => true,
            ],
            'bmp' => [
                'label' => 'BMP',
                'mime' => 'image/bmp',
                'ext' => 'bmp',
                'supports_quality' => false,
                'supports_alpha' => false,
            ],
            'avif' => [
                'label' => 'AVIF',
                'mime' => 'image/avif',
                'ext' => 'avif',
                'supports_quality' => true,
                'supports_alpha' => true,
            ],
        ];

        return array_filter($formats, function (string $key): bool {
            return match ($key) {
                'jpg' => function_exists('imagejpeg'),
                'png' => function_exists('imagepng'),
                'webp' => function_exists('imagewebp'),
                'gif' => function_exists('imagegif'),
                'bmp' => function_exists('imagebmp'),
                'avif' => function_exists('imageavif'),
                default => false,
            };
        }, ARRAY_FILTER_USE_KEY);
    }

    /**
     * Konversi satu atau banyak gambar sekaligus (termasuk rotasi, flip, crop, dan resize).
     * Jika 1 file -> hasil langsung berupa file gambar.
     * Jika >1 file -> hasil dikemas dalam satu arsip .zip.
     *
     * @param  array<int, UploadedFile>  $files
     * @param  array{x: float, y: float, w: float, h: float}|null  $crop  Koordinat crop ternormalisasi 0..1
     * @return array{bytes: string, filename: string, mime: string, count: int, original_size: int, output_size: int, width: int, height: int}
     */
    public function convertMany(
        array $files,
        string $targetFormat,
        int $quality = 85,
        ?int $maxWidth = null,
        ?int $maxHeight = null,
        bool $keepAspectRatio = true,
        string $bgColor = '#FFFFFF',
        int $rotate = 0,
        bool $flipH = false,
        bool $flipV = false,
        ?array $crop = null
    ): array {
        $this->ensureGdAvailable();

        $targetFormat = strtolower($targetFormat);
        $formats = $this->supportedOutputFormats();

        if (! isset($formats[$targetFormat])) {
            throw new ConversionException("Format output '{$targetFormat}' tidak didukung.");
        }

        $quality = max(10, min(100, $quality));
        $formatInfo = $formats[$targetFormat];
        $originalTotal = 0;

        if (count($files) === 1) {
            $file = $files[0];
            $originalTotal = (int) $file->getSize();
            $single = $this->convertSingleFile(
                $file,
                $targetFormat,
                $quality,
                $maxWidth,
                $maxHeight,
                $keepAspectRatio,
                $bgColor,
                $rotate,
                $flipH,
                $flipV,
                $crop
            );

            $baseName = $this->sanitizeBaseName($file->getClientOriginalName(), 'image');
            $filename = $baseName.'.'.$formatInfo['ext'];

            return [
                'bytes' => $single['bytes'],
                'filename' => $filename,
                'mime' => $formatInfo['mime'],
                'count' => 1,
                'original_size' => $originalTotal,
                'output_size' => strlen($single['bytes']),
                'width' => $single['width'],
                'height' => $single['height'],
            ];
        }

        if (! class_exists(ZipArchive::class)) {
            Log::error('ZipArchive extension unavailable during batch image conversion.');
            throw new ConversionException('Layanan pengemasan arsip ZIP sedang tidak tersedia.');
        }

        $tempZipPath = sys_get_temp_dir().DIRECTORY_SEPARATOR.'wc_zip_'.bin2hex(random_bytes(8)).'.zip';
        $zip = new ZipArchive();

        if ($zip->open($tempZipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new ConversionException('Gagal membuat file arsip ZIP sementara.');
        }

        $usedNames = [];

        try {
            foreach ($files as $index => $file) {
                $originalTotal += (int) $file->getSize();
                $single = $this->convertSingleFile(
                    $file,
                    $targetFormat,
                    $quality,
                    $maxWidth,
                    $maxHeight,
                    $keepAspectRatio,
                    $bgColor,
                    $rotate,
                    $flipH,
                    $flipV,
                    null
                );

                $baseName = $this->sanitizeBaseName($file->getClientOriginalName(), 'image-'.($index + 1));
                $entryName = $this->deduplicateFilename($baseName, $formatInfo['ext'], $usedNames);
                $zip->addFromString($entryName, $single['bytes']);
            }

            $zip->close();
            $zipBytes = file_get_contents($tempZipPath);

            if ($zipBytes === false) {
                throw new ConversionException('Gagal membaca hasil arsip ZIP.');
            }

            return [
                'bytes' => $zipBytes,
                'filename' => 'converted-images-'.$targetFormat.'.zip',
                'mime' => 'application/zip',
                'count' => count($files),
                'original_size' => $originalTotal,
                'output_size' => strlen($zipBytes),
                'width' => 0,
                'height' => 0,
            ];
        } finally {
            if (is_file($tempZipPath)) {
                @unlink($tempZipPath);
            }
        }
    }

    /**
     * Memuat file gambar ke objek GdImage dengan dukungan berbagai format & EXIF auto-orient.
     */
    public function loadGdImage(string $path, string $displayName = 'gambar'): GdImage
    {
        $this->ensureGdAvailable();

        if (! is_file($path) || ! is_readable($path)) {
            throw new ConversionException("File '{$displayName}' tidak dapat dibaca.");
        }

        // Proteksi Decompression Bomb / Pixel Flood sebelum gambar didekode ke RAM
        $dimensions = @getimagesize($path);
        if (is_array($dimensions) && isset($dimensions[0], $dimensions[1])) {
            $imgW = (int) $dimensions[0];
            $imgH = (int) $dimensions[1];
            if (
                $imgW > self::MAX_INPUT_DIMENSION
                || $imgH > self::MAX_INPUT_DIMENSION
                || ($imgW * $imgH) > self::MAX_INPUT_PIXELS
            ) {
                throw new ConversionException(
                    "Resolusi gambar '{$displayName}' terlalu besar (maksimal 40 megapiksel atau 10.000 px per sisi)."
                );
            }
        }

        $imageType = @exif_imagetype($path);
        $image = false;

        if ($imageType !== false) {
            $image = match ($imageType) {
                IMAGETYPE_JPEG => @imagecreatefromjpeg($path),
                IMAGETYPE_PNG => @imagecreatefrompng($path),
                IMAGETYPE_GIF => @imagecreatefromgif($path),
                IMAGETYPE_WEBP => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($path) : false,
                IMAGETYPE_BMP => function_exists('imagecreatefrombmp') ? @imagecreatefrombmp($path) : false,
                IMAGETYPE_AVIF => function_exists('imagecreatefromavif') ? @imagecreatefromavif($path) : false,
                default => false,
            };
        }

        if ($image === false) {
            $raw = @file_get_contents($path);
            if ($raw !== false && $raw !== '') {
                $image = @imagecreatefromstring($raw);
            }
        }

        if (! $image instanceof GdImage) {
            throw new ConversionException("File '{$displayName}' bukan gambar yang valid atau formatnya tidak didukung.");
        }

        if (! imageistruecolor($image)) {
            imagepalettetotruecolor($image);
        }

        if ($imageType === IMAGETYPE_JPEG) {
            $image = $this->applyExifOrientation($image, $path);
        }

        imagealphablending($image, true);
        imagesavealpha($image, true);

        return $image;
    }

    /**
     * Menyatukan gambar transparan ke warna latar solid (untuk JPG / BMP / PDF).
     */
    public function flattenBackground(GdImage $source, string $hexColor = '#FFFFFF'): GdImage
    {
        $width = imagesx($source);
        $height = imagesy($source);
        [$r, $g, $b] = $this->parseHexColor($hexColor);

        $canvas = imagecreatetruecolor($width, $height);
        $bg = imagecolorallocate($canvas, $r, $g, $b);
        imagefilledrectangle($canvas, 0, 0, $width, $height, $bg);
        imagealphablending($canvas, true);
        imagecopy($canvas, $source, 0, 0, 0, 0, $width, $height);

        return $canvas;
    }

    public function sanitizeBaseName(string $originalName, string $fallback = 'file'): string
    {
        $name = pathinfo($originalName, PATHINFO_FILENAME);
        $name = preg_replace('/[^A-Za-z0-9._-]+/', '-', $name) ?? '';
        $name = trim($name, '.-_ ');

        return $name !== '' ? substr($name, 0, 80) : $fallback;
    }

    /**
     * @param  array{x: float, y: float, w: float, h: float}|null  $crop
     * @return array{bytes: string, width: int, height: int}
     */
    private function convertSingleFile(
        UploadedFile $file,
        string $targetFormat,
        int $quality,
        ?int $maxWidth,
        ?int $maxHeight,
        bool $keepAspectRatio,
        string $bgColor,
        int $rotate,
        bool $flipH,
        bool $flipV,
        ?array $crop
    ): array {
        $realPath = $file->getRealPath();

        if ($realPath === false) {
            throw new ConversionException("File '{$file->getClientOriginalName()}' gagal diunggah.");
        }

        $image = $this->loadGdImage($realPath, $file->getClientOriginalName());

        // 1. Rotate & Flip
        $image = $this->applyTransforms($image, $rotate, $flipH, $flipV);

        // 2. Crop ternormalisasi (0..1)
        if ($crop !== null) {
            $image = $this->cropImageNormalized($image, $crop);
        }

        // 3. Resize opsional
        if ($maxWidth !== null || $maxHeight !== null) {
            $image = $this->resizeImage($image, $maxWidth, $maxHeight, $keepAspectRatio);
        }

        return [
            'bytes' => $this->encodeImage($image, $targetFormat, $quality, $bgColor),
            'width' => imagesx($image),
            'height' => imagesy($image),
        ];
    }

    private function applyTransforms(GdImage $image, int $rotate, bool $flipH, bool $flipV): GdImage
    {
        $angle = (($rotate % 360) + 360) % 360;

        if ($angle !== 0) {
            $transparent = imagecolorallocatealpha($image, 0, 0, 0, 127);
            // imagerotate berputar berlawanan jarum jam -> negatif agar searah jarum jam (CW)
            $rotated = imagerotate($image, -$angle, $transparent);
            if ($rotated instanceof GdImage) {
                imagealphablending($rotated, false);
                imagesavealpha($rotated, true);
                $image = $rotated;
            }
        }

        if ($flipH && $flipV) {
            imageflip($image, IMG_FLIP_BOTH);
        } elseif ($flipH) {
            imageflip($image, IMG_FLIP_HORIZONTAL);
        } elseif ($flipV) {
            imageflip($image, IMG_FLIP_VERTICAL);
        }

        return $image;
    }

    /**
     * @param  array{x: float, y: float, w: float, h: float}  $crop
     */
    private function cropImageNormalized(GdImage $source, array $crop): GdImage
    {
        $origW = imagesx($source);
        $origH = imagesy($source);

        $nx = max(0.0, min(0.99, $crop['x']));
        $ny = max(0.0, min(0.99, $crop['y']));
        $nw = max(0.01, min(1.0 - $nx, $crop['w']));
        $nh = max(0.01, min(1.0 - $ny, $crop['h']));

        // Jika masih mencakup hampir seluruh frame, lewati agar tidak membebani memori
        if ($nx <= 0.001 && $ny <= 0.001 && $nw >= 0.998 && $nh >= 0.998) {
            return $source;
        }

        $x = (int) round($nx * $origW);
        $y = (int) round($ny * $origH);
        $w = max(1, min($origW - $x, (int) round($nw * $origW)));
        $h = max(1, min($origH - $y, (int) round($nh * $origH)));

        $dest = imagecreatetruecolor($w, $h);
        imagealphablending($dest, false);
        imagesavealpha($dest, true);
        $transparent = imagecolorallocatealpha($dest, 0, 0, 0, 127);
        imagefilledrectangle($dest, 0, 0, $w, $h, $transparent);
        imagecopy($dest, $source, 0, 0, $x, $y, $w, $h);

        return $dest;
    }

    private function resizeImage(
        GdImage $source,
        ?int $targetWidth,
        ?int $targetHeight,
        bool $keepAspectRatio
    ): GdImage {
        $origW = imagesx($source);
        $origH = imagesy($source);

        $targetWidth = $targetWidth !== null ? max(1, min(self::MAX_DIMENSION, $targetWidth)) : null;
        $targetHeight = $targetHeight !== null ? max(1, min(self::MAX_DIMENSION, $targetHeight)) : null;

        if ($keepAspectRatio) {
            if ($targetWidth !== null && $targetHeight !== null) {
                $ratio = min($targetWidth / $origW, $targetHeight / $origH);
                $newW = max(1, (int) round($origW * $ratio));
                $newH = max(1, (int) round($origH * $ratio));
            } elseif ($targetWidth !== null) {
                $ratio = $targetWidth / $origW;
                $newW = $targetWidth;
                $newH = max(1, (int) round($origH * $ratio));
            } else {
                $ratio = $targetHeight / $origH;
                $newH = $targetHeight;
                $newW = max(1, (int) round($origW * $ratio));
            }
        } else {
            $newW = $targetWidth ?? $origW;
            $newH = $targetHeight ?? $origH;
        }

        $newW = max(1, min(self::MAX_DIMENSION, $newW));
        $newH = max(1, min(self::MAX_DIMENSION, $newH));

        if ($newW === $origW && $newH === $origH) {
            return $source;
        }

        $dest = imagecreatetruecolor($newW, $newH);
        imagealphablending($dest, false);
        imagesavealpha($dest, true);
        $transparent = imagecolorallocatealpha($dest, 0, 0, 0, 127);
        imagefilledrectangle($dest, 0, 0, $newW, $newH, $transparent);
        imagecopyresampled($dest, $source, 0, 0, 0, 0, $newW, $newH, $origW, $origH);

        return $dest;
    }

    private function encodeImage(GdImage $image, string $format, int $quality, string $bgColor): string
    {
        ob_start();

        try {
            $ok = match ($format) {
                'jpg' => $this->encodeJpeg($image, $quality, $bgColor),
                'png' => $this->encodePng($image, $quality),
                'webp' => $this->encodeWebp($image, $quality),
                'gif' => $this->encodeGif($image),
                'bmp' => $this->encodeBmp($image, $bgColor),
                'avif' => $this->encodeAvif($image, $quality),
                default => false,
            };

            $output = ob_get_clean();
        } catch (\Throwable $e) {
            ob_end_clean();
            Log::warning('Image encode error', ['format' => $format, 'error' => $e->getMessage()]);
            throw new ConversionException('Gagal mengonversi gambar. Pastikan file valid dan tidak rusak.', 0, $e);
        }

        if (! $ok || $output === false || $output === '') {
            throw new ConversionException("Gagal mengonversi gambar ke format {$format}.");
        }

        return $output;
    }

    private function encodeJpeg(GdImage $image, int $quality, string $bgColor): bool
    {
        $flat = $this->flattenBackground($image, $bgColor);
        imageinterlace($flat, false);

        return imagejpeg($flat, null, $quality);
    }

    private function encodePng(GdImage $image, int $quality): bool
    {
        imagealphablending($image, false);
        imagesavealpha($image, true);
        $compression = max(0, min(9, (int) round((100 - $quality) * 9 / 100)));

        return imagepng($image, null, $compression);
    }

    private function encodeWebp(GdImage $image, int $quality): bool
    {
        imagealphablending($image, false);
        imagesavealpha($image, true);

        return imagewebp($image, null, $quality);
    }

    private function encodeGif(GdImage $image): bool
    {
        return imagegif($image);
    }

    private function encodeBmp(GdImage $image, string $bgColor): bool
    {
        $flat = $this->flattenBackground($image, $bgColor);

        return imagebmp($flat, null, true);
    }

    private function encodeAvif(GdImage $image, int $quality): bool
    {
        imagealphablending($image, false);
        imagesavealpha($image, true);

        return imageavif($image, null, $quality);
    }

    private function applyExifOrientation(GdImage $image, string $path): GdImage
    {
        if (! function_exists('exif_read_data')) {
            return $image;
        }

        $exif = @exif_read_data($path);
        $orientation = is_array($exif) ? ($exif['Orientation'] ?? 1) : 1;

        return match ((int) $orientation) {
            2 => $this->flipImage($image, IMG_FLIP_HORIZONTAL),
            3 => imagerotate($image, 180, 0) ?: $image,
            4 => $this->flipImage($image, IMG_FLIP_VERTICAL),
            5 => $this->flipImage(imagerotate($image, -90, 0) ?: $image, IMG_FLIP_HORIZONTAL),
            6 => imagerotate($image, -90, 0) ?: $image,
            7 => $this->flipImage(imagerotate($image, 90, 0) ?: $image, IMG_FLIP_HORIZONTAL),
            8 => imagerotate($image, 90, 0) ?: $image,
            default => $image,
        };
    }

    private function flipImage(GdImage $image, int $mode): GdImage
    {
        imageflip($image, $mode);

        return $image;
    }

    /**
     * @return array{0: int, 1: int, 2: int}
     */
    private function parseHexColor(string $hex): array
    {
        $hex = ltrim(trim($hex), '#');

        if (strlen($hex) === 3 && ctype_xdigit($hex)) {
            $hex = $hex[0].$hex[0].$hex[1].$hex[1].$hex[2].$hex[2];
        }

        if (strlen($hex) !== 6 || ! ctype_xdigit($hex)) {
            return [255, 255, 255];
        }

        return [
            hexdec(substr($hex, 0, 2)),
            hexdec(substr($hex, 2, 2)),
            hexdec(substr($hex, 4, 2)),
        ];
    }

    /**
     * @param  array<string, int>  $usedNames
     */
    private function deduplicateFilename(string $baseName, string $ext, array &$usedNames): string
    {
        $key = strtolower($baseName);

        if (! isset($usedNames[$key])) {
            $usedNames[$key] = 1;

            return $baseName.'.'.$ext;
        }

        $usedNames[$key]++;

        return $baseName.'-'.$usedNames[$key].'.'.$ext;
    }

    private function ensureGdAvailable(): void
    {
        if (! extension_loaded('gd')) {
            Log::error('PHP GD extension is not loaded.');
            throw new ConversionException('Layanan pemrosesan gambar sedang tidak tersedia.');
        }
    }
}
