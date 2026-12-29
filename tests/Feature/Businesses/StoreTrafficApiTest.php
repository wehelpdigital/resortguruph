<?php

namespace Tests\Feature\Businesses;

use App\Models\RgBusinessPlacement;
use App\Services\BusinessStats;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** /bh/api/stores and /bh/api/store: the store owners' business pages, for DS AXIS > TouristGuidePh > Store traffic. */
class StoreTrafficApiTest extends TestCase
{
    use BusinessSchema;

    private const KEY = 'insights-key-123';
    private const RANGE = ['from' => '2026-12-01', 'to' => '2026-12-30'];

    private int $sid = 0;

    protected function setUp(): void
    {
        parent::setUp();
        $this->createBusinessSchema();
        (require database_path('migrations/2026_12_16_000000_create_rg_behavior_tables.php'))->up();
        config(['rg.insights_key' => self::KEY]);
    }

    private function api(string $report, array $q = []): array
    {
        return $this->getJson('/bh/api/' . $report . '?' . http_build_query($q + self::RANGE), ['X-RG-Insights-Key' => self::KEY])->assertOk()->json();
    }

    /** One visit: its pages in order ([path, seconds, scroll %]), started at a UTC time. */
    private function visit(string $vid, string $startUtc, array $pages, array $over = []): int
    {
        $id = (int) DB::table('rg_bh_sessions')->insertGetId($over + [
            'sid' => 's' . (++$this->sid) . uniqid(), 'vid' => $vid, 'is_new' => 1, 'started_at' => $startUtc, 'last_at' => $startUtc,
            'landing_path' => $pages[0][0], 'source' => 'search', 'source_name' => 'Google', 'device' => 'mobile', 'os' => 'Android', 'browser' => 'Chrome',
            'country' => 'PH', 'member' => 0, 'views' => count($pages), 'engaged_s' => array_sum(array_column($pages, 1)), 'events' => 0,
        ]);
        $prev = null;
        foreach ($pages as $i => [$path, $sec, $scroll]) {
            DB::table('rg_bh_views')->insert([
                'session_id' => $id, 'pid' => 'p' . $id . '-' . $i . uniqid(), 'seq' => $i + 1, 'path' => $path, 'title' => $path === '/where-to-eat-in-alaminos' ? 'Where to Eat in Alaminos' : 'A page',
                'prev_path' => $prev, 'created_at' => $startUtc, 'updated_at' => $startUtc, 'engaged_s' => $sec, 'scroll_pct' => $scroll, 'device' => $over['device'] ?? 'mobile', 'clicks' => 1,
            ]);
            $prev = $path;
        }
        return $id;
    }

    public function test_the_key_is_needed(): void
    {
        $this->getJson('/bh/api/stores')->assertStatus(401);
        $this->getJson('/bh/api/store?id=1', ['X-RG-Insights-Key' => 'wrong'])->assertStatus(401);
    }

    public function test_the_list_has_each_store_with_its_page_and_counters(): void
    {
        $nena = $this->makeOwner(['name' => 'Nena Store', 'email' => 'nena@example.com']);
        $kusina = $this->makeBusiness(['name' => 'Kusina ni Nena', 'slug' => 'kusina-ni-nena'], $nena);
        $this->makeBusiness(['name' => 'Nena Draft', 'slug' => 'nena-draft', 'status' => 'draft'], $nena);
        $other = $this->makeBusiness(['name' => 'Bahay Kubo Inn', 'slug' => 'bahay-kubo-inn', 'type' => 'inn']);

        $this->visit('vidA', '2026-12-10 02:00:00', [['/business/kusina-ni-nena', 40, 80], ['/business/bahay-kubo-inn', 5, 10]]);
        $this->visit('vidA', '2026-12-12 02:00:00', [['/business/kusina-ni-nena', 20, 60]], ['is_new' => 0]);
        $this->visit('vidB', '2026-12-12 05:00:00', [['/business/kusina-ni-nena', 10, 20]]);
        $this->visit('vidC', '2026-11-01 05:00:00', [['/business/kusina-ni-nena', 10, 20]]);   // before the dates
        BusinessStats::add([[$kusina->id, 'business', '', ['page_views' => 3, 'contact_call' => 2, 'contact_directions' => 1]], [$kusina->id, 'keyword', 'page:5', ['impressions' => 40, 'clicks' => 4]]], '2026-12-12');
        BusinessStats::add([[$other->id, 'business', '', ['page_views' => 1]]], '2026-12-12');
        BusinessStats::add([[$kusina->id, 'business', '', ['page_views' => 50]]], '2026-11-02');      // before the dates

        $res = $this->api('stores');
        $this->assertTrue($res['ok']);
        $this->assertSame(3, $res['total']);
        $rows = collect($res['rows'])->keyBy('slug');
        $this->assertSame(['kusina-ni-nena', 'bahay-kubo-inn', 'nena-draft'], collect($res['rows'])->pluck('slug')->all(), 'most viewed first');
        $k = $rows['kusina-ni-nena'];
        $this->assertSame('/business/kusina-ni-nena', $k['path']);
        $this->assertSame(3, $k['views']);
        $this->assertSame(2, $k['visitors']);
        $this->assertSame(3, $k['page_views']);
        $this->assertSame(3, $k['contacts']);
        $this->assertSame(40, $k['impressions']);
        $this->assertSame(4, $k['clicks']);
        $this->assertEquals(10.0, $k['ctr']);
        $this->assertSame('Nena Store', $k['owner']['name']);
        $this->assertSame('Restaurant', $k['type']);
        $this->assertSame('Inn or homestay', $rows['bahay-kubo-inn']['type']);
        // one visitor saw two stores: counted once in the total
        $this->assertSame(2, $res['totals']['visitors']);
        $this->assertSame(4, $res['totals']['views']);
        $this->assertSame(3, $res['totals']['stores']);
        $this->assertSame(2, $res['totals']['published']);

        $mine = $this->api('stores', ['owner' => $nena->id, 'sort' => 'name']);
        $this->assertSame(['Kusina ni Nena', 'Nena Draft'], collect($mine['rows'])->pluck('name')->all());
        $this->assertSame('Nena Store', $mine['owner']['name']);
        $this->assertSame(['Nena Draft'], collect($this->api('stores', ['status' => 'draft'])['rows'])->pluck('name')->all());
        $this->assertSame(['Bahay Kubo Inn'], collect($this->api('stores', ['q' => 'kubo'])['rows'])->pluck('name')->all());
        $this->assertSame(['Nena Draft', 'Kusina ni Nena', 'Bahay Kubo Inn'], collect($this->api('stores', ['sort' => 'name', 'dir' => 'desc'])['rows'])->pluck('name')->all());
        $paged = $this->api('stores', ['per' => 5, 'page' => 2]);
        $this->assertSame([], $paged['rows']);
        $this->assertSame(3, $paged['total']);
    }

    public function test_one_store_has_its_visitors_where_they_came_from_and_where_it_is_shown(): void
    {
        $owner = $this->makeOwner(['name' => 'Nena Store']);
        $b = $this->makeBusiness(['name' => 'Kusina ni Nena', 'slug' => 'kusina-ni-nena'], $owner);
        $path = '/business/kusina-ni-nena';
        DB::table('rg_keywords')->insert(['id' => 1, 'phrase' => 'where to eat in alaminos']);
        DB::table('rg_seo_pages')->insert(['id' => 5, 'keyword_id' => 1, 'slug' => 'where-to-eat-in-alaminos', 'h1' => 'Where to Eat in Alaminos', 'is_published' => 1]);
        DB::table('rg_seo_pages')->insert(['id' => 6, 'keyword_id' => 1, 'slug' => 'old-guide', 'h1' => 'Old guide', 'is_published' => 1]);
        RgBusinessPlacement::create(['business_id' => $b->id, 'target_type' => 'page', 'target_key' => 'page:5', 'page_id' => 5, 'page_slug' => 'where-to-eat-in-alaminos', 'label' => 'Where to Eat in Alaminos', 'score' => 90, 'reason' => 'In town', 'source' => 'rules', 'status' => 'active']);
        RgBusinessPlacement::create(['business_id' => $b->id, 'target_type' => 'trip', 'target_key' => 'trip:Pangasinan|alaminos', 'province' => 'Pangasinan', 'town_key' => 'Pangasinan|alaminos', 'label' => 'Trip builder: Alaminos City', 'score' => 85, 'reason' => 'x', 'source' => 'rules', 'status' => 'active']);
        BusinessStats::add([
            [$b->id, 'keyword', 'page:5', ['impressions' => 30, 'clicks' => 3]],
            [$b->id, 'keyword', 'page:6', ['impressions' => 10, 'clicks' => 1]],        // its placement there was taken away since
            [$b->id, 'trip', 'prov:Pangasinan', ['impressions' => 8, 'clicks' => 2, 'trip_adds' => 1]],
            [$b->id, 'business', '', ['page_views' => 4, 'contact_call' => 2, 'contact_email' => 1]],
        ], '2026-12-12');

        // 2026-12-11 17:30 UTC is 01:30 on Saturday 2026-12-12 in Manila
        $this->visit('vidA', '2026-12-11 17:30:00', [['/where-to-eat-in-alaminos', 20, 90], [$path, 45, 80], ['/', 5, 10]]);
        $this->visit('vidA', '2026-12-14 03:00:00', [[$path, 4, 5]], ['is_new' => 0, 'source' => 'direct', 'source_name' => null]);
        $this->visit('vidB', '2026-12-14 04:00:00', [[$path, 70, 100]], ['member' => 1, 'country' => 'US', 'device' => 'desktop', 'source' => 'social', 'source_name' => 'Facebook', 'referrer_host' => 'm.facebook.com']);
        DB::table('rg_bh_events')->insert(['session_id' => 1, 'path' => $path, 'name' => 'contact_click', 'label' => 'Call', 'created_at' => '2026-12-14 03:00:00']);
        DB::table('rg_bh_clicks')->insert(['view_id' => 2, 'path' => $path, 'device' => 'mobile', 'created_at' => '2026-12-14 03:00:00', 'x' => 10, 'y' => 20, 'vw' => 390, 'doc_h' => 2000, 'sel' => 'a.call', 'text' => 'Call', 'tag' => 'a']);

        $res = $this->api('store', ['id' => $b->id]);
        $this->assertTrue($res['ok']);
        $this->assertSame('Kusina ni Nena', $res['store']['name']);
        $this->assertSame($path, $res['store']['path']);
        $this->assertSame('Nena Store', $res['store']['owner']['name']);

        $k = $res['kpis'];
        $this->assertSame(3, $k['views']);
        $this->assertSame(2, $k['visitors']);
        $this->assertSame(3, $k['sessions']);
        $this->assertSame(2, $k['new_visitors']);
        $this->assertSame(1, $k['member_sessions']);
        $this->assertSame(2, $k['entries']);
        $this->assertEquals(50.0, $k['bounce_rate'], 'the 4-second visit of one page bounced, the 70-second one did not');
        $this->assertEquals(66.7, $k['read_rate']);

        $days = collect($res['days'])->keyBy('d');
        $this->assertSame(1, $days['2026-12-12']['views'], 'counted on the Philippine day');
        $this->assertSame(0, $days['2026-12-11']['views']);
        $this->assertSame(2, $days['2026-12-14']['views']);
        $this->assertSame(1, $res['hours'][6][1], 'Saturday, 1 am in Manila');

        $countries = collect($res['who']['countries'])->pluck('n', 'k');
        $this->assertSame(2, $countries['PH']);
        $this->assertSame(1, $countries['US']);
        $this->assertSame(['members' => 1, 'guests' => 2], $res['who']['members']);
        $this->assertSame(['new' => 2, 'returning' => 1], $res['who']['new']);
        $this->assertSame('Google', collect($res['sources'])->firstWhere('source', 'search')['name']);
        $this->assertSame('m.facebook.com', $res['referrers'][0]['k']);

        $this->assertSame(2, $res['came_from']['straight']);
        $this->assertSame([['path' => '/where-to-eat-in-alaminos', 'title' => 'Where to Eat in Alaminos', 'n' => 1]], $res['came_from']['rows']);
        $this->assertSame('/', $res['went_next']['rows'][0]['path']);
        $this->assertSame(2, $res['went_next']['left']);
        $this->assertSame('contact_click', $res['events'][0]['name']);
        $this->assertSame(1, $res['elements']['total']);
        $this->assertSame('a.call', $res['elements']['rows'][0]['sel']);
        $reach = collect($res['reach'])->pluck('share', 'pct');
        $this->assertEquals(66.7, $reach[25]);
        $this->assertEquals(33.3, $reach[100]);

        $s = $res['stats']['totals'];
        $this->assertSame(4, $s['page_views']);
        $this->assertSame(3, $s['contacts']);
        $this->assertSame(48, $s['impressions']);
        $this->assertSame(1, $s['trip_adds']);
        $guides = collect($res['shown_on']['guides'])->keyBy('page_id');
        $this->assertTrue($guides[5]['placed']);
        $this->assertSame('/where-to-eat-in-alaminos', $guides[5]['path']);
        $this->assertSame(30, $guides[5]['impressions']);
        $this->assertFalse($guides[6]['placed']);
        $this->assertSame('/old-guide', $guides[6]['path']);
        $this->assertSame('Pangasinan', $res['shown_on']['trips'][0]['province']);
        $this->assertSame(8, $res['shown_on']['trips'][0]['impressions']);
        $this->assertSame([$path, '/where-to-eat-in-alaminos', '/old-guide'], $res['paths']);
        $this->assertSame(0, $res['previous']['views']);

        $this->assertSame(['ok' => true, 'missing' => true], $this->api('store', ['id' => 999]));
    }
}
