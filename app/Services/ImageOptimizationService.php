<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;

class ImageOptimizationService
{
    /**
     * Raster extensions eligible for automatic WebP conversion & resizing.
     */
    private const RASTER_EXTENSIONS = ['jpg', 'jpeg', 'png', 'webp', 'bmp', 'gif'];

    /**
     * Store an uploaded file into $destDir.
     * If the file is a raster image (JPG/PNG/WebP/BMP/non-animated GIF) and GD WebP
     * is available, automatically resize it to fit $maxWidth and save as .webp.
     * Non-image files (PDF, SVG, ICO, MP4, DOCX, etc.) and animated GIFs are moved as-is.
     *
     * @return string Final saved filename (basename only)
     */
    public static function store(
        UploadedFile $file,
        string $destDir,
        string $baseName,
        int $maxWidth = 1600,
        int $quality = 82
    ): string {
        if (! is_dir($destDir)) {
            @mkdir($destDir, 0755, true);
        }

        $origExt = strtolower((string) ($file->getClientOriginalExtension() ?: ($file->guessExtension() ?: 'bin')));
        $origExt = preg_replace('/[^a-z0-9]/', '', $origExt) ?: 'bin';
        $safeBase = preg_replace('/[^a-zA-Z0-9_\-]/', '_', pathinfo($baseName, PATHINFO_FILENAME)) ?: (string) time();

        $canConvert = in_array($origExt, self::RASTER_EXTENSIONS, true)
            && extension_loaded('gd')
            && function_exists('imagewebp');

        if ($canConvert) {
            $tmpPath = $file->getRealPath() ?: $file->getPathname();
            if ($tmpPath && is_file($tmpPath) && ! ($origExt === 'gif' && self::isAnimatedGif($tmpPath))) {
                $targetName = $safeBase . '.webp';
                $targetAbs = rtrim($destDir, '/\\') . DIRECTORY_SEPARATOR . $targetName;
                if (self::convertFileToWebp($tmpPath, $targetAbs, $maxWidth, $quality, $origExt)) {
                    return $targetName;
                }
            }
        }

        $fallbackName = $safeBase . '.' . $origExt;
        $file->move($destDir, $fallbackName);
        return $fallbackName;
    }

    /**
     * Convert any local raster image file to a resized WebP image.
     */
    public static function convertFileToWebp(
        string $sourcePath,
        string $targetPath,
        int $maxWidth = 1600,
        int $quality = 82,
        ?string $hintExt = null
    ): bool {
        if (! is_file($sourcePath) || ! extension_loaded('gd') || ! function_exists('imagewebp')) {
            return false;
        }

        $src = self::loadGdImage($sourcePath, $hintExt);
        if (! $src) {
            return false;
        }

        $src = self::fixExifOrientation($src, $sourcePath, $hintExt);

        $srcW = imagesx($src);
        $srcH = imagesy($src);
        if ($srcW <= 0 || $srcH <= 0) {
            imagedestroy($src);
            return false;
        }

        $maxHeight = (int) round($maxWidth * 1.5);
        $scale = 1.0;
        if ($srcW > $maxWidth) {
            $scale = min($scale, $maxWidth / $srcW);
        }
        if ($srcH > $maxHeight) {
            $scale = min($scale, $maxHeight / $srcH);
        }

        $dstW = max(1, (int) round($srcW * $scale));
        $dstH = max(1, (int) round($srcH * $scale));

        $dst = imagecreatetruecolor($dstW, $dstH);
        imagealphablending($dst, false);
        imagesavealpha($dst, true);
        $transparent = imagecolorallocatealpha($dst, 0, 0, 0, 127);
        imagefilledrectangle($dst, 0, 0, $dstW, $dstH, $transparent);

        imagecopyresampled($dst, $src, 0, 0, 0, 0, $dstW, $dstH, $srcW, $srcH);
        imagedestroy($src);

        $parentDir = dirname($targetPath);
        if (! is_dir($parentDir)) {
            @mkdir($parentDir, 0755, true);
        }

        $ok = @imagewebp($dst, $targetPath, max(40, min(95, $quality)));
        imagedestroy($dst);

        if (! $ok || ! is_file($targetPath) || filesize($targetPath) < 12) {
            @unlink($targetPath);
            return false;
        }

        return true;
    }

    /**
     * Generate (and cache) a lightweight 1200x630 JPEG (< 180 KB) for Open Graph / WhatsApp / Facebook sharing.
     * WhatsApp and older social crawlers reject > 300 KB PNGs and often fail to parse WebP in og:image,
     * so this guarantees a crisp, fast-loading standard JPEG thumbnail for every public page and article.
     *
     * @return array{url:string, width:int, height:int, mime:string}|null
     */
    public static function generateOgMeta(?string $imageUrlOrPath): ?array
    {
        $raw = trim((string) $imageUrlOrPath);
        if ($raw === '' || ! extension_loaded('gd') || ! function_exists('imagejpeg')) {
            return null;
        }

        $absSource = self::resolveLocalPublicFile($raw);
        if (! $absSource || ! is_file($absSource)) {
            return null;
        }

        $ext = strtolower(pathinfo($absSource, PATHINFO_EXTENSION));
        if (! in_array($ext, self::RASTER_EXTENSIONS, true)) {
            return null;
        }

        $cacheDir = public_path('uploads/og-cache');
        if (! is_dir($cacheDir)) {
            @mkdir($cacheDir, 0755, true);
        }
        if (! is_dir($cacheDir) || ! is_writable($cacheDir)) {
            return null;
        }

        $mtime = @filemtime($absSource) ?: 0;
        $fsize = @filesize($absSource) ?: 0;
        $hash = md5($absSource . '|' . $mtime . '|' . $fsize . '|v3');
        $cacheFile = 'og_' . $hash . '.jpg';
        $cacheAbs = $cacheDir . DIRECTORY_SEPARATOR . $cacheFile;
        $cacheUrl = asset('uploads/og-cache/' . $cacheFile);

        if (is_file($cacheAbs) && filesize($cacheAbs) > 512) {
            return [
                'url' => $cacheUrl,
                'width' => 1200,
                'height' => 630,
                'mime' => 'image/jpeg',
            ];
        }

        $src = self::loadGdImage($absSource, $ext);
        if (! $src) {
            return null;
        }

        $srcW = imagesx($src);
        $srcH = imagesy($src);
        if ($srcW <= 0 || $srcH <= 0) {
            imagedestroy($src);
            return null;
        }

        $targetW = 1200;
        $targetH = 630;
        $canvas = imagecreatetruecolor($targetW, $targetH);
        $white = imagecolorallocate($canvas, 255, 255, 255);
        imagefilledrectangle($canvas, 0, 0, $targetW, $targetH, $white);

        $srcAspect = $srcW / $srcH;
        $targetAspect = $targetW / $targetH;

        if ($srcAspect < 1.65) {
            // Square logos, portraits, and 4:3/3:2 posters or school maps:
            // fit centered cleanly without cropping header titles or bottom legends
            $pad = $srcAspect < 1.15 ? 36 : 12;
            $availW = $targetW - ($pad * 2);
            $availH = $targetH - ($pad * 2);
            $fitScale = min($availW / $srcW, $availH / $srcH);
            $drawW = max(1, (int) round($srcW * $fitScale));
            $drawH = max(1, (int) round($srcH * $fitScale));
            $dstX = (int) round(($targetW - $drawW) / 2);
            $dstY = (int) round(($targetH - $drawH) / 2);
            imagecopyresampled($canvas, $src, $dstX, $dstY, 0, 0, $drawW, $drawH, $srcW, $srcH);
        } else {
            // Wide 16:9 photos & banners: cover-crop cleanly to fill 1200x630 edge-to-edge
            if ($srcAspect > $targetAspect) {
                $cropH = $srcH;
                $cropW = (int) round($srcH * $targetAspect);
                $cropX = (int) round(($srcW - $cropW) / 2);
                $cropY = 0;
            } else {
                $cropW = $srcW;
                $cropH = (int) round($srcW / $targetAspect);
                $cropX = 0;
                $cropY = (int) round(($srcH - $cropH) / 2);
            }
            imagecopyresampled($canvas, $src, 0, 0, $cropX, $cropY, $targetW, $targetH, $cropW, $cropH);
        }

        imagedestroy($src);
        // Use BASELINE JPEG (interlace = false): WhatsApp Web & Android link preview crawlers
        // often skip Progressive JPEGs and enforce tight size/timeout limits (< 120 KB ideal).
        imageinterlace($canvas, false);

        $saved = false;
        foreach ([78, 70, 62, 54, 46] as $q) {
            if (@imagejpeg($canvas, $cacheAbs, $q) && is_file($cacheAbs)) {
                $saved = true;
                if (filesize($cacheAbs) <= 122880) {
                    break;
                }
            }
        }
        imagedestroy($canvas);

        if (! $saved || ! is_file($cacheAbs) || filesize($cacheAbs) < 512) {
            @unlink($cacheAbs);
            return null;
        }

        return [
            'url' => $cacheUrl,
            'width' => $targetW,
            'height' => $targetH,
            'mime' => 'image/jpeg',
        ];
    }

    /**
     * Resolve an absolute URL or relative path to a file inside public/.
     */
    private static function resolveLocalPublicFile(string $raw): ?string
    {
        $path = $raw;
        if (str_starts_with($raw, 'http://') || str_starts_with($raw, 'https://') || str_starts_with($raw, '//')) {
            $parsedPath = (string) parse_url($raw, PHP_URL_PATH);
            $path = ltrim($parsedPath, '/');
        } else {
            $path = ltrim($raw, '/');
        }

        if ($path === '' || str_contains($path, '..')) {
            return null;
        }

        $candidate = public_path($path);
        if (is_file($candidate)) {
            return $candidate;
        }

        return null;
    }

    /**
     * Load any supported raster image into a truecolor GD image resource/GdImage.
     */
    private static function loadGdImage(string $path, ?string $hintExt = null): \GdImage|false
    {
        $info = @getimagesize($path);
        $type = $info[2] ?? null;

        $img = match ($type) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg($path),
            IMAGETYPE_PNG => @imagecreatefrompng($path),
            IMAGETYPE_WEBP => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($path) : false,
            IMAGETYPE_GIF => @imagecreatefromgif($path),
            IMAGETYPE_BMP => function_exists('imagecreatefrombmp') ? @imagecreatefrombmp($path) : false,
            default => false,
        };

        if (! $img) {
            $bytes = @file_get_contents($path);
            if ($bytes !== false && $bytes !== '') {
                $img = @imagecreatefromstring($bytes);
            }
        }

        if ($img && function_exists('imageistruecolor') && ! imageistruecolor($img)) {
            if (function_exists('imagepalettetotruecolor')) {
                @imagepalettetotruecolor($img);
            }
        }

        return $img ?: false;
    }

    /**
     * Auto-rotate JPEG images according to EXIF Orientation metadata.
     */
    private static function fixExifOrientation(\GdImage $img, string $path, ?string $hintExt = null): \GdImage
    {
        $ext = strtolower((string) $hintExt);
        if (! in_array($ext, ['jpg', 'jpeg', ''], true) || ! function_exists('exif_read_data')) {
            return $img;
        }

        try {
            $exif = @exif_read_data($path);
            $orientation = (int) ($exif['Orientation'] ?? 1);
            $angle = match ($orientation) {
                3 => 180,
                6 => -90,
                8 => 90,
                default => 0,
            };
            if ($angle !== 0) {
                $rotated = @imagerotate($img, $angle, 0);
                if ($rotated) {
                    imagedestroy($img);
                    return $rotated;
                }
            }
        } catch (\Throwable) {
        }

        return $img;
    }

    /**
     * Detect whether a GIF file has multiple animation frames.
     */
    private static function isAnimatedGif(string $path): bool
    {
        $fh = @fopen($path, 'rb');
        if (! $fh) {
            return false;
        }
        $count = 0;
        while (! feof($fh) && $count < 2) {
            $chunk = fread($fh, 1024 * 100);
            if ($chunk === false) {
                break;
            }
            $count += preg_match_all('#\x00\x21\xF9\x04.{4}\x00[\x2C\x21]#s', $chunk);
        }
        fclose($fh);
        return $count > 1;
    }
}
