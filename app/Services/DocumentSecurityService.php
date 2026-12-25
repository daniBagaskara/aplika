<?php

namespace App\Services;

class DocumentSecurityService
{
    public const TYPE_SUBSCRIPTION_INVOICE = 'invoice-langganan';
    public const TYPE_SPP_INVOICE = 'invoice-spp';
    public const TYPE_SPP_RECEIPT = 'kwitansi-spp';
    public const TYPE_REPORT_CARD = 'rapor';

    public function __construct(
        private readonly LetterService $letterService
    ) {
    }

    /**
     * @return array{
     *     securityBgUri:?string,
     *     qrDataUri:?string,
     *     verifyUrl:string,
     *     verifyCode:string,
     *     microtext:string
     * }
     */
    public function pdfSecurityMeta(
        string $type,
        int $id,
        string $docNumber,
        string $watermarkLabel,
        string $accentHex = '#0D9488'
    ): array {
        $verifyCode = $this->verificationToken($type, $id, $docNumber);
        $verifyUrl = route('documents.verify', [$type, $id, $verifyCode]);

        return [
            'securityBgUri' => $this->securityPaperDataUri($watermarkLabel, $accentHex),
            'qrDataUri' => $this->letterService->qrCodeDataUri($verifyUrl),
            'verifyUrl' => $verifyUrl,
            'verifyCode' => $verifyCode,
            'microtext' => $this->microtextStrip("{$docNumber} • VERIFIED {$verifyCode}"),
        ];
    }

    public function verificationToken(string $type, int $id, string $docNumber): string
    {
        $payload = strtolower(trim($type)).'|'.$id.'|'.strtoupper(trim($docNumber));
        $hash = hash_hmac('sha256', $payload, (string) config('app.key'));

        return strtoupper(substr($hash, 0, 20));
    }

    public function verifyToken(string $type, int $id, string $docNumber, string $token): bool
    {
        $expected = $this->verificationToken($type, $id, $docNumber);

        return hash_equals($expected, strtoupper(trim($token)));
    }

    public function maskName(?string $name): string
    {
        $trimmed = trim((string) $name);
        if ($trimmed === '') {
            return '-';
        }

        $parts = preg_split('/\s+/', $trimmed) ?: [];
        $masked = array_map(function (string $part): string {
            $len = mb_strlen($part);
            if ($len <= 2) {
                return mb_substr($part, 0, 1).'*';
            }

            return mb_substr($part, 0, 2).str_repeat('*', min(5, $len - 2));
        }, $parts);

        return implode(' ', $masked);
    }

    public function microtextStrip(string $text, int $repeat = 6): string
    {
        return implode('  ·  ', array_fill(0, $repeat, strtoupper(trim($text))));
    }

    /**
     * Generates a delicate A4-ratio PNG security background (guilloche waves +
     * diagonal repeating watermark text + micro-dot mesh) compatible with DomPDF.
     */
    public function securityPaperDataUri(string $label, string $accentHex = '#0D9488'): ?string
    {
        if (! function_exists('imagecreatetruecolor')) {
            return null;
        }

        $w = 600;
        $h = 848;
        $img = imagecreatetruecolor($w, $h);
        if ($img === false) {
            return null;
        }

        $white = imagecolorallocate($img, 255, 255, 255);
        imagefilledrectangle($img, 0, 0, $w, $h, $white);

        [$ar, $ag, $ab] = $this->hexToRgb($accentHex);
        // Very subtle ink tints (blended lightly onto white so print stays crisp)
        $waveTeal = imagecolorallocate($img, $this->tint($ar, 0.065), $this->tint($ag, 0.065), $this->tint($ab, 0.065));
        $waveNavy = imagecolorallocate($img, $this->tint(11, 0.045), $this->tint(31, 0.045), $this->tint(58, 0.045));
        $dotColor = imagecolorallocate($img, $this->tint(15, 0.04), $this->tint(23, 0.04), $this->tint(42, 0.04));
        $textColor = imagecolorallocate($img, $this->tint($ar, 0.085), $this->tint($ag, 0.085), $this->tint($ab, 0.085));
        $textMuted = imagecolorallocate($img, $this->tint(11, 0.055), $this->tint(31, 0.055), $this->tint(58, 0.055));

        // 1. Subtle micro-dot security mesh
        for ($y = 24; $y < $h; $y += 28) {
            for ($x = ($y % 56 === 24 ? 14 : 28); $x < $w; $x += 28) {
                imagesetpixel($img, $x, $y, $dotColor);
                imagesetpixel($img, $x + 1, $y, $dotColor);
            }
        }

        // 2. Delicate diagonal guilloche sine waves
        for ($band = -80; $band < $h + 120; $band += 54) {
            $prevX = 0;
            $prevY = $band;
            $color = ($band % 108 === 0) ? $waveTeal : $waveNavy;
            for ($x = 6; $x <= $w; $x += 6) {
                $y = (int) round($band + sin($x / 46.0 + $band * 0.02) * 14 + cos($x / 19.0) * 3);
                imageline($img, $prevX, $prevY, $x, $y, $color);
                $prevX = $x;
                $prevY = $y;
            }
        }

        // 3. Subtle corner guilloche rosettes (concentric dashed rings)
        foreach ([[580, 76], [22, 780]] as [$cx, $cy]) {
            for ($r = 36; $r <= 148; $r += 14) {
                imageellipse($img, $cx, $cy, $r * 2, $r * 2, $r % 28 === 8 ? $waveTeal : $waveNavy);
            }
        }

        // 4. Tiled diagonal watermark text (Tokopedia / bank receipt style)
        $cleanLabel = strtoupper(trim(preg_replace('/\s+/', ' ', $label) ?? 'APLIKA OFFICIAL'));
        $cleanLabel = mb_substr($cleanLabel, 0, 32);

        $fontPath = $this->findTrueTypeFont();
        if ($fontPath !== null && function_exists('imagettftext')) {
            $idx = 0;
            for ($y = -40; $y < $h + 140; $y += 96) {
                $offsetX = ($idx % 2 === 0) ? -40 : 48;
                for ($x = $offsetX; $x < $w + 180; $x += 230) {
                    $col = ($idx % 2 === 0) ? $textColor : $textMuted;
                    @imagettftext($img, 10, 24, $x, $y, $col, $fontPath, $cleanLabel);
                }
                $idx++;
            }
        } else {
            // Safe GD built-in bitmap fallback if no TTF font is found
            $idx = 0;
            for ($y = 20; $y < $h; $y += 88) {
                $offsetX = ($idx % 2 === 0) ? 10 : 95;
                for ($x = $offsetX; $x < $w; $x += 220) {
                    imagestring($img, 2, $x, $y, $cleanLabel, $idx % 2 === 0 ? $textColor : $textMuted);
                }
                $idx++;
            }
        }

        ob_start();
        imagepng($img, null, 7);
        $png = ob_get_clean();
        imagedestroy($img);

        if ($png === false || $png === '') {
            return null;
        }

        return 'data:image/png;base64,'.base64_encode($png);
    }

    private function findTrueTypeFont(): ?string
    {
        $candidates = [
            base_path('vendor/dompdf/dompdf/lib/fonts/DejaVuSans-Bold.ttf'),
            base_path('vendor/dompdf/dompdf/lib/fonts/DejaVuSans.ttf'),
            'C:\\Windows\\Fonts\\arialbd.ttf',
            'C:\\Windows\\Fonts\\arial.ttf',
            '/usr/share/fonts/truetype/dejavu/DejaVuSans-Bold.ttf',
            '/usr/share/fonts/truetype/dejavu/DejaVuSans.ttf',
        ];

        foreach ($candidates as $path) {
            if (is_file($path)) {
                return $path;
            }
        }

        return null;
    }

    /**
     * @return array{0:int, 1:int, 2:int}
     */
    private function hexToRgb(string $hex): array
    {
        $hex = ltrim($hex, '#');
        if (strlen($hex) !== 6) {
            return [13, 148, 136];
        }

        return [
            hexdec(substr($hex, 0, 2)),
            hexdec(substr($hex, 2, 2)),
            hexdec(substr($hex, 4, 2)),
        ];
    }

    private function tint(int $channel, float $opacity): int
    {
        return (int) round(255 - (255 - $channel) * $opacity);
    }
}
