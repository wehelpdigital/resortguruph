<?php

namespace App\Services;

use App\Models\RgBusiness;

/**
 * Whether a business profile can be published: the required fields are filled in and a quick quality check
 * passes. Rules first (missing fields, links in the text, shouting, keyboard mash, words that mark spam); then,
 * with an AI key, Claude reads it (App\Services\BusinessAi::check) and says why when it does not pass. The AI
 * answer is kept per version of the text (check_hash), so saving the same text again does not ask twice.
 */
class BusinessCheck
{
    private const SPAM = '~\b(casino|e-?sabong|online\s+sabong|online\s+bet+ing|betting|jackpot|slot\s*machine|lotto\s+tips|loan|lending|crypto|bitcoin|forex|investment\s+scheme|double\s+your|viagra|cialis|porn|xxx|escort|sex|nude|onlyfans|followers\s+for\s+sale|buy\s+followers|earn\s+money|work\s+from\s+home|make\s+money\s+online|click\s+here)\b~i';

    private const JUNK = '~\b(lorem\s+ipsum|asdf|qwerty|test\s+business|sample\s+text|dummy)\b|(.)\2{5,}~i';

    public function __construct(private BusinessAi $ai)
    {
    }

    /** What is still missing, for the owner's checklist (field => message). */
    public function missing(RgBusiness $b): array
    {
        $out = [];
        if (mb_strlen(trim((string) $b->name)) < 2) $out['name'] = 'Add the name of your business.';
        if (!isset(RgBusiness::TYPES[$b->type])) $out['type'] = 'Pick what kind of business it is.';
        if (mb_strlen(trim((string) $b->short_description)) < 20) $out['short_description'] = 'Write a short description (a line or two, at least 20 characters).';
        if (mb_strlen(trim((string) $b->description)) < 80) $out['description'] = 'Write a longer description of what you offer (at least 80 characters).';
        if (!$b->province || !$b->town) $out['town'] = 'Pick the province and town where you are.';
        if (!$b->phone && !$b->email && !$b->website && !$b->facebook && !$b->messenger) $out['contact'] = 'Add at least one way to reach you (phone, email, website or Facebook).';
        if (!$b->logo_path && !$b->photos()->exists()) $out['photos'] = 'Add a logo or at least one photo.';
        return $out;
    }

    /** Problems the rules find in the text (empty when it reads like a real business). */
    public function problems(RgBusiness $b): array
    {
        $text = implode("\n", array_filter([(string) $b->name, (string) $b->short_description, (string) $b->description]));
        $products = $b->products()->pluck('name')->implode("\n");
        $videos = self::videoTitles($b);
        $all = $text . "\n" . $products . "\n" . implode("\n", $videos);
        $out = [];
        if (preg_match(self::SPAM, $all)) $out[] = 'Some words in your profile look like advertising for something other than a local business. Describe what travelers can buy, eat, book or see.';
        if (preg_match(self::JUNK, $text)) $out[] = 'Part of the text looks like placeholder or test text. Replace it with a real description.';
        if (preg_match_all('~https?://|www\.~i', $text) > 1) $out[] = 'Keep links out of the name and descriptions: add your website and Facebook page in their own fields.';
        $letters = preg_replace('~[^\p{L}]~u', '', $text);
        $upper = preg_replace('~[^\p{Lu}]~u', '', $text);
        if (mb_strlen($letters) >= 40 && mb_strlen($upper) / max(1, mb_strlen($letters)) > 0.6) $out[] = 'Please write the descriptions in normal sentence case, not all capital letters.';
        $words = array_filter(preg_split('~\W+~u', mb_strtolower((string) $b->description)), fn ($w) => mb_strlen($w) > 2);
        if (count($words) >= 8) {
            $top = max(array_count_values($words));
            if ($top / count($words) > 0.35) $out[] = 'The description repeats the same word many times. Tell travelers what you offer instead.';
        }
        if (preg_match('~^[\d\W_]+$~u', trim((string) $b->name))) $out[] = 'The business name needs letters, not only numbers or symbols.';
        return $out;
    }

    /** sha1 of everything the check reads. */
    public static function hash(RgBusiness $b): string
    {
        $read = [$b->name, $b->type, $b->short_description, $b->description, $b->products()->pluck('name')->all()];
        // video titles only when there are videos, so the profiles checked before videos keep their answer
        if ($videos = self::videoTitles($b)) $read[] = $videos;
        return sha1(json_encode($read));
    }

    /** The titles of the business's videos (the owner's or YouTube's). */
    public static function videoTitles(RgBusiness $b): array
    {
        try {
            return $b->videos()->whereNotNull('title')->pluck('title')->all();
        } catch (\Throwable $e) {
            return []; // rg_business_videos not migrated yet
        }
    }

    /**
     * Run the check and store the result on the business (check_status passed | failed | pending, check_notes,
     * check_hash, checked_at). With $useAi false and a key set, a profile that passes the rules is "pending":
     * the AI reads it in the deferred run (BusinessPublisher::refresh). When the AI call fails, the rules decide.
     *
     * @return array{ok: bool, pending: bool, missing: array, problems: string[]}
     */
    public function run(RgBusiness $b, bool $useAi = true): array
    {
        $missing = $this->missing($b);
        $problems = $this->problems($b);
        $hash = self::hash($b);
        $ai = null;
        $pending = false;
        // the AI reads complete profiles that pass the rules, once per version of the text
        if (!$missing && !$problems && $this->ai->enabled()) {
            $prev = ($b->check_hash === $hash) ? json_decode((string) $b->check_notes, true) : null;
            if (is_array($prev) && isset($prev['ai'])) {
                $ai = $prev['ai'];
            } elseif ($useAi) {
                $ai = $this->ai->check($b, $this->brief($b));
            } else {
                $pending = true;
            }
            if (is_array($ai) && !$ai['ok']) {
                $problems = $ai['reasons'] ?: ['Our check could not tell what your business offers. Add more detail about what travelers can buy, eat, book or see.'];
            }
        }
        $ok = !$missing && !$problems && !$pending;
        $b->forceFill([
            'check_status' => $pending ? 'pending' : ($ok ? 'passed' : 'failed'),
            'check_notes' => json_encode(['missing' => array_values($missing), 'problems' => $problems] + (is_array($ai) ? ['ai' => $ai] : [])),
            'check_hash' => $hash,
            'checked_at' => now(),
        ])->saveQuietly();
        return ['ok' => $ok, 'pending' => $pending, 'missing' => $missing, 'problems' => $problems];
    }

    /** The stored result, for the owner's page: [missing, problems, status]. */
    public static function notes(RgBusiness $b): array
    {
        $n = json_decode((string) $b->check_notes, true) ?: [];
        return ['missing' => (array) ($n['missing'] ?? []), 'problems' => (array) ($n['problems'] ?? []), 'status' => $b->check_status];
    }

    /** What the AI reads. */
    public function brief(RgBusiness $b): array
    {
        return [
            'name' => $b->name,
            'type' => $b->typeLabel(),
            'short_description' => $b->short_description,
            'description' => mb_substr((string) $b->description, 0, 3000),
            'place' => implode(', ', array_filter([$b->barangay, $b->town, $b->province])),
            'products' => $b->products()->limit(30)->get(['name', 'description'])->map(fn ($p) => trim($p->name . ($p->description ? ': ' . mb_substr($p->description, 0, 160) : '')))->all(),
            'amenities' => array_values(array_intersect_key(RgBusiness::AMENITIES, array_flip((array) $b->amenities))),
        ] + (($videos = self::videoTitles($b)) ? ['video_titles' => array_slice($videos, 0, 10)] : []);
    }
}
