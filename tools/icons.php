<?php

// Generate the FIT90 monogram with GD on a 1024-unit grid.
$dir = dirname(__DIR__).'/public/icons';
if (! is_dir($dir)) {
    mkdir($dir, 0755, true);
}
foreach (['fit90-192' => 192, 'fit90-512' => 512, 'maskable-512' => 512, 'apple-180' => 180] as $name => $size) {
    $src = imagecreatetruecolor(1024, 1024);
    imagefill($src, 0, 0, 0x09090B);
    $scale = str_starts_with($name, 'maskable') ? 0.78 : 1;
    foreach ([[236, 190, 880, 190, 848, 328, 390, 328, 365, 432, 680, 432, 648, 566, 332, 566, 270, 834, 86, 834], [752, 432, 934, 432, 840, 834, 658, 834]] as $polygon) {
        $points = array_map(fn ($v) => (int) round(512 + ($v - 512) * $scale), $polygon);
        imagefilledpolygon($src, $points, 0xBEF264);
    }
    $out = imagescale($src, $size, $size, IMG_BICUBIC_FIXED);
    imagepng($out, "$dir/$name-v1.png", 9);
}
