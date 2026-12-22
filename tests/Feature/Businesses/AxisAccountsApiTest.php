<?php

namespace Tests\Feature\Businesses;

use App\Models\RgAdmin;
use App\Models\RgAxisEvent;
use App\Models\RgBusiness;
use App\Models\RgOwner;
use App\Services\AccountRoles;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/** /axis/api/accounts: the member accounts and their account type, for DS AXIS > TouristGuidePh > Clients. */
class AxisAccountsApiTest extends TestCase
{
    use BusinessSchema;

    private const KEY = 'insights-key-123';

    protected function setUp(): void
    {
        parent::setUp();
        $this->createBusinessSchema();
        config(['rg.insights_key' => self::KEY]);
    }

    private function api(): array
    {
        return ['X-RG-Insights-Key' => self::KEY, 'Accept' => 'application/json'];
    }

    private function admin(string $email = 'boss@example.com', string $role = 'admin', bool $active = true): RgAdmin
    {
        return RgAdmin::create(['name' => 'Boss', 'email' => $email, 'password' => 'admin-pass-123', 'role' => $role, 'is_active' => $active]);
    }

    public function test_the_key_is_needed(): void
    {
        $this->getJson('/axis/api/accounts')->assertStatus(401)->assertJson(['ok' => false]);
        $this->getJson('/axis/api/accounts', ['X-RG-Insights-Key' => 'wrong'])->assertStatus(401);
        $this->postJson('/axis/api/accounts/1/role', ['role' => 'admin'], ['X-RG-Insights-Key' => 'wrong'])->assertStatus(401);
        // no key on the site at all: nobody gets in, not even with an empty header
        config(['rg.insights_key' => null, 'rg.mother_inquiry_key' => null]);
        $this->getJson('/axis/api/accounts', ['X-RG-Insights-Key' => ''])->assertStatus(401);
    }

    public function test_the_list_has_each_account_type_and_the_counts(): void
    {
        $this->admin('other.admin@example.com');
        $traveler = $this->makeOwner(['name' => 'Juan Traveler', 'email' => 'juan@example.com', 'account_type' => 'traveler', 'signup_kind' => 'traveler']);
        $store = $this->makeOwner(['name' => 'Nena Store', 'email' => 'nena@example.com']);
        $boss = $this->makeOwner(['name' => 'The Boss', 'email' => 'BOSS@example.com', 'signup_method' => 'google']);
        $this->admin('boss@example.com');
        $this->makeBusiness([], $store);
        $this->makeBusiness(['status' => 'draft'], $store);

        $res = $this->getJson('/axis/api/accounts', $this->api())->assertOk()->json();
        $this->assertTrue($res['ok']);
        $this->assertSame(['all' => 3, 'traveler' => 1, 'business' => 1, 'admin' => 1], $res['counts']);
        $byId = collect($res['accounts'])->keyBy('id');
        $this->assertSame('traveler', $byId[$traveler->id]['role']);
        $this->assertSame('business', $byId[$store->id]['role']);
        $this->assertSame('admin', $byId[$boss->id]['role']);
        $this->assertSame(2, $byId[$store->id]['businesses']);
        $this->assertSame(1, $byId[$store->id]['published']);
        $this->assertSame('google', $byId[$boss->id]['signupMethod']);
        // newest first
        $this->assertSame([$boss->id, $store->id, $traveler->id], array_column($res['accounts'], 'id'));

        $only = $this->getJson('/axis/api/accounts?role=business', $this->api())->json();
        $this->assertSame([$store->id], array_column($only['accounts'], 'id'));
        $this->assertSame(1, $only['total']);
        $only = $this->getJson('/axis/api/accounts?role=admin', $this->api())->json();
        $this->assertSame([$boss->id], array_column($only['accounts'], 'id'));
        $found = $this->getJson('/axis/api/accounts?q=juan', $this->api())->json();
        $this->assertSame([$traveler->id], array_column($found['accounts'], 'id'));
        $this->assertSame(['all' => 1, 'traveler' => 1, 'business' => 0, 'admin' => 0], $found['counts']);
        $paged = $this->getJson('/axis/api/accounts?per=5&page=2', $this->api())->json();
        $this->assertSame([], $paged['accounts']);
        $this->assertSame(1, $paged['pages']);
    }

    public function test_a_regular_client_becomes_a_store_owner(): void
    {
        $o = $this->makeOwner(['account_type' => 'traveler', 'signup_kind' => 'traveler']);
        $res = $this->postJson('/axis/api/accounts/' . $o->id . '/role', ['role' => 'business', 'by' => 'DS AXIS admin'], $this->api())->assertOk()->json();
        $this->assertSame('traveler', $res['result']['from']);
        $this->assertSame('business', $res['result']['to']);
        $this->assertTrue($res['result']['changed']);
        $this->assertSame('business', $res['account']['role']);
        $o->refresh();
        $this->assertSame('business', $o->account_type);
        $this->assertNotNull($o->business_enabled_at);
        $this->assertFalse($o->isTraveler());
        // DS AXIS hears about it, like when the owner switches the business tools on
        $this->assertSame(1, RgAxisEvent::where('type', 'account.business_enabled')->where('owner_id', $o->id)->count());
        $this->assertDatabaseHas('rg_audit_logs', ['action' => 'axis_account_role', 'target_id' => $o->id]);

        // the same again changes nothing and sends nothing
        $res = $this->postJson('/axis/api/accounts/' . $o->id . '/role', ['role' => 'business'], $this->api())->assertOk()->json();
        $this->assertFalse($res['result']['changed']);
        $this->assertSame(1, RgAxisEvent::where('type', 'account.business_enabled')->count());
    }

    public function test_admin_gets_the_site_admin_with_the_same_password_and_loses_it_again(): void
    {
        $this->admin('first.admin@example.com');
        $o = $this->makeOwner(['email' => 'staff@example.com', 'password' => 'member-pass-123', 'account_type' => 'traveler', 'signup_kind' => 'traveler']);

        $res = $this->postJson('/axis/api/accounts/' . $o->id . '/role', ['role' => 'admin'], $this->api())->assertOk()->json();
        $this->assertSame('created', $res['result']['admin']);
        $this->assertSame('admin', $res['account']['role']);
        $this->assertSame(['role' => 'admin', 'active' => true], array_intersect_key($res['account']['admin'], ['role' => 1, 'active' => 1]));
        $row = RgAdmin::where('email', 'staff@example.com')->firstOrFail();
        $this->assertTrue($row->is_active);
        $this->assertSame('admin', $row->role);
        $this->assertTrue(Hash::check('member-pass-123', $row->password));
        // an admin has the business tools too
        $this->assertSame('business', $o->refresh()->account_type);

        // back to a store owner: the /admin access is switched off, the row kept
        $res = $this->postJson('/axis/api/accounts/' . $o->id . '/role', ['role' => 'business'], $this->api())->assertOk()->json();
        $this->assertSame('switched_off', $res['result']['admin']);
        $this->assertSame('business', $res['account']['role']);
        $this->assertFalse($row->refresh()->is_active);

        // and admin again: the same row is switched back on, its password untouched
        $this->postJson('/axis/api/accounts/' . $o->id . '/role', ['role' => 'admin'], $this->api())->assertOk()->assertJsonPath('result.admin', 'switched_on');
        $this->assertSame(1, RgAdmin::where('email', 'staff@example.com')->count());
        $this->assertTrue($row->refresh()->is_active);
        $this->assertTrue(Hash::check('member-pass-123', $row->password));

        // an editor made admin becomes role admin
        $ed = $this->makeOwner(['email' => 'editor@example.com']);
        $this->admin('editor@example.com', 'editor');
        $this->postJson('/axis/api/accounts/' . $ed->id . '/role', ['role' => 'admin'], $this->api())->assertOk();
        $this->assertSame('admin', RgAdmin::where('email', 'editor@example.com')->value('role'));
    }

    public function test_the_last_admin_cannot_be_taken_off(): void
    {
        $o = $this->makeOwner(['email' => 'only@example.com']);
        $this->admin('only@example.com');
        $res = $this->postJson('/axis/api/accounts/' . $o->id . '/role', ['role' => 'traveler'], $this->api())->assertStatus(422)->json();
        $this->assertFalse($res['ok']);
        $this->assertStringContainsString('only admin', $res['message']);
        $this->assertTrue(RgAdmin::where('email', 'only@example.com')->value('is_active'));
        $this->assertSame('business', $o->refresh()->account_type);
        $this->getJson('/axis/api/accounts/' . $o->id, $this->api())->assertJsonPath('account.admin.onlyAdmin', true);

        // with a second admin it can
        $this->admin('second@example.com');
        $this->postJson('/axis/api/accounts/' . $o->id . '/role', ['role' => 'traveler'], $this->api())->assertOk();
        $this->assertFalse((bool) RgAdmin::where('email', 'only@example.com')->value('is_active'));
    }

    public function test_a_regular_client_has_no_public_business_and_gets_it_back_as_a_store_owner(): void
    {
        $o = $this->makeOwner();
        $live = $this->makeBusiness([], $o);
        $draft = $this->makeBusiness(['status' => 'draft'], $o);
        $byAdmin = $this->makeBusiness(['status' => 'hidden', 'hidden_reason' => 'Fake photos'], $o);

        $res = $this->postJson('/axis/api/accounts/' . $o->id . '/role', ['role' => 'traveler'], $this->api())->assertOk()->json();
        $this->assertSame(2, $res['result']['hidden']);
        $this->assertSame('traveler', $o->refresh()->account_type);
        foreach ([$live, $draft] as $b) {
            $b->refresh();
            $this->assertSame('hidden', $b->status);
            $this->assertSame(AccountRoles::HIDDEN_REASON, $b->hidden_reason);
        }
        $list = collect($res['account']['businessList'])->keyBy('id');
        $this->assertTrue($list[$live->id]['hiddenByRole']);
        $this->assertFalse($list[$byAdmin->id]['hiddenByRole']);
        $this->assertSame(2, RgAxisEvent::where('type', 'business.hidden')->count());

        // a store owner again: what this hid comes back (checked again), what an admin hid stays hidden
        $res = $this->postJson('/axis/api/accounts/' . $o->id . '/role', ['role' => 'business'], $this->api())->assertOk()->json();
        $this->assertSame(2, $res['result']['shown']);
        $this->assertNotSame('hidden', $live->refresh()->status);
        $this->assertNull($live->hidden_reason);
        $this->assertNotSame('hidden', $draft->refresh()->status);
        $this->assertSame('hidden', $byAdmin->refresh()->status);
        $this->assertSame('Fake photos', $byAdmin->hidden_reason);
    }

    public function test_a_regular_client_can_keep_their_businesses_up(): void
    {
        $o = $this->makeOwner();
        $live = $this->makeBusiness([], $o);
        $res = $this->postJson('/axis/api/accounts/' . $o->id . '/role', ['role' => 'traveler', 'hide_businesses' => false], $this->api())->assertOk()->json();
        $this->assertSame(0, $res['result']['hidden']);
        $this->assertSame('published', $live->refresh()->status);
    }

    public function test_an_account_is_made_with_its_type_and_a_password_shown_once(): void
    {
        $this->admin();
        $res = $this->postJson('/axis/api/accounts', ['name' => 'Ana Cruz', 'email' => 'Ana@Example.com', 'phone' => '0917 000 0000'], $this->api())->assertStatus(201)->json();
        $this->assertSame('traveler', $res['account']['role']);
        $this->assertSame('ana@example.com', $res['account']['email']);
        $this->assertSame(12, strlen($res['password']));
        $ana = RgOwner::where('email', 'ana@example.com')->firstOrFail();
        $this->assertTrue(Hash::check($res['password'], $ana->password));
        $this->assertSame('active', $ana->status);
        $this->assertSame(1, RgAxisEvent::where('type', 'account.created')->where('owner_id', $ana->id)->count());

        $res = $this->postJson('/axis/api/accounts', ['name' => 'Store Ko', 'email' => 'store@example.com', 'role' => 'business', 'password' => 'chosen-pass-1'], $this->api())->assertStatus(201)->json();
        $this->assertSame('business', $res['account']['role']);
        $this->assertSame('chosen-pass-1', $res['password']);
        $this->assertNotNull(RgOwner::where('email', 'store@example.com')->value('business_enabled_at'));

        $res = $this->postJson('/axis/api/accounts', ['name' => 'Staff', 'email' => 'staff2@example.com', 'role' => 'admin'], $this->api())->assertStatus(201)->json();
        $this->assertSame('admin', $res['account']['role']);
        $this->assertTrue(Hash::check($res['password'], RgAdmin::where('email', 'staff2@example.com')->value('password')));

        // the same email twice (any case) is refused
        $res = $this->postJson('/axis/api/accounts', ['name' => 'Ana Again', 'email' => 'ANA@example.com'], $this->api())->assertStatus(422)->json();
        $this->assertArrayHasKey('email', $res['errors']);
        $this->postJson('/axis/api/accounts', ['name' => '', 'email' => 'not-an-email'], $this->api())->assertStatus(422);
        $this->postJson('/axis/api/accounts', ['name' => 'X', 'email' => 'x@example.com', 'role' => 'owner'], $this->api())->assertStatus(422);
    }

    public function test_details_status_and_password(): void
    {
        $o = $this->makeOwner(['name' => 'Old Name', 'email' => 'p@example.com']);
        $this->getJson('/axis/api/accounts/999', $this->api())->assertStatus(404)->assertJson(['ok' => false]);
        $res = $this->getJson('/axis/api/accounts/' . $o->id, $this->api())->assertOk()->json();
        $this->assertSame('Old Name', $res['account']['name']);
        $this->assertNull($res['account']['admin']);
        $this->assertSame([], $res['account']['businessList']);

        $this->postJson('/axis/api/accounts/' . $o->id, ['name' => 'New Name', 'phone' => '0918', 'status' => 'suspended'], $this->api())->assertOk()->assertJsonPath('account.status', 'suspended');
        $o->refresh();
        $this->assertSame('New Name', $o->name);
        $this->assertSame('0918', $o->phone);
        $this->postJson('/axis/api/accounts/' . $o->id, ['name' => 'New Name', 'status' => 'gone'], $this->api())->assertStatus(422);

        $res = $this->postJson('/axis/api/accounts/' . $o->id . '/password', [], $this->api())->assertOk()->json();
        $this->assertTrue(Hash::check($res['password'], $o->refresh()->password));
        $this->postJson('/axis/api/accounts/' . $o->id . '/password', ['password' => 'mine-pass-99'], $this->api())->assertOk()->assertJsonPath('password', 'mine-pass-99');
        $this->assertTrue(Hash::check('mine-pass-99', $o->refresh()->password));
        $this->postJson('/axis/api/accounts/' . $o->id . '/password', ['password' => 'short'], $this->api())->assertStatus(422);
        $this->postJson('/axis/api/accounts/' . $o->id . '/role', ['role' => 'king'], $this->api())->assertStatus(422);
    }
}
