<?php

namespace Tests\Feature\Businesses;

use App\Models\RgAdmin;
use App\Models\RgOwner;
use Tests\TestCase;

/** The migration that makes the site owner's /admin account and business member account. */
class OwnerAccountsMigrationTest extends TestCase
{
    use BusinessSchema;

    private const FILE = '2026_12_23_000003_create_owner_admin_and_business_account.php';

    protected function setUp(): void
    {
        parent::setUp();
        $this->createBusinessSchema();
    }

    public function test_both_accounts_are_made_once_and_kept(): void
    {
        (require database_path('migrations/' . self::FILE))->up();
        $admin = RgAdmin::where('email', 'wehelp.digital@gmail.com')->firstOrFail();
        $this->assertTrue((bool) $admin->is_active);
        $this->assertSame('admin', $admin->role);
        $owner = RgOwner::where('email', 'wehelp.digital@gmail.com')->firstOrFail();
        $this->assertSame('business', $owner->account_type);
        $this->assertNotNull($owner->business_enabled_at);
        $this->assertNotNull($owner->email_verified_at);
        $this->assertFalse($owner->isTraveler());

        // running again changes nothing (no second row, same password)
        $hash = $owner->password;
        (require database_path('migrations/' . self::FILE))->up();
        $this->assertSame(1, RgAdmin::where('email', 'wehelp.digital@gmail.com')->count());
        $this->assertSame(1, RgOwner::where('email', 'wehelp.digital@gmail.com')->count());
        $this->assertSame($hash, $owner->refresh()->password);
    }

    public function test_an_existing_traveler_account_gets_the_business_tools(): void
    {
        $o = $this->makeOwner(['email' => 'wehelp.digital@gmail.com', 'account_type' => 'traveler', 'signup_kind' => 'traveler']);
        (require database_path('migrations/' . self::FILE))->up();
        $o->refresh();
        $this->assertSame('business', $o->account_type);
        $this->assertNotNull($o->business_enabled_at);
        $this->assertSame(1, RgOwner::count());
    }
}
