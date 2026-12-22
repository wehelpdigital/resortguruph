<?php

namespace App\Services;

use App\Models\RgAdmin;
use App\Models\RgAuditLog;
use App\Models\RgBusiness;
use App\Models\RgOwner;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * The account type the btc-check admin (DS AXIS > TouristGuidePh > Clients, through /axis/api/accounts,
 * AxisAccountsApiController) sets on a member account:
 *
 * - traveler, a regular client (the default): trips, saved places, reviews; no business tools.
 * - business, a store owner: Dashboard > My businesses (the store, products, photos, Insights).
 * - admin: a store owner who also has the in-site /admin, as an active rg_admins row with the same email.
 *
 * Making an account a store owner or an admin sets account_type business (business_enabled_at kept, else
 * now; account.business_enabled is sent to btc-check when it was a traveler) and shows again the businesses
 * this class hid when the account was made a regular client (checked and placed again after the response).
 * Making it a regular client sets account_type traveler and, with $hideBusinesses, hides its businesses
 * (reason HIDDEN_REASON), so no public page shows a business of an account without the business tools.
 * Any role but admin switches its rg_admins row off (the row is kept: its password and sign-ins stay);
 * the last active admin cannot be switched off this way. Admin switches the row on as role admin, or makes
 * one with the account's name and its current password hash (the same password signs in at /admin/login,
 * and so does Google). A regular client can still switch the business tools on by adding a business.
 */
class AccountRoles
{
    public const ROLES = ['traveler', 'business', 'admin'];

    public const HIDDEN_REASON = 'The account was made a regular client in DS AXIS.';

    /** The rg_admins row with the account's email (any state), if any. */
    public static function adminRow(RgOwner $o): ?RgAdmin
    {
        if (!Schema::hasTable('rg_admins')) {
            return null;
        }
        return RgAdmin::whereRaw('LOWER(email) = ?', [mb_strtolower((string) $o->email)])->first();
    }

    /** Lowercased emails of the active admin accounts (admin and editor). */
    public static function adminEmails(): array
    {
        if (!Schema::hasTable('rg_admins')) {
            return [];
        }
        return RgAdmin::where('is_active', true)->pluck('email')->map(fn ($e) => mb_strtolower((string) $e))->unique()->values()->all();
    }

    public static function role(RgOwner $o, ?array $adminEmails = null): string
    {
        $adminEmails ??= self::adminEmails();
        if (in_array(mb_strtolower((string) $o->email), $adminEmails, true)) {
            return 'admin';
        }
        return $o->isTraveler() ? 'traveler' : 'business';
    }

    /**
     * @return array{from: string, to: string, changed: bool, hidden: int, shown: int, admin: ?string}
     * @throws \DomainException when the account is the last active admin and $role is not admin
     */
    public function set(RgOwner $o, string $role, bool $hideBusinesses = true, ?string $by = null): array
    {
        if (!in_array($role, self::ROLES, true)) {
            throw new \DomainException('Unknown account type.');
        }
        if ($role === 'admin' && !Schema::hasTable('rg_admins')) {
            throw new \DomainException('The site has no admin accounts table yet: run its migrations.');
        }
        $from = self::role($o);
        $row = self::adminRow($o);
        $out = ['from' => $from, 'to' => $role, 'changed' => false, 'hidden' => 0, 'shown' => 0, 'admin' => null];

        if ($role !== 'admin' && $row && $row->is_active && $row->role === 'admin'
            && RgAdmin::where('is_active', true)->where('role', 'admin')->where('id', '!=', $row->id)->doesntExist()) {
            throw new \DomainException('This is the site\'s only admin. Make another account an admin first.');
        }

        DB::transaction(function () use ($o, $role, $hideBusinesses, $row, &$out) {
            $wasTraveler = $o->isTraveler();
            if ($role === 'traveler') {
                if (!$wasTraveler) {
                    $o->forceFill(['account_type' => 'traveler'])->save();
                    $out['changed'] = true;
                }
            } elseif ($wasTraveler) {
                $o->forceFill(['account_type' => 'business', 'business_enabled_at' => $o->business_enabled_at ?? now()])->save();
                $out['changed'] = true;
            }

            if ($role === 'admin') {
                if (!$row) {
                    $hash = (string) $o->getAuthPassword();
                    DB::table('rg_admins')->insert([
                        'name' => mb_substr((string) $o->name, 0, 120) ?: 'Admin',
                        'email' => mb_substr((string) $o->email, 0, 191),
                        'password' => $hash !== '' ? $hash : Hash::make(Str::random(64)),
                        'role' => 'admin',
                        'is_active' => true,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                    $out['admin'] = 'created';
                } elseif (!$row->is_active || $row->role !== 'admin') {
                    $row->forceFill(['is_active' => true, 'role' => 'admin'])->save();
                    $out['admin'] = 'switched_on';
                }
            } elseif ($row && $row->is_active) {
                $row->forceFill(['is_active' => false])->save();
                $out['admin'] = 'switched_off';
            }
            $out['changed'] = $out['changed'] || $out['admin'] !== null;
        });

        $publisher = app(BusinessPublisher::class);
        if (Schema::hasTable('rg_businesses')) {
            if ($role === 'traveler' && $hideBusinesses) {
                foreach (RgBusiness::where('owner_id', $o->id)->where('status', '!=', 'hidden')->get() as $b) {
                    $publisher->setHidden($b, true, self::HIDDEN_REASON);
                    $out['hidden']++;
                }
            } elseif ($role !== 'traveler') {
                $ids = [];
                foreach (RgBusiness::where('owner_id', $o->id)->where('status', 'hidden')->where('hidden_reason', self::HIDDEN_REASON)->get() as $b) {
                    $b->forceFill(['status' => 'draft', 'hidden_at' => null, 'hidden_reason' => null])->saveQuietly();
                    $ids[] = $b->id;
                }
                $out['shown'] = count($ids);
                if ($ids) {
                    // the quality check and the placement can ask the AI: after the response, like an owner's save
                    $run = function () use ($ids) {
                        foreach (RgBusiness::whereIn('id', $ids)->get() as $b) {
                            try {
                                app(BusinessPublisher::class)->refresh($b, true);
                            } catch (\Throwable $e) {
                                Log::warning('Business #' . $b->id . ' could not be checked again: ' . $e->getMessage());
                            }
                        }
                    };
                    app()->runningInConsole() ? $run() : \Illuminate\Support\defer($run);
                }
            }
        }
        $out['changed'] = $out['changed'] || $out['hidden'] > 0 || $out['shown'] > 0;

        if ($from === 'traveler' && $role !== 'traveler') {
            AxisEvents::forAccount('account.business_enabled', $o->fresh() ?? $o);
        }
        if ($out['changed']) {
            self::log('axis_account_role', $o, ['from' => $from, 'to' => $role, 'by' => $by, 'hidden' => $out['hidden'], 'shown' => $out['shown'], 'admin' => $out['admin']]);
        }
        return $out;
    }

    /** An audit row for a change made from btc-check (no signed-in actor on the API). */
    public static function log(string $action, RgOwner $o, array $meta): void
    {
        try {
            RgAuditLog::create([
                'actor_type' => 'system',
                'actor_id' => null,
                'action' => $action,
                'target_type' => 'owner',
                'target_id' => $o->id,
                'meta_json' => json_encode(array_filter($meta, fn ($v) => $v !== null) + ['source' => 'btc-check']),
                'ip' => request()->ip(),
                'user_agent' => substr((string) request()->userAgent(), 0, 500),
                'created_at' => now(),
            ]);
        } catch (\Throwable $e) {
            Log::warning('Audit log failed: ' . $e->getMessage());
        }
    }
}
