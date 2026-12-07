<?php

namespace App\Services;

/**
 * CAPTCHA berbasis GD — karakter terang di atas background gelap dengan
 * distorsi ringan agar mudah dibaca manusia tapi tetap anti-bot.
 *
 * Anti-gagal: bila server tidak punya dukungan TTF (GD tanpa FreeType) atau
 * font gagal dimuat, otomatis memakai jalur bitmap GD murni (imagestring)
 * yang di-upscale — karakter tetap besar, terang, dan terlihat jelas.
 * Jawaban disimpan di session sebagai hash (case-insensitive).
 */
class CaptchaService
{
    public const SESSION_KEY = 'captcha_answer';

    public const WIDTH = 160;
    public const HEIGHT = 56;

    /** Warna karakter terang (RGB) — kontras tinggi di atas background gelap. */
    protected const CHAR_COLORS = [
        [125, 240, 190],  // emerald terang
        [140, 195, 255],  // sky terang
        [255, 219, 120],  // amber terang
        [214, 188, 255],  // violet terang
        [110, 231, 183],  // emerald muda
    ];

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

    /**
     * Render gambar captcha (PNG binary).
     * Ditampilkan di UI pada ukuran 1:1 (160×56) agar karakter tajam & jelas.
     */
    public static function render(string $code): string
    {
        $width = self::WIDTH;
        $height = self::HEIGHT;
        $img = imagecreatetruecolor($width, $height);

        self::drawBackground($img, $width, $height);

        // Coba jalur TTF (font tebal) — bila server tidak mendukung FreeType,
        // font gagal dimuat, atau hasilnya tidak tergambar, jatuh ke bitmap.
        $drawn = self::drawTtfChars($img, $code, $width, $height);
        if ($drawn < strlen($code)) {
            self::drawBitmapChars($img, $code, $width, $height);
        }

        header('Content-Type: image/png');
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        header('Pragma: no-cache');
        ob_start();
        imagepng($img);

        return (string) ob_get_clean();
    }

    // ================= Jalur gambar =================

    protected static function drawBackground(\GdImage $img, int $width, int $height): void
    {
        $bg = imagecolorallocate($img, 15, 23, 42);
        imagefill($img, 0, 0, $bg);

        // Grid sangat samar
        $grid = imagecolorallocate($img, 30, 41, 59);
        for ($x = 0; $x < $width; $x += 20) {
            imageline($img, $x, 0, $x, $height, $grid);
        }
        for ($y = 0; $y < $height; $y += 20) {
            imageline($img, 0, $y, $width, $y, $grid);
        }

        // Titik noise redup (tidak mengganggu karakter)
        for ($i = 0; $i < 40; $i++) {
            $dot = imagecolorallocate($img, random_int(55, 85), random_int(75, 105), random_int(100, 135));
            imagesetpixel($img, random_int(0, $width - 1), random_int(0, $height - 1), $dot);
        }
    }

    /**
     * Jalur TTF: karakter tebal terang + bayangan tipis, rotasi ringan ±8°.
     * Mengembalikan jumlah karakter yang BERHASIL digambar (0 bila TTF tidak tersedia).
     */
    protected static function drawTtfChars(\GdImage $img, string $code, int $width, int $height): int
    {
        $fonts = self::fonts();
        if ($fonts === [] || ! function_exists('imagettftext')) {
            return 0;
        }

        $shadow = imagecolorallocate($img, 5, 10, 20);
        $length = strlen($code);
        $margin = 15;
        $step = ($width - $margin * 2) / $length;
        $x = $margin;
        $drawn = 0;

        foreach (str_split($code) as $i => $char) {
            $color = imagecolorallocate($img, ...self::CHAR_COLORS[$i % count(self::CHAR_COLORS)]);
            $size = random_int(26, 29);
            $y = random_int(42, 46);           // baseline hampir sejajar
            $angle = random_int(-8, 8);        // rotasi ringan agar tetap jelas
            $fx = $x + random_int(0, 3);
            $font = $fonts[array_rand($fonts)];

            imagettftext($img, $size, $angle, $fx + 1, $y + 1, $shadow, $font, $char);
            $res = imagettftext($img, $size, $angle, $fx, $y, $color, $font, $char);
            if ($res === false) {
                return 0; // gambar tidak terjadi (FreeType rusak) → paksa jalur bitmap
            }
            $drawn++;
            $x += $step;
        }

        return $drawn;
    }

    /**
     * Jalur bitmap murni GD (tanpa TTF/FreeType): tiap karakter digambar dengan
     * font inti GD lalu di-upscale per karakter — hasil besar, terang, jelas.
     */
    protected static function drawBitmapChars(\GdImage $img, string $code, int $width, int $height): void
    {
        // Bersihkan ulang background (bila TTF sempat menggambar sebagian)
        self::drawBackground($img, $width, $height);

        $length = strlen($code);
        $margin = 14;
        $step = ($width - $margin * 2) / $length;
        $charW = 22;  // ukuran karakter akhir (upscale)
        $charH = 32;
        $shadow = [5, 10, 20];

        foreach (str_split($code) as $i => $char) {
            $color = self::CHAR_COLORS[$i % count(self::CHAR_COLORS)];

            // Kanvas kecil utk 1 karakter (font inti GD = 9×15 px)
            $tiny = imagecreatetruecolor(13, 19);
            $tbg = imagecolorallocate($tiny, 15, 23, 42);
            imagefill($tiny, 0, 0, $tbg);
            $tcol = imagecolorallocate($tiny, ...$color);
            $tsad = imagecolorallocate($tiny, ...$shadow);
            $tx = (13 - imagefontwidth(5)) / 2 + 1;
            $ty = (19 - imagefontheight(5)) / 2 + 1;
            imagestring($tiny, 5, (int) $tx + 1, (int) $ty + 1, $char, $tsad);
            imagestring($tiny, 5, (int) $tx, (int) $ty, $char, $tcol);

            // Upscale ke posisi akhir (besar, hampir sejajar, sedikit jeda vertikal)
            $dx = (int) round($margin + $i * $step + random_int(0, 3));
            $dy = (int) round(($height - $charH) / 2 + random_int(-2, 2));
            imagecopyresampled($img, $tiny, $dx, $dy, 0, 0, $charW, $charH, 13, 19);
        }
    }

    protected static function fonts(): array
    {
        $dirs = [
            '/System/Library/Fonts/Supplemental/Arial Bold.ttf',
            '/System/Library/Fonts/Supplemental/Comic Sans MS Bold.ttf',
            '/System/Library/Fonts/Geneva.ttf',
            '/usr/share/fonts/truetype/dejavu/DejaVuSans-Bold.ttf',
            '/usr/share/fonts/truetype/liberation/LiberationSans-Bold.ttf',
            base_path('vendor/dompdf/dompdf/lib/fonts/DejaVuSans-Bold.ttf'),
        ];

        return array_values(array_filter($dirs, 'is_readable'));
    }
}
