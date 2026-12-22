<?php

namespace App\Http\Controllers;

use App\Models\RgBusiness;
use App\Models\RgOwner;
use App\Services\AccountRoles;
use App\Services\AxisEvents;
use App\Support\Behavior;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

/**
 * /axis/api/accounts: the member accounts for the btc-check admin (DS AXIS > TouristGuidePh > Clients). The
 * accounts live in production only (rg:cloud-sync-db never copies rg_owners), so the admin asks the site.
 * Same key as /bh/api: X-RG-Insights-Key (RG_INSIGHTS_KEY, else the inquiry key both apps share). Outside the
 * "web" group: no session, no CSRF. Every answer is JSON with "ok".
 *
 *   GET  /axis/api/accounts                 list: q (name or email), role (traveler | business | admin),
 *                                           status, page, per (max 100); with the counts per role
 *   POST /axis/api/accounts                 make an account: name, email, phone, role, password (blank = made
 *                                           up); answers the password once
 *   GET  /axis/api/accounts/{id}            one account, its businesses and its admin access
 *   POST /axis/api/accounts/{id}            name, phone, status (active | suspended | pending)
 *   POST /axis/api/accounts/{id}/role       role, hide_businesses (default true), by (who, for the audit log):
 *                                           App\Services\AccountRoles
 *   POST /axis/api/accounts/{id}/password   password (blank = made up); answers it once
 */
class AxisAccountsApiController extends Controller
{
    private const STATUSES = ['active', 'suspended', 'pending'];

    public function index(Request $request): JsonResponse
    {
        if ($denied = $this->denied($request)) {
            return $denied;
        }
        $q = mb_substr(trim((string) $request->query('q', '')), 0, 120);
        $role = (string) $request->query('role', '');
        $status = (string) $request->query('status', '');
        $per = max(5, min(100, (int) $request->query('per', 25) ?: 25));
        $page = max(1, (int) $request->query('page', 1));
        $admins = AccountRoles::adminEmails();

        $base = RgOwner::query()
            ->when($q !== '', fn ($w) => $w->where(fn ($x) => $x->where('name', 'like', '%' . $q . '%')->orWhere('email', 'like', '%' . $q . '%')))
            ->when(in_array($status, self::STATUSES, true), fn ($w) => $w->where('status', $status));
        $counts = ['all' => (clone $base)->count()];
        foreach (AccountRoles::ROLES as $r) {
            $counts[$r] = $this->withRole(clone $base, $r, $admins)->count();
        }

        $query = in_array($role, AccountRoles::ROLES, true) ? $this->withRole(clone $base, $role, $admins) : clone $base;
        $total = (clone $query)->count();
        $owners = $query->orderByDesc('id')->forPage($page, $per)->get();
        $ids = $owners->pluck('id')->all();
        $businesses = $ids && Schema::hasTable('rg_businesses')
            ? RgBusiness::whereIn('owner_id', $ids)->select('owner_id', DB::raw('COUNT(*) n'), DB::raw("SUM(CASE WHEN status = 'published' THEN 1 ELSE 0 END) p"))->groupBy('owner_id')->get()->keyBy('owner_id')
            : collect();
        $trips = $ids && Schema::hasTable('rg_trips')
            ? DB::table('rg_trips')->whereIn('owner_id', $ids)->select('owner_id', DB::raw('COUNT(*) n'))->groupBy('owner_id')->pluck('n', 'owner_id')
            : collect();

        return $this->json([
            'accounts' => $owners->map(fn (RgOwner $o) => $this->row($o, $admins) + [
                'businesses' => (int) ($businesses[$o->id]->n ?? 0),
                'published' => (int) ($businesses[$o->id]->p ?? 0),
                'trips' => (int) ($trips[$o->id] ?? 0),
            ])->all(),
            'counts' => $counts,
            'total' => $total,
            'page' => $page,
            'per' => $per,
            'pages' => max(1, (int) ceil($total / $per)),
        ]);
    }

    public function show(Request $request, int $id): JsonResponse
    {
        if ($denied = $this->denied($request)) {
            return $denied;
        }
        $o = RgOwner::find($id);
        if (!$o) {
            return $this->json(['message' => 'No account has this id on the site.'], 404, false);
        }
        return $this->json(['account' => $this->detail($o)]);
    }

    public function store(Request $request): JsonResponse
    {
        if ($denied = $this->denied($request)) {
            return $denied;
        }
        $v = Validator::make($request->all(), [
            'name' => 'required|string|max:120',
            'email' => 'required|email|max:191',
            'phone' => 'nullable|string|max:32',
            'role' => 'nullable|in:' . implode(',', AccountRoles::ROLES),
            'password' => 'nullable|string|min:8|max:100',
            'by' => 'nullable|string|max:120',
        ]);
        $email = mb_strtolower(trim((string) $request->input('email')));
        $v->after(function ($v) use ($email) {
            if ($email !== '' && RgOwner::whereRaw('LOWER(email) = ?', [$email])->exists()) {
                $v->errors()->add('email', 'An account with this email is already on the site.');
            }
        });
        if ($v->fails()) {
            return $this->invalid($v);
        }
        $data = $v->validated();
        $role = $data['role'] ?? 'traveler';
        $business = $role !== 'traveler';
        $password = ($data['password'] ?? '') !== '' ? $data['password'] : Str::random(12);

        $o = RgOwner::create([
            'name' => trim($data['name']),
            'email' => $email,
            'phone' => $data['phone'] ?? null,
            'password' => $password,
            'status' => 'active',
            'account_type' => $business ? 'business' : 'traveler',
            'signup_method' => 'password',
            'signup_kind' => $business ? 'business' : 'traveler',
            'business_enabled_at' => $business ? now() : null,
        ]);
        AccountRoles::log('axis_account_created', $o, ['role' => $role, 'by' => $data['by'] ?? null]);
        if ($role === 'admin') {
            try {
                app(AccountRoles::class)->set($o, 'admin', false, $data['by'] ?? null);
            } catch (\DomainException $e) {
                return $this->json(['message' => $e->getMessage(), 'account' => $this->detail($o->fresh()), 'password' => $password], 200);
            }
        }
        AxisEvents::forAccount('account.created', $o->fresh() ?? $o);

        return $this->json(['account' => $this->detail($o->fresh()), 'password' => $password], 201);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        if ($denied = $this->denied($request)) {
            return $denied;
        }
        $o = RgOwner::find($id);
        if (!$o) {
            return $this->json(['message' => 'No account has this id on the site.'], 404, false);
        }
        $v = Validator::make($request->all(), [
            'name' => 'required|string|max:120',
            'phone' => 'nullable|string|max:32',
            'status' => 'required|in:' . implode(',', self::STATUSES),
            'by' => 'nullable|string|max:120',
        ]);
        if ($v->fails()) {
            return $this->invalid($v);
        }
        $data = $v->validated();
        $before = ['name' => $o->name, 'phone' => $o->phone, 'status' => $o->status];
        $o->forceFill(['name' => trim($data['name']), 'phone' => $data['phone'] ?? null, 'status' => $data['status']])->save();
        $after = ['name' => $o->name, 'phone' => $o->phone, 'status' => $o->status];
        if ($before !== $after) {
            AccountRoles::log('axis_account_updated', $o, ['before' => $before, 'after' => $after, 'by' => $data['by'] ?? null]);
        }
        return $this->json(['account' => $this->detail($o)]);
    }

    public function role(Request $request, int $id): JsonResponse
    {
        if ($denied = $this->denied($request)) {
            return $denied;
        }
        $o = RgOwner::find($id);
        if (!$o) {
            return $this->json(['message' => 'No account has this id on the site.'], 404, false);
        }
        $v = Validator::make($request->all(), [
            'role' => 'required|in:' . implode(',', AccountRoles::ROLES),
            'hide_businesses' => 'nullable|boolean',
            'by' => 'nullable|string|max:120',
        ]);
        if ($v->fails()) {
            return $this->invalid($v);
        }
        try {
            $result = app(AccountRoles::class)->set($o, (string) $request->input('role'), $request->input('hide_businesses') === null ? true : $request->boolean('hide_businesses'), $request->input('by'));
        } catch (\DomainException $e) {
            return $this->json(['message' => $e->getMessage()], 422, false);
        }
        return $this->json(['result' => $result, 'account' => $this->detail($o->fresh())]);
    }

    public function password(Request $request, int $id): JsonResponse
    {
        if ($denied = $this->denied($request)) {
            return $denied;
        }
        $o = RgOwner::find($id);
        if (!$o) {
            return $this->json(['message' => 'No account has this id on the site.'], 404, false);
        }
        $v = Validator::make($request->all(), ['password' => 'nullable|string|min:8|max:100', 'by' => 'nullable|string|max:120']);
        if ($v->fails()) {
            return $this->invalid($v);
        }
        $password = (string) $request->input('password', '') !== '' ? (string) $request->input('password') : Str::random(12);
        $o->forceFill(['password' => $password, 'remember_token' => Str::random(60)])->save();
        AccountRoles::log('axis_account_password', $o, ['by' => $request->input('by')]);
        return $this->json(['password' => $password]);
    }

    // ------------------------------------------------------------------ helpers

    private function denied(Request $request): ?JsonResponse
    {
        $key = Behavior::apiKey();
        $sent = (string) ($request->header('X-RG-Insights-Key') ?: $request->header('X-RG-Inquiry-Key'));
        if ($key === '' || !hash_equals($key, $sent)) {
            return $this->json(['message' => 'Unauthorized'], 401, false);
        }
        if (!Schema::hasTable('rg_owners')) {
            return $this->json(['message' => 'The member accounts table is not migrated yet.'], 503, false);
        }
        return null;
    }

    private function withRole($query, string $role, array $admins)
    {
        $in = $admins ? 'LOWER(email) IN (' . implode(',', array_fill(0, count($admins), '?')) . ')' : '1 = 0';
        $out = $admins ? 'LOWER(email) NOT IN (' . implode(',', array_fill(0, count($admins), '?')) . ')' : '1 = 1';
        return match ($role) {
            'admin' => $query->whereRaw($in, $admins),
            'business' => $query->whereRaw($out, $admins)->where(fn ($w) => $w->whereNull('account_type')->orWhere('account_type', '!=', 'traveler')),
            default => $query->whereRaw($out, $admins)->where('account_type', 'traveler'),
        };
    }

    private function row(RgOwner $o, array $admins): array
    {
        return [
            'id' => (int) $o->id,
            'name' => (string) $o->name,
            'email' => (string) $o->email,
            'phone' => $o->phone,
            'status' => (string) ($o->status ?: 'active'),
            'role' => AccountRoles::role($o, $admins),
            'signupMethod' => $o->signup_method === 'google' ? 'google' : 'password',
            'google' => !empty($o->google_id),
            'businessEnabledAt' => optional($o->business_enabled_at)->toIso8601String(),
            'lastLoginAt' => optional($o->last_login_at)->toIso8601String(),
            'createdAt' => optional($o->created_at)->toIso8601String(),
        ];
    }

    private function detail(RgOwner $o): array
    {
        $admins = AccountRoles::adminEmails();
        $row = AccountRoles::adminRow($o);
        $businesses = Schema::hasTable('rg_businesses')
            ? RgBusiness::where('owner_id', $o->id)->orderByDesc('updated_at')->get()->map(fn (RgBusiness $b) => [
                'id' => (int) $b->id,
                'name' => (string) $b->name,
                'type' => $b->typeLabel(),
                'place' => $b->placeLabel(),
                'status' => (string) $b->status,
                'hiddenReason' => $b->hidden_reason,
                'hiddenByRole' => $b->status === 'hidden' && $b->hidden_reason === AccountRoles::HIDDEN_REASON,
                'url' => $b->url(),
                'updatedAt' => optional($b->updated_at)->toIso8601String(),
            ])->all()
            : [];
        $onlyAdmin = $row && $row->is_active && $row->role === 'admin'
            && \App\Models\RgAdmin::where('is_active', true)->where('role', 'admin')->where('id', '!=', $row->id)->doesntExist();

        return $this->row($o, $admins) + [
            'trips' => Schema::hasTable('rg_trips') ? (int) DB::table('rg_trips')->where('owner_id', $o->id)->count() : 0,
            'businessList' => $businesses,
            'admin' => $row ? [
                'role' => (string) $row->role,
                'active' => (bool) $row->is_active,
                'lastLoginAt' => optional($row->last_login_at)->toIso8601String(),
                'onlyAdmin' => (bool) $onlyAdmin,
            ] : null,
            'adminUrl' => url('/admin'),
            'loginUrl' => route('login'),
        ];
    }

    private function invalid(\Illuminate\Validation\Validator $v): JsonResponse
    {
        return $this->json(['message' => $v->errors()->first(), 'errors' => $v->errors()->toArray()], 422, false);
    }

    private function json(array $data, int $status = 200, bool $ok = true): JsonResponse
    {
        return response()->json(['ok' => $ok] + $data, $status, ['Cache-Control' => 'no-store'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
}
