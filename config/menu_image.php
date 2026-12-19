<?php

function menuImageFile($filename, $category = '')
{
    $filename = basename((string) $filename);
    $imagePath = __DIR__ . '/../assets/img/' . $filename;

    if ($filename !== '' && is_file($imagePath)) {
        return $filename;
    }

    if (
        stripos($filename, 'burger') !== false
        || strtolower((string) $category) === 'makanan'
    ) {
        return 'burger.jpeg';
    }

    return 'no-image.svg';
}

