<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * A YouTube video of a business profile (rg_business_videos, live-only), added by its owner as a link.
 * Shown on the business page as a local thumbnail; the youtube-nocookie player loads only on play.
 */
class RgBusinessVideo extends Model
{
    protected $table = 'rg_business_videos';

    protected $guarded = ['id'];

    protected $casts = ['vertical' => 'boolean', 'sort_order' => 'integer'];

    /**
     * The video id (and whether it is a Short) from a YouTube link: watch?v=, youtu.be/, shorts/, embed/,
     * live/, m. and music. hosts, or a bare 11-character id. Null when it is not a YouTube video link.
     *
     * @return array{0: string, 1: bool}|null
     */
    public static function parse(?string $link): ?array
    {
        $s = trim((string) $link);
        if ($s === '') return null;
        if (preg_match('~^[A-Za-z0-9_-]{11}$~', $s)) return [$s, false];
        if (!preg_match('~^https?://~i', $s)) $s = 'https://' . ltrim($s, '/');
        $host = strtolower((string) parse_url($s, PHP_URL_HOST));
        $path = (string) parse_url($s, PHP_URL_PATH);
        parse_str((string) parse_url($s, PHP_URL_QUERY), $q);
        $id = null;
        $vertical = false;
        if (preg_match('~(^|\.)youtu\.be$~', $host)) {
            $id = trim($path, '/');
        } elseif (preg_match('~(^|\.)(youtube\.com|youtube-nocookie\.com)$~', $host)) {
            if (preg_match('~^/(shorts|embed|live|v|e)/([^/?#]+)~', $path, $m)) {
                $id = $m[2];
                $vertical = $m[1] === 'shorts';
            } elseif (isset($q['v']) && is_string($q['v'])) {
                $id = $q['v'];
            }
        }
        return $id !== null && preg_match('~^[A-Za-z0-9_-]{11}$~', $id) ? [$id, $vertical] : null;
    }

    public function watchUrl(): string
    {
        return $this->vertical ? 'https://www.youtube.com/shorts/' . $this->video_id : 'https://www.youtube.com/watch?v=' . $this->video_id;
    }

    public function embedUrl(): string
    {
        return 'https://www.youtube-nocookie.com/embed/' . $this->video_id . '?autoplay=1&rel=0';
    }

    public function thumbUrl(): ?string
    {
        return RgBusiness::mediaUrl($this->thumb_path);
    }

    /** The owner's title, else YouTube's, else a plain one. */
    public function label(string $business = ''): string
    {
        return trim((string) $this->title) ?: ($business !== '' ? 'Video of ' . $business : 'Video');
    }
}
