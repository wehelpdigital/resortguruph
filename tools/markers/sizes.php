<?php
/**
 * Sizes of the marker photos (after photos.php): the photo at most WIDTH wide (re-encoded only when
 * wider), and a THUMB-wide copy in rg-media/markers/thumbs/ for the lists, where a 60 px square
 * should not cost a full photo. Idempotent.
 *
 *   php tools/markers/sizes.php
 */
const WIDTH = 720;
const THUMB = 200;

$dir = __DIR__ . '/../../storage/app/public/rg-media/markers';
@mkdir("$dir/thumbs", 0775, true);
$resized = $thumbs = 0;
foreach (glob("$dir/*.jpg") as $f) {
    if (filemtime($f) > time() - 30) continue; // photos.php may still be writing it
    [$w, $h] = @getimagesize($f) ?: [0, 0];
    if (!$w) { fwrite(STDERR, "unreadable: $f\n"); continue; }
    $t = "$dir/thumbs/" . basename($f);
    if ($w > WIDTH) {
        $im = imagecreatefromjpeg($f);
        $nh = (int) round($h * WIDTH / $w);
        $out = imagecreatetruecolor(WIDTH, $nh);
        imagecopyresampled($out, $im, 0, 0, 0, 0, WIDTH, $nh, $w, $h);
        imagejpeg($out, $f, 70);
        imagedestroy($im); imagedestroy($out);
        [$w, $h] = [WIDTH, $nh];
        $resized++;
        @unlink($t);
    }
    if (!is_file($t)) {
        $im = imagecreatefromjpeg($f);
        $nw = min(THUMB, $w);
        $nh = (int) round($h * $nw / $w);
        $out = imagecreatetruecolor($nw, $nh);
        imagecopyresampled($out, $im, 0, 0, 0, 0, $nw, $nh, $w, $h);
        imagejpeg($out, $t, 70);
        imagedestroy($im); imagedestroy($out);
        $thumbs++;
    }
}
echo "$resized resized to " . WIDTH . " px, $thumbs thumbnails\n";
