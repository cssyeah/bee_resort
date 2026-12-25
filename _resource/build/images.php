<?php

/** Unsplash links => files of images/bee-resort/ (images.json, written by images.py). Works on plain text, HTML and JSON. */
function localImages(string $text): string
{
    static $map = null;
    $map ??= json_decode(file_get_contents(__DIR__ . '/images.json'), true);

    return preg_replace_callback('~https:(\\\\?/)\\\\?/images\.unsplash\.com\\\\?/(photo-[\w-]+)\?([^"\'\\\\\s<>)]*)~', static function ($m) use ($map) {
        $width = preg_match('/w=(\d+)/', $m[3], $w) ? (int) $w[1] : 1800;
        $file  = $map[$m[2]][$width <= 600 ? '600' : ($width <= 1000 ? '1000' : '1800')] ?? null;

        return $file === null ? $m[0] : str_replace('/', $m[1], $file);
    }, $text);
}
