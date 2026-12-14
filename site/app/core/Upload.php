<?php
declare(strict_types=1);

/**
 * Safe image uploads: checks real MIME with finfo, re-encodes with GD (strips any payload),
 * resizes, stores under uploads/{dir}/YYYY/MM/random.ext. Returns the relative path.
 */
final class Upload
{
    /** Pixel cap for GD decoding (~5 bytes per pixel) so a big photo can't exhaust a shared host's memory_limit. */
    private static function maxPixels(): int
    {
        $lim = trim((string)ini_get('memory_limit'));
        if ($lim === '' || $lim === '-1') return 24_000_000;
        $n = (int)$lim;
        $bytes = match (strtolower(substr($lim, -1))) { 'g' => $n * 1024 ** 3, 'm' => $n * 1024 ** 2, 'k' => $n * 1024, default => $n };
        return (int)max(4_000_000, min(24_000_000, ($bytes - 24 * 1024 ** 2) / 5));
    }

    private const TYPES = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];

    public static function image(?array $file, string $dir, int $maxW = 1600, int $maxBytes = 6_000_000): ?string
    {
        if (!$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return null;
        if ($file['error'] !== UPLOAD_ERR_OK) throw new RuntimeException('آپلود فایل انجام نشد.');
        if ($file['size'] > $maxBytes) throw new RuntimeException('حجم تصویر بیشتر از حد مجاز است.');
        if (!is_uploaded_file($file['tmp_name']) && PHP_SAPI !== 'cli') throw new RuntimeException('فایل نامعتبر است.');
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
        if (!isset(self::TYPES[$mime])) throw new RuntimeException('فقط تصویر JPG، PNG یا WEBP مجاز است.');
        $info = @getimagesize($file['tmp_name']);
        if (!$info || $info[0] < 10 || $info[1] < 10) throw new RuntimeException('تصویر نامعتبر است.');
        if ($info[0] * $info[1] > self::maxPixels()) throw new RuntimeException('ابعاد تصویر خیلی بزرگ است؛ عکس کوچک‌تری انتخاب کنید (مثلا عکس گوشی با کیفیت معمولی).');

        $dir = preg_replace('/[^a-z0-9_-]/', '', strtolower($dir)) ?: 'misc';
        $sub = $dir . '/' . date('Y/m');
        $abs = UPLOAD_PATH . '/' . $sub;
        if (!is_dir($abs) && !mkdir($abs, 0755, true) && !is_dir($abs)) throw new RuntimeException('پوشه آپلود قابل نوشتن نیست.');

        if (!function_exists('imagecreatefromstring')) {
            // No GD: keep the original but with a safe random name and extension.
            $name = bin2hex(random_bytes(12)) . '.' . self::TYPES[$mime];
            move_uploaded_file($file['tmp_name'], $abs . '/' . $name);
            return $sub . '/' . $name;
        }

        $src = @imagecreatefromstring((string)file_get_contents($file['tmp_name']));
        if (!$src) throw new RuntimeException('تصویر قابل خواندن نیست.');
        $w = imagesx($src);
        $h = imagesy($src);
        if ($mime === 'image/jpeg' && function_exists('exif_read_data')) {
            $exif = @exif_read_data($file['tmp_name']);
            $o = (int)($exif['Orientation'] ?? 1);
            if (in_array($o, [3, 6, 8], true)) {
                $src = imagerotate($src, [3 => 180, 6 => -90, 8 => 90][$o], 0);
                $w = imagesx($src);
                $h = imagesy($src);
            }
        }
        if ($w > $maxW) {
            $nh = (int)round($h * $maxW / $w);
            $dst = imagecreatetruecolor($maxW, $nh);
            imagealphablending($dst, false);
            imagesavealpha($dst, true);
            imagecopyresampled($dst, $src, 0, 0, 0, 0, $maxW, $nh, $w, $h);
            imagedestroy($src);
            $src = $dst;
        }
        $useWebp = function_exists('imagewebp');
        $name = bin2hex(random_bytes(12)) . ($useWebp ? '.webp' : '.jpg');
        $ok = $useWebp ? imagewebp($src, $abs . '/' . $name, 82) : imagejpeg($src, $abs . '/' . $name, 85);
        imagedestroy($src);
        if (!$ok) throw new RuntimeException('ذخیره تصویر انجام نشد.');
        return $sub . '/' . $name;
    }

    public static function delete(?string $path): void
    {
        if (!$path || str_starts_with($path, 'assets/') || str_contains($path, '..')) return;
        $f = UPLOAD_PATH . '/' . $path;
        if (is_file($f)) @unlink($f);
    }
}
