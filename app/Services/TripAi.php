<?php

namespace App\Services;

use Anthropic\Client;
use App\Models\RgAiRun;
use App\Models\RgOwner;
use App\Models\RgSetting;
use App\Models\RgTrip;
use App\Models\RgTripItem;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * AI trip planning with Claude: orders the trip's own places into days, writes a short
 * summary and tips per day, and may add a few places from our own checked spots nearby.
 * It never invents places: everything it schedules comes from the trip or the candidate list.
 */
class TripAi
{
    public function enabled(): bool
    {
        return (string) config('services.anthropic.key') !== '' && (string) RgSetting::get('planner_ai_enabled', '1') !== '0';
    }

    public function dailyLimit(): int
    {
        return max(0, (int) RgSetting::get('planner_ai_daily_limit', 5));
    }

    public function remainingToday(RgOwner $owner): int
    {
        $used = RgAiRun::where('owner_id', $owner->id)->where('feature', 'trip_plan')->where('status', '!=', 'error')
            ->where('created_at', '>=', now()->startOfDay())->count();
        return max(0, $this->dailyLimit() - $used);
    }

    /** @return array{ok: bool, message: string} */
    public function plan(RgTrip $trip, TripPlanner $planner): array
    {
        $trip->load('items');
        $items = $trip->items->where('kind', '!=', 'note')->values();
        if ($items->count() < 2) return ['ok' => false, 'message' => 'Add at least two places before asking the AI planner.'];

        $days = max(1, (int) $trip->days);
        $candidates = array_slice($planner->suggestions($trip, 15), 0, 15);
        $spotText = DB::table('rg_tourist_spots')->whereIn('id', $items->where('source_type', 'spot')->pluck('source_id')->filter()->all())->pluck('description', 'id');

        $lines = [];
        foreach ($items as $it) {
            $desc = $it->source_type === 'spot' ? (string) ($spotText[$it->source_id] ?? '') : '';
            $lines[] = ['id' => 'i' . $it->id, 'kind' => $it->kind, 'name' => $it->title, 'town' => $it->place, 'province' => $it->province,
                'traveler_note' => $it->note, 'about' => mb_substr($desc, 0, 300)];
        }
        $cand = [];
        foreach ($candidates as $k => $c) $cand[] = ['id' => 'c' . $k, 'name' => $c['title'], 'town' => $c['place'], 'province' => $c['province'], 'about' => (string) $c['blurb']];

        $brief = [
            'trip' => ['title' => $trip->title, 'days' => $days, 'start_date' => $trip->start_date?->toDateString(), 'travelers' => $trip->travelers,
                'pace' => $trip->pace, 'interests' => array_values((array) $trip->interests), 'notes' => $trip->notes],
            'places' => $lines,
            'candidates' => $cand,
        ];

        $system = "You plan trips around the Philippines for Tourist Guide PH, a travel guide site. You receive a traveler's saved places and a list of candidate places from the site's own guides.\n"
            . "Build a realistic day-by-day plan:\n"
            . "- Use every saved place exactly once, by its id. Keep places in the same town on the same or neighbouring days, and allow travel time between towns and islands (ferries, long drives).\n"
            . "- Respect the pace: relaxed about 2 to 3 stops a day, balanced 3 to 4, packed 5 or more. Stays go on the first day in their town; food stops fit around meals.\n"
            . "- Days with nothing planned may stay light; you may add up to 4 candidates (by id) where they fit the route and the interests. Never invent places.\n"
            . "- For each day write a short title, a 1 to 2 sentence summary and 0 to 3 practical tips (timing, transport, what to bring).\n"
            . "Style: calm, practical English, like a Filipino travel blogger in their 30s. No prices or peso amounts, no em dashes, no exclamation points, no hype words (breathtaking, hidden gem, must-visit, vibrant, nestled).";

        $schema = [
            'type' => 'object',
            'properties' => [
                'days' => ['type' => 'array', 'items' => ['type' => 'object', 'properties' => [
                    'day' => ['type' => 'integer'],
                    'title' => ['type' => 'string'],
                    'summary' => ['type' => 'string'],
                    'stops' => ['type' => 'array', 'items' => ['type' => 'object', 'properties' => [
                        'id' => ['type' => 'string'],
                        'time' => ['type' => 'string'],
                        'why' => ['type' => 'string'],
                    ], 'required' => ['id', 'time', 'why'], 'additionalProperties' => false]],
                    'tips' => ['type' => 'array', 'items' => ['type' => 'string']],
                ], 'required' => ['day', 'title', 'summary', 'stops', 'tips'], 'additionalProperties' => false]],
                'overview' => ['type' => 'string'],
            ],
            'required' => ['days', 'overview'],
            'additionalProperties' => false,
        ];

        $model = (string) config('services.anthropic.model', 'claude-opus-5-5');
        @set_time_limit(240);
        try {
            $client = new Client(apiKey: (string) config('services.anthropic.key'));
            $message = $client->beta->messages->create(
                maxTokens: 16000,
                messages: [['role' => 'user', 'content' => "Plan this trip. Return the JSON only.\n\n" . json_encode($brief, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)]],
                model: $model,
                system: $system,
                outputConfig: ['effort' => 'medium', 'format' => ['type' => 'json_schema', 'schema' => $schema]],
                fallbacks: 'default',
                betas: ['server-side-fallback-2026-07-01'],
            );
        } catch (\Throwable $e) {
            Log::warning('TripAi request failed: ' . $e->getMessage());
            $this->log($trip, $model, 'error', 0, 0, mb_substr($e->getMessage(), 0, 480));
            return ['ok' => false, 'message' => 'The AI planner is not available right now. Your trip is unchanged; try again in a few minutes or use Arrange into days.'];
        }

        $in = (int) ($message->usage->inputTokens ?? 0);
        $out = (int) ($message->usage->outputTokens ?? 0);
        if ($message->stopReason === 'refusal') {
            $this->log($trip, $model, 'refused', $in, $out, 'refusal');
            return ['ok' => false, 'message' => 'The AI planner could not plan this trip. Try Arrange into days instead.'];
        }
        $json = null;
        foreach ($message->content as $block) {
            if ($block->type === 'text') { $json = json_decode($block->text, true); break; }
        }
        if (!is_array($json) || empty($json['days'])) {
            $this->log($trip, $model, 'error', $in, $out, 'unreadable response (' . $message->stopReason . ')');
            return ['ok' => false, 'message' => 'The AI planner returned an incomplete plan. Your trip is unchanged; please try again.'];
        }

        $this->apply($trip, $json, $candidates, $days);
        $this->log($trip, $model, 'ok', $in, $out, null);
        return ['ok' => true, 'message' => 'Your trip is planned. Drag anything to change it.'];
    }

    /** Write the plan: day and order for every saved place, new items for chosen candidates, day notes. */
    private function apply(RgTrip $trip, array $json, array $candidates, int $days): void
    {
        $byId = $trip->items->keyBy(fn ($i) => 'i' . $i->id);
        $placed = [];
        $plan = ['overview' => $this->clean((string) ($json['overview'] ?? '')), 'days' => []];

        DB::transaction(function () use ($json, $byId, $candidates, $days, $trip, &$placed, &$plan) {
            foreach ($json['days'] as $d) {
                $day = max(1, min($days, (int) ($d['day'] ?? 1)));
                $pos = 0;
                foreach ((array) ($d['stops'] ?? []) as $stop) {
                    $id = (string) ($stop['id'] ?? '');
                    $time = mb_substr($this->clean((string) ($stop['time'] ?? '')), 0, 40);
                    if (isset($byId[$id]) && !isset($placed[$id])) {
                        $byId[$id]->update(['day' => $day, 'position' => ++$pos, 'time_label' => $time ?: null]);
                        $placed[$id] = true;
                    } elseif (preg_match('~^c(\d+)$~', $id, $m) && isset($candidates[(int) $m[1]]) && !isset($placed[$id])) {
                        $c = $candidates[(int) $m[1]];
                        RgTripItem::create(['trip_id' => $trip->id, 'day' => $day, 'position' => ++$pos, 'kind' => 'place', 'title' => $c['title'],
                            'place' => $c['place'], 'province' => $c['province'], 'url' => $c['url'], 'image' => $c['image'],
                            'source_type' => 'spot', 'source_id' => $c['source_id'], 'time_label' => $time ?: null,
                            'note' => mb_substr('Suggested: ' . $this->clean((string) ($stop['why'] ?? '')), 0, 500)]);
                        $placed[$id] = true;
                    }
                }
                $plan['days'][$day] = [
                    'title' => mb_substr($this->clean((string) ($d['title'] ?? '')), 0, 120),
                    'summary' => mb_substr($this->clean((string) ($d['summary'] ?? '')), 0, 600),
                    'tips' => array_slice(array_map(fn ($t) => mb_substr($this->clean((string) $t), 0, 300), (array) ($d['tips'] ?? [])), 0, 3),
                ];
            }
            // anything the plan skipped goes back to Ideas
            foreach ($byId as $id => $it) if (!isset($placed[$id]) && $it->kind !== 'note') $it->update(['day' => 0]);
        });
        ksort($plan['days']);
        $trip->update(['plan_json' => $plan, 'plan_source' => 'ai', 'planned_at' => now()]);
    }

    /** House style: no em dashes, no prices. */
    private function clean(string $s): string
    {
        $s = str_replace(["\u{2014}", "\u{2013}", ' -- '], [', ', '-', ', '], trim($s));
        return trim(preg_replace('~(₱|PHP|Php)\s?[\d,]+(\.\d+)?~u', 'a fee', $s));
    }

    private function log(RgTrip $trip, string $model, string $status, int $in, int $out, ?string $error): void
    {
        RgAiRun::create(['owner_id' => $trip->owner_id, 'trip_id' => $trip->id, 'feature' => 'trip_plan', 'model' => $model, 'status' => $status,
            'input_tokens' => $in, 'output_tokens' => $out, 'error' => $error, 'created_at' => now()]);
    }
}
