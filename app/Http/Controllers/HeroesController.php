<?php

namespace App\Http\Controllers;

use App\Services\Heroes;

/**
 * Philippine heroes: the hub (/philippine-heroes) and one page per person (/philippine-heroes/{slug}),
 * from database/data/heroes/*.json (App\Services\Heroes).
 */
class HeroesController extends Controller
{
    public function index()
    {
        $pages = Heroes::pages();
        abort_unless($pages, 404);

        return view('heroes.index', [
            'hub' => Heroes::hub(),
            'pages' => $pages,
            'url' => url(Heroes::url()),
        ]);
    }

    public function show(string $slug)
    {
        $page = Heroes::page($slug);
        abort_unless($page, 404);

        return view('heroes.show', [
            'page' => $page,
            'others' => Heroes::related($slug, 6),
            'url' => url(Heroes::url($slug)),
            'hubUrl' => url(Heroes::url()),
        ]);
    }
}
