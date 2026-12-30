<?php

/**
 * Build light gallery previews for the catalog card artwork. The full-size artwork is never changed.
 * Run again after adding cards: php scripts/build-card-thumbnails.php
 */

declare(strict_types=1);

$source = dirname(__DIR__).'/public/images/card-templates';
$target = $source.'/thumbs';
$width = 640;
$built = 0;

if (! is_dir($target) && ! mkdir($target, 0755) && ! is_dir($target)) {
    fwrite(STDERR, "could not create {$target}\n");

    exit(1);
}

foreach (glob($source.'/*.jpg') ?: [] as $file) {
    $thumbnail = $target.'/'.basename($file, '.jpg').'.webp';

    if (is_file($thumbnail) && filemtime($thumbnail) >= filemtime($file)) {
        continue;
    }

    $image = imagecreatefromjpeg($file);

    if ($image === false) {
        fwrite(STDERR, 'could not read '.basename($file)."\n");

        continue;
    }

    if (imagesx($image) > $width) {
        $image = imagescale($image, $width, -1, IMG_BICUBIC);
    }

    imagewebp($image, $thumbnail, 78);
    $built++;
}

echo "Built {$built} previews.\n";
