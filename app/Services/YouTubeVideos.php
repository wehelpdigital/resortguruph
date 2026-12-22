<?php

namespace App\Services;

use App\Support\BusinessMedia;
use Illuminate\Support\Facades\Http;

/**
 * What YouTube says about a video a business owner pastes (Dashboard > My businesses > Photos and videos):
 * its title and channel from the public oEmbed endpoint, which also answers whether the video can be played
 * on other sites (private, removed and embedding-off videos cannot), and a copy of its thumbnail for the media
 * disk. Only the video id is sent, with a generic user agent; when YouTube cannot be reached the video is
 * kept without a title rather than refused.
 */
class YouTubeVideos
{
    private const UA = 'video-preview/1.0 (generic client)';

    /** @return array{ok: bool, error: ?string, title: ?string, channel: ?string, vertical: ?bool} */
    public function lookup(string $id): array
    {
        $res = ['ok' => true, 'error' => null, 'title' => null, 'channel' => null, 'vertical' => null];
        try {
            $r = Http::timeout(6)->withHeaders(['User-Agent' => self::UA])->acceptJson()
                ->get('https://www.youtube.com/oembed', ['format' => 'json', 'url' => 'https://www.youtube.com/watch?v=' . $id]);
        } catch (\Throwable $e) {
            return $res;
        }
        if (in_array($r->status(), [400, 404], true)) {
            return ['ok' => false, 'error' => 'We could not find that video on YouTube. Check the link and try again.'] + $res;
        }
        if (in_array($r->status(), [401, 403], true)) {
            return ['ok' => false, 'error' => 'That video cannot be played on other sites. It has to be public or unlisted, with "Allow embedding" on in YouTube Studio.'] + $res;
        }
        if (!$r->successful()) return $res;
        $j = (array) $r->json();
        $title = trim(preg_replace('~\s+~u', ' ', (string) ($j['title'] ?? '')));
        // "𝘿𝙖𝙧𝙖" style letters become plain text
        if ($title !== '' && class_exists(\Normalizer::class)) $title = (string) (\Normalizer::normalize($title, \Normalizer::FORM_KC) ?: $title);
        $channel = trim((string) ($j['author_name'] ?? ''));
        $w = (int) ($j['width'] ?? 0);
        $h = (int) ($j['height'] ?? 0);
        return [
            'title' => $title !== '' ? mb_substr($title, 0, 200) : null,
            'channel' => $channel !== '' ? mb_substr($channel, 0, 120) : null,
            'vertical' => $w && $h ? $h > $w : null,
        ] + $res;
    }

    /** The video's thumbnail saved under $dir (largest first), or null. */
    public function thumbnail(string $id, string $dir): ?string
    {
        foreach (['maxresdefault', 'sddefault', 'hqdefault'] as $size) {
            try {
                $r = Http::timeout(6)->withHeaders(['User-Agent' => self::UA])->get('https://i.ytimg.com/vi/' . $id . '/' . $size . '.jpg');
            } catch (\Throwable $e) {
                return null;
            }
            // a missing size answers 404 with a small grey placeholder
            if (!$r->successful() || strlen($r->body()) < 2000) continue;
            if ($path = BusinessMedia::putImage($r->body(), $dir)) return $path;
        }
        return null;
    }
}
