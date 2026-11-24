<?php

namespace App\Support;

use App\Models\Certificate;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\HeaderUtils;

class CertificateDownload
{
    public static function disposition(Certificate $certificate, string $disposition = 'attachment'): string
    {
        $name = self::safeName($certificate->participant_name);
        if ($name === '') {
            $name = self::safeName($certificate->participant?->name);
        }
        $filename = 'Sertifikat Magang Diskominfotik '.($name !== '' ? $name : 'Peserta').'.pdf';
        // Symfony emits filename* for Unicode and requires a safe ASCII fallback.
        $fallback = preg_replace('/[^\x20-\x7E]|%/', '_', Str::ascii($filename));

        return HeaderUtils::makeDisposition($disposition, $filename, $fallback);
    }

    private static function safeName(?string $name): string
    {
        // Remove path separators, Windows-reserved characters and control/format
        // characters (including CRLF and bidi controls), without losing Unicode names.
        $name = str_replace(['/', '\\', '<', '>', ':', '"', '|', '?', '*', '%'], ' ', $name ?? '');
        $name = preg_replace('/[\p{C}\p{Z}\s]+/u', ' ', $name) ?? '';
        $name = trim($name, " .\t\n\r\0\x0B");

        // Keep the full filename comfortably below common filesystem byte limits.
        return rtrim(mb_strcut($name, 0, 180, 'UTF-8'), ' .');
    }
}
