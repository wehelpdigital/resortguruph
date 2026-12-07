<?php

namespace App\Console\Commands;

use App\Support\Img;
use Illuminate\Console\Command;

/**
 * Builds resized WebP copies of the photos in storage/app/public (rg-media,
 * rg-blocks) and the manifest App\Support\Img reads to print srcset, width and
 * height:
 *
 *   storage/app/public/rg-variants/640/rg-media/places/foo.webp
 *   storage/app/public/rg-variants/1280/rg-media/places/foo.webp
 *   database/data/image_variants.php   path => [width, height, bytes, [variant widths]]
 *
 *   php artisan rg:image-variants              # build what is missing or out of date
 *   php artisan rg:image-variants --dry-run    # count only
 *   php artisan rg:image-variants --prune      # also delete variants whose original is gone
 *   php artisan rg:image-variants --force      # rebuild every variant
 *
 * Rerunnable: an original whose byte size still matches the manifest keeps its
 * variants. Small photos are skipped: a 640 copy only for originals wider than
 * 800 px and heavier than 60 KB, a 1280 copy only for originals wider than
 * 1500 px, and a copy is dropped when it saves less than a fifth of the bytes.
 * The variants are committed with the media library and ship with each deploy.
 */
class ImageVariants extends Command
{
    protected $signature = 'rg:image-variants
        {--dir=* : Sub-directories of storage/app/public (default: rg-media, rg-blocks)}
        {--force : Rebuild every variant}
        {--prune : Delete variants whose original no longer exists}
        {--dry-run : Report what would be built without writing}';

    protected $description = 'Build resized WebP variants of the media library and the srcset manifest';

    private const QUALITY = [640 => 72, 1280 => 70];

    public function handle(): int
    {
        @ini_set('memory_limit', '1024M');
        if (!function_exists('imagewebp')) {
            $this->error('GD with WebP support is required.');
            return self::FAILURE;
        }
        $root = storage_path('app/public');
        $dirs = $this->option('dir') ?: ['rg-media', 'rg-blocks'];
        $dry = (bool) $this->option('dry-run');
        $force = (bool) $this->option('force');
        $old = Img::manifest();
        $manifest = $this->option('dir') ? $old : [];

        $stats = ['seen' => 0, 'built' => 0, 'kept' => 0, 'skipped_small' => 0, 'dropped' => 0, 'failed' => 0, 'bytes' => 0];
        $files = [];
        foreach ($dirs as $dir) {
            $dir = trim(str_replace('\\', '/', $dir), '/');
            if (!is_dir("$root/$dir")) { $this->warn("skip $dir: not a directory"); continue; }
            $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator("$root/$dir", \FilesystemIterator::SKIP_DOTS));
            foreach ($it as $f) {
                if (!$f->isFile() || !preg_match('~\.(jpe?g|png|webp)$~i', $f->getFilename())) continue;
                $files[] = ltrim(str_replace('\\', '/', substr($f->getPathname(), strlen($root))), '/');
            }
        }
        sort($files);
        $bar = $this->output->createProgressBar(count($files));
        foreach ($files as $rel) {
            $bar->advance();
            $stats['seen']++;
            $abs = "$root/$rel";
            $bytes = (int) filesize($abs);
            $prev = $old[$rel] ?? null;
            $same = $prev && (int) $prev[2] === $bytes;
            [$w, $h, $orient] = $same ? [(int) $prev[0], (int) $prev[1], 1] : $this->dims($abs);
            if (!$w || !$h) { $stats['failed']++; continue; }
            $want = [];
            if ($w > 800 && $bytes > 60 * 1024) $want[] = 640;
            if ($w > 1500) $want[] = 1280;
            if (!$want) { $stats['skipped_small']++; $manifest[$rel] = [$w, $h, $bytes, []]; continue; }

            $have = [];
            $img = null;
            foreach ($want as $tw) {
                $out = $root . '/' . Img::variantRel($rel, $tw);
                if (!$force && $same && in_array($tw, (array) $prev[3], true) && is_file($out)) { $have[] = $tw; $stats['kept']++; $stats['bytes'] += filesize($out); continue; }
                // a copy that was dropped before (too little saving) stays dropped while the original is unchanged
                if (!$force && $same && !in_array($tw, (array) $prev[3], true) && !empty($prev[4])) continue;
                if ($dry) { $have[] = $tw; $stats['built']++; continue; }
                if ($img === null) $img = $this->load($abs, $same ? $this->dims($abs)[2] : $orient);
                if (!$img) { $stats['failed']++; break; }
                $th = (int) round($h * $tw / $w);
                $dst = imagecreatetruecolor($tw, $th);
                imagealphablending($dst, false);
                imagesavealpha($dst, true);
                imagecopyresampled($dst, $img, 0, 0, 0, 0, $tw, $th, imagesx($img), imagesy($img));
                if (!is_dir(dirname($out))) mkdir(dirname($out), 0775, true);
                $ok = imagewebp($dst, $out, self::QUALITY[$tw]);
                imagedestroy($dst);
                clearstatcache(true, $out);
                if (!$ok || !is_file($out)) { $stats['failed']++; continue; }
                $vb = filesize($out);
                if ($vb > $bytes * 0.8) { @unlink($out); $stats['dropped']++; continue; }
                $have[] = $tw;
                $stats['built']++;
                $stats['bytes'] += $vb;
            }
            if ($img) imagedestroy($img);
            // [w, h, bytes, variant widths, 1 = some wanted copy was dropped for saving too little]
            $manifest[$rel] = [$w, $h, $bytes, $have] + (count($have) < count($want) ? [4 => 1] : []);
        }
        $bar->finish();
        $this->newLine();

        if ($this->option('prune') && !$dry) {
            $pruned = 0;
            $vroot = $root . '/' . Img::DIR;
            if (is_dir($vroot)) {
                $keep = [];
                foreach ($manifest as $rel => $m) foreach ((array) $m[3] as $tw) $keep[str_replace('\\', '/', $root . '/' . Img::variantRel($rel, $tw))] = true;
                foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($vroot, \FilesystemIterator::SKIP_DOTS)) as $f) {
                    $p = str_replace('\\', '/', $f->getPathname());
                    if (!isset($keep[$p])) { @unlink($p); $pruned++; }
                }
            }
            $this->line("pruned $pruned stale variants");
        }

        if (!$dry) {
            ksort($manifest);
            $php = "<?php\n\n// Built by `php artisan rg:image-variants`; read by App\\Support\\Img. Do not edit by hand.\n"
                . "// path under storage/app/public => [width, height, bytes, [WebP variant widths], dropped flag]\n"
                . 'return ' . $this->export($manifest) . ";\n";
            file_put_contents(database_path(Img::MANIFEST), $php);
        }
        $this->table(['seen', 'built', 'kept', 'skipped (small)', 'dropped (little saving)', 'failed', 'variant MB'], [[
            $stats['seen'], $stats['built'], $stats['kept'], $stats['skipped_small'], $stats['dropped'], $stats['failed'], round($stats['bytes'] / 1048576, 1),
        ]]);
        return self::SUCCESS;
    }

    /** [width, height, exif orientation] as the browser shows it (90 degree turns swap the sides). */
    private function dims(string $abs): array
    {
        $i = @getimagesize($abs);
        if (!$i) return [0, 0, 1];
        $o = 1;
        if (($i[2] ?? 0) === IMAGETYPE_JPEG && function_exists('exif_read_data')) {
            $e = @exif_read_data($abs, 'IFD0');
            $o = (int) ($e['Orientation'] ?? 1);
        }
        return in_array($o, [5, 6, 7, 8], true) ? [(int) $i[1], (int) $i[0], $o] : [(int) $i[0], (int) $i[1], $o];
    }

    private function load(string $abs, int $orient)
    {
        $type = @getimagesize($abs)[2] ?? 0;
        $img = match ($type) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg($abs),
            IMAGETYPE_PNG => @imagecreatefrompng($abs),
            IMAGETYPE_WEBP => @imagecreatefromwebp($abs),
            default => false,
        };
        if (!$img) return null;
        if (!imageistruecolor($img)) imagepalettetotruecolor($img);
        // apply the EXIF turn the browser applies to the original
        $img = match ($orient) {
            3 => imagerotate($img, 180, 0),
            6 => imagerotate($img, -90, 0),
            8 => imagerotate($img, 90, 0),
            default => $img,
        };
        if (in_array($orient, [2, 4, 5, 7], true)) {
            if ($orient === 5) $img = imagerotate($img, -90, 0);
            if ($orient === 7) $img = imagerotate($img, 90, 0);
            imageflip($img, $orient === 4 ? IMG_FLIP_VERTICAL : IMG_FLIP_HORIZONTAL);
        }
        return $img;
    }

    private function export(array $m): string
    {
        $out = "[\n";
        foreach ($m as $k => $v) {
            $out .= '    ' . var_export((string) $k, true) . ' => [' . (int) $v[0] . ', ' . (int) $v[1] . ', ' . (int) $v[2] . ', [' . implode(', ', array_map('intval', (array) $v[3])) . ']' . (!empty($v[4]) ? ', 1' : '') . "],\n";
        }
        return $out . ']';
    }
}
