<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Sample logins for looking around the member dashboard and the site admin while testing.
 *
 * Off unless DEMO_LOGINS=true. While off, the sign-in forms refuse every @dummy.test account,
 * so these known passwords cannot be used on a site that has the flag off (production),
 * including the sample owners copied there before sign up opened (rg:cloud-sync-db no longer copies rg_owners).
 * Accounts are created or refreshed with `php artisan rg:demo-accounts`.
 */
final class DemoLogins
{
    public const DOMAIN = '@dummy.test';
    public const PASSWORD = 'demo-tour-2026';

    /** Groups shown on the sign-in page. Business owners 1 to 3 are the seeded sample owners. */
    public const ACCOUNTS = [
        'admin' => [
            ['email' => 'admin@dummy.test', 'name' => 'Dana Admin', 'role' => 'admin'],
            ['email' => 'editor@dummy.test', 'name' => 'Eli Editor', 'role' => 'editor'],
        ],
        'traveler' => [
            ['email' => 'ana.bautista@dummy.test', 'name' => 'Ana Bautista'],
            ['email' => 'miguel.torres@dummy.test', 'name' => 'Miguel Torres'],
            ['email' => 'joy.navarro@dummy.test', 'name' => 'Joy Navarro'],
        ],
        'business' => [
            ['email' => 'maria.santos@dummy.test', 'name' => 'Maria Santos', 'seeded' => true],
            ['email' => 'roberto.aquino@dummy.test', 'name' => 'Roberto Aquino', 'seeded' => true],
            ['email' => 'ramon.garcia@dummy.test', 'name' => 'Ramon Garcia', 'seeded' => true],
            ['email' => 'carlo.ramos@dummy.test', 'name' => 'Carlo Ramos'],
        ],
    ];

    public static function enabled(): bool
    {
        return (bool) config('app.demo_logins');
    }

    public static function isDemoEmail(?string $email): bool
    {
        return str_ends_with(mb_strtolower(trim((string) $email)), self::DOMAIN);
    }

    /** Accounts this feature adds (not the seeded sample owners that own sample resorts). */
    public static function addedOwnerEmails(): array
    {
        $out = [];
        foreach (['traveler', 'business'] as $g) {
            foreach (self::ACCOUNTS[$g] as $a) if (empty($a['seeded'])) $out[] = $a['email'];
        }
        return $out;
    }

    /**
     * The panel rows with a short live note on what each account has.
     *
     * @param  string[]|null  $only  group keys to include
     */
    public static function panel(?array $only = null): array
    {
        $labels = [
            'admin' => ['Site admin', 'Opens /admin'],
            'traveler' => ['Traveler (client)', 'Trip planner account'],
            'business' => ['Business owner', 'Listings and Gold Points'],
        ];
        $groups = [];
        foreach (self::ACCOUNTS as $key => $accounts) {
            if ($only && !in_array($key, $only, true)) continue;
            $rows = [];
            foreach ($accounts as $a) $rows[] = $a + ['note' => self::note($key, $a)];
            $groups[] = ['key' => $key, 'label' => $labels[$key][0], 'hint' => $labels[$key][1], 'accounts' => $rows];
        }
        return $groups;
    }

    private static function note(string $group, array $a): string
    {
        try {
            if ($group === 'admin') {
                $ok = Schema::hasTable('rg_admins') && DB::table('rg_admins')->where('email', $a['email'])->exists();
                if (!$ok) return 'Not created yet';
                return $a['role'] === 'admin' ? 'Full access, settings included' : 'Editor, no settings page';
            }
            $owner = DB::table('rg_owners')->where('email', $a['email'])->first(['id']);
            if (!$owner) return 'Not created yet';
            if ($group === 'traveler') {
                $n = Schema::hasTable('rg_trips') ? DB::table('rg_trips')->where('owner_id', $owner->id)->count() : 0;
                return $n ? $n . ' ' . ($n === 1 ? 'trip' : 'trips') . ' saved' : 'New account, no trips yet';
            }
            $res = DB::table('rg_resorts')->where('owner_id', $owner->id)->pluck('status')->countBy();
            if ($res->isEmpty()) return 'New account, nothing listed';
            $parts = [];
            foreach (['published' => 'published', 'pending_review' => 'in review', 'draft' => 'draft'] as $s => $label) {
                if ($res->get($s)) $parts[] = $res->get($s) . ' ' . $label;
            }
            return 'Resorts: ' . ($parts ? implode(', ', $parts) : $res->sum());
        } catch (\Throwable) {
            return '';
        }
    }
}
