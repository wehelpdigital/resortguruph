<?php

namespace App\Http\Controllers;

use App\Models\RgAuthor;
use App\Models\RgBlogComment;
use App\Models\RgBlogPost;
use App\Services\BlockRenderer;
use App\Services\SchemaGenerator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class BlogController extends Controller
{
    /**
     * The 2,000 seeded comments (five per post: made-up names, quotes and star ratings) stay in the table but are
     * never shown, counted or averaged. Only comments written by members (is_seeded = 0) appear.
     */
    public const SHOW_SEEDED_COMMENTS = false;

    /**
     * Writer bylines (rg_author_id) are hidden for now: no name chip in the hero, no "Written by" card, and the
     * BlogPosting's author is the site itself. The rg_authors rows and the posts' rg_author_id stay as they are.
     */
    public const SHOW_AUTHOR = false;

    public function index(BlockRenderer $renderer, $page = null)
    {
        // later pages live at /blog/page/N (a plain address, no ?page= query): the old ?page=N and /blog/page/1 move there
        if (request()->has('page')) {
            $n = (int) request()->query('page');
            return redirect($n > 1 ? route('blog.page', $n) : route('blog.index'), 301);
        }
        if ($page !== null && (int) $page <= 1) return redirect(route('blog.index'), 301);

        // page 1 holds the featured "latest" post plus twelve cards, later pages twelve cards:
        // the three-column grid always ends on a full row
        $per = 12;
        $pageNo = max(1, (int) ($page ?? 1));
        $query = RgBlogPost::where('status', 'published')->orderByDesc('published_at')->orderByDesc('id');
        $totalPosts = (clone $query)->count();
        $lastPage = max(1, (int) ceil(max(0, $totalPosts - 1) / $per));
        if ($pageNo > $lastPage) abort(404);
        $items = (clone $query)->skip($pageNo === 1 ? 0 : $per + 1 + ($pageNo - 2) * $per)->take($pageNo === 1 ? $per + 1 : $per)->get();
        $posts = new class($items, max(0, $totalPosts - 1), $per, $pageNo, ['path' => route('blog.index')]) extends \Illuminate\Pagination\LengthAwarePaginator {
            /** /blog for page 1, /blog/page/N after it */
            public function url($page)
            {
                $page = max(1, (int) $page);
                return $page > 1 ? route('blog.page', $page) : route('blog.index');
            }
        };
        // the hero shows other stories than the ones in the list below
        $heroPosts = (clone $query)->whereNotNull('cover_path')->whereNotIn('id', $items->pluck('id')->all() ?: [0])
            ->skip(($pageNo - 1) * 3)->take(12)->get()->unique('cover_path')->take(3)->values();

        // Read editorial intro / FAQ / CTA blocks from the
        // `blog-index` static_page row so the index reads as a
        // landing page, not just a card grid.
        $page = \DB::table('rg_static_pages')
            ->where('slug', 'blog-index')
            ->where('is_published', 1)
            ->first();
        $renderedBlocks = $page ? $renderer->renderFor('static_page', $page->id) : '';

        // structured data: the blog as a collection of its posts on this page, and the breadcrumb trail
        $schema = app(SchemaGenerator::class);
        $indexUrl = $posts->url($pageNo);
        $jsonld = $schema->emit(array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'CollectionPage',
            'name' => 'Blog' . ($pageNo > 1 ? ', page ' . $pageNo : ''),
            'url' => $indexUrl,
            'isPartOf' => ['@type' => 'WebSite', 'name' => \App\Models\RgSetting::get('site_name', 'Tourist Guide Ph'), 'url' => url('/')],
            'mainEntity' => ['@type' => 'ItemList', 'itemListElement' => $items->values()->map(fn ($p, $i) => array_filter([
                '@type' => 'ListItem', 'position' => $i + 1, 'url' => route('blog.show', $p->slug), 'name' => $p->title,
            ]))->all()],
        ])) . $schema->emit($schema->breadcrumb([
            ['name' => 'Home', 'url' => url('/')],
            ['name' => 'Blog', 'url' => route('blog.index')],
        ]));

        return view('blog.index', compact('posts', 'page', 'renderedBlocks', 'totalPosts', 'heroPosts', 'jsonld'));
    }

    public function show(RgBlogPost $post, BlockRenderer $renderer, SchemaGenerator $schema)
    {
        if ($post->status !== 'published') abort(404);
        // hand-written search titles (database/data/page_meta.php) replace the seeded ones; not saved
        \App\Support\PageMeta::apply('blog/' . $post->slug, $post);
        // stories on the same places first (shared tags), then the latest; none with this post's cover
        $tags = array_values(array_filter(array_map('trim', explode(',', (string) $post->tags))));
        $base = RgBlogPost::where('status', 'published')->where('id', '<>', $post->id)
            ->when($post->cover_path, fn ($q) => $q->where(fn ($w) => $w->whereNull('cover_path')->orWhere('cover_path', '<>', $post->cover_path)));
        // photos this post already shows (cover and body): a story card with the same photo is skipped
        $shownPhotos = [];
        $norm = fn ($src) => (string) preg_replace('~^https?://[^/]+(?=/storage/)~i', '', trim((string) $src));
        if ($post->cover_path) $shownPhotos[\App\Support\GuideHtml::photoId('/storage/' . ltrim($post->cover_path, '/'))] = true;
        if (preg_match_all('~<img[^>]+src="([^"]+)"~i', (string) $post->content_html, $im)) foreach ($im[1] as $src) $shownPhotos[\App\Support\GuideHtml::photoId($norm($src))] = true;
        // a story whose cover is already on the page (same picture, any file name) is skipped; picks are recorded as they go
        $freshCover = function ($p) use (&$shownPhotos) {
            if (!$p->cover_path) return true;
            $id = \App\Support\GuideHtml::photoId('/storage/' . ltrim($p->cover_path, '/'));
            if (isset($shownPhotos[$id])) return false;
            return $shownPhotos[$id] = true;
        };
        $related = collect();
        if ($tags) {
            $related = (clone $base)->where(function ($q) use ($tags) { foreach (array_slice($tags, 0, 6) as $t) $q->orWhere('tags', 'like', '%' . $t . '%'); })
                ->orderByDesc('published_at')->limit(24)->get()
                ->sortByDesc(fn ($p) => count(array_intersect(array_map('strtolower', array_map('trim', explode(',', (string) $p->tags))), array_map('strtolower', $tags))))
                ->lazy()->filter($freshCover)->take(3)->values()->collect();
        }
        if ($related->count() < 3) {
            $related = $related->concat((clone $base)->whereNotIn('id', $related->pluck('id')->all() ?: [0])->orderByDesc('published_at')->limit(12)->get()
                ->lazy()->filter($freshCover)->take(3 - $related->count())->collect())->values();
        }
        $renderedBlocks = $renderer->renderFor('blog_post', $post->id);

        $comments = RgBlogComment::where('blog_post_id', $post->id)
            ->where('status', 'approved')
            ->when(!self::SHOW_SEEDED_COMMENTS, fn ($q) => $q->where('is_seeded', false))
            ->orderByDesc('created_at')
            ->get();

        $author = self::SHOW_AUTHOR && $post->rg_author_id ? RgAuthor::find($post->rg_author_id) : null;

        // Comment-rating aggregate. Comments without a rating are excluded
        // from the average so a 0-star empty default doesn't drag it down.
        $ratedComments = $comments->whereNotNull('rating')->where('rating', '>', 0);
        $avgRating = $ratedComments->count() > 0 ? round($ratedComments->avg('rating'), 2) : null;
        $ratingCount = $ratedComments->count();

        $jsonld = $schema->emit($schema->blogPosting($post, $author))
            . $schema->emit($schema->breadcrumb([
                ['name' => 'Home', 'url' => url('/')],
                ['name' => 'Blog', 'url' => route('blog.index')],
                ['name' => $post->title, 'url' => route('blog.show', $post->slug)],
            ]));
        // the post's "Frequently asked questions" section, only when the page shows content_html (no blocks)
        $faqs = trim((string) $renderedBlocks) === '' ? \App\Support\BlogHtml::faqs($post->content_html) : [];
        if ($faqs) $jsonld .= $schema->emit($schema->faqPage($faqs));
        return view('blog.show', compact('post', 'related', 'renderedBlocks', 'jsonld', 'comments', 'author', 'avgRating', 'ratingCount'));
    }

    /**
     * Member-only comment submission. New comments default to status=pending
     * for admin moderation; admin approves via the Blog Comments admin in
     * the mother app before they appear on the public page.
     */
    public function storeComment(Request $request, RgBlogPost $post)
    {
        if (!Auth::guard('owner')->check()) abort(403);
        $data = $request->validate([
            'comment_text' => 'required|string|min:10|max:2000',
            'rating' => 'nullable|integer|min:1|max:5',
        ]);
        $user = Auth::guard('owner')->user();

        RgBlogComment::create([
            'blog_post_id' => $post->id,
            'commenter_name' => $user->name,
            'commenter_email' => $user->email,
            'commenter_avatar' => $user->avatar_path ? asset('storage/' . ltrim($user->avatar_path, '/')) : null,
            'comment_text' => trim($data['comment_text']),
            'rating' => $data['rating'] ?? null,
            'status' => 'pending',
            'is_seeded' => false,
        ]);

        return redirect()->route('blog.show', $post->slug)
            ->with('comment_status', 'Thanks. Your comment was submitted and is waiting for moderation.');
    }
}
