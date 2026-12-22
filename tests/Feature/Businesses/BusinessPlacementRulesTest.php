<?php

namespace Tests\Feature\Businesses;

use App\Models\RgBusinessPlacement;
use App\Services\BusinessPlacer;
use App\Services\BusinessRecs;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** The placement rules used without an AI key (or when the AI call fails). */
class BusinessPlacementRulesTest extends TestCase
{
    use BusinessSchema;

    private array $pages = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->createBusinessSchema();
        BusinessPlacer::forgetPageIndex();
        // made-up slugs, so the keyword-places index does not know them and the H1 decides the place
        $this->pages = [
            'eat_town' => $this->page('zz-test-where-to-eat-alaminos', 'Where to Eat in Alaminos, Pangasinan', 'where to eat in alaminos'),
            'stay_town' => $this->page('zz-test-resorts-alaminos', 'Resorts in Alaminos, Pangasinan', 'resort in alaminos'),
            'guide_far' => $this->page('zz-test-tourist-spots-bolinao', 'Tourist Spots in Bolinao, Pangasinan', 'tourist spots in bolinao'),
            'guide_prov' => $this->page('zz-test-things-to-do-pangasinan', 'Things to Do in Pangasinan', 'things to do in pangasinan'),
            'eat_near' => $this->page('zz-test-where-to-eat-sual', 'Where to Eat in Sual, Pangasinan', 'where to eat in sual'),
            'eat_other' => $this->page('zz-test-where-to-eat-cebu', 'Where to Eat in Cebu City, Cebu', 'where to eat in cebu city'),
            'unpublished' => $this->page('zz-test-food-alaminos-old', 'Food in Alaminos, Pangasinan', 'food in alaminos', false),
        ];
    }

    private function page(string $slug, string $h1, string $phrase, bool $published = true): int
    {
        $kid = DB::table('rg_keywords')->insertGetId(['phrase' => $phrase, 'slug' => $slug]);
        return DB::table('rg_seo_pages')->insertGetId(['keyword_id' => $kid, 'slug' => $slug, 'title' => $h1, 'h1' => $h1, 'is_published' => $published]);
    }

    public function test_a_restaurant_is_placed_on_the_food_guides_near_it_by_the_rules(): void
    {
        $b = $this->makeBusiness();
        $res = app(BusinessPlacer::class)->place($b);

        $this->assertSame('rules', $res['source'] ?? null);
        $pages = RgBusinessPlacement::where('business_id', $b->id)->where('target_type', 'page')->get()->keyBy('page_id');

        // same town, about food: the best match
        $this->assertTrue($pages->has($this->pages['eat_town']));
        $this->assertSame(100, $pages[$this->pages['eat_town']]->score);
        $this->assertStringContainsString('Alaminos', $pages[$this->pages['eat_town']]->reason);
        $this->assertSame('rules', $pages[$this->pages['eat_town']]->source);

        // the province guide and a food guide of a town nearby
        $this->assertTrue($pages->has($this->pages['guide_prov']));
        $this->assertSame(56, $pages[$this->pages['guide_prov']]->score); // province 70 x guide fit 0.8
        $this->assertTrue($pages->has($this->pages['eat_near']));
        $this->assertGreaterThanOrEqual(BusinessPlacer::MIN_SCORE, $pages[$this->pages['eat_near']]->score);
        $this->assertLessThan(100, $pages[$this->pages['eat_near']]->score);

        // not: a stay guide (a restaurant does not fit), a guide too far for the score, another island, an unpublished page
        foreach (['stay_town', 'guide_far', 'eat_other', 'unpublished'] as $k) {
            $this->assertFalse($pages->has($this->pages[$k]), "$k should not be placed");
        }

        // the trip builder: its own town first, scored highest
        $own = RgBusinessPlacement::where('business_id', $b->id)->where('target_key', 'trip:Pangasinan|alaminos')->first();
        $this->assertNotNull($own);
        $this->assertSame(85, $own->score);
        $this->assertTrue((bool) $b->fresh()->trip_fit);
        $this->assertSame('rules', $b->fresh()->placement_source);

        // and the keyword page shows it
        $recs = app(BusinessRecs::class)->forPage($this->pages['eat_town']);
        $this->assertSame([$b->id], array_column($recs, 'id'));
        $this->assertSame('Restaurant', $recs[0]['type_label']);
    }

    public function test_a_type_that_does_not_fit_the_topic_is_not_placed(): void
    {
        $b = $this->makeBusiness(['type' => 'store', 'name' => 'Alaminos Hardware']);
        app(BusinessPlacer::class)->place($b);
        $pages = RgBusinessPlacement::where('business_id', $b->id)->where('target_type', 'page')->pluck('page_id')->all();
        $this->assertNotContains($this->pages['eat_town'], $pages);
        $this->assertNotContains($this->pages['stay_town'], $pages);
        // a store is not a trip stop
        $this->assertSame(0, RgBusinessPlacement::where('business_id', $b->id)->where('target_type', 'trip')->count());
        $this->assertFalse((bool) $b->fresh()->trip_fit);
    }

    public function test_drafts_are_not_placed_and_a_removed_placement_stays_removed(): void
    {
        $draft = $this->makeBusiness(['status' => 'draft']);
        $this->assertSame('not published', app(BusinessPlacer::class)->place($draft)['status']);
        $this->assertSame(0, RgBusinessPlacement::where('business_id', $draft->id)->count());

        $b = $this->makeBusiness();
        app(BusinessPlacer::class)->place($b);
        $p = RgBusinessPlacement::where('business_id', $b->id)->where('page_id', $this->pages['eat_town'])->firstOrFail();
        $p->forceFill(['status' => 'removed', 'removed_at' => now()])->save();

        app(BusinessPlacer::class)->place($b->fresh(), true);
        $this->assertSame('removed', $p->fresh()->status);
        $this->assertSame([], app(BusinessRecs::class)->forPage($this->pages['eat_town']));
    }

    public function test_page_topics_are_read_from_their_words(): void
    {
        $this->assertSame('eat', BusinessPlacer::topic('Where to eat in Vigan'));
        $this->assertSame('stay', BusinessPlacer::topic('Beach resort in La Union'));
        $this->assertSame('guide', BusinessPlacer::topic('Tourist spots in Bohol'));
        $this->assertSame('shop', BusinessPlacer::topic('Pasalubong in Baguio'));
        $this->assertSame('tour', BusinessPlacer::topic('Island hopping El Nido'));
    }
}
