<?php

declare(strict_types=1);

/**
 * Build the demo media set shipped in assets/demo/.
 *
 * Everything here is generated, never downloaded: black-and-white compositions
 * drawn with GD, a hand-written PDF, and two short silent clips encoded with
 * ffmpeg. The output is what the installer copies into storage/uploads/ so a
 * fresh install has a media library with one file of every supported type, and
 * what the panel demo serves as its sample images.
 *
 *     php tools/build-demo-media.php
 *
 * Requirements: GD with jpeg/png/webp/gif support, and ffmpeg on the PATH.
 * The generated files are committed; re-run only when changing the artwork.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

const DEMO_DIR = __DIR__ . '/../assets/demo';

if (!extension_loaded('gd')) {
    fwrite(STDERR, "GD is required to build the demo images.\n");
    exit(1);
}

if (!is_dir(DEMO_DIR) && !mkdir(DEMO_DIR, 0755, true) && !is_dir(DEMO_DIR)) {
    fwrite(STDERR, "Unable to create " . DEMO_DIR . "\n");
    exit(1);
}

/** A soft monochrome "photograph": gradient ground, light shapes, vignette. */
function demo_canvas(int $width, int $height, int $variant): \GdImage
{
    $image = imagecreatetruecolor($width, $height);
    if (!$image instanceof \GdImage) {
        throw new RuntimeException('Unable to create the canvas.');
    }

    $blend = static fn (int $value, int $alpha): int => imagecolorallocatealpha($image, $value, $value, $value, max(0, min(127, $alpha)));

    /* Vertical ground gradient — every composition starts on a lit backdrop. */
    $top = [232, 206, 246, 220][$variant % 4];
    $bottom = [88, 96, 176, 74][$variant % 4];
    for ($y = 0; $y < $height; $y++) {
        $t = $y / max(1, $height - 1);
        $value = (int) round($top * (1 - $t) + $bottom * $t);
        imageline($image, 0, $y, $width, $y, imagecolorallocate($image, $value, $value, $value));
    }

    if ($variant === 0) {
        /* Studio: a window floods the left, a stool stands in the pool of light. */
        for ($step = 18; $step >= 1; $step--) {
            $insetX = (int) ($width * 0.04) + $step * 3;
            $insetY = (int) ($height * 0.06) + $step * 2;
            imagefilledrectangle(
                $image,
                $insetX,
                $insetY,
                (int) ($width * 0.42) - $step * 2,
                (int) ($height * 0.66) - $step,
                $blend(255, 96 + $step * 2)
            );
        }
        $horizon = (int) ($height * 0.66);
        imagefilledrectangle($image, 0, $horizon, $width, $height, $blend(58, 26));
        /* Stool: seat, legs, shadow. */
        $seatX = (int) ($width * 0.56);
        $seatY = (int) ($height * 0.62);
        imagefilledellipse($image, $seatX, $seatY, (int) ($width * 0.19), (int) ($height * 0.06), $blend(28, 12));
        imagefilledrectangle($image, $seatX - (int) ($width * 0.07), $seatY, $seatX - (int) ($width * 0.05), (int) ($height * 0.93), $blend(24, 8));
        imagefilledrectangle($image, $seatX + (int) ($width * 0.05), $seatY, $seatX + (int) ($width * 0.07), (int) ($height * 0.93), $blend(24, 8));
        imagefilledrectangle($image, $seatX - (int) ($width * 0.09), $seatY - (int) ($height * 0.02), $seatX + (int) ($width * 0.09), $seatY, $blend(38, 6));
        imagefilledellipse($image, $seatX, (int) ($height * 0.99), (int) ($width * 0.42), (int) ($height * 0.14), $blend(20, 66));
    } elseif ($variant === 1) {
        /* Portrait: head and shoulders, lit from the left, rim on the right. */
        $cx = (int) ($width * 0.5);
        for ($step = 14; $step >= 1; $step--) {
            imagefilledellipse($image, $cx, (int) ($height * 0.36), $step * (int) ($width * 0.055), $step * (int) ($width * 0.055), $blend(250, 116 - $step * 4));
        }
        /* Shoulders. */
        imagefilledellipse($image, $cx, (int) ($height * 0.98), (int) ($width * 1.15), (int) ($height * 0.62), $blend(26, 4));
        /* Head: base, shadow side, rim light. */
        $headW = (int) ($width * 0.42);
        $headH = (int) ($width * 0.54);
        $headY = (int) ($height * 0.34);
        imagefilledellipse($image, $cx, $headY, $headW, $headH, $blend(214, 6));
        imagefilledellipse($image, $cx + (int) ($headW * 0.13), $headY, $headW, $headH, $blend(96, 74));
        for ($rim = 0; $rim < 7; $rim++) {
            imagesetthickness($image, 2);
            imagearc($image, $cx - 2, $headY, $headW + $rim * 2, $headH + $rim * 2, 150, 250, $blend(252, 104 - $rim * 10));
        }
        imagesetthickness($image, 1);
        /* Neck shadow. */
        imagefilledrectangle($image, $cx - (int) ($headW * 0.14), $headY + (int) ($headH * 0.34), $cx + (int) ($headW * 0.14), (int) ($height * 0.8), $blend(58, 58));
    } elseif ($variant === 2) {
        /* Contact sheet: paper, twelve frames, a grease-pencil mark. */
        imagefilledrectangle($image, 0, 0, $width, $height, $blend(246, 0));
        $cols = 3;
        $rows = 4;
        $pad = (int) ($width * 0.035);
        $gap = (int) ($width * 0.018);
        $cellW = (int) (($width - $pad * 2 - $gap * ($cols - 1)) / $cols);
        $cellH = (int) (($height - $pad * 2 - $gap * ($rows - 1)) / $rows);
        for ($row = 0; $row < $rows; $row++) {
            for ($col = 0; $col < $cols; $col++) {
                $x = $pad + $col * ($cellW + $gap);
                $y = $pad + $row * ($cellH + $gap);
                $seed = $row * $cols + $col;
                for ($line = 0; $line < $cellH; $line++) {
                    $t = $line / max(1, $cellH - 1);
                    $value = (int) round((150 - $seed * 6) * (1 - $t) + (44 + $seed * 4) * $t);
                    imageline($image, $x, $y + $line, $x + $cellW, $y + $line, imagecolorallocate($image, $value, $value, $value));
                }
                /* A highlight so each frame has a subject. */
                imagefilledellipse($image, $x + (int) ($cellW * (0.3 + ($seed % 3) * 0.2)), $y + (int) ($cellH * 0.38), (int) ($cellW * 0.42), (int) ($cellH * 0.5), $blend(238, 96));
                imagerectangle($image, $x, $y, $x + $cellW, $y + $cellH, $blend(210, 0));
                imagestring($image, 3, $x + 6, $y + 4, str_pad((string) ($seed + 1), 2, '0', STR_PAD_LEFT), $blend(255, 30));
            }
        }
        /* Grease-pencil frame on the seventh shot. */
        $row = 2;
        $col = 0;
        $x = $pad + $col * ($cellW + $gap);
        $y = $pad + $row * ($cellH + $gap);
        imagesetthickness($image, 4);
        imagerectangle($image, $x - 5, $y - 5, $x + $cellW + 5, $y + $cellH + 5, $blend(52, 20));
        imagesetthickness($image, 1);
    } else {
        /* Archives: three boxes on a shelf, light falling from the top right. */
        imagefilledrectangle($image, 0, (int) ($height * 0.7), $width, $height, $blend(46, 10));
        $boxes = [
            [(int) ($width * 0.12), (int) ($height * 0.46), (int) ($width * 0.38)],
            [(int) ($width * 0.40), (int) ($height * 0.36), (int) ($width * 0.34)],
            [(int) ($width * 0.68), (int) ($height * 0.52), (int) ($width * 0.26)],
        ];
        foreach ($boxes as $index => [$x, $y, $w]) {
            $h = (int) ($height * 0.24);
            $depth = (int) ($width * 0.022);
            /* Front face. */
            $front = [200 - $index * 22, 236 - $index * 20, 66];
            imagefilledrectangle($image, $x, $y, $x + $w, $y + $h, $blend($front[0], $front[2]));
            /* Top face, lighter: a parallelogram. */
            imagefilledpolygon($image, [
                $x, $y,
                $x + $depth, $y - $depth,
                $x + $w + $depth, $y - $depth,
                $x + $w, $y,
            ], $blend($front[1], 52));
            /* Side face, darker. */
            imagefilledpolygon($image, [
                $x + $w, $y,
                $x + $w + $depth, $y - $depth,
                $x + $w + $depth, $y + $h - $depth,
                $x + $w, $y + $h,
            ], $blend($front[0] - 120, 78));
            /* Label strip. */
            imagefilledrectangle($image, $x + (int) ($w * 0.12), $y + (int) ($h * 0.34), $x + (int) ($w * 0.62), $y + (int) ($h * 0.5), $blend(250, 84));
            imagerectangle($image, $x, $y, $x + $w, $y + $h, $blend(20, 96));
        }
        /* Long shadow on the shelf. */
        imagefilledellipse($image, (int) ($width * 0.5), (int) ($height * 0.74), (int) ($width * 0.86), (int) ($height * 0.1), $blend(16, 90));
    }

    /* Vignette: darker corners, drawn in bands so it stays cheap. */
    $edge = min($width, $height);
    for ($i = 0; $i < 70; $i++) {
        $alpha = 112 - (int) ($i * 1.7);
        if ($alpha <= 0) {
            continue;
        }
        $inset = (int) ($i * $edge / 260);
        imagerectangle($image, $inset, $inset, $width - 1 - $inset, $height - 1 - $inset, $blend(10, $alpha));
    }

    /* Grain: sparse single pixels, then a light blur to melt them together. */
    $density = (int) ($width * $height / 700);
    for ($i = 0; $i < $density; $i++) {
        $x = random_int(0, $width - 1);
        $y = random_int(0, $height - 1);
        $value = random_int(0, 1) === 1 ? 255 : 0;
        imagesetpixel($image, $x, $y, $blend($value, 104));
    }

    imagefilter($image, IMG_FILTER_GAUSSIAN_BLUR);
    imagefilter($image, IMG_FILTER_BRIGHTNESS, $variant === 1 ? 6 : 0);
    imagefilter($image, IMG_FILTER_CONTRAST, -12);
    imagefilter($image, IMG_FILTER_GRAYSCALE);

    return $image;
}

/** @return array<string, array{file: string, mime: string, width: int, height: int, alt: string}> */
function demo_images(): array
{
    return [
        'studio' => ['file' => 'studio-lumiere-du-matin.jpg', 'mime' => 'image/jpeg', 'width' => 1600, 'height' => 900, 'alt' => 'Studio, lumière du matin'],
        'portrait' => ['file' => 'portrait-augustine.png', 'mime' => 'image/png', 'width' => 900, 'height' => 1200, 'alt' => 'Portrait d’Augustine'],
        'planches' => ['file' => 'planches-contact-serie-7.webp', 'mime' => 'image/webp', 'width' => 1500, 'height' => 1000, 'alt' => 'Planches contact, série 7'],
        'archive' => ['file' => 'archives-boites-1962.gif', 'mime' => 'image/gif', 'width' => 1200, 'height' => 800, 'alt' => 'Archives, boîtes de 1962'],
    ];
}

$images = demo_images();

foreach ($images as $variant => $definition) {
    $image = demo_canvas($definition['width'], $definition['height'], array_search($variant, array_keys($images), true) ?: 0);
    $path = DEMO_DIR . '/' . $definition['file'];

    $ok = match ($definition['mime']) {
        'image/jpeg' => imagejpeg($image, $path, 86),
        'image/png' => imagepng($image, $path, 8),
        'image/webp' => imagewebp($image, $path, 84),
        'image/gif' => imagegif($image, $path),
        default => false,
    };
    imagedestroy($image);

    if ($ok !== true) {
        fwrite(STDERR, 'Unable to write ' . $path . PHP_EOL);
        exit(1);
    }
    echo 'image  : ', $definition['file'], ' (', demo_size(filesize($path)), ')', PHP_EOL;
}

/* ------------------------------------------------------------------- PDF */

function demo_pdf(): string
{
    $lines = [
        'Northfield Studio',
        'Dossier de presse - demonstration',
        '',
        'Ce document est genere pour la bibliotheque de medias',
        'de Fortress CMS. Il ne contient aucune donnee reelle.',
        '',
        'Serie 7 - planches contact',
        'Photographies : Camille Roux',
        'Studio : Lyon, 14 rue des Archives',
        '',
        'Fichiers de demonstration :',
        '- studio-lumiere-du-matin.jpg',
        '- portrait-augustine.png',
        '- planches-contact-serie-7.webp',
        '- archives-boites-1962.gif',
        '',
        'Fortress CMS - 213',
    ];

    $content = "BT\n/F1 18 Tf\n72 760 Td\n24 TL\n";
    foreach ($lines as $index => $line) {
        $escaped = str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $line);
        $content .= '/F1 ' . ($index === 0 ? 18 : 11) . ' Tf\n(' . $escaped . ") Tj\nT*\n";
    }
    $content .= "ET\n";

    $objects = [];
    $objects[] = '<< /Type /Catalog /Pages 2 0 R >>';
    $objects[] = '<< /Type /Pages /Kids [3 0 R] /Count 1 >>';
    $objects[] = '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 5 0 R >> >> /Contents 4 0 R >>';
    $objects[] = "<< /Length " . strlen($content) . " >>\nstream\n" . $content . "endstream";
    $objects[] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>';

    $pdf = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
    $offsets = [];
    foreach ($objects as $index => $object) {
        $offsets[] = strlen($pdf);
        $pdf .= ($index + 1) . " 0 obj\n" . $object . "\nendobj\n";
    }

    $xref = strlen($pdf);
    $pdf .= 'xref\n0 ' . (count($objects) + 1) . "\n0000000000 65535 f \n";
    foreach ($offsets as $offset) {
        $pdf .= sprintf('%010d 00000 n ', $offset) . "\n";
    }
    $pdf .= 'trailer << /Size ' . (count($objects) + 1) . ' /Root 1 0 R >>' . "\nstartxref\n" . $xref . "\n%%EOF\n";

    return $pdf;
}

$pdfPath = DEMO_DIR . '/dossier-presse.pdf';
if (file_put_contents($pdfPath, demo_pdf()) === false) {
    fwrite(STDERR, 'Unable to write the PDF.' . PHP_EOL);
    exit(1);
}
echo 'pdf    : dossier-presse.pdf (', demo_size(filesize($pdfPath)), ')', PHP_EOL;

/* ---------------------------------------------------------------- video */

$ffmpeg = '';
foreach (['ffmpeg'] as $candidate) {
    $which = @shell_exec('where ' . $candidate . ' 2>NUL');
    if (is_string($which) && trim($which) !== '') {
        $ffmpeg = trim(strtok(trim($which), "\r\n"));
        break;
    }
}

if ($ffmpeg === '') {
    echo 'video  : skipped (ffmpeg not found on PATH)', PHP_EOL;
    exit(0);
}

$poster = DEMO_DIR . '/studio-lumiere-du-matin.jpg';
$jobs = [
    'serie-7.mp4' => '-c:v libx264 -pix_fmt yuv420p -crf 28 -preset medium -movflags +faststart',
    'serie-7.webm' => '-c:v libvpx -b:v 320k -crf 32 -an',
];

foreach ($jobs as $file => $codec) {
    $target = DEMO_DIR . '/' . $file;
    $command = escapeshellarg($ffmpeg)
        . ' -hide_banner -loglevel error -y -loop 1 -i ' . escapeshellarg($poster)
        . ' -t 3 -r 25 -vf ' . escapeshellarg('scale=640:-2,format=yuv420p')
        . ' ' . $codec . ' ' . escapeshellarg($target) . ' 2>&1';

    exec($command, $output, $status);
    if ($status !== 0 || !is_file($target)) {
        fwrite(STDERR, 'ffmpeg failed for ' . $file . ': ' . implode(' ', $output) . PHP_EOL);
        exit(1);
    }
    echo 'video  : ', $file, ' (', demo_size(filesize($target)), ')', PHP_EOL;
}

function demo_size(int $bytes): string
{
    return $bytes >= 1024 * 1024
        ? number_format($bytes / 1048576, 1) . ' MB'
        : number_format($bytes / 1024, 0) . ' KB';
}
