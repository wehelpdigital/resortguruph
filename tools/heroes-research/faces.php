<?php
/**
 * Small square faces of the heroes for the History menu's hero list: each page's `portrait` cropped to
 * a square (the top fifth of a tall picture, the middle of a wide one, as the menu's object-position
 * did) and saved SIZE px wide as storage/app/public/rg-media/heroes/faces/{slug}.jpg, a few KB each
 * instead of the full portrait. Heroes::face() uses the file when it is there, else the portrait.
 * BOXES holds a hand-set crop for pictures where the face is small. Look at the faces after a run.
 * Rerun after a portrait changes (it rewrites only faces older than their portrait, or all with --all).
 *
 *   php tools/heroes-research/faces.php [--all] [slug ...]
 */
require __DIR__ . '/../../vendor/autoload.php';
$app = require __DIR__ . '/../../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

const SIZE = 96;
const TOP = 0.2;
// pictures where the default crop leaves the face small (seated, standing, framed): the face's centre as
// a share of the width and height, and the square's side as a share of the width, set by eye
const BOXES = [
    'apolinario-mabini' => [0.575, 0.255, 0.43],
    'gregorio-del-pilar' => [0.515, 0.185, 0.34],
    'melchora-aquino' => [0.525, 0.21, 0.42],
    'emilio-jacinto' => [0.5, 0.43, 0.68],
    'graciano-lopez-jaena' => [0.5, 0.44, 0.62],
];

$args = array_slice($argv, 1);
$all = in_array('--all', $args, true);
$only = array_values(array_filter($args, fn ($a) => !str_starts_with($a, '--')));
$root = storage_path('app/public');
$dir = $root . '/rg-media/heroes/faces';
if (!is_dir($dir)) mkdir($dir, 0775, true);

$made = 0;
foreach (\App\Services\Heroes::pages() as $slug => $p) {
    if ($only && !in_array($slug, $only, true)) continue;
    $src = (string) ($p['portrait']['src'] ?? '');
    if (!str_starts_with($src, '/storage/')) { echo "$slug: no portrait\n"; continue; }
    $from = $root . '/' . rawurldecode(substr($src, strlen('/storage/')));
    if (!is_file($from)) { echo "$slug: missing $src\n"; continue; }
    $to = $dir . '/' . $slug . '.jpg';
    if (!$all && is_file($to) && filemtime($to) >= filemtime($from)) continue;

    $im = @imagecreatefromstring((string) file_get_contents($from));
    if (!$im) { echo "$slug: cannot read $src\n"; continue; }
    $w = imagesx($im);
    $h = imagesy($im);
    if (isset(BOXES[$slug])) {
        [$cx, $cy, $f] = BOXES[$slug];
        $side = (int) round(min($w * $f, $w, $h));
        $x = (int) max(0, min($w - $side, round($w * $cx - $side / 2)));
        $y = (int) max(0, min($h - $side, round($h * $cy - $side / 2)));
    } else {
        $side = min($w, $h);
        $x = (int) round(($w - $side) / 2);
        $y = (int) round(($h - $side) * TOP);
    }
    $face = imagecreatetruecolor(SIZE, SIZE);
    imagefill($face, 0, 0, imagecolorallocate($face, 255, 255, 255));
    imagecopyresampled($face, $im, 0, 0, $x, $y, SIZE, SIZE, $side, $side);
    imageinterlace($face, true);
    imagejpeg($face, $to, 82);
    imagedestroy($im);
    imagedestroy($face);
    $made++;
    echo "$slug: faces/$slug.jpg, " . filesize($to) . " bytes\n";
}
echo "$made written\n";
