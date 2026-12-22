<?php

namespace App\Services;

use Anthropic\Client;
use App\Models\RgAiRun;
use App\Models\RgBusiness;
use Illuminate\Support\Facades\Log;

/**
 * The two Claude calls of the free business profiles (config services.anthropic, as TripAi):
 *  - check(): is this a real local business a travel guide can show (not spam, not empty, not off-topic)?
 *  - place(): which of the candidate keyword pages fit it (score 0-100 and a one-line reason), and whether
 *    it fits the trip builder and for which nearby towns.
 * Each returns null when there is no key or the call fails, and the caller uses its rules instead.
 * Every call is logged in rg_ai_runs (feature business_check / business_place). Bound in the container,
 * so tests swap it for a fake.
 */
class BusinessAi
{
    private const STYLE = 'Write in calm, practical English, like a Filipino travel blogger in their 30s. No prices or peso amounts, no em dashes, no exclamation points, no hype words (breathtaking, hidden gem, must-visit, vibrant, nestled).';

    public function enabled(): bool
    {
        return trim((string) config('services.anthropic.key')) !== '';
    }

    /** @return array{ok: bool, reasons: string[]}|null */
    public function check(RgBusiness $b, array $brief): ?array
    {
        $system = "You review business profiles submitted to Tourist Guide PH, a Philippine travel guide, before they are published. "
            . "A profile passes when it describes a real local business a traveler could visit, eat at, stay at, shop at or book (resorts, hotels, homestays, restaurants, cafes, food stalls, pasalubong and souvenir shops, stores, tours, activities, transport, spas). "
            . "It fails when it is spam or advertising for something else (gambling, loans, crypto, adult content, fake followers), when the text is empty, placeholder or nonsense, when it is not a business, or when the name and the description do not match. "
            . "Be fair to small family businesses with plain or short Taglish text: those pass. When it fails, give one to three short reasons the owner can act on, addressed to the owner. " . self::STYLE;
        $schema = ['type' => 'object', 'properties' => [
            'ok' => ['type' => 'boolean'],
            'reasons' => ['type' => 'array', 'items' => ['type' => 'string']],
        ], 'required' => ['ok', 'reasons'], 'additionalProperties' => false];
        $json = $this->ask($b, 'business_check', $system, "Review this business profile. Return the JSON only.\n\n" . json_encode($brief, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), $schema, 2000, 'low');
        if (!is_array($json) || !array_key_exists('ok', $json)) {
            return null;
        }
        return ['ok' => (bool) $json['ok'], 'reasons' => array_values(array_filter(array_map(fn ($r) => self::clean((string) $r), (array) ($json['reasons'] ?? []))))];
    }

    /**
     * @param array $pages [['id' => int, 'title' => str, 'topic' => str, 'place' => str, 'km' => ?float], ...]
     * @param array $towns [['key' => 'Province|town', 'name' => str, 'km' => float], ...]
     * @return array{pages: array<int, array{id: int, score: int, reason: string}>, trip: array{fit: bool, reason: string, towns: string[]}}|null
     */
    public function place(RgBusiness $b, array $brief, array $pages, array $towns): ?array
    {
        $system = "You place local businesses on the pages of Tourist Guide PH, a Philippine travel guide. You receive one business and the guide pages near it (each with its topic and place), and the towns near it. "
            . "Pick the pages where a reader would be glad to see this business recommended: the topic fits what the business offers (a restaurant on food and town guides, a resort on places-to-stay and beach guides, a pasalubong shop on town and food guides) and the place is close enough that the reader could go. "
            . "Score each page you pick from 0 to 100 (90 and up: the page is about exactly this kind of business in this town; 60 to 89: a good fit nearby or a town guide; below 50: leave it out). Write a one-line reason for each, addressed to the owner, that names the page's place. Pick at most 12 pages; never invent page ids. "
            . "Then say whether travelers planning a trip would add this business as a stop (food, shops, tours, activities, spas, resorts and places to stay usually fit; offices, wholesale and transport services usually do not), the towns (from the list, by key) where the trip builder should offer it, and a one-line reason. " . self::STYLE;
        $schema = ['type' => 'object', 'properties' => [
            'pages' => ['type' => 'array', 'items' => ['type' => 'object', 'properties' => [
                'id' => ['type' => 'integer'],
                'score' => ['type' => 'integer'],
                'reason' => ['type' => 'string'],
            ], 'required' => ['id', 'score', 'reason'], 'additionalProperties' => false]],
            'trip' => ['type' => 'object', 'properties' => [
                'fit' => ['type' => 'boolean'],
                'reason' => ['type' => 'string'],
                'towns' => ['type' => 'array', 'items' => ['type' => 'string']],
            ], 'required' => ['fit', 'reason', 'towns'], 'additionalProperties' => false],
        ], 'required' => ['pages', 'trip'], 'additionalProperties' => false];
        $input = ['business' => $brief, 'pages' => $pages, 'towns' => $towns];
        $json = $this->ask($b, 'business_place', $system, "Place this business. Return the JSON only.\n\n" . json_encode($input, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), $schema, 8000, 'medium');
        if (!is_array($json) || !isset($json['pages'], $json['trip'])) {
            return null;
        }
        $out = ['pages' => [], 'trip' => ['fit' => (bool) ($json['trip']['fit'] ?? false), 'reason' => self::clean((string) ($json['trip']['reason'] ?? '')), 'towns' => array_values(array_map('strval', (array) ($json['trip']['towns'] ?? [])))]];
        foreach ((array) $json['pages'] as $p) {
            if (!isset($p['id'])) {
                continue;
            }
            $out['pages'][] = ['id' => (int) $p['id'], 'score' => max(0, min(100, (int) ($p['score'] ?? 0))), 'reason' => self::clean((string) ($p['reason'] ?? ''))];
        }
        return $out;
    }

    private function ask(RgBusiness $b, string $feature, string $system, string $user, array $schema, int $maxTokens, string $effort): ?array
    {
        if (!$this->enabled()) {
            return null;
        }
        $model = (string) config('services.anthropic.model', 'claude-opus-5-5');
        try {
            $client = new Client(apiKey: (string) config('services.anthropic.key'));
            $message = $client->beta->messages->create(
                maxTokens: $maxTokens,
                messages: [['role' => 'user', 'content' => $user]],
                model: $model,
                system: $system,
                outputConfig: ['effort' => $effort, 'format' => ['type' => 'json_schema', 'schema' => $schema]],
                fallbacks: 'default',
                betas: ['server-side-fallback-2026-07-01'],
            );
        } catch (\Throwable $e) {
            Log::warning("BusinessAi {$feature} failed: " . $e->getMessage());
            $this->log($b, $feature, $model, 'error', 0, 0, mb_substr($e->getMessage(), 0, 480));
            return null;
        }
        $in = (int) ($message->usage->inputTokens ?? 0);
        $out = (int) ($message->usage->outputTokens ?? 0);
        if ($message->stopReason === 'refusal') {
            $this->log($b, $feature, $model, 'refused', $in, $out, 'refusal');
            return null;
        }
        $json = null;
        foreach ($message->content as $block) {
            if ($block->type === 'text') {
                $json = json_decode($block->text, true);
                break;
            }
        }
        if (!is_array($json)) {
            $this->log($b, $feature, $model, 'error', $in, $out, 'unreadable response (' . $message->stopReason . ')');
            return null;
        }
        $this->log($b, $feature, $model, 'ok', $in, $out, null);
        return $json;
    }

    /** House style: no em dashes, no prices, one line. */
    public static function clean(string $s): string
    {
        $s = str_replace(["\u{2014}", "\u{2013}", ' -- ', '!'], [', ', '-', ', ', '.'], trim($s));
        $s = (string) preg_replace('~(₱|PHP|Php)\s?[\d,]+(\.\d+)?~u', 'a fee', $s);
        return mb_substr(trim((string) preg_replace('~\s+~', ' ', $s)), 0, 250);
    }

    private function log(RgBusiness $b, string $feature, string $model, string $status, int $in, int $out, ?string $error): void
    {
        try {
            RgAiRun::create(['owner_id' => $b->owner_id, 'trip_id' => null, 'feature' => $feature, 'model' => $model, 'status' => $status,
                'input_tokens' => $in, 'output_tokens' => $out, 'error' => $error, 'created_at' => now()]);
        } catch (\Throwable $e) {
            // the log is a nice-to-have
        }
    }
}
