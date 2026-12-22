<?php

namespace Tests\Feature\Businesses;

use App\Models\RgBusinessPlacement;
use App\Services\BusinessBeacon;
use App\Services\BusinessStats;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** POST /bz/b: what counts, what is dropped, once per page view, and the daily totals. */
class BusinessBeaconTest extends TestCase
{
    use BusinessSchema;

    private const UA = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/130.0 Safari/537.36';

    private int $live;
    private int $draft;

    protected function setUp(): void
    {
        parent::setUp();
        $this->createBusinessSchema();
        $this->live = $this->makeBusiness()->id;
        $this->draft = $this->makeBusiness(['status' => 'draft'])->id;
        foreach ([$this->live, $this->draft] as $id) {
            RgBusinessPlacement::create(['business_id' => $id, 'target_type' => 'page', 'target_key' => 'page:5', 'page_id' => 5, 'label' => 'Where to Eat in Alaminos', 'score' => 90, 'reason' => 'x', 'source' => 'rules', 'status' => 'active']);
            RgBusinessPlacement::create(['business_id' => $id, 'target_type' => 'trip', 'target_key' => 'trip:Pangasinan|alaminos', 'province' => 'Pangasinan', 'town_key' => 'Pangasinan|alaminos', 'label' => 'Trip builder: Alaminos City', 'score' => 85, 'reason' => 'x', 'source' => 'rules', 'status' => 'active']);
        }
        RgBusinessPlacement::create(['business_id' => $this->live, 'target_type' => 'page', 'target_key' => 'page:7', 'page_id' => 7, 'label' => 'Old guide', 'score' => 70, 'reason' => 'x', 'source' => 'rules', 'status' => 'removed']);
    }

    private function stat(string $surface, string $page, string $col): int
    {
        return (int) DB::table('rg_business_stats')->where('business_id', $this->live)->where('surface', $surface)->where('page_key', $page)->sum($col);
    }

    public function test_only_valid_events_for_live_placed_businesses_count(): void
    {
        $n = app(BusinessBeacon::class)->record(['v' => 1, 'pv' => 'abcDEF123456', 'e' => [
            ['t' => 'i', 'b' => $this->live, 's' => 'keyword', 'p' => 'page:5'],            // counts
            ['t' => 'c', 'b' => $this->live, 's' => 'keyword', 'p' => 'page:5'],            // counts
            ['t' => 'i', 'b' => $this->live, 's' => 'keyword', 'p' => 'page:5'],            // same event twice in a batch
            ['t' => 'i', 'b' => $this->live, 's' => 'keyword', 'p' => 'page:6'],            // not placed there
            ['t' => 'i', 'b' => $this->live, 's' => 'keyword', 'p' => 'page:7'],            // placement removed
            ['t' => 'i', 'b' => $this->live, 's' => 'trip', 'p' => 'prov:Pangasinan'],      // counts
            ['t' => 'i', 'b' => $this->live, 's' => 'trip', 'p' => 'prov:Cebu'],            // not offered there
            ['t' => 'c', 'b' => $this->live, 's' => 'business', 'p' => '', 'c' => 'call'],  // counts as a call
            ['t' => 'c', 'b' => $this->live, 's' => 'business', 'p' => '', 'c' => 'directions'], // counts
            ['t' => 'c', 'b' => $this->live, 's' => 'business', 'p' => '', 'c' => 'teleport'],   // unknown contact
            ['t' => 'i', 'b' => $this->live, 's' => 'business', 'p' => ''],                  // page views are the server's
            ['t' => 'i', 'b' => $this->live, 's' => 'search', 'p' => ''],                    // search is counted by the server
            ['t' => 'i', 'b' => $this->draft, 's' => 'keyword', 'p' => 'page:5'],           // not live
            ['t' => 'i', 'b' => 99999, 's' => 'keyword', 'p' => 'page:5'],                  // no such business
            ['t' => 'x', 'b' => $this->live, 's' => 'keyword', 'p' => 'page:5'],            // unknown event
            ['t' => 'i', 'b' => $this->live, 's' => 'keyword', 'p' => 'page:5; DROP'],      // bad page key
            'junk',
        ]]);

        $this->assertSame(5, $n);
        $this->assertSame(1, $this->stat('keyword', 'page:5', 'impressions'));
        $this->assertSame(1, $this->stat('keyword', 'page:5', 'clicks'));
        $this->assertSame(1, $this->stat('trip', 'prov:Pangasinan', 'impressions'));
        $this->assertSame(1, $this->stat('business', '', 'contact_call'));
        $this->assertSame(1, $this->stat('business', '', 'contact_directions'));
        $this->assertSame(0, (int) DB::table('rg_business_stats')->where('business_id', $this->draft)->count());
        $this->assertSame(0, (int) DB::table('rg_business_stats')->whereIn('page_key', ['page:6', 'page:7', 'prov:Cebu'])->count());
    }

    public function test_each_event_counts_once_per_page_view_and_rows_add_up(): void
    {
        $batch = fn (string $pv) => ['v' => 1, 'pv' => $pv, 'e' => [['t' => 'i', 'b' => $this->live, 's' => 'keyword', 'p' => 'page:5']]];
        $this->assertSame(1, app(BusinessBeacon::class)->record($batch('pageview0001')));
        $this->assertSame(0, app(BusinessBeacon::class)->record($batch('pageview0001'))); // the browser sent it again
        $this->assertSame(1, app(BusinessBeacon::class)->record($batch('pageview0002'))); // a new page view
        $this->assertSame(2, $this->stat('keyword', 'page:5', 'impressions'));
        $this->assertSame(1, DB::table('rg_business_stats')->where('business_id', $this->live)->count()); // one row a day, added to

        $this->assertSame(0, app(BusinessBeacon::class)->record(['pv' => 'short', 'e' => $batch('x')['e']]));
        $this->assertSame(0, app(BusinessBeacon::class)->record(['pv' => 'pageview0003', 'e' => 'nope']));
    }

    public function test_the_report_sums_days_surfaces_and_pages(): void
    {
        $yesterday = now()->subDay()->toDateString();
        BusinessStats::add([[$this->live, 'keyword', 'page:5', ['impressions' => 40, 'clicks' => 4]]], $yesterday);
        BusinessStats::add([[$this->live, 'keyword', 'page:5', ['impressions' => 10, 'clicks' => 1]]], $yesterday);
        BusinessStats::add([[$this->live, 'trip', 'prov:Pangasinan', ['impressions' => 50, 'trip_adds' => 2]], [$this->live, 'business', '', ['page_views' => 7, 'contact_call' => 3]]]);

        $r = BusinessStats::report([$this->live], 7);
        $this->assertSame(100, $r['totals']['impressions']);
        $this->assertSame(5, $r['totals']['clicks']);
        $this->assertSame(5.0, $r['totals']['ctr']);
        $this->assertSame(7, $r['totals']['page_views']);
        $this->assertSame(3, $r['totals']['contacts']);
        $this->assertSame(2, $r['totals']['trip_adds']);
        $this->assertCount(7, $r['daily']);
        $this->assertSame(50, $r['daily'][$yesterday]['impressions']);
        $this->assertSame(50, $r['surfaces']['trip']['impressions']);
        $this->assertSame([['page_key' => 'page:5', 'business_id' => $this->live, 'impressions' => 50, 'clicks' => 5]], $r['pages']);
    }

    public function test_the_endpoint_answers_204_and_skips_robots_and_other_sites(): void
    {
        $body = json_encode(['v' => 1, 'pv' => 'endpoint0001', 'e' => [['t' => 'i', 'b' => $this->live, 's' => 'keyword', 'p' => 'page:5']]]);
        $send = fn (array $server, string $raw) => $this->call('POST', '/bz/b', [], [], [], $server + ['CONTENT_TYPE' => 'text/plain'], $raw);

        $send(['HTTP_USER_AGENT' => 'Googlebot/2.1 (+http://www.google.com/bot.html)'], $body)->assertNoContent();
        $send(['HTTP_USER_AGENT' => self::UA, 'HTTP_ORIGIN' => 'https://evil.example'], $body)->assertNoContent();
        $send(['HTTP_USER_AGENT' => self::UA], '{not json')->assertNoContent();
        $this->assertSame(0, $this->stat('keyword', 'page:5', 'impressions'));

        // from our own page (the test request's host is the app URL's)
        $send(['HTTP_USER_AGENT' => self::UA, 'HTTP_ORIGIN' => rtrim((string) config('app.url'), '/')], $body)->assertNoContent();
        $this->assertSame(1, $this->stat('keyword', 'page:5', 'impressions'));

        // switched off: nothing is counted
        config(['rg.businesses_open' => false]);
        $send(['HTTP_USER_AGENT' => self::UA], str_replace('endpoint0001', 'endpoint0002', $body))->assertNoContent();
        $this->assertSame(1, $this->stat('keyword', 'page:5', 'impressions'));
    }
}
