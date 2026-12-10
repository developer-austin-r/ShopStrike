<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    exit;
}
$directory = __DIR__ . '/../public/assets/products';
if (!is_dir($directory)) {
    mkdir($directory, 0755, true);
}
foreach (['audio','camera','desk','travel','light','watch'] as $style) {
    $image = imagecreatetruecolor(960, 640);
    imagealphablending($image, false);
    imagefill($image, 0, 0, imagecolorallocatealpha($image, 0, 0, 0, 127));
    imagesavealpha($image, true);
    imagealphablending($image, true);
    $ink = imagecolorallocate($image, 36, 43, 40);
    $body = imagecolorallocate($image, 66, 80, 73);
    $trim = imagecolorallocate($image, 111, 127, 117);
    $silver = imagecolorallocate($image, 210, 218, 208);
    $warm = imagecolorallocate($image, 171, 110, 63);
    $shadow = imagecolorallocatealpha($image, 31, 39, 24, 115);
    imagefilledellipse($image, 480, 508, 580, 76, $shadow);
    switch ($style) {
        case 'audio':
            for ($offset = 0; $offset < 33; $offset++) {
                imagearc($image, 480, 320, 415 - $offset * 2, 380 - $offset * 2, 175, 365, $offset < 9 ? $trim : $body);
            }
            imagefilledrectangle($image, 272, 310, 306, 410, $body);
            imagefilledrectangle($image, 654, 310, 688, 410, $body);
            foreach ([300, 660] as $x) {
                imagefilledellipse($image, $x, 400, 146, 195, $ink);
                imagefilledellipse($image, $x, 394, 115, 167, $body);
                imagefilledellipse($image, $x, 389, 82, 135, $trim);
            }
            break;
        case 'camera':
            imagefilledrectangle($image, 245, 228, 718, 468, $ink);
            imagefilledrectangle($image, 245, 206, 718, 266, $silver);
            imagefilledrectangle($image, 332, 190, 413, 211, $body);
            imagefilledrectangle($image, 594, 220, 677, 246, $ink);
            foreach ([[243,$body],[207,$trim],[171,$ink],[114,$body],[65,$trim]] as [$size,$color]) {
                imagefilledellipse($image, 482, 352, $size, $size, $color);
            }
            imagefilledellipse($image, 459, 331, 27, 18, $silver);
            break;
        case 'desk':
            imagefilledpolygon($image, [220,245,721,245,775,454,178,454], $ink);
            imagefilledpolygon($image, [225,228,716,228,765,431,188,431], $trim);
            for ($row = 0; $row < 4; $row++) {
                for ($column = 0; $column < 12; $column++) {
                    $x = 244 + $column * 39 - $row * 8 + (int) ($column * $row * 1.35);
                    $y = 252 + $row * 44;
                    imagefilledrectangle($image, $x, $y, $x + 28 + $row, $y + 27, ($row === 0 && $column === 0) ? $warm : $ink);
                }
            }
            break;
        case 'travel':
            imagefilledrectangle($image, 224, 247, 736, 442, $warm);
            imagefilledellipse($image, 480, 442, 512, 108, $warm);
            imagefilledrectangle($image, 246, 256, 714, 273, $ink);
            for ($offset = 0; $offset < 18; $offset++) {
                imagearc($image, 480, 259, 210 - $offset, 178 - $offset, 180, 360, $ink);
            }
            foreach ([373,587] as $x) {
                imagefilledrectangle($image, $x, 245, $x + 17, 462, $body);
            }
            imagefilledrectangle($image, 418, 320, 545, 383, $ink);
            break;
        case 'light':
            imagesetthickness($image, 17);
            imageline($image, 480, 483, 480, 304, $body);
            imageline($image, 480, 304, 602, 198, $body);
            imagefilledellipse($image, 482, 483, 224, 49, $ink);
            imagefilledpolygon($image, [587,176,637,168,719,246,611,278], $warm);
            imagefilledellipse($image, 666, 262, 112, 37, $silver);
            break;
        case 'watch':
            imagefilledrectangle($image, 430, 104, 530, 520, $warm);
            imagefilledrectangle($image, 435, 116, 525, 511, $ink);
            imagefilledellipse($image, 480, 312, 228, 228, $trim);
            imagefilledellipse($image, 480, 312, 199, 199, $silver);
            for ($hour = 0; $hour < 12; $hour++) {
                $angle = $hour * M_PI / 6;
                imagefilledellipse($image, (int) (480 + sin($angle) * 80), (int) (312 + cos($angle) * 80), 7, 7, $body);
            }
            imagesetthickness($image, 7);
            imageline($image, 480, 312, 445, 279, $ink);
            imageline($image, 480, 312, 530, 270, $ink);
            break;
    }
    $small = imagescale($image, 480, 320);
    if (!$small) {
        throw new RuntimeException('Could not scale product artwork.');
    }
    imagealphablending($small, false);
    imagesavealpha($small, true);
    imagepng($small, "$directory/$style.png");
}
