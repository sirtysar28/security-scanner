<?php

namespace App\Services\Pdf;

/**
 * SimplePdf — generator dokumen PDF murni PHP, TANPA dependensi paket eksternal.
 *
 * Mendukung: multi-halaman A4, font inti PDF (Helvetica / Helvetica-Bold / Courier,
 * WinAnsiEncoding), teks dengan word-wrap, persegi & garis berwarna, menyematkan
 * logo JPEG (DCTDecode), serta footer "Halaman X dari Y".
 *
 * Koordinat memakai titik (pt) dengan origin KIRI-ATAS (y bertambah ke bawah)
 * agar menyenangkan untuk layout laporan; dikonversi ke koordinat PDF saat render.
 */
final class SimplePdf
{
    public const F_NORMAL = 'F1';
    public const F_BOLD = 'F2';
    public const F_MONO = 'F3';

    /** Lebar karakter font inti (per 1000 unit ukuran font) — AFM Adobe standard. */
    private const WIDTHS_HELVETICA = [278, 278, 355, 556, 556, 889, 667, 191, 333, 333, 389, 584, 278, 333, 278, 278, 556, 556, 556, 556, 556, 556, 556, 556, 556, 556, 278, 278, 584, 584, 584, 556, 1015, 667, 667, 722, 722, 667, 611, 778, 722, 278, 500, 667, 556, 833, 722, 778, 667, 778, 722, 667, 611, 722, 667, 944, 667, 667, 611, 278, 278, 278, 469, 556, 333, 556, 556, 500, 556, 556, 278, 556, 556, 222, 222, 500, 222, 833, 556, 556, 556, 556, 333, 500, 278, 556, 500, 722, 500, 500, 500, 334, 260, 334, 584];
    private const WIDTHS_HELVETICA_BOLD = [278, 333, 474, 556, 556, 889, 722, 238, 333, 333, 389, 584, 278, 333, 278, 278, 556, 556, 556, 556, 556, 556, 556, 556, 556, 556, 333, 333, 584, 584, 584, 611, 975, 722, 722, 722, 722, 667, 611, 778, 722, 278, 556, 722, 611, 833, 722, 778, 667, 778, 722, 667, 611, 722, 667, 944, 667, 667, 611, 333, 278, 333, 584, 556, 333, 556, 611, 556, 611, 556, 333, 611, 611, 278, 278, 556, 278, 889, 611, 611, 611, 611, 389, 556, 333, 611, 556, 778, 556, 556, 500, 389, 280, 389, 584];
    private const WIDTH_COURIER = 600;

    protected float $width;
    protected float $height;

    /** @var array<int, string[]> ops per halaman */
    protected array $pages = [];
    protected int $current = 0;

    protected string $fontKey = self::F_NORMAL;
    protected float $fontSize = 9.5;

    /** @var array<int, array{w: int, h: int, data: string}> objek gambar JPEG */
    protected array $images = [];

    public function __construct(float $width = 595.28, float $height = 841.89)
    {
        $this->width = $width;
        $this->height = $height;
        $this->newPage();
    }

    public function pageWidth(): float
    {
        return $this->width;
    }

    public function pageHeight(): float
    {
        return $this->height;
    }

    public function newPage(): void
    {
        $this->pages[] = [];
        $this->current = count($this->pages) - 1;
    }

    public function pageCount(): int
    {
        return count($this->pages);
    }

    /** Pindah konteks operasi ke halaman tertentu (mis. untuk footer di akhir). */
    public function setActivePage(int $index): void
    {
        $this->current = max(0, min($index, count($this->pages) - 1));
    }

    // ================= Font & teks =================

    public function font(string $key, float $size): void
    {
        $this->fontKey = $key;
        $this->fontSize = $size;
    }

    public function textWidth(string $text, ?float $size = null, ?string $fontKey = null): float
    {
        $size = $size ?? $this->fontSize;
        $fontKey = $fontKey ?? $this->fontKey;
        $bytes = $this->toWinAnsi($text);
        $total = 0;

        for ($i = 0, $n = strlen($bytes); $i < $n; $i++) {
            $ord = ord($bytes[$i]);
            $total += $this->charWidth($ord, $fontKey);
        }

        return $total * $size / 1000;
    }

    /** Potong teks menjadi baris-baris yang muat dalam $maxWidth (pt). */
    public function wrap(string $text, float $maxWidth, ?float $size = null, ?string $fontKey = null): array
    {
        $size = $size ?? $this->fontSize;
        $fontKey = $fontKey ?? $this->fontKey;
        $lines = [];

        foreach (preg_split('/\r\n|\r|\n/', $text) ?: [] as $paragraph) {
            $paragraph = trim($paragraph);
            if ($paragraph === '') {
                continue;
            }

            $line = '';
            foreach (preg_split('/\s+/', $paragraph) ?: [] as $word) {
                $candidate = $line === '' ? $word : $line.' '.$word;
                if ($this->textWidth($candidate, $size, $fontKey) <= $maxWidth) {
                    $line = $candidate;

                    continue;
                }
                if ($line !== '') {
                    $lines[] = $line;
                    $line = '';
                }
                // Kata sendiri melebihi lebar → potong per karakter (path/hash panjang)
                while ($this->textWidth($word, $size, $fontKey) > $maxWidth && $word !== '') {
                    $cut = $word;
                    while ($cut !== '' && $this->textWidth($cut, $size, $fontKey) > $maxWidth) {
                        $cut = substr($cut, 0, -1);
                    }
                    if ($cut === '') {
                        break;
                    }
                    $lines[] = $cut;
                    $word = substr($word, strlen($cut));
                }
                $line = $word;
            }
            if ($line !== '') {
                $lines[] = $line;
            }
        }

        return $lines ?: [''];
    }

    /** Tulis teks pada baseline $y. $align: 'left' (default) | 'center' | 'right' terhadap $x. */
    public function text(float $x, float $y, string $text, ?array $color = null, string $align = 'left', ?float $size = null, ?string $fontKey = null): void
    {
        $size = $size ?? $this->fontSize;
        $fontKey = $fontKey ?? $this->fontKey;
        $color = $color ?? [30, 41, 59];

        if ($align !== 'left') {
            $w = $this->textWidth($text, $size, $fontKey);
            $x = $align === 'center' ? $x - $w / 2 : $x - $w;
        }

        $this->pages[$this->current][] = sprintf(
            "BT /%s %.2F Tf %s 1 0 0 1 %.2F %.2F Tm (%s) Tj ET",
            $fontKey,
            $size,
            $this->colorOp($color, 'rg'),
            $x,
            $this->height - $y,
            $this->escape($text)
        );
    }

    // ================= Bentuk =================

    public function rect(float $x, float $y, float $w, float $h, ?array $fill = null, ?array $stroke = null, float $lineWidth = 0.6): void
    {
        if ($fill === null && $stroke === null) {
            return;
        }
        $op = sprintf("%.2F %.2F %.2F %.2F re", $x, $this->height - $y - $h, $w, $h);

        if ($fill !== null && $stroke !== null) {
            $op .= sprintf(' %s %s %.2F w B', $this->colorOp($fill, 'rg'), $this->colorOp($stroke, 'RG'), $lineWidth);
        } elseif ($fill !== null) {
            $op .= ' '.$this->colorOp($fill, 'rg').' f';
        } else {
            $op .= sprintf(' %s %.2F w S', $this->colorOp($stroke, 'RG'), $lineWidth);
        }

        $this->pages[$this->current][] = $op;
    }

    public function line(float $x1, float $y1, float $x2, float $y2, array $color = [226, 232, 240], float $width = 0.5): void
    {
        $this->pages[$this->current][] = sprintf(
            "%s %.2F w %.2F %.2F m %.2F %.2F l S",
            $this->colorOp($color, 'RG'),
            $width,
            $x1,
            $this->height - $y1,
            $x2,
            $this->height - $y2
        );
    }

    // ================= Gambar =================

    /**
     * Sematkan gambar JPEG atau PNG — kembalikan false bila format tidak didukung/gagal.
     * PNG yang didukung: 8-bit, non-interlaced (RGB, Grayscale, Palette, RGBA/alpha via SMask).
     */
    public function drawImage(string $path, float $x, float $y, float $w, float $h): bool
    {
        if (! is_file($path)) {
            return false;
        }

        $info = @getimagesize($path);
        if (! $info) {
            return false;
        }

        return match ($info[2]) {
            IMAGETYPE_JPEG => $this->embedJpeg($path, $info, $x, $y, $w, $h),
            IMAGETYPE_PNG => $this->embedPng($path, $info, $x, $y, $w, $h),
            default => false,
        };
    }

    protected function embedJpeg(string $path, array $info, float $x, float $y, float $w, float $h): bool
    {
        $data = @file_get_contents($path);
        if ($data === false) {
            return false;
        }

        $index = count($this->images);
        $this->images[] = ['w' => $info[0], 'h' => $info[1], 'data' => $data, 'filter' => '/DCTDecode'];
        $this->placeImage($index, $x, $y, $w, $h);

        return true;
    }

    /**
     * Parse & sematkan PNG: dekode IDAT (zlib), buang filter scanline
     * (None/Sub/Up/Average/Paeth), konversi ke RGB + SMask alpha bila ada.
     */
    protected function embedPng(string $path, array $info, float $x, float $y, float $w, float $h): bool
    {
        $raw = @file_get_contents($path);
        if ($raw === false || strlen($raw) < 8 || substr($raw, 0, 8) !== "\x89PNG\r\n\x1a\n") {
            return false;
        }

        $width = 0;
        $height = 0;
        $bitDepth = 0;
        $colorType = 0;
        $interlace = 0;
        $palette = null;
        $trns = null;
        $idat = '';

        $pos = 8;
        $len = strlen($raw);
        while ($pos + 8 <= $len) {
            $chunkLen = unpack('N', substr($raw, $pos, 4))[1];
            $type = substr($raw, $pos + 4, 4);
            $body = substr($raw, $pos + 8, $chunkLen);
            $pos += 12 + $chunkLen; // 4 len + 4 type + body + 4 crc

            if ($type === 'IHDR') {
                ['w' => $width, 'h' => $height, 'depth' => $bitDepth, 'color' => $colorType, 'interlace' => $interlace] = [
                    'w' => unpack('N', substr($body, 0, 4))[1],
                    'h' => unpack('N', substr($body, 4, 4))[1],
                    'depth' => ord($body[8]),
                    'color' => ord($body[9]),
                    'interlace' => ord($body[12]),
                ];
            } elseif ($type === 'PLTE') {
                $palette = $body;
            } elseif ($type === 'tRNS') {
                $trns = $body;
            } elseif ($type === 'IDAT') {
                $idat .= $body;
            } elseif ($type === 'IEND') {
                break;
            }
        }

        // Hanya 8-bit non-interlaced yang didukung; selebihnya fallback ke logo vektor
        if ($width < 1 || $height < 1 || $bitDepth !== 8 || $interlace !== 0 || $idat === '') {
            return false;
        }

        // Gambar sangat besar (mis. logo 1254×1254) → kecilkan via GD agar PDF ringan
        if (($width * $height) > 250000 && function_exists('imagecreatefrompng')) {
            $gd = $this->gdPngRaw($path);
            if ($gd !== null) {
                $index = count($this->images);
                $this->images[] = [
                    'w' => $gd['w'],
                    'h' => $gd['h'],
                    'data' => gzcompress($gd['pixels'], 6),
                    'filter' => '/FlateDecode',
                    'raw' => $gd['smask'],
                ];
                $this->placeImage($index, $x, $y, $w, $h);

                return true;
            }
            // GD gagal → lanjut ke jalur parser manual di bawah
        }

        $channels = match ($colorType) {
            0 => 1, // grayscale
            2 => 3, // RGB
            3 => 1, // palette (indeks)
            4 => 2, // grayscale + alpha
            6 => 4, // RGBA
            default => 0,
        };
        if ($channels === 0) {
            return false;
        }

        // PNG memakai kompresi zlib (RFC1950) — coba gzuncompress, fallback gzinflate
        $compressed = @gzuncompress($idat);
        if ($compressed === false) {
            $compressed = @gzinflate($idat);
        }
        if ($compressed === false) {
            return false;
        }

        $pixels = $this->pngUnfilter($compressed, $width, $height, $channels);
        if ($pixels === null) {
            return false;
        }

        // Ekstrak kanal alpha (jika ada) → SMask grayscale
        $smask = null;
        if ($channels === 4 || $channels === 2) {
            $alpha = '';
            $rgb = '';
            $aCount = 0;
            for ($i = 0; $i < strlen($pixels); $i += $channels) {
                $rgb .= $pixels[$i].$pixels[$i + 1].$pixels[$i + 2];
                $alpha .= $pixels[$i + 3];
                $aCount++;
            }
            $pixels = $rgb;
            if (trim($alpha, "\x00") !== '' && trim($alpha, "\xFF") !== '') { // ada transparansi nyata
                $smask = ['w' => $width, 'h' => $height, 'data' => gzcompress($alpha, 6), 'raw' => $alpha];
            }
        } elseif ($channels === 1 && $colorType === 0) {
            // grayscale → RGB
            $rgb = '';
            for ($i = 0; $i < strlen($pixels); $i++) {
                $rgb .= $pixels[$i].$pixels[$i].$pixels[$i];
            }
            $pixels = $rgb;
        } elseif ($channels === 1 && $colorType === 3) {
            // palette → RGB (+ tRNS → SMask)
            $rgb = '';
            $alpha = '';
            $n = strlen($pixels);
            for ($i = 0; $i < $n; $i++) {
                $idx = ord($pixels[$i]) * 3;
                if ($palette !== null && $idx + 2 < strlen($palette)) {
                    $rgb .= $palette[$idx].$palette[$idx + 1].$palette[$idx + 2];
                } else {
                    $rgb .= "\x00\x00\x00";
                }
                $a = 255;
                if ($trns !== null && $idx / 3 < strlen($trns)) {
                    $a = ord($trns[$idx / 3]);
                }
                $alpha .= chr($a);
            }
            $pixels = $rgb;
            if ($trns !== null) {
                $smask = ['w' => $width, 'h' => $height, 'data' => gzcompress($alpha, 6), 'raw' => $alpha];
            }
        }

        $index = count($this->images);
        $this->images[] = [
            'w' => $width,
            'h' => $height,
            'data' => gzcompress($pixels, 6),
            'filter' => '/FlateDecode',
            'raw' => $smask, // SMask grayscale (dibuat saat serialisasi bila ada)
        ];
        $this->placeImage($index, $x, $y, $w, $h);

        return true;
    }

    /**
     * Muat PNG via GD, kecilkan hingga maks $maxPx, kembalikan piksel RGB mentah
     * (+ SMask alpha bila ada transparansi). Null bila GD tidak tersedia/gagal.
     */
    protected function gdPngRaw(string $path, int $maxPx = 400): ?array
    {
        $src = @imagecreatefrompng($path);
        if ($src === false) {
            return null;
        }

        if (function_exists('imagepalettetotruecolor')) {
            imagepalettetotruecolor($src);
        }
        imagealphablending($src, false);
        imagesavealpha($src, true);

        $w = imagesx($src);
        $h = imagesy($src);
        $scale = min(1.0, $maxPx / max($w, $h));
        if ($scale < 1.0) {
            $nw = max(1, (int) round($w * $scale));
            $nh = max(1, (int) round($h * $scale));
            $dst = imagecreatetruecolor($nw, $nh);
            imagealphablending($dst, false);
            imagesavealpha($dst, true);
            imagecopyresampled($dst, $src, 0, 0, 0, 0, $nw, $nh, $w, $h);
            $src = $dst;
            $w = $nw;
            $h = $nh;
        }

        $rgb = '';
        $alpha = '';
        $hasAlpha = false;
        for ($y = 0; $y < $h; $y++) {
            for ($x = 0; $x < $w; $x++) {
                $c = imagecolorat($src, $x, $y);
                $rgb .= chr(($c >> 16) & 0xFF).chr(($c >> 8) & 0xFF).chr($c & 0xFF);
                $a = ($c >> 24) & 0x7F; // GD: 0 = opaque, 127 = transparan penuh
                if ($a !== 0) {
                    $hasAlpha = true;
                }
                $alpha .= chr(min(255, (127 - $a) * 2));
            }
        }

        return [
            'w' => $w,
            'h' => $h,
            'pixels' => $rgb,
            'smask' => $hasAlpha ? ['w' => $w, 'h' => $h, 'data' => gzcompress($alpha, 6)] : null,
        ];
    }

    /** Buang filter scanline PNG → bytes piksel mentah. */
    protected function pngUnfilter(string $data, int $width, int $height, int $channels): ?string
    {
        $stride = $width * $channels;
        $expected = ($stride + 1) * $height;
        if (strlen($data) < $expected) {
            return null;
        }

        $out = str_repeat("\x00", $stride * $height);
        $prev = str_repeat("\x00", $stride);

        for ($row = 0; $row < $height; $row++) {
            $offset = $row * ($stride + 1);
            $filter = ord($data[$offset]);
            $line = substr($data, $offset + 1, $stride);
            $cur = str_repeat("\x00", $stride);

            for ($i = 0; $i < $stride; $i++) {
                $x = ord($line[$i]);
                $a = $i >= $channels ? ord($cur[$i - $channels]) : 0;
                $b = ord($prev[$i]);
                $c = $i >= $channels ? ord($prev[$i - $channels]) : 0;

                $cur[$i] = chr(match ($filter) {
                    0 => $x,
                    1 => ($x + $a) % 256,                          // Sub
                    2 => ($x + $b) % 256,                          // Up
                    3 => ($x + intdiv($a + $b, 2)) % 256,          // Average
                    4 => ($x + $this->paeth($a, $b, $c)) % 256,    // Paeth
                    default => $x,
                });
            }

            $rowStart = $row * $stride;
            for ($i = 0; $i < $stride; $i++) {
                $out[$rowStart + $i] = $cur[$i];
            }
            $prev = $cur;
        }

        return $out;
    }

    protected function paeth(int $a, int $b, int $c): int
    {
        $p = $a + $b - $c;
        $pa = abs($p - $a);
        $pb = abs($p - $b);
        $pc = abs($p - $c);

        return ($pa <= $pb && $pa <= $pc) ? $a : ($pb <= $pc ? $b : $c);
    }

    protected function placeImage(int $index, float $x, float $y, float $w, float $h): void
    {
        $this->pages[$this->current][] = sprintf(
            'q %.2F 0 0 %.2F %.2F %.2F cm /Im%d Do Q',
            $w,
            $h,
            $x,
            $this->height - $y - $h,
            $index + 1
        );
    }

    // ================= Serialisasi =================

    public function output(): string
    {
        $objects = [];

        // 1: Katalog, 2: Pages — placeholder, nomor final dihitung di bawah
        $fontDefs = [
            self::F_NORMAL => ['BaseFont' => '/Helvetica'],
            self::F_BOLD => ['BaseFont' => '/Helvetica-Bold'],
            self::F_MONO => ['BaseFont' => '/Courier'],
        ];

        $nFonts = count($fontDefs);
        $nPages = count($this->pages);
        $firstPageObj = 3 + $nFonts;                       // 3..3+nFonts-1 = font
        $pageIds = [];
        for ($i = 0; $i < $nPages; $i++) {
            $pageIds[$i] = $firstPageObj + $i;
        }
        $contentIds = [];
        $cursor = $firstPageObj + $nPages;
        for ($i = 0; $i < $nPages; $i++) {
            $contentIds[$i] = $cursor++;
        }
        $imageIds = [];
        $smaskIds = [];
        foreach ($this->images as $k => $img) {
            $imageIds[$k] = $cursor++;
            if (! empty($img['raw'])) {
                $smaskIds[$k] = $cursor++;
            }
        }

        $xref = [];

        $buf = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
        $addObject = function (int $id, string $body) use (&$buf, &$xref) {
            $xref[$id] = strlen($buf);
            $buf .= $id." 0 obj\n".$body."\nendobj\n";
        };

        // Katalog & Pages
        $kids = implode(' ', array_map(fn ($id) => "$id 0 R", $pageIds));
        $addObject(1, "<< /Type /Catalog /Pages 2 0 R >>");
        $addObject(2, "<< /Type /Pages /Kids [$kids] /Count $nPages >>");

        // Fonts
        $i = 0;
        foreach ($fontDefs as $key => $def) {
            $num = 3 + $i++;
            $addObject($num, "<< /Type /Font /Subtype /Type1 /BaseFont {$def['BaseFont']} /Encoding /WinAnsiEncoding >>");
        }

        // Halaman + konten
        foreach ($this->pages as $idx => $ops) {
            $stream = implode("\n", $ops);
            $xobjects = '';
            if ($this->images !== []) {
                $map = [];
                foreach ($imageIds as $k => $id) {
                    $map[] = '/Im'.($k + 1).' '.$id.' 0 R';
                }
                $xobjects = ' /XObject << '.implode(' ', $map).' >>';
            }
            $addObject($pageIds[$idx], sprintf(
                "<< /Type /Page /Parent 2 0 R /MediaBox [0 0 %.2F %.2F] /Resources << /Font << /F1 3 0 R /F2 4 0 R /F3 5 0 R >>%s >> /Contents %d 0 R >>",
                $this->width,
                $this->height,
                $xobjects,
                $contentIds[$idx]
            ));
            $addObject($contentIds[$idx], "<< /Length ".strlen($stream)." >>\nstream\n".$stream."\nendstream");
        }

        // Gambar JPEG / PNG (+ SMask alpha utk PNG transparan)
        foreach ($this->images as $k => $img) {
            $smaskRef = isset($smaskIds[$k]) ? ' /SMask '.$smaskIds[$k].' 0 R' : '';
            $addObject($imageIds[$k], sprintf(
                "<< /Type /XObject /Subtype /Image /Width %d /Height %d /ColorSpace /DeviceRGB /BitsPerComponent 8 /Filter %s%s /Length %d >>\nstream\n%s\nendstream",
                $img['w'],
                $img['h'],
                $img['filter'],
                $smaskRef,
                strlen($img['data']),
                $img['data']
            ));
            if (isset($smaskIds[$k])) {
                $raw = $img['raw'];
                $addObject($smaskIds[$k], sprintf(
                    "<< /Type /XObject /Subtype /Image /Width %d /Height %d /ColorSpace /DeviceGray /BitsPerComponent 8 /Filter /FlateDecode /Length %d >>\nstream\n%s\nendstream",
                    $raw['w'],
                    $raw['h'],
                    strlen($raw['data']),
                    $raw['data']
                ));
            }
        }

        // xref + trailer
        $maxId = $cursor - 1;
        $xrefPos = strlen($buf);
        $buf .= "xref\n0 ".($maxId + 1)."\n0000000000 65535 f \n";
        for ($id = 1; $id <= $maxId; $id++) {
            $buf .= sprintf("%010d 00000 n \n", $xref[$id] ?? 0);
        }
        $buf .= sprintf(
            "trailer\n<< /Size %d /Root 1 0 R >>\nstartxref\n%d\n%%%%EOF\n",
            $maxId + 1,
            $xrefPos
        );

        return $buf;
    }

    // ================= Internal =================

    protected function colorOp(array $rgb, string $op): string
    {
        return sprintf(
            '%.3F %.3F %.3F %s',
            ($rgb[0] ?? 0) / 255,
            ($rgb[1] ?? 0) / 255,
            ($rgb[2] ?? 0) / 255,
            $op
        );
    }

    protected function charWidth(int $ord, string $fontKey): int
    {
        if ($fontKey === self::F_MONO) {
            return self::WIDTH_COURIER;
        }
        if ($ord < 32 || $ord > 126) {
            return 556; // pendekatan utk karakter WinAnsi di luar rentang AFM
        }
        $table = $fontKey === self::F_BOLD ? self::WIDTHS_HELVETICA_BOLD : self::WIDTHS_HELVETICA;

        return $table[$ord - 32];
    }

    /** Konversi UTF-8 → WinAnsi (CP1252) + escape untuk string literal PDF. */
    protected function escape(string $text): string
    {
        $bytes = $this->toWinAnsi($text);
        $bytes = str_replace(["\r", "\n", "\t"], ' ', $bytes);

        return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $bytes);
    }

    protected function toWinAnsi(string $text): string
    {
        $out = false;
        if (function_exists('iconv')) {
            $out = @iconv('UTF-8', 'CP1252//TRANSLIT//IGNORE', $text);
        }
        if ($out === false && function_exists('mb_convert_encoding')) {
            $out = @mb_convert_encoding($text, 'Windows-1252', 'UTF-8');
        }
        if ($out === false) {
            $out = preg_replace('/[^\x20-\x7E]/', '?', $text) ?? '';
        }

        return (string) $out;
    }
}
