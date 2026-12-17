<?php

/*
| Makes the logo files from the brand artwork, with PHP's GD (no extra packages):
|
|   docker compose exec -u www-data app php scripts/brand-assets.php
|
| Source (kept as is): resources/images/brand/gooditems-sign.png, 3780×1890, a cream
| board with a yellow border and four red rivets, "Gooditems" and a tagline, on kraft.
| Output, in resources/images/brand/generated/ (committed, imported through Vite):
|
|   logo-44[.png|@2x.png|.webp|@2x.webp]  storefront header: the board with the word
|                                         only, 44px tall
|   logo-32[…]                            dashboards and narrow places, 32px tall
|   sign-98[…]                            the full sign, for the footer, 98px tall
|   gooditems-social.png                  1200×630 sharing image, the sign on kraft
|
| Nothing is redrawn. The compact board is put together from the original's own
| corners, border edges and word, with the tagline and rivets left out (at 44px they
| would be specks). The kraft around the rounded corners becomes transparent, so the
| board sits on the tarp blue.
*/

const SOURCE = __DIR__.'/../resources/images/brand/gooditems-sign.png';
const OUT = __DIR__.'/../resources/images/brand/generated';

// Measured on the source (see the board's edge colours).
const BOARD = ['x' => 124, 'y' => 172, 'w' => 3532, 'h' => 1546]; // outer edge of the yellow border
const WORD = ['x' => 690, 'y' => 624, 'w' => 2404, 'h' => 468];    // "Gooditems" with a few px of cream
const KRAFT = [0xC9, 0xA3, 0x6B];
const YELLOW = [0xF2, 0xC2, 0x30];
const CORNER = 90;  // corner patch: the rounded border, clear of the rivets
const BAND = 24;    // how far in from the edge kraft can show (outside the rounded corners)

if (! is_dir(OUT)) {
    mkdir(OUT, 0775, true);
}

$source = imagecreatefrompng(SOURCE) ?: exit("Can't read the source.\n");

// 1. The board, cropped tight, with the kraft outside the rounded border made transparent.
$board = canvas(BOARD['w'], BOARD['h']);
imagecopy($board, $source, 0, 0, BOARD['x'], BOARD['y'], BOARD['w'], BOARD['h']);
clearKraft($board);

// 2. The compact board: corners, border edges and the word, at the source's scale.
$padX = 175;
$padY = 120;
$edge = 16; // border plus its soft inner edge
$cw = WORD['w'] + 2 * ($edge + $padX);
$ch = WORD['h'] + 2 * ($edge + $padY);
$compact = canvas($cw, $ch);
$cream = imagecolorallocatealpha($compact, 0xFF, 0xFB, 0xE8, 0);
imagefilledrectangle($compact, 0, 0, $cw - 1, $ch - 1, $cream);

$bw = BOARD['w'];
$bh = BOARD['h'];
$midX = intdiv($bw, 2);
$midY = 600; // a row clear of the rivets and text, for the side edges
// Edges: one clean slice of the border, repeated.
for ($x = CORNER; $x < $cw - CORNER; $x++) {
    imagecopy($compact, $board, $x, 0, $midX, 0, 1, CORNER);                   // top
    imagecopy($compact, $board, $x, $ch - CORNER, $midX, $bh - CORNER, 1, CORNER); // bottom
}
for ($y = CORNER; $y < $ch - CORNER; $y++) {
    imagecopy($compact, $board, 0, $y, 0, $midY, CORNER, 1);                   // left
    imagecopy($compact, $board, $cw - CORNER, $y, $bw - CORNER, $midY, CORNER, 1); // right
}
// Corners.
imagecopy($compact, $board, 0, 0, 0, 0, CORNER, CORNER);
imagecopy($compact, $board, $cw - CORNER, 0, $bw - CORNER, 0, CORNER, CORNER);
imagecopy($compact, $board, 0, $ch - CORNER, 0, $bh - CORNER, CORNER, CORNER);
imagecopy($compact, $board, $cw - CORNER, $ch - CORNER, $bw - CORNER, $bh - CORNER, CORNER, CORNER);
// The word.
imagecopy($compact, $source, $edge + $padX, $edge + $padY, WORD['x'], WORD['y'], WORD['w'], WORD['h']);

// 3. Sizes, 1x and 2x, PNG and WebP.
$sizes = [];
foreach ([['logo', $compact, 44], ['logo', $compact, 32], ['sign', $board, 98]] as [$name, $image, $height]) {
    // The 2x file is exactly twice the 1x one, so both line up with width/height.
    $width = (int) round(imagesx($image) * $height / imagesy($image));
    foreach ([1, 2] as $scale) {
        $h = $height * $scale;
        $w = $width * $scale;
        $small = resize($image, $w, $h);
        $base = OUT."/{$name}-{$height}".($scale === 2 ? '@2x' : '');
        imagepng($small, "{$base}.png", 9);
        imagewebp($small, "{$base}.webp", 90);
        $sizes[] = sprintf('%s-%d%s: %d×%d', $name, $height, $scale === 2 ? '@2x' : '', $w, $h);
    }
}

// 4. The sharing image: the full sign centred on kraft.
$social = imagecreatetruecolor(1200, 630);
imagefilledrectangle($social, 0, 0, 1199, 629, imagecolorallocate($social, ...KRAFT));
$sw = 1040;
$sh = (int) round($bh * $sw / $bw);
$sign = resize($board, $sw, $sh);
imagealphablending($social, true);
imagecopy($social, $sign, intdiv(1200 - $sw, 2), intdiv(630 - $sh, 2), 0, 0, $sw, $sh);
imagepng($social, OUT.'/gooditems-social.png', 9);
$sizes[] = 'gooditems-social: 1200×630';

echo implode("\n", $sizes), "\n";

function canvas(int $w, int $h): GdImage
{
    $image = imagecreatetruecolor($w, $h);
    imagealphablending($image, false);
    imagesavealpha($image, true);
    imagefill($image, 0, 0, imagecolorallocatealpha($image, ...[...YELLOW, 127]));

    return $image;
}

function resize(GdImage $image, int $w, int $h): GdImage
{
    $small = canvas($w, $h);
    imagecopyresampled($small, $image, 0, 0, 0, 0, $w, $h, imagesx($image), imagesy($image));

    return $small;
}

/**
 * Near the edges, a pixel that is a mix of kraft and the yellow border becomes the
 * border's yellow with the matching transparency; pure kraft becomes clear. Pixels
 * that aren't such a mix (cream, red) are left alone.
 */
function clearKraft(GdImage $image): void
{
    $w = imagesx($image);
    $h = imagesy($image);
    $d = [YELLOW[0] - KRAFT[0], YELLOW[1] - KRAFT[1], YELLOW[2] - KRAFT[2]];
    $len2 = $d[0] ** 2 + $d[1] ** 2 + $d[2] ** 2;

    for ($y = 0; $y < $h; $y++) {
        for ($x = 0; $x < $w; $x++) {
            if (min($x, $y, $w - 1 - $x, $h - 1 - $y) >= BAND) {
                $x = max($x, $w - BAND - 1);

                continue;
            }
            $c = imagecolorat($image, $x, $y);
            $p = [($c >> 16) & 255, ($c >> 8) & 255, $c & 255];
            $v = [$p[0] - KRAFT[0], $p[1] - KRAFT[1], $p[2] - KRAFT[2]];
            $t = max(0, min(1, ($v[0] * $d[0] + $v[1] * $d[1] + $v[2] * $d[2]) / $len2));
            $off = sqrt(($v[0] - $t * $d[0]) ** 2 + ($v[1] - $t * $d[1]) ** 2 + ($v[2] - $t * $d[2]) ** 2);
            if ($off > 20) {
                continue; // not on the kraft–yellow line: part of the board
            }
            $alpha = (int) round(127 * (1 - $t));
            imagesetpixel($image, $x, $y, imagecolorallocatealpha($image, YELLOW[0], YELLOW[1], YELLOW[2], $alpha));
        }
    }
}
