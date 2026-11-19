<?php
namespace App\Support;

use BaconQrCode\Encoder\Encoder;
use BaconQrCode\Common\ErrorCorrectionLevel;

class QrPng
{
    /** Render QR matrix to a base64 PNG using GD (no imagick needed). */
    public static function base64(string $text, int $scale = 6): string
    {
        $matrix = Encoder::encode($text, ErrorCorrectionLevel::M())->getMatrix();
        $size = $matrix->getWidth();
        $quiet = 2;
        $dim = ($size + $quiet * 2) * $scale;

        $img = imagecreatetruecolor($dim, $dim);
        $white = imagecolorallocate($img, 255, 255, 255);
        $black = imagecolorallocate($img, 24, 43, 66);
        imagefill($img, 0, 0, $white);

        for ($y = 0; $y < $size; $y++) {
            for ($x = 0; $x < $size; $x++) {
                if ($matrix->get($x, $y) === 1) {
                    imagefilledrectangle(
                        $img,
                        ($x + $quiet) * $scale,
                        ($y + $quiet) * $scale,
                        ($x + $quiet + 1) * $scale - 1,
                        ($y + $quiet + 1) * $scale - 1,
                        $black
                    );
                }
            }
        }

        ob_start();
        imagepng($img);
        $png = ob_get_clean();
        imagedestroy($img);

        return base64_encode($png);
    }
}
