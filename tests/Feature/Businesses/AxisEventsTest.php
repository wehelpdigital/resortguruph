<?php

namespace Tests\Feature\Businesses;

use App\Models\RgAxisEvent;
use App\Services\AxisEvents;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** Account and business events for DS AXIS: what is sent, where, and how failed sends are retried. */
class AxisEventsTest extends TestCase
{
    use BusinessSchema;

    private const URL = 'https://axis.example.test/api/rg/events';

    /** What the fake DS AXIS answers next: [status, body]. */
    private array $answer = [200, ['ok' => true]];

    protected function setUp(): void
    {
        parent::setUp();
        $this->createBusinessSchema();
        Http::fake([
            'axis.example.test/*' => fn () => Http::response($this->answer[1], $this->answer[0]),
        ]);
    }

    private function configure(): void
    {
        config(['rg.mother_events_url' => self::URL, 'rg.mother_inquiry_key' => 'key-abc']);
    }

    public function test_the_payload_has_the_account_and_the_business(): void
    {
        $owner = $this->makeOwner(['name' => 'Maria Santos', 'email' => 'maria@example.com', 'signup_method' => 'google']);
        $b = $this->makeBusiness([], $owner);

        $e = AxisEvents::forAccount('account.created', $owner);
        $body = AxisEvents::body($e);
        $this->assertMatchesRegularExpression('/^[0-9a-f-]{36}$/', $body['uuid']);
        $this->assertSame('account.created', $body['type']);
        $this->assertNotEmpty($body['occurred_at']);
        $this->assertSame([
            'id' => $owner->id, 'name' => 'Maria Santos', 'email' => 'maria@example.com',
            'kind' => 'business', 'business_enabled' => true, 'signed_up_with' => 'google',
        ], $body['account']);
        $this->assertArrayNotHasKey('business', $body);

        $e = AxisEvents::forBusiness('business.published', $b);
        $body = AxisEvents::body($e);
        $this->assertSame($b->id, $body['business']['id']);
        $this->assertSame('Kusina ni Aling Nena', $body['business']['name']);
        $this->assertSame('restaurant', $body['business']['type']);
        $this->assertSame('Alaminos City', $body['business']['town']);
        $this->assertSame('Pangasinan', $body['business']['province']);
        $this->assertSame('published', $body['business']['status']);
        $this->assertSame(0, $body['business']['products']);
        $this->assertStringContainsString('/business/' . $b->slug, $body['business']['url']);
        $this->assertSame($b->id, $e->business_id);
        $this->assertSame($owner->id, $e->owner_id);
    }

    public function test_not_configured_keeps_the_event_without_calling_out(): void
    {
        $e = AxisEvents::forAccount('account.created', $this->makeOwner());
        Http::assertNothingSent();
        $e->refresh();
        $this->assertNull($e->sent_at);
        $this->assertSame(0, $e->attempts);
        $this->assertStringContainsString('Not configured', $e->last_error);
    }

    public function test_the_address_comes_from_the_inquiry_address_when_not_set(): void
    {
        config(['rg.mother_events_url' => null, 'rg.mother_inquiry_url' => 'https://axis.example.test/api/rg/inquiries/']);
        $this->assertSame('https://axis.example.test/api/rg/events', AxisEvents::url());
        config(['rg.mother_inquiry_url' => 'https://axis.example.test/something-else']);
        $this->assertSame('', AxisEvents::url());
        config(['rg.mother_events_url' => self::URL]);
        $this->assertSame(self::URL, AxisEvents::url());
    }

    public function test_a_confirmed_send_is_marked_sent_with_the_key(): void
    {
        $this->configure();
        $e = AxisEvents::forAccount('account.created', $this->makeOwner())->refresh();
        $this->assertNotNull($e->sent_at);
        $this->assertSame(1, $e->attempts);
        $this->assertNull($e->last_error);
        Http::assertSent(fn (Request $r) => $r->url() === self::URL && $r->method() === 'POST'
            && $r->hasHeader('X-RG-Inquiry-Key', 'key-abc') && $r['uuid'] === $e->uuid && $r['type'] === 'account.created');

        // already sent: never sent twice
        $this->assertTrue(AxisEvents::forward($e));
        Http::assertSentCount(1);
    }

    public function test_failures_are_counted_and_the_command_retries_them(): void
    {
        $this->configure();
        $this->answer = [500, ['message' => 'Server busy']];
        $a = AxisEvents::forAccount('account.created', $this->makeOwner())->refresh();
        $this->assertNull($a->sent_at);
        $this->assertSame(1, $a->attempts);
        $this->assertSame('HTTP 500: Server busy', $a->last_error);

        // 200 without ok:true is not a confirmation
        $this->answer = [200, ['ok' => false]];
        $b = AxisEvents::forAccount('account.business_enabled', $this->makeOwner())->refresh();
        $this->assertNull($b->sent_at);
        $this->assertSame('HTTP 200', $b->last_error);

        // one that has used all its tries is left alone
        $c = AxisEvents::forAccount('account.created', $this->makeOwner());
        $c->forceFill(['attempts' => AxisEvents::MAX_ATTEMPTS])->save();
        $sentBefore = count(Http::recorded());

        $this->answer = [200, ['ok' => true]];
        $this->artisan('rg:forward-events')->expectsOutput('2 of 2 events sent.')->assertSuccessful();
        $this->assertNotNull($a->refresh()->sent_at);
        $this->assertSame(2, $a->attempts);
        $this->assertNotNull($b->refresh()->sent_at);
        $this->assertNull($c->refresh()->sent_at);
        $this->assertSame($sentBefore + 2, count(Http::recorded()));

        // nothing left: a second run sends nothing
        $this->artisan('rg:forward-events')->expectsOutput('0 of 0 events sent.')->assertSuccessful();
        $this->assertSame(3, RgAxisEvent::count());
    }
}
