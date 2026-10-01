<?php

namespace App\Services;

/**
 * CAPTCHA berbasis GD — menghasilkan gambar karakter terdistorsi.
 * Jawaban disimpan di session sebagai hash (case-insensitive).
 */
class CaptchaService
{
    public const SESSION_KEY = 'captcha_answer';

    public static function generate(int $length = 5): string
    {
        $chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789abcdefghjkmnpqrstuvwxyz';
        $code = '';
        for ($i = 0; $i < $length; $i++) {
            $code .= $chars[random_int(0, strlen($chars) - 1)];
        }
        session([self::SESSION_KEY => hash('sha256', strtoupper($code))]);
        session()->save();

        return $code;
    }

    public static function verify(?string $input): bool
    {
        $expected = session(self::SESSION_KEY);
        session()->forget(self::SESSION_KEY);

        return $expected !== null
            && $input !== null
            && $expected === hash('sha256', strtoupper(trim($input)));
    }

    public static function render(string $code): string
    {
        $width = 220;
        $height = 70;
        $img = imagecreatetruecolor($width, $height);

        // Background gelap keamanan
        $bg = imagecolorallocate($img, 13, 18, 30);
        imagefill($img, 0, 0, $bg);

        // Grid halus
        $grid = imagecolorallocate($img, 30, 41, 59);
        for ($x = 0; $x < $width; $x += 18) {
            imageline($img, $x, 0, $x, $height, $grid);
        }
        for ($y = 0; $y < $height; $y += 18) {
            imageline($img, 0, $y, $width, $y, $grid);
        }

        // Garis noise
        for ($i = 0; $i < 6; $i++) {
            $noise = imagecolorallocate($img, random_int(50, 110), random_int(120, 180), random_int(140, 210));
            imageline($img, random_int(0, $width), random_int(0, $height), random_int(0, $width), random_int(0, $height), $noise);
        }

        // Titik noise
        for ($i = 0; $i < 120; $i++) {
            $dot = imagecolorallocate($img, random_int(60, 140), random_int(80, 160), random_int(120, 200));
            imagesetpixel($img, random_int(0, $width), random_int(0, $height), $dot);
        }

        // Karakter dengan rotasi acak
        $colors = [
            imagecolorallocate($img, 52, 211, 153),
            imagecolorallocate($img, 96, 165, 250),
            imagecolorallocate($img, 250, 204, 21),
            imagecolorallocate($img, 248, 113, 113),
            imagecolorallocate($img, 167, 139, 250),
        ];
        $fonts = self::fonts();
        $x = 22;
        foreach (str_split($code) as $i => $char) {
            $color = $colors[$i % count($colors)];
            $size = random_int(24, 30);
            $y = random_int(40, 54);
            $angle = random_int(-22, 22);
            if ($fonts !== []) {
                imagettftext($img, $size, $angle, $x, $y, $color, $fonts[array_rand($fonts)], $char);
            } else {
                imagestring($img, 5, $x, random_int(20, 40), $char, $color);
            }
            $x += (int) ($width - 40) / strlen($code);
        }

        header('Content-Type: image/png');
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        header('Pragma: no-cache');
        ob_start();
        imagepng($img);
        $data = (string) ob_get_clean();
        imagedestroy($img);

        return $data;
    }

    protected static function fonts(): array
    {
        $dirs = [
            '/System/Library/Fonts/Supplemental/Arial Bold.ttf',
            '/System/Library/Fonts/Supplemental/Comic Sans MS Bold.ttf',
            '/System/Library/Fonts/Geneva.ttf',
            '/usr/share/fonts/truetype/dejavu/DejaVuSans-Bold.ttf',
            '/usr/share/fonts/truetype/liberation/LiberationSans-Bold.ttf',
        ];

        return array_values(array_filter($dirs, 'is_readable'));
    }
}
