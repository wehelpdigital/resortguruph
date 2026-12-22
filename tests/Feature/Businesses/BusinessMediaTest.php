<?php

namespace Tests\Feature\Businesses;

use App\Http\Controllers\Dashboard\BusinessesController;
use App\Models\RgBusinessPhoto;
use App\Models\RgBusinessVideo;
use App\Services\BusinessCheck;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** The business editor: the short start form, the steps, and the photos, logo and YouTube videos that save on their own. */
class BusinessMediaTest extends TestCase
{
    use BusinessSchema;

    protected function setUp(): void
    {
        parent::setUp();
        $this->createBusinessSchema();
        // read by the dashboard layout and overview (trips, the paid listing tools)
        Schema::create('rg_trips', function (Blueprint $t) { $t->id(); $t->unsignedBigInteger('owner_id'); $t->unsignedInteger('days')->default(1); $t->boolean('is_public')->default(false); $t->timestamps(); });
        Schema::create('rg_resorts', function (Blueprint $t) { $t->id(); $t->unsignedBigInteger('owner_id'); $t->timestamps(); });
        Schema::create('rg_trip_items', function (Blueprint $t) { $t->id(); $t->unsignedBigInteger('trip_id'); $t->string('kind', 20)->default('place'); $t->timestamps(); });
        Storage::fake('public');
        config(['filesystems.media_disk' => 'public']);
    }

    /** A complete business that only misses a photo or logo (so it is a draft). */
    private function draftWithoutPhotos(): \App\Models\RgBusiness
    {
        return $this->makeBusiness(['logo_path' => null, 'status' => 'draft', 'published_at' => null]);
    }

    private function photo(string $name = 'front.jpg'): UploadedFile
    {
        return UploadedFile::fake()->image($name, 800, 600);
    }

    private function fakeYouTube(int $status = 200, array $json = ['title' => 'A walk through Kusina ni Aling Nena', 'author_name' => 'Kusina TV', 'width' => 200, 'height' => 113]): void
    {
        $jpeg = (function () { $im = imagecreatetruecolor(640, 360); imagefill($im, 0, 0, imagecolorallocate($im, 200, 120, 40)); for ($i = 0; $i < 4000; $i++) imagesetpixel($im, random_int(0, 639), random_int(0, 359), random_int(0, 0xFFFFFF)); ob_start(); imagejpeg($im, null, 90); return ob_get_clean(); })();
        Http::fake([
            'www.youtube.com/oembed*' => Http::response($status === 200 ? $json : 'Not Found', $status),
            'i.ytimg.com/vi/*/maxresdefault.jpg' => Http::response('', 404),
            'i.ytimg.com/vi/*' => Http::response($jpeg, 200, ['Content-Type' => 'image/jpeg']),
        ]);
    }

    public function test_the_start_form_asks_three_questions_and_opens_the_editor(): void
    {
        $owner = $this->makeOwner();
        $this->actingAs($owner)->get('/dashboard/businesses/create')->assertOk()
            ->assertSee('What is it called?')->assertSee('What kind of business is it?')->assertSee('Where is it?');

        $res = $this->actingAs($owner)->post('/dashboard/businesses', ['name' => 'Bahay Kubo Cafe', 'type' => 'cafe', 'province' => 'Pangasinan', 'town' => 'alaminos']);
        $b = \App\Models\RgBusiness::where('owner_id', $owner->id)->firstOrFail();
        $res->assertRedirect(route('dashboard.businesses.edit', $b) . '#basics');
        $this->assertSame('Alaminos City', $b->town);
        $this->assertSame('draft', $b->status);

        $this->actingAs($owner)->get(route('dashboard.businesses.edit', $b))->assertOk()
            ->assertSee('Photos and videos')->assertSee('Add photos')->assertSee('Paste a YouTube link', false)
            ->assertSee('of 4 steps done');
    }

    public function test_a_photo_saves_at_once_sets_the_cover_and_puts_a_finished_business_live(): void
    {
        $b = $this->draftWithoutPhotos();
        $owner = $b->owner;
        $res = $this->actingAs($owner)->postJson(route('dashboard.businesses.photos.store', $b), ['photo' => $this->photo()])->assertOk();

        $res->assertJsonPath('status', 'published')->assertJsonPath('went_live', true)->assertJsonPath('photos', 1)->assertJsonPath('left', []);
        $p = RgBusinessPhoto::where('business_id', $b->id)->firstOrFail();
        Storage::disk('public')->assertExists($p->path);
        $this->assertSame($p->path, $b->fresh()->cover_path);
        $res->assertJsonPath('photo.id', $p->id);
    }

    public function test_photo_order_caption_cover_and_removal(): void
    {
        $b = $this->draftWithoutPhotos();
        $owner = $b->owner;
        $ids = [];
        foreach (['a.jpg', 'b.jpg', 'c.jpg'] as $n) $ids[] = $this->actingAs($owner)->postJson(route('dashboard.businesses.photos.store', $b), ['photo' => $this->photo($n)])->json('photo.id');

        // the last one becomes the cover
        $this->actingAs($owner)->postJson(route('dashboard.businesses.photos.order', $b), ['ids' => [$ids[2], $ids[0], $ids[1]]])->assertOk();
        $this->assertSame(RgBusinessPhoto::find($ids[2])->path, $b->fresh()->cover_path);
        $this->assertSame([$ids[2], $ids[0], $ids[1]], $b->fresh()->photos->pluck('id')->all());

        $this->actingAs($owner)->patchJson(route('dashboard.businesses.photos.update', [$b, $ids[0]]), ['caption' => '  The   dining room  '])->assertOk()->assertJsonPath('photo.caption', 'The dining room');

        // removing the cover makes the next one the cover; removing them all takes the page off the site
        $this->actingAs($owner)->deleteJson(route('dashboard.businesses.photos.destroy', [$b, $ids[2]]))->assertOk()->assertJsonPath('photos', 2);
        $this->assertSame(RgBusinessPhoto::find($ids[0])->path, $b->fresh()->cover_path);
        $this->actingAs($owner)->deleteJson(route('dashboard.businesses.photos.destroy', [$b, $ids[0]]))->assertOk();
        $this->actingAs($owner)->deleteJson(route('dashboard.businesses.photos.destroy', [$b, $ids[1]]))->assertOk()
            ->assertJsonPath('status', 'draft')->assertJsonPath('left', ['media']);
        $this->assertNull($b->fresh()->cover_path);
    }

    public function test_photos_have_a_limit_and_belong_to_their_owner(): void
    {
        $b = $this->draftWithoutPhotos();
        foreach (range(1, BusinessesController::MAX_PHOTOS) as $i) RgBusinessPhoto::create(['business_id' => $b->id, 'path' => 'business-media/x/' . $i . '.jpg', 'sort_order' => $i]);
        $this->actingAs($b->owner)->postJson(route('dashboard.businesses.photos.store', $b), ['photo' => $this->photo()])
            ->assertStatus(422)->assertJsonPath('message', 'You have ' . BusinessesController::MAX_PHOTOS . ' photos, the most a page can have. Remove one to add another.');

        $other = $this->makeOwner();
        $this->actingAs($other)->postJson(route('dashboard.businesses.photos.store', $b), ['photo' => $this->photo()])->assertNotFound();
        $pid = RgBusinessPhoto::where('business_id', $b->id)->value('id');
        $this->actingAs($other)->deleteJson(route('dashboard.businesses.photos.destroy', [$b, $pid]))->assertNotFound();
        $this->actingAs($b->owner)->postJson(route('dashboard.businesses.photos.store', $b), ['photo' => UploadedFile::fake()->create('menu.pdf', 50, 'application/pdf')])
            ->assertStatus(422)->assertJsonValidationErrors('photo');
    }

    public function test_the_logo_saves_on_its_own(): void
    {
        $b = $this->draftWithoutPhotos();
        $res = $this->actingAs($b->owner)->postJson(route('dashboard.businesses.logo.store', $b), ['logo' => $this->photo('logo.png')])->assertOk();
        $res->assertJsonPath('status', 'published');
        $this->assertNotNull($b->fresh()->logo_path);
        Storage::disk('public')->assertExists($b->fresh()->logo_path);
        $this->actingAs($b->owner)->deleteJson(route('dashboard.businesses.logo.destroy', $b))->assertOk()->assertJsonPath('logo', null)->assertJsonPath('status', 'draft');
    }

    public function test_youtube_links_are_read_in_every_shape(): void
    {
        $id = 'dQw4w9WgXcQ';
        foreach ([
            "https://www.youtube.com/watch?v=$id" => false,
            "https://youtube.com/watch?v=$id&t=42s&list=PL1" => false,
            "https://m.youtube.com/watch?feature=share&v=$id" => false,
            "https://youtu.be/$id?si=AbCdEf" => false,
            "youtu.be/$id" => false,
            "https://www.youtube.com/shorts/$id" => true,
            "https://www.youtube.com/embed/$id?rel=0" => false,
            "https://www.youtube-nocookie.com/embed/$id" => false,
            "https://www.youtube.com/live/$id?feature=share" => false,
            $id => false,
        ] as $link => $short) {
            $this->assertSame([$id, $short], RgBusinessVideo::parse($link), $link);
        }
        foreach (['', 'https://vimeo.com/12345', 'https://www.youtube.com/@kusinatv', 'https://www.youtube.com/watch?v=short', 'https://evil.com/watch?v=' . $id, 'https://youtube.com.evil.com/watch?v=' . $id] as $bad) {
            $this->assertNull(RgBusinessVideo::parse($bad), $bad);
        }
    }

    public function test_a_video_is_checked_with_youtube_and_its_thumbnail_is_kept(): void
    {
        $this->fakeYouTube();
        $b = $this->makeBusiness();
        $res = $this->actingAs($b->owner)->postJson(route('dashboard.businesses.videos.store', $b), ['url' => 'https://youtu.be/dQw4w9WgXcQ?si=x'])->assertOk();
        $res->assertJsonPath('video.video_id', 'dQw4w9WgXcQ')->assertJsonPath('video.title', 'A walk through Kusina ni Aling Nena')
            ->assertJsonPath('video.channel', 'Kusina TV')->assertJsonPath('video.vertical', false)->assertJsonPath('videos', 1);
        $v = RgBusinessVideo::where('business_id', $b->id)->firstOrFail();
        $this->assertNotNull($v->thumb_path);
        Storage::disk('public')->assertExists($v->thumb_path);
        // only the video id went to YouTube
        Http::assertSent(fn ($r) => str_contains($r->url(), 'youtube.com/oembed') && str_contains(urldecode($r->url()), 'watch?v=dQw4w9WgXcQ') && $r->header('User-Agent')[0] === 'video-preview/1.0 (generic client)');

        // the same video twice, a link that is not YouTube
        $this->actingAs($b->owner)->postJson(route('dashboard.businesses.videos.store', $b), ['url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ'])
            ->assertStatus(422)->assertJsonPath('errors.url.0', 'That video is already on your page.');
        $this->actingAs($b->owner)->postJson(route('dashboard.businesses.videos.store', $b), ['url' => 'https://vimeo.com/1234'])
            ->assertStatus(422)->assertJsonValidationErrors('url');

        // the owner's title, the order, removal
        $this->actingAs($b->owner)->patchJson(route('dashboard.businesses.videos.update', [$b, $v->id]), ['title' => 'Our kitchen at lunch'])->assertOk()->assertJsonPath('video.title', 'Our kitchen at lunch');
        $this->assertContains('Our kitchen at lunch', BusinessCheck::videoTitles($b));
        $this->actingAs($b->owner)->deleteJson(route('dashboard.businesses.videos.destroy', [$b, $v->id]))->assertOk()->assertJsonPath('videos', 0);
        Storage::disk('public')->assertMissing($v->thumb_path);
    }

    public function test_a_video_that_cannot_play_on_other_sites_is_refused(): void
    {
        $this->fakeYouTube(401);
        $b = $this->makeBusiness();
        $this->actingAs($b->owner)->postJson(route('dashboard.businesses.videos.store', $b), ['url' => 'https://youtu.be/dQw4w9WgXcQ'])
            ->assertStatus(422)->assertJsonPath('errors.url.0', 'That video cannot be played on other sites. It has to be public or unlisted, with "Allow embedding" on in YouTube Studio.');
        $this->fakeYouTube(404);
        $this->actingAs($b->owner)->postJson(route('dashboard.businesses.videos.store', $b), ['url' => 'https://youtu.be/aaaaaaaaaaa'])->assertStatus(422);
        $this->assertSame(0, RgBusinessVideo::where('business_id', $b->id)->count());
    }

    public function test_a_short_is_kept_upright_and_youtube_being_down_does_not_block_it(): void
    {
        Http::fake(fn () => throw new \Illuminate\Http\Client\ConnectionException('down'));
        $b = $this->makeBusiness();
        $this->actingAs($b->owner)->postJson(route('dashboard.businesses.videos.store', $b), ['url' => 'https://www.youtube.com/shorts/dQw4w9WgXcQ'])->assertOk()
            ->assertJsonPath('video.vertical', true)->assertJsonPath('video.title', '')->assertJsonPath('video.thumb', null);
    }

    public function test_videos_have_a_limit(): void
    {
        $this->fakeYouTube();
        $b = $this->makeBusiness();
        foreach (range(1, BusinessesController::MAX_VIDEOS) as $i) RgBusinessVideo::create(['business_id' => $b->id, 'video_id' => str_pad((string) $i, 11, 'x'), 'sort_order' => $i]);
        $this->actingAs($b->owner)->postJson(route('dashboard.businesses.videos.store', $b), ['url' => 'https://youtu.be/dQw4w9WgXcQ'])->assertStatus(422);
    }

    public function test_a_spammy_video_title_keeps_the_page_off_the_site(): void
    {
        $b = $this->makeBusiness(['status' => 'draft', 'published_at' => null]);
        RgBusinessVideo::create(['business_id' => $b->id, 'video_id' => 'dQw4w9WgXcQ', 'title' => 'Online sabong live every night', 'sort_order' => 1]);
        $res = app(BusinessCheck::class)->run($b->fresh(), false);
        $this->assertFalse($res['ok']);
        $this->assertNotEmpty($res['problems']);
    }

    public function test_saving_a_step_returns_to_the_next_one(): void
    {
        $b = $this->makeBusiness();
        $this->actingAs($b->owner)->put(route('dashboard.businesses.update', $b), [
            'name' => $b->name, 'type' => $b->type, 'short_description' => $b->short_description, 'description' => $b->description,
            'province' => 'Pangasinan', 'town' => 'alaminos', 'phone' => '0917 123 4567', '_next' => 'contact', '_step' => 'location',
        ])->assertRedirect(route('dashboard.businesses.edit', $b) . '#contact');
        $this->actingAs($b->owner)->put(route('dashboard.businesses.update', $b), [
            'name' => $b->name, 'type' => $b->type, 'province' => 'Pangasinan', 'town' => 'alaminos', 'phone' => '0917 123 4567', '_step' => 'more',
        ])->assertRedirect(route('dashboard.businesses.edit', $b) . '#more');
        $this->actingAs($b->owner)->put(route('dashboard.businesses.update', $b), [
            'name' => $b->name, 'type' => $b->type, '_step' => 'nowhere',
        ])->assertRedirect(route('dashboard.businesses.edit', $b));
    }

    public function test_the_lists_show_the_next_step(): void
    {
        $b = $this->draftWithoutPhotos();
        $this->actingAs($b->owner)->get('/dashboard/businesses')->assertOk()->assertSee('3 of 4 steps done')->assertSee('Add a photo or your logo');
        $this->actingAs($b->owner)->get('/dashboard')->assertOk()->assertSee('Your businesses')->assertSee('Finish your page')->assertDontSee('Gold Points');
    }
}
