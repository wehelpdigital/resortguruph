<?php

namespace App\Services;

use App\Models\RgBusiness;

/**
 * What happens after an owner saves a business (run deferred, after the response): the quality check
 * (BusinessCheck), then the status (a draft that passes is published by itself; a published one that no
 * longer passes goes back to draft; hidden stays hidden: only an admin shows it again), then the placement
 * (BusinessPlacer) while it is published. Sends business.published to btc-check when it goes live.
 */
class BusinessPublisher
{
    public function __construct(private BusinessCheck $check, private BusinessPlacer $placer)
    {
    }

    /** @return array{ok: bool, pending: bool, missing: array, problems: array, status: string} */
    public function refresh(RgBusiness $b, bool $forcePlace = false): array
    {
        $res = $this->check->run($b);
        $this->applyStatus($b, $res);
        if ($b->status === 'published') {
            try {
                $this->placer->place($b, $forcePlace);
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning('Business placement failed for #' . $b->id . ': ' . $e->getMessage());
            }
        }
        return $res + ['status' => $b->status];
    }

    /**
     * Status from a check result: a draft that passes is published, a published one that fails goes back to
     * draft (a pending AI check changes nothing), hidden stays hidden. Sends business.published on going live.
     */
    public function applyStatus(RgBusiness $b, array $res): void
    {
        if ($b->status === 'hidden' || !empty($res['pending'])) return;
        $was = $b->status;
        if ($res['ok'] && $b->status === 'draft') {
            $b->forceFill(['status' => 'published', 'published_at' => $b->published_at ?? now()])->saveQuietly();
        } elseif (!$res['ok'] && $b->status === 'published') {
            $b->forceFill(['status' => 'draft'])->saveQuietly();
        }
        if ($was === $b->status) return;
        BusinessRecs::flush();
        \Illuminate\Support\Facades\Cache::forget('rg.sitemap.v20.' . request()->getHost());
        if ($b->status === 'published') AxisEvents::forBusiness('business.published', $b);
    }

    /** An admin hides a business (or shows it again). */
    public function setHidden(RgBusiness $b, bool $hidden, ?string $reason = null): void
    {
        if ($hidden) {
            if ($b->status === 'hidden') return;
            $b->forceFill(['status' => 'hidden', 'hidden_at' => now(), 'hidden_reason' => $reason ? mb_substr($reason, 0, 255) : null])->saveQuietly();
            BusinessRecs::flush();
            AxisEvents::forBusiness('business.hidden', $b);
            return;
        }
        if ($b->status !== 'hidden') return;
        $b->forceFill(['status' => 'draft', 'hidden_at' => null, 'hidden_reason' => null])->saveQuietly();
        $this->refresh($b, true);
    }
}
