<?php

/**
 * Build Play Store promo screenshots from raw app captures.
 * Phone mockup on MoCU blue + headline + white wave.
 */

$assets = 'C:/Users/user/.cursor/projects/c-xampp-htdocs-Smart-GraduApp/assets';
$outDir = dirname(__DIR__).'/playstore-screenshots';

if (! is_dir($outDir)) {
    mkdir($outDir, 0755, true);
}

$fontBold = 'C:/Windows/Fonts/arialbd.ttf';
$fontReg = 'C:/Windows/Fonts/arial.ttf';

$blueTop = [5, 111, 231];
$blueBot = [3, 72, 170];
$yellow = [237, 235, 4];

$shots = [
    [
        'file' => $assets.'/c__Users_user_AppData_Roaming_Cursor_User_workspaceStorage_1a0f084e03f98b7261a046b3e276e853_images_image-81ea28a7-fd6d-424a-96a9-011c6c38205c.png',
        'out' => '01-splash.png',
        'lines' => ['MoCU', 'Graduation'],
    ],
    [
        'file' => $assets.'/c__Users_user_AppData_Roaming_Cursor_User_workspaceStorage_1a0f084e03f98b7261a046b3e276e853_images_image-0599fe91-9758-4524-90d4-480151d80b09.png',
        'out' => '02-home.png',
        'lines' => ['Everything for', 'Graduation Day'],
    ],
    [
        'file' => $assets.'/c__Users_user_AppData_Roaming_Cursor_User_workspaceStorage_1a0f084e03f98b7261a046b3e276e853_images_image-cc365f18-5bf8-46e1-b78a-fe5b3fe55920.png',
        'out' => '03-graduands.png',
        'lines' => ['Find Graduands', 'Instantly'],
    ],
    [
        'file' => $assets.'/c__Users_user_AppData_Roaming_Cursor_User_workspaceStorage_1a0f084e03f98b7261a046b3e276e853_images_image-b2e580f8-66eb-4767-b23c-1380a755127e.png',
        'out' => '04-best-students.png',
        'lines' => ['Celebrate Top', 'Performers'],
    ],
    [
        'file' => $assets.'/c__Users_user_AppData_Roaming_Cursor_User_workspaceStorage_1a0f084e03f98b7261a046b3e276e853_images_image-755b9631-22ea-477b-9975-70964dcd25b9.png',
        'out' => '05-gallery.png',
        'lines' => ['Share Your', 'Memories'],
    ],
    [
        'file' => $assets.'/c__Users_user_AppData_Roaming_Cursor_User_workspaceStorage_1a0f084e03f98b7261a046b3e276e853_images_image-e0238644-6e56-4b08-945a-c2ee92146f97.png',
        'out' => '06-venues.png',
        'lines' => ['Find Your Way', 'Around Campus'],
    ],
    [
        'file' => $assets.'/c__Users_user_AppData_Roaming_Cursor_User_workspaceStorage_1a0f084e03f98b7261a046b3e276e853_images_image-32b7f15e-4755-436e-bbbe-e65e111dd75c.png',
        'out' => '07-timetable.png',
        'lines' => ['Never Miss', 'an Event'],
    ],
];

function fillGradient($im, int $w, int $h, array $top, array $bottom): void
{
    for ($y = 0; $y < $h; $y++) {
        $t = $y / max(1, $h - 1);
        $col = imagecolorallocate(
            $im,
            (int) round($top[0] + ($bottom[0] - $top[0]) * $t),
            (int) round($top[1] + ($bottom[1] - $top[1]) * $t),
            (int) round($top[2] + ($bottom[2] - $top[2]) * $t)
        );
        imageline($im, 0, $y, $w, $y, $col);
    }
}

function drawWave($im, int $w, int $h, int $color): void
{
    // Large store-style curve: high on the left, dipping then rising (Halopesa-like).
    $points = [];
    for ($x = 0; $x <= $w; $x += 4) {
        $t = $x / max(1, $w);
        $y = (int) ($h * 0.72 + sin(($t * 1.15 + 0.12) * M_PI) * ($h * 0.07));
        $points[] = $x;
        $points[] = $y;
    }
    $points[] = $w;
    $points[] = $h;
    $points[] = 0;
    $points[] = $h;
    imagefilledpolygon($im, $points, $color);
}

function fillRoundRect($im, int $x, int $y, int $w, int $h, int $r, int $color): void
{
    imagefilledrectangle($im, $x + $r, $y, $x + $w - $r - 1, $y + $h - 1, $color);
    imagefilledrectangle($im, $x, $y + $r, $x + $w - 1, $y + $h - $r - 1, $color);
    imagefilledellipse($im, $x + $r, $y + $r, $r * 2, $r * 2, $color);
    imagefilledellipse($im, $x + $w - $r - 1, $y + $r, $r * 2, $r * 2, $color);
    imagefilledellipse($im, $x + $r, $y + $h - $r - 1, $r * 2, $r * 2, $color);
    imagefilledellipse($im, $x + $w - $r - 1, $y + $h - $r - 1, $r * 2, $r * 2, $color);
}

function fitCover($src, int $boxW, int $boxH)
{
    $sw = imagesx($src);
    $sh = imagesy($src);
    $scale = max($boxW / $sw, $boxH / $sh);
    $dw = (int) ceil($sw * $scale);
    $dh = (int) ceil($sh * $scale);
    $tmp = imagecreatetruecolor($dw, $dh);
    imagecopyresampled($tmp, $src, 0, 0, 0, 0, $dw, $dh, $sw, $sh);

    $dst = imagecreatetruecolor($boxW, $boxH);
    $ox = (int) (($dw - $boxW) / 2);
    $oy = (int) (($dh - $boxH) / 2);
    imagecopy($dst, $tmp, 0, 0, $ox, $oy, $boxW, $boxH);
    imagedestroy($tmp);

    return $dst;
}

function centeredText($im, string $text, int $size, string $font, int $color, int $centerX, int $y): void
{
    $bbox = imagettfbbox($size, 0, $font, $text);
    $tw = $bbox[2] - $bbox[0];
    imagettftext($im, $size, 0, (int) round($centerX - $tw / 2), $y, $color, $font, $text);
}

$W = 1080;
$H = 1920;

foreach ($shots as $shot) {
    if (! is_file($shot['file'])) {
        fwrite(STDERR, "Missing: {$shot['file']}\n");
        continue;
    }

    $canvas = imagecreatetruecolor($W, $H);
    fillGradient($canvas, $W, $H, $blueTop, $blueBot);

    $accent = imagecolorallocatealpha($canvas, $yellow[0], $yellow[1], $yellow[2], 108);
    imagefilledellipse($canvas, 90, 250, 240, 240, $accent);
    imagefilledellipse($canvas, 1020, 560, 300, 300, $accent);

    $white = imagecolorallocate($canvas, 255, 255, 255);
    $yellowCol = imagecolorallocate($canvas, $yellow[0], $yellow[1], $yellow[2]);
    drawWave($canvas, $W, $H, $white);

    $yText = 168;
    foreach ($shot['lines'] as $i => $line) {
        centeredText($canvas, $line, 62, $fontBold, $white, (int) ($W / 2), $yText + $i * 76);
    }
    centeredText(
        $canvas,
        'MoCU Graduation',
        26,
        $fontReg,
        $yellowCol,
        (int) ($W / 2),
        $yText + count($shot['lines']) * 76 + 16
    );

    // phone geometry — sits above the white wave like store marketing art
    $phoneW = 780;
    $phoneH = 1360;
    $bezel = 16;
    $radius = 54;
    $screenW = $phoneW - $bezel * 2;
    $screenH = $phoneH - $bezel * 2;
    $phoneX = (int) (($W - $phoneW) / 2);
    $phoneY = 390;

    // soft shadow
    for ($i = 10; $i >= 1; $i--) {
        $sh = imagecolorallocatealpha($canvas, 0, 15, 40, min(100, 20 + $i * 6));
        imagefilledellipse(
            $canvas,
            (int) ($phoneX + $phoneW / 2),
            $phoneY + $phoneH - 10,
            (int) ($phoneW * 0.88 + $i * 6),
            24 + $i * 3,
            $sh
        );
    }

    $frameCol = imagecolorallocate($canvas, 18, 22, 30);
    fillRoundRect($canvas, $phoneX, $phoneY, $phoneW, $phoneH, $radius, $frameCol);

    $src = @imagecreatefrompng($shot['file']);
    if (! $src) {
        $src = imagecreatefromjpeg($shot['file']);
    }
    $screen = fitCover($src, $screenW, $screenH);
    imagedestroy($src);

    imagecopy($canvas, $screen, $phoneX + $bezel, $phoneY + $bezel, 0, 0, $screenW, $screenH);
    imagedestroy($screen);

    // notch
    $notch = imagecolorallocate($canvas, 8, 10, 14);
    imagefilledellipse($canvas, (int) ($phoneX + $phoneW / 2), $phoneY + $bezel + 16, 150, 34, $notch);

    // thin yellow accent ring near bottom wave
    $ring = imagecolorallocatealpha($canvas, $yellow[0], $yellow[1], $yellow[2], 90);
    imageellipse($canvas, (int) ($W / 2), (int) ($H * 0.86), 420, 70, $ring);

    $path = $outDir.'/'.$shot['out'];
    imagepng($canvas, $path, 5);
    imagedestroy($canvas);
    echo "Wrote {$path}\n";
}

echo "Done.\n";
