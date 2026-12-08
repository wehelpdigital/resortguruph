<?php

namespace App\Http\Controllers;

use App\Services\Trivia;

/**
 * Philippines trivia: the hub (/philippines-trivia) and one page per list
 * (/philippines-trivia/{slug}), from database/data/trivia/*.json (App\Services\Trivia).
 */
class TriviaController extends Controller
{
    public function index()
    {
        $pages = Trivia::pages();
        abort_unless($pages, 404);

        return view('trivia.index', [
            'hub' => Trivia::hub(),
            'pages' => $pages,
            'url' => url(Trivia::url()),
        ]);
    }

    public function show(string $slug)
    {
        $page = Trivia::page($slug);
        abort_unless($page, 404);

        return view('trivia.show', [
            'page' => $page,
            'others' => array_values(array_filter(Trivia::pages(), fn ($p) => $p['slug'] !== $slug)),
            'url' => url(Trivia::url($slug)),
            'hubUrl' => url(Trivia::url()),
        ]);
    }
}
