<?php

namespace Tests\Feature\Businesses;

use App\Models\RgAdmin;
use App\Models\RgAxisEvent;
use App\Models\RgOwner;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** "Continue with Google": how the callback finds, links or creates the account (Google itself is faked). */
class GoogleSignInTest extends TestCase
{
    use BusinessSchema;

    protected function setUp(): void
    {
        parent::setUp();
        $this->createBusinessSchema();
        config(['services.google.client_id' => 'test-client.apps.googleusercontent.com', 'services.google.client_secret' => 'test-secret']);
        // One fake for the whole test (a second Http::fake would be matched after the first): it answers with
        // whoever google() last set.
        Http::fake([
            'oauth2.googleapis.com/token' => Http::response(['access_token' => 'ya29.test', 'token_type' => 'Bearer', 'expires_in' => 3599]),
            'openidconnect.googleapis.com/v1/userinfo' => fn () => Http::response($this->googleUser),
        ]);
    }

    private array $googleUser = [];

    private function google(string $sub, string $email, bool $verified = true, string $name = 'Juan dela Cruz'): void
    {
        $this->googleUser = ['sub' => $sub, 'email' => $email, 'email_verified' => $verified, 'name' => $name];
    }

    private function backFromGoogle(string $area = 'owner', ?string $for = null, string $state = 'state-123')
    {
        return $this->withSession(['google_oauth' => ['state' => 'state-123', 'area' => $area, 'for' => $for, 'at' => time()]])
            ->get('/auth/google/callback?state=' . $state . '&code=4/test-code');
    }

    public function test_the_start_sends_to_google_with_a_state_and_hides_when_not_set_up(): void
    {
        $res = $this->get('/auth/google?for=business');
        $res->assertRedirect();
        $loc = (string) $res->headers->get('Location');
        $this->assertStringStartsWith('https://accounts.google.com/o/oauth2/v2/auth?', $loc);
        parse_str((string) parse_url($loc, PHP_URL_QUERY), $q);
        $this->assertSame('openid email profile', $q['scope']);
        $this->assertStringEndsWith('/auth/google/callback', $q['redirect_uri']);
        $this->assertSame(session('google_oauth.state'), $q['state']);
        $this->assertSame('business', session('google_oauth.for'));

        // Not set up: a plain 404 (checked as the exception, since the 404 page's header needs MySQL).
        config(['services.google.client_id' => null]);
        $this->withoutExceptionHandling();
        try {
            $this->get('/auth/google');
            $this->fail('Expected a 404 when Google sign-in is not set up.');
        } catch (\Symfony\Component\HttpKernel\Exception\NotFoundHttpException $e) {
            $this->assertTrue(true);
        }
    }

    public function test_an_account_already_linked_to_the_google_id_signs_in(): void
    {
        $o = $this->makeOwner(['email' => 'juan@example.com', 'google_id' => 'g-111']);
        $this->google('g-111', 'juan.new@example.com');
        $this->backFromGoogle()->assertRedirect();
        $this->assertSame($o->id, Auth::guard('web')->id());
        $this->assertSame(1, RgOwner::count());
    }

    public function test_an_account_with_the_same_email_is_linked_then_signs_in(): void
    {
        $o = $this->makeOwner(['email' => 'Juan@Example.com', 'email_verified_at' => null]);
        $this->google('g-222', 'juan@example.com');
        $this->backFromGoogle()->assertRedirect();
        $this->assertSame($o->id, Auth::guard('web')->id());
        $o->refresh();
        $this->assertSame('g-222', $o->google_id);
        $this->assertNotNull($o->email_verified_at);
        $this->assertSame(1, RgOwner::count());
        $this->assertSame(0, RgAxisEvent::count()); // not a new account
    }

    public function test_an_email_linked_to_another_google_account_is_refused(): void
    {
        $this->makeOwner(['email' => 'juan@example.com', 'google_id' => 'g-other']);
        $this->google('g-333', 'juan@example.com');
        $this->backFromGoogle()->assertRedirect(route('login'))->assertSessionHasErrors('email');
        $this->assertNull(Auth::guard('web')->id());
    }

    public function test_a_new_person_gets_an_account_of_the_kind_they_picked(): void
    {
        $this->google('g-444', 'nena@example.com', true, 'Nena Reyes');
        $this->backFromGoogle('owner', 'business')->assertRedirect(route('dashboard.businesses.create'));
        $o = RgOwner::where('email', 'nena@example.com')->firstOrFail();
        $this->assertSame('business', $o->account_type);
        $this->assertSame('google', $o->signup_method);
        $this->assertSame('business', $o->signup_kind);
        $this->assertSame('g-444', $o->google_id);
        $this->assertNotNull($o->email_verified_at);
        $this->assertNotNull($o->business_enabled_at);
        $this->assertSame($o->id, Auth::guard('web')->id());
        $e = RgAxisEvent::where('type', 'account.created')->firstOrFail();
        $this->assertSame('google', $e->payload['account']['signed_up_with']);
        $this->assertSame('business', $e->payload['account']['kind']);

        Auth::guard('web')->logout();
        $this->google('g-555', 'pedro@example.com', true, 'Pedro');
        $this->backFromGoogle('owner', 'trips')->assertRedirect(route('dashboard.trips.index'));
        $this->assertSame('traveler', RgOwner::where('email', 'pedro@example.com')->value('account_type'));
    }

    public function test_unverified_emails_bad_state_and_cancel_are_refused(): void
    {
        $this->google('g-666', 'new@example.com', false);
        $this->backFromGoogle()->assertRedirect(route('login'))->assertSessionHasErrors('email');
        $this->assertSame(0, RgOwner::count());

        $this->backFromGoogle('owner', null, 'forged-state')->assertRedirect(route('login'))->assertSessionHasErrors('email');
        $this->withSession(['google_oauth' => ['state' => 's', 'area' => 'owner', 'at' => time()]])
            ->get('/auth/google/callback?state=s&error=access_denied')->assertRedirect(route('login'))->assertSessionHasErrors('email');
        $this->assertSame(0, RgOwner::count());
    }

    public function test_the_admin_signs_in_only_with_an_existing_active_admin_email(): void
    {
        $admin = RgAdmin::create(['name' => 'WeHelp Digital', 'email' => 'wehelp.digital@gmail.com', 'password' => bcrypt('x' . uniqid()), 'role' => 'admin', 'is_active' => true]);
        $this->google('g-777', 'wehelp.digital@gmail.com');
        $this->backFromGoogle('admin')->assertRedirect(route('admin.dashboard'));
        $this->assertSame($admin->id, Auth::guard('admin')->id());
        $this->assertNull(Auth::guard('web')->id()); // no member account is made for the admin

        Auth::guard('admin')->logout();
        $this->google('g-888', 'someone@example.com');
        $this->backFromGoogle('admin')->assertRedirect(route('admin.login'))->assertSessionHasErrors('email');
        $this->assertSame(1, RgAdmin::count());
        $this->assertNull(Auth::guard('admin')->id());

        $admin->forceFill(['is_active' => false])->save();
        $this->google('g-777', 'wehelp.digital@gmail.com');
        $this->backFromGoogle('admin')->assertRedirect(route('admin.login'));
        $this->assertNull(Auth::guard('admin')->id());
    }
}
