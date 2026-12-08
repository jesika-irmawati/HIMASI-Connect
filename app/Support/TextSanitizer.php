<?php

namespace App\Support;

/**
 * Membersihkan teks masukan tanpa menghapus format konten yang sah.
 *
 * HTML tidak dihapus di sini karena seluruh output Blade tetap di-escape.
 * Fokus sanitasi adalah karakter kontrol, line ending, dan nama berkas.
 */
final class TextSanitizer
{
    /**
     * Normalise a text value while preserving tabs and line breaks.
     */
    public static function clean(string $value): string
    {
        if (! mb_check_encoding($value, 'UTF-8')) {
            $value = mb_scrub($value, 'UTF-8');
        }

        $value = str_replace(["\r\n", "\r"], "\n", $value);

        // Remove ASCII control characters except tab and newline.
        $value = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $value) ?? $value;

        // Keep the same edge trimming behaviour as Laravel's TrimStrings.
        return preg_replace('~^[\s\x{FEFF}\x{200B}]+|[\s\x{FEFF}\x{200B}]+$~u', '', $value) ?? trim($value);
    }

    /**
     * Build a safe display file name without path or control characters.
     */
    public static function fileName(string $name, string $fallback = 'dokumen'): string
    {
        $name = str_replace('\\', '/', $name);
        $name = basename($name);
        $name = self::clean($name);

        // Remove path separators, reserved characters, and Unicode bidi controls.
        $name = preg_replace('~[<>:"/\\\\|?*\x{202A}-\x{202E}\x{2066}-\x{2069}]~u', '', $name) ?? $name;
        $name = trim($name, " .\t\n\r\0\x0B");

        if ($name === '' || $name === '.' || $name === '..') {
            $name = $fallback;
        }

        if (mb_strlen($name) <= 255) {
            return $name;
        }

        $extension = pathinfo($name, PATHINFO_EXTENSION);
        $base = pathinfo($name, PATHINFO_FILENAME);
        $suffix = $extension === '' ? '' : '.'.$extension;

        return mb_substr($base, 0, max(1, 255 - mb_strlen($suffix))).$suffix;
    }
}
